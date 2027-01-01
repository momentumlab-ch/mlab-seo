<?php
/** Default OpenAI model and the message for a model the provider does not know. Run inside integration.php. */
use MomentumLab\SEO\Admin_Actions;
use MomentumLab\SEO\AI;
use MomentumLab\SEO\AI_Model_Switch;
use MomentumLab\SEO\Plugin;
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

/** Sends one request and returns the decoded body the provider would get. */
function sent_body( $provider, $model ) {
	configure_ai( $provider );
	Settings::save_keys( array( 'ai_model' => $model ), array( 'ai_model' ) );
	$body = array();
	$mock = function ( $pre, $args ) use ( &$body ) { $body = json_decode( $args['body'], true ); return $pre; };
	add_filter( 'pre_http_request', $mock, 20, 2 );
	AI::ask( 'test', 'safe', 'data' );
	remove_filter( 'pre_http_request', $mock, 20 );
	return $body;
}

function check_reasoning_effort() {
	verify( 'low' === ( sent_body( 'openai', '' )['reasoning_effort'] ?? '' ), 'the default OpenAI model thinks little' );
	verify( ! isset( sent_body( 'openai', 'gpt-4o-mini' )['reasoning_effort'] ), 'models without reasoning do not get the parameter' );
	verify( ! isset( sent_body( 'openai', 'gpt-5.4-mini' )['reasoning_effort'] ), 'other saved models are sent as before' );
}

/** Puts the website in the state before the update, with the given saved model. */
function before_update( $model, $version = '1.19.0' ) {
	configure_ai( 'openai' );
	Settings::save_keys( array( 'ai_model' => $model ), array( 'ai_model' ) );
	delete_option( AI_Model_Switch::OPTION );
	update_option( Plugin::VERSION_OPTION, $version, false );
}

function switch_notice( $page = 'mlab-seo', $segment = '' ) {
	ob_start();
	AI_Model_Switch::notice( $page, $segment );
	return ob_get_clean();
}

function check_update_replaces_old_default() {
	before_update( 'gpt-4o-mini' );
	$settings = get_option( Settings::OPTION );
	Plugin::instance()->maybe_upgrade();
	verify( '' === Settings::get( 'ai_model' ) && 'gpt-6-luna' === AI::model(), 'update replaces the saved old default' );
	verify( array_merge( $settings, array( 'ai_model' => '' ) ) === get_option( Settings::OPTION ), 'update changes no other setting' );
	verify( MLAB_SEO_VERSION === get_option( Plugin::VERSION_OPTION ), 'update stores the version' );
	Settings::save_keys( array( 'ai_model' => 'gpt-4o-mini' ), array( 'ai_model' ) );
	Plugin::instance()->maybe_upgrade();
	verify( 'gpt-4o-mini' === AI::model(), 'the replacement runs only once' );
	before_update( 'gpt-4o-mini' );
	Plugin::activate();
	verify( '' === Settings::get( 'ai_model' ), 'update while deactivated is caught up on activation' );
	foreach ( array( '', 'gpt-4o', 'gpt-4o-mini-2024-07-18', 'gpt-5.4-mini' ) as $model ) {
		before_update( $model );
		Plugin::instance()->maybe_upgrade();
		verify( Settings::get( 'ai_model' ) === $model && '' === switch_notice(), 'update leaves other models alone, without a notice: ' . $model );
	}
	delete_option( Settings::OPTION ); delete_option( Plugin::VERSION_OPTION ); Settings::flush();
	Plugin::instance()->maybe_upgrade();
	verify( ! get_option( AI_Model_Switch::OPTION ) && '' === switch_notice(), 'fresh installation has nothing to replace' );
}

