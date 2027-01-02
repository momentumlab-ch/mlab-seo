<?php
/** Security and data-loss regression checks, run inside integration.php's disposable WordPress installation. */
use MomentumLab\SEO\Admin;
use MomentumLab\SEO\Admin_Actions;
use MomentumLab\SEO\AI;
use MomentumLab\SEO\Context;
use MomentumLab\SEO\Crawlers;
use MomentumLab\SEO\Redirects;
use MomentumLab\SEO\Schema;
use MomentumLab\SEO\Settings;

/** Calls a private static method. */
function call_private( $class, $method, ...$args ) {
	$reflection = new ReflectionMethod( $class, $method );
	if ( PHP_VERSION_ID < 80100 ) {
		$reflection->setAccessible( true );
	}
	return $reflection->invoke( null, ...$args );
}

/** Address a visitor is sent to, or null without a redirect. */
function redirect_for( $uri ) {
	$catch  = function ( $location ) { throw new RuntimeException( 'to:' . $location ); };
	$before = $_SERVER['REQUEST_URI'] ?? '';
	$screen = $GLOBALS['current_screen'] ?? null;
	unset( $GLOBALS['current_screen'] ); // Earlier checks render admin screens; this one is a visitor.
	$_SERVER['REQUEST_URI'] = $uri;
	add_filter( 'wp_redirect', $catch, 1 );
	try {
		( new Redirects() )->maybe_redirect();
		return null;
	} catch ( RuntimeException $e ) {
		return substr( $e->getMessage(), 3 );
	} finally {
		remove_filter( 'wp_redirect', $catch, 1 );
		$_SERVER['REQUEST_URI'] = $before;
		$GLOBALS['current_screen'] = $screen;
	}
}

function check_redirect_targets() {
	Redirects::save( wp_slash( array(
		array( 'from' => '^/alt(.*)', 'to' => 'https://example.com$1', 'regex' => 1 ),
		array( 'from' => '^/news/(.*)$', 'to' => '/aktuell/$1', 'regex' => 1 ),
		array( 'from' => '/schleife', 'to' => '/Schleife/' ),
		array( 'from' => '/aktion', 'to' => '/angebot/' ),
		array( 'from' => '/fest', 'to' => '/angebot/?a=1' ),
		array( 'from' => '/temp', 'to' => '/neu/', 'code' => 307 ),
	) ) );
	verify( 'https://example.com/seite' === redirect_for( '/alt/seite' ), 'regex target keeps working' );
	verify( null === redirect_for( '/alt.evil.net/x' ) && null === redirect_for( '/alt@evil.net' ), 'visitor cannot change the target domain' );
	verify( home_url( '/aktuell/a/b' ) === redirect_for( '/news/a/b' ), 'captured groups work inside the website' );
	verify( null === redirect_for( '/schleife' ), 'redirect to itself is skipped' );
	verify( home_url( '/angebot/?utm_source=mail' ) === redirect_for( '/aktion?utm_source=mail' ), 'campaign parameters survive' );
	verify( home_url( '/angebot/?a=1' ) === redirect_for( '/fest?utm_source=mail' ), 'target with its own query stays unchanged' );
	verify( null === redirect_for( '/news/' . str_repeat( 'a', 2000 ) ), 'oversized paths are not matched' );
	verify( 307 === Redirects::rules()[5]['code'], '307 rule survives saving' );
}

