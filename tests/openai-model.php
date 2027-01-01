<?php
/** Default OpenAI model and the message for a model the provider does not know. Run inside integration.php. */
use MomentumLab\SEO\AI;
use MomentumLab\SEO\Settings;

/** Sends one request with a fixed provider answer and returns the result and the model that was sent. */
function ask_with_answer( $status, array $body ) {
	$sent = '';
	$mock = function ( $pre, $args ) use ( $status, $body, &$sent ) {
		$sent = json_decode( $args['body'], true )['model'];
		return array( 'response' => array( 'code' => $status ), 'body' => wp_json_encode( $body ) );
	};
	add_filter( 'pre_http_request', $mock, 20, 2 );
	try {
		return array( AI::ask( 'test', 'safe', 'data' ), $sent );
	} finally {
		remove_filter( 'pre_http_request', $mock, 20 );
	}
}

function check_openai_default() {
	delete_option( Settings::OPTION ); // Fresh installation, nothing saved.
	Settings::flush();
	verify( '' === AI::model(), 'fresh installation has no provider and no model' );
	configure_ai( 'openai' );
	verify( 'gpt-6-luna' === AI::model(), 'empty model setting uses the current OpenAI default' );
	$ok = array( 'choices' => array( array( 'finish_reason' => 'stop', 'message' => array( 'content' => '{"a":1}' ) ) ) );
	verify( array( '{"a":1}', 'gpt-6-luna' ) === ask_with_answer( 200, $ok ), 'the default model is sent to OpenAI' );
	Settings::save_keys( array( 'ai_model' => 'gpt-5.4-mini' ), array( 'ai_model' ) );
	verify( 'gpt-5.4-mini' === ask_with_answer( 200, $ok )[1], 'a saved model wins over the default' );
}

function check_unknown_model_message() {
	$openai = array( 'error' => array( 'message' => 'private provider details', 'type' => 'invalid_request_error', 'code' => 'model_not_found' ) );
	$claude = array( 'type' => 'error', 'error' => array( 'type' => 'not_found_error', 'message' => 'private provider details' ) );
	foreach ( array( array( 'openai', 404, $openai ), array( 'openai', 403, $openai ), array( 'claude', 404, $claude ) ) as list( $provider, $status, $body ) ) {
		configure_ai( $provider );
		Settings::save_keys( array( 'ai_model' => 'old-model-1' ), array( 'ai_model' ) );
		$error = ask_with_answer( $status, $body )[0];
		verify( is_wp_error( $error ) && 'mlab_seo_ai_model' === $error->get_error_code(), "unknown model has its own error: $provider $status" );
		verify( str_contains( $error->get_error_message(), 'old-model-1' ) && str_contains( $error->get_error_message(), 'Settings › AI writing' ), "message names the model and the setting: $provider $status" );
		verify( ! str_contains( $error->get_error_message(), 'private' ), "provider details stay private: $provider $status" );
	}
	configure_ai( 'openai' );
	$other = array( 'error' => array( 'code' => 'unsupported_parameter' ) );
	verify( 'mlab_seo_ai_http_400' === ask_with_answer( 400, $other )[0]->get_error_code(), 'other rejected requests keep their message' );
	verify( 'mlab_seo_ai_http_403' === ask_with_answer( 403, array( 'error' => 'text' ) )[0]->get_error_code(), 'a refused key keeps its message' );
}

$settings_before = get_option( Settings::OPTION );
check_openai_default();
check_unknown_model_message();
update_option( Settings::OPTION, $settings_before );
Settings::flush();