function check_switch_notice_and_restore() {
	$before = strtotime( '2027-01-13 23:59:59 UTC' );
	$after  = strtotime( '2027-01-14 00:00:00 UTC' );
	before_update( 'gpt-4o-mini' );
	Plugin::instance()->maybe_upgrade();
	verify( str_contains( switch_notice(), 'gpt-4o-mini' ) && str_contains( switch_notice(), 'gpt-6-luna' ) && str_contains( switch_notice( 'mlab-seo-settings', 'ai' ), 'gpt-6-luna' ), 'notice on the overview and the AI settings' );
	verify( '' === switch_notice( 'mlab-seo-settings', 'general' ), 'no notice on other screens' );
	verify( AI_Model_Switch::can_restore( $before ) && ! AI_Model_Switch::can_restore( $after ), 'restoring ends with the shutdown' );
	verify( ! AI_Model_Switch::restore( $after ) && '' === Settings::get( 'ai_model' ), 'restoring after the shutdown changes nothing' );
	Settings::save_keys( array( 'ai_model' => 'gpt-5.4-mini' ), array( 'ai_model' ) );
	verify( '' === switch_notice() && ! AI_Model_Switch::restore( $before ) && 'gpt-5.4-mini' === Settings::get( 'ai_model' ), 'restoring never overwrites a newer choice' );
	Settings::save_keys( array( 'ai_model' => '' ), array( 'ai_model' ) );
	verify( AI_Model_Switch::restore( $before ) && 'gpt-4o-mini' === AI::model() && '' === switch_notice(), 'restoring brings the old model back and ends the notice' );
	verify( ! AI_Model_Switch::restore( $before ), 'restoring twice is not possible' );
}

/** Runs the form handler and returns "to:<address>" or "die". */
function run_switch_handler( $decision, $nonce ) {
	$stop  = function ( $location ) { throw new RuntimeException( 'to:' . $location ); };
	$die   = fn () => function () { throw new RuntimeException( 'die' ); };
	$_POST = $_REQUEST = array( 'decision' => $decision, '_wpnonce' => $nonce );
	add_filter( 'wp_redirect', $stop, 1 );
	add_filter( 'wp_die_handler', $die );
	try {
		( new Admin_Actions() )->handle_ai_model();
		return '';
	} catch ( RuntimeException $e ) {
		return $e->getMessage();
	} finally {
		remove_filter( 'wp_redirect', $stop, 1 );
		remove_filter( 'wp_die_handler', $die );
		$_POST = $_REQUEST = array();
	}
}

function check_switch_handler() {
	before_update( 'gpt-4o-mini' );
	Plugin::instance()->maybe_upgrade();
	verify( 'die' === run_switch_handler( 'dismiss', 'wrong' ) && '' !== switch_notice(), 'a wrong nonce changes nothing' );
	Settings::save_keys( array( 'settings_role' => 'editor' ), array( 'settings_role' ) );
	$admin  = get_current_user_id();
	$editor = wp_insert_user( array( 'user_login' => 'switch_editor', 'user_pass' => 'testing-only', 'role' => 'editor' ) );
	wp_set_current_user( $editor );
	verify( '' === switch_notice() && 'die' === run_switch_handler( 'dismiss', wp_create_nonce( 'mlab_seo_ai_model' ) ), 'editors neither see nor decide it' );
	wp_set_current_user( $admin );
	wp_delete_user( $editor );
	verify( str_contains( run_switch_handler( 'dismiss', wp_create_nonce( 'mlab_seo_ai_model' ) ), 'ai_model_kept' ) && '' === switch_notice() && '' === Settings::get( 'ai_model' ), 'dismissing keeps the new default' );
	verify( str_contains( run_switch_handler( 'restore', wp_create_nonce( 'mlab_seo_ai_model' ) ), 'ai_model_refused' ), 'a late restore is reported' );
}

$settings_before = get_option( Settings::OPTION );
check_openai_default();
check_unknown_model_message();
check_reasoning_effort();
check_update_replaces_old_default();
check_switch_notice_and_restore();
check_switch_handler();
delete_option( AI_Model_Switch::OPTION );
update_option( Plugin::VERSION_OPTION, MLAB_SEO_VERSION, false );
update_option( Settings::OPTION, $settings_before );
Settings::flush();
