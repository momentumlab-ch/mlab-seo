<?php
/**
 * Keys saved in the backend: check on saving and messages for a refused key.
 * Runs in its own process, because integration.php defines the keys as constants.
 * Provider requests are intercepted; no credentials or paid calls are needed.
 */
require_once ( getenv( 'MLAB_SEO_TEST_WP_ROOT' ) ?: '/wordpress' ) . '/wp-load.php';
require_once dirname( __DIR__ ) . '/mlab-seo.php';

use MomentumLab\SEO\AI;
use MomentumLab\SEO\Settings;

$checks = 0;
function verify( $condition, $message ) {
	global $checks;
	++$checks;
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $message );
	}
}

$calls  = array();
$answer = array( 200, array( 'data' => array() ) );
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$calls, &$answer ) {
	$calls[] = array( 'url' => $url, 'args' => $args );
	return is_wp_error( $answer ) ? $answer : array( 'response' => array( 'code' => $answer[0] ), 'body' => wp_json_encode( $answer[1] ) );
}, 10, 3 );
add_filter( 'mlab_seo_is_pro', '__return_true' );
wp_set_current_user( 1 );

function save_key( $provider, $key ) {
	$request = new WP_REST_Request( 'POST', '/mlab-seo/v1/ai/key' );
	$request->set_body_params( array( 'provider' => $provider, 'key' => $key ) );
	return rest_do_request( $request );
}
function use_provider( $provider ) {
	Settings::save_keys( array( 'ai_provider' => $provider, 'ai_model' => '', 'ai_consent' => 1, 'ai_limit' => 100000 ), array( 'ai_provider', 'ai_model', 'ai_consent', 'ai_limit' ) );
}

$claude_401 = array( 401, array( 'type' => 'error', 'error' => array( 'type' => 'authentication_error', 'message' => 'private provider details' ) ) );
$openai_401 = array( 401, array( 'error' => array( 'code' => 'invalid_api_key', 'message' => 'private provider details' ) ) );

// A valid key is checked at the free model list and then saved.
$response = save_key( 'claude', 'sk-ant-api03-first-valid-key-AAAA' );
verify( 200 === $response->get_status() && array( 'saved' => true, 'checked' => true ) === $response->get_data(), 'an accepted Claude key is saved as checked' );
verify( 1 === count( $calls ) && 'https://api.anthropic.com/v1/models' === $calls[0]['url'] && 'GET' === $calls[0]['args']['method'], 'the Claude key is checked without a paid request' );
verify( 'sk-ant-api03-first-valid-key-AAAA' === $calls[0]['args']['headers']['x-api-key'] && 0 === $calls[0]['args']['redirection'], 'the new key is checked and never follows a redirect' );
verify( '••••AAAA' === AI::key_hint( 'claude' ), 'the accepted key is stored' );
save_key( 'openai', 'sk-proj-first-valid-key-BBBB' );
verify( 'https://api.openai.com/v1/models' === $calls[1]['url'] && 'Bearer sk-proj-first-valid-key-BBBB' === $calls[1]['args']['headers']['Authorization'], 'the OpenAI key is checked at OpenAI' );

// A refused key is not saved and the previous key stays.
foreach ( array( array( 'claude', $claude_401, 'Claude (Anthropic)', '••••AAAA' ), array( 'openai', $openai_401, 'GPT (OpenAI)', '••••BBBB' ) ) as list( $provider, $answer, $label, $hint ) ) {
	$response = save_key( $provider, 'sk-a-wrong-key-for-the-test-ZZZZ' );
	$data     = $response->get_data();
	verify( 422 === $response->get_status() && 'mlab_seo_ai_key_refused' === $data['code'], "a refused key is reported: $provider" );
	verify( str_contains( $data['message'], $label ) && ! str_contains( $data['message'], 'private' ), "the message names the provider, not its details: $provider" );
	verify( AI::key_hint( $provider ) === $hint, "a refused key does not replace the saved one: $provider" );
}

// Anything else says nothing about the key: save it and tell that it is unchecked.
$unclear = array(
	'network'          => new WP_Error( 'http_request_failed', 'timeout' ),
	'provider problem' => array( 529, array() ),
	'restricted key'   => array( 403, array( 'error' => array( 'code' => null ) ) ),
	'other 401'        => array( 401, array( 'error' => array( 'code' => 'missing_scope' ) ) ),
	'no error object'  => array( 401, array( 'error' => 'text' ) ),
);
foreach ( $unclear as $case => $answer ) {
	$response = save_key( 'openai', 'sk-proj-second-key-CCCC' );
	verify( array( 'saved' => true, 'checked' => false ) === $response->get_data() && '••••CCCC' === AI::key_hint( 'openai' ), "an unclear answer does not block saving: $case" );
}

// Removing and wrong formats never call the provider.
$before = count( $calls );
verify( 400 === save_key( 'claude', 'too short' )->get_status(), 'a wrong format is refused' );
verify( array( 'saved' => false ) === save_key( 'openai', '' )->get_data() && 'none' === AI::key_source( 'openai' ), 'an empty key removes the saved one' );
verify( count( $calls ) === $before, 'neither calls the provider' );

// The message for a refused key leads to the place where the key is stored.
use_provider( 'claude' );
$answer = $claude_401;
$error  = AI::ask( 'test', 'safe', 'data' );
verify( 'mlab_seo_ai_http_401' === $error->get_error_code() && str_contains( $error->get_error_message(), 'Settings › AI writing' ) && ! str_contains( $error->get_error_message(), 'wp-config' ), 'a saved key leads to the settings' );
verify( str_contains( $error->get_error_message(), 'Claude (Anthropic)' ), 'the message names the provider' );
$answer = array( 403, array( 'error' => array( 'type' => 'permission_error', 'message' => 'private provider details' ) ) );
$error  = AI::ask( 'test', 'safe', 'data' );
verify( 'mlab_seo_ai_http_403' === $error->get_error_code() && str_contains( $error->get_error_message(), 'permission' ) && ! str_contains( $error->get_error_message(), 'private' ), 'a missing permission has its own message' );
define( 'MLAB_SEO_ANTHROPIC_KEY', 'test-anthropic-key-never-sent' );
$answer = $claude_401;
verify( str_contains( AI::ask( 'test', 'safe', 'data' )->get_error_message(), 'MLAB_SEO_ANTHROPIC_KEY' ), 'a key in wp-config.php leads to its constant' );

delete_option( AI::KEYS );
echo "PASS: {$checks} key assertions\n";