function check_redirect_form() {
	$row   = array( 'from' => '/a', 'to' => '/b' );
	$_POST = wp_slash( array( 'mlab_seo_redirects' => array( $row ) ) );
	verify( null === call_private( Admin_Actions::class, 'posted_redirects' ), 'truncated form never replaces stored redirects' );
	$_POST['mlab_seo_redirects_end'] = '1';
	verify( 1 === count( call_private( Admin_Actions::class, 'posted_redirects' ) ), 'complete form without script is accepted' );
	$_POST = wp_slash( array( 'mlab_seo_redirects_json' => wp_json_encode( array_fill( 0, 400, array( 'from' => '^/a\.html$', 'to' => '/b', 'regex' => 1 ) ) ) ) );
	$rows  = call_private( Admin_Actions::class, 'posted_redirects' );
	Redirects::save( array_slice( $rows, 0, 1 ) );
	verify( 400 === count( $rows ) && '^/a\.html$' === Redirects::rules()[0]['from'], 'all rows and backslashes arrive' );
	$_POST = array( 'mlab_seo_redirects_json' => '[{"from":' );
	verify( null === call_private( Admin_Actions::class, 'posted_redirects' ), 'broken JSON never replaces stored redirects' );
	$_POST = array();
	verify( 2 === Redirects::import_all( array( $row, array( 'from' => '/c', 'to' => '/d' ), array( 'from' => '', 'to' => '' ) ) ) && 3 === count( Redirects::rules() ), 'import adds valid rules and keeps existing ones' );
}

function check_public_output( $id ) {
	$hidden = wp_insert_post( array( 'post_title' => 'Geheim', 'post_content' => 'Interner Preis 4711', 'post_status' => 'publish', 'post_password' => 'pw' ) );
	verify( ! str_contains( wp_json_encode( Context::for_post( $hidden ) ), '4711' ), 'protected text is not in the meta data' );
	wp_delete_post( $hidden, true );

	$inject = fn () => array( array( 'name' => '<!-- <script> </script>' ) );
	add_filter( 'mlab_seo_schema_graph', $inject, 99 );
	ob_start();
	Schema::print_graph( Context::for_post( $id ) );
	$html = ob_get_clean();
	remove_filter( 'mlab_seo_schema_graph', $inject, 99 );
	verify( 2 === substr_count( $html, '<' ) && str_contains( $html, '\u003C!--' ), 'texts cannot open or close the schema script' );

	$robots = ( new Crawlers() )->robots_txt( "User-agent: *\n\nSitemap: " . home_url( '/wp-sitemap.xml' ) . "\n", true );
	verify( 1 === substr_count( $robots, home_url( '/wp-sitemap.xml' ) ), 'robots.txt lists the sitemap once' );

	update_option( 'blog_public', 1 );
	$listed = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Alter Titel', 'post_content' => 'Text', 'post_status' => 'publish' ) );
	verify( str_contains( call_private( Crawlers::class, 'llms_cached' ), 'Alter Titel' ), 'llms.txt lists the page' );
	wp_update_post( array( 'ID' => $listed, 'post_title' => 'Neuer Titel' ) );
	verify( ! get_transient( Crawlers::LLMS_CACHE ), 'llms.txt cache is cleared when a page changes' );
	verify( str_contains( call_private( Crawlers::class, 'llms_cached' ), 'Neuer Titel' ), 'llms.txt shows the changed page' );
	wp_delete_post( $listed, true );
}

function check_ai_user_limit( $author ) {
	$admin = get_current_user_id();
	$limit = fn () => 1;
	add_filter( 'mlab_seo_ai_user_limit', $limit );
	wp_set_current_user( $author );
	verify( call_private( AI::class, 'may_ask' ) && ! call_private( AI::class, 'may_ask' ), 'hourly AI limit per user' );
	wp_set_current_user( $admin );
	verify( call_private( AI::class, 'may_ask' ) && call_private( AI::class, 'may_ask' ), 'administrators can run long translation batches' );
	remove_filter( 'mlab_seo_ai_user_limit', $limit );
}

/** Saves a segment as the current user and returns the status. */
function save_segment( $segment, array $values ) {
	$request = new WP_REST_Request( 'POST', '/mlab-seo/v1/settings' );
	$request->set_body_params( array( 'page' => 'mlab-seo-settings', 'segment' => $segment, 'values' => $values ) );
	return rest_do_request( $request )->get_status();
}

function check_editor_rights() {
	$admin  = get_current_user_id();
	$editor = wp_insert_user( array( 'user_login' => 'seo_editor', 'user_pass' => 'testing-only', 'role' => 'editor' ) );
	Settings::save_keys( array( 'settings_role' => 'editor', 'verify_google' => 'owner-code' ), array( 'settings_role', 'verify_google' ) );
	wp_set_current_user( $editor );
	verify( 200 === save_segment( 'general', array( 'settings_role' => 'admin', 'breadcrumb_home' => 'Anfang' ) ), 'editors may still save the general settings' );
	verify( 'editor' === Settings::get( 'settings_role' ) && 'Anfang' === Settings::get( 'breadcrumb_home' ), 'editors cannot change who has access' );
	verify( 403 === save_segment( 'verify', array( 'verify_google' => 'foreign-code' ) ) && 'owner-code' === Settings::get( 'verify_google' ), 'editors cannot change verification codes' );
	ob_start();
	Admin::part( 'settings-general' );
	$html = ob_get_clean();
	verify( ! str_contains( $html, 'settings_role' ) && str_contains( $html, 'breadcrumb_home' ), 'editors do not see the access setting' );
	wp_set_current_user( $admin );
	verify( 200 === save_segment( 'general', array( 'settings_role' => 'admin' ) ) && 'admin' === Settings::get( 'settings_role' ), 'administrators can change who has access' );
	Settings::save_keys( array(), array( 'verify_google', 'breadcrumb_home' ) );
	wp_delete_user( $editor );
}

/** Signals for the monitor: codes and counts only. */
function check_monitor_signals( $page ) {
	$signals = fn () => apply_filters( 'mlab_mon_signals', array( 'other' => 1 ) );
	$before  = array_map( 'get_option', array( 'pub' => 'blog_public', 'show' => 'show_on_front', 'front' => 'page_on_front' ) );
	update_option( 'blog_public', 1 );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page );
	delete_option( Redirects::LOG );
	verify( ! array_intersect_key( $signals(), array( 'seo_site_noindex' => 1, 'seo_home_noindex' => 1, 'seo_new_404' => 1 ) ) && 1 === $signals()['other'], 'healthy website reports nothing and keeps other signals' );

	$calls = did_action( 'mlab_mon_signals_changed' );
	update_post_meta( $page, '_mlab_seo_noindex', 1 );
	verify( 1 === $signals()['seo_home_noindex'] && did_action( 'mlab_mon_signals_changed' ) > $calls, 'hidden home page is reported soon' );
	$calls = did_action( 'mlab_mon_signals_changed' );
	update_option( 'blog_public', 0 );
	verify( 1 === $signals()['seo_site_noindex'] && ! isset( $signals()['seo_home_noindex'] ) && did_action( 'mlab_mon_signals_changed' ) === $calls + 1, 'hidden website is reported soon and only once' );

	$new = array( 'count' => 2, 'first' => time() - DAY_IN_SECONDS, 'last' => time() );
	update_option( Redirects::LOG, array( '/a' => $new, '/b' => $new, '/once' => array( 'count' => 1 ) + $new, '/old' => array( 'first' => time() - MONTH_IN_SECONDS ) + $new, '/legacy' => array( 'count' => 9, 'last' => time() ) ) );
	verify( 2 === $signals()['seo_new_404'], 'only new addresses that were visited more than once count' );
	add_filter( 'mlab_seo_is_pro', '__return_false', 99 );
	verify( ! isset( $signals()['seo_new_404'] ), 'no Pro signals without Pro' );
	remove_filter( 'mlab_seo_is_pro', '__return_false', 99 );

	delete_post_meta( $page, '_mlab_seo_noindex' );
	delete_option( Redirects::LOG );
	update_option( 'blog_public', $before['pub'] );
	update_option( 'show_on_front', $before['show'] );
	update_option( 'page_on_front', $before['front'] );
}

check_monitor_signals( $id );
check_editor_rights();
check_redirect_targets();
check_redirect_form();
check_public_output( $id );
check_ai_user_limit( $subscriber );
delete_option( Redirects::OPTION );
delete_option( Redirects::HITS );
