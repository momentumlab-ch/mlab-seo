<?php
/** Contract tests for the existing Insights functions; no Google sign-in or credentials needed. */
use MomentumLab\SEO\Admin;
use MomentumLab\SEO\Search_Console_Status as Console_Status;

$GLOBALS['seo_gsc_fixture'] = array( 'settings' => array( 'property' => '', 'email' => '' ), 'report' => array(), 'calls' => 0, 'moved' => false, 'locked' => false, 'mode' => 'ok', 'locks' => array(), 'unlocks' => array() );
function mlab_insights_settings() { return $GLOBALS['seo_gsc_fixture']['settings']; }
function mlab_insights_report() { return $GLOBALS['seo_gsc_fixture']['report']; }
function mlab_insights_refresh_capability() { return 'manage_options'; }
function mlab_insights_site_moved() { return $GLOBALS['seo_gsc_fixture']['moved']; }
function mlab_insights_lock( $name, $ttl ) { $GLOBALS['seo_gsc_fixture']['locks'][] = $name; return ! $GLOBALS['seo_gsc_fixture']['locked']; }
function mlab_insights_unlock( $name ) { $GLOBALS['seo_gsc_fixture']['unlocks'][] = $name; }
function mlab_insights_search_console() { return new SEO_Insights_Console_Fixture(); }
class SEO_Insights_Console_Fixture {
	public function sitemaps( $property ) {
		$f = &$GLOBALS['seo_gsc_fixture']; $f['calls']++; $f['requested_property'] = $property;
		if ( 'throw' === $f['mode'] ) { throw new RuntimeException( 'SECRET_PROVIDER_DETAIL' ); }
		return 'error' === $f['mode'] ? new WP_Error( 'auth', 'SECRET_PROVIDER_DETAIL' ) : $f['maps'];
	}
}
function run_console_tests() {
	$f = &$GLOBALS['seo_gsc_fixture'];
	wp_set_current_user( 1 );
	verify( 'unavailable' === Console_Status::get()['state'], 'without Insights, SEO shows an unknown status and makes no Google call' );
	define( 'MLAB_INSIGHTS_VERSION', '1.5.3-test-contract' );
	verify( 'not_connected' === Console_Status::get()['state'], 'an empty Insights connection is not shown as connected' );
	verify( Console_Status::covers( 'sc-domain:example.ch', 'https://www.example.ch/en/' ) && ! Console_Status::covers( 'sc-domain:example.ch', 'https://example.ch.evil.test/' ), 'domain matching uses host label boundaries' );
	verify( Console_Status::covers( 'https://example.ch/sub/', 'https://example.ch/sub/en/' ) && ! Console_Status::covers( 'https://example.ch/sub/', 'https://example.ch/submarine/' ), 'URL-prefix matching respects path boundaries' );
	verify( ! Console_Status::covers( 'http://example.ch/', 'https://example.ch/' ) && ! Console_Status::covers( 'https://example.ch:8443/', 'https://example.ch/' ), 'URL-prefix scheme and port must match' );
	verify( ! Console_Status::covers( 'https://user@example.ch/', 'https://example.ch/' ), 'userinfo is rejected in configured property URLs' );
	if ( function_exists( 'idn_to_ascii' ) ) {
		verify( Console_Status::covers( 'sc-domain:xn--mller-kva.ch', 'https://müller.ch/' ) && ! Console_Status::covers( 'sc-domain:fass.ch', 'https://faß.ch/' ), 'IDN comparison supports international domains without merging distinct names' );
	}
	$property = home_url( '/' );
	$f['settings'] = array( 'property' => $property, 'email' => 'service-account@example.test' );
	$map = array( 'path' => home_url( '/wp-sitemap.xml' ), 'errors' => 0, 'warnings' => 0, 'pending' => false, 'downloaded' => time() - 3600, 'submitted' => 5 );
	$f['maps'] = array( $map );
	$f['report'] = array( 'generated' => time(), 'data' => array( 'site' => $property ), 'sitemaps' => $f['maps'], 'sitemaps_error' => '', 'error' => '' );
	$base = Console_Status::get();
	verify( 'ok' === $base['state'] && 'insights' === $base['source'] && 0 === $f['calls'], 'reuse a fresh Insights report without making another Google call' );
	foreach ( array( 'pending' => array( 'pending' => true ), 'errors' => array( 'errors' => 2 ), 'warnings' => array( 'warnings' => 1 ), 'submitted' => array( 'downloaded' => 0 ) ) as $state => $changes ) {
		verify( Console_Status::assess( $base, array( array_merge( $map, $changes ) ), time(), 'test' )['state'] === $state, 'report exact sitemap state: ' . $state );
	}
	verify( 'not_submitted' === Console_Status::assess( $base, array(), time(), 'test' )['state'], 'only a successful empty list indicates no submitted sitemap' );
	verify( 'different_sitemap' === Console_Status::assess( $base, array( array_merge( $map, array( 'path' => home_url( '/sitemap_index.xml' ) ) ) ), time(), 'test' )['state'], 'another submitted address is not reported as no sitemap' );
	$f['report']['generated'] = time() - DAY_IN_SECONDS - 10;
	verify( 'stale' === Console_Status::get()['state'], 'outdated reports are not shown as a green current success' );
	$f['report']['generated'] = time(); $f['report']['sitemaps_error'] = 'SECRET_PROVIDER_DETAIL';
	verify( 'check_failed' === Console_Status::get()['state'] && ! str_contains( Console_Status::label( 'check_failed' ), 'SECRET_PROVIDER_DETAIL' ), 'API failure remains unknown and does not expose provider details' );
	$f['report']['sitemaps_error'] = ''; $f['report']['data']['site'] = 'https://another.example/';
	verify( 'not_checked' === Console_Status::get()['state'], 'ignore cached sitemap rows tied to another property' );
	$f['moved'] = true;
	verify( 'site_moved' === Console_Status::get()['state'] && is_wp_error( Console_Status::refresh() ) && 0 === $f['calls'], 'a cloned installation cannot reuse the original site connection silently' );
	$f['moved'] = false;
	$f['settings']['property'] = 'https://unrelated.example/';
	verify( 'wrong_property' === Console_Status::get()['state'] && is_wp_error( Console_Status::refresh() ) && 0 === $f['calls'], 'wrong-site connection cannot query Google through SEO' );
	$f['settings']['property'] = $property;
	$f['report'] = array(); $f['locked'] = true;
	verify( is_wp_error( Console_Status::refresh() ) && end( $f['locks'] ) === 'refresh' && 0 === $f['calls'], 'SEO respects the same refresh lock as the Insights background refresh' );
	$f['locked'] = false;
	$result = Console_Status::refresh();
	verify( ! is_wp_error( $result ) && 'ok' === $result['state'] && 1 === $f['calls'] && $f['requested_property'] === $property, 'explicit check queries only sitemaps for the configured website' );
	verify( is_wp_error( Console_Status::refresh() ) && 1 === $f['calls'], 'cooldown prevents duplicate checks' );
	verify( 'ok' === Console_Status::get()['state'] && 1 === $f['calls'], 'subsequent page reads use the saved result without more API calls' );
	verify( end( $f['unlocks'] ) === 'refresh', 'shared refresh lock is released after the check' );
	delete_transient( Console_Status::COOLDOWN . $result['key'] ); $f['mode'] = 'throw';
	$failure = Console_Status::refresh();
	verify( 'check_failed' === $failure['state'] && ! str_contains( wp_json_encode( get_transient( Console_Status::CACHE . $result['key'] ) ), 'SECRET_PROVIDER_DETAIL' ), 'exceptions store only safe status metadata' );
	verify( count( $f['unlocks'] ) === 2, 'exception releases the shared lock' );
	$f['mode'] = 'ok'; delete_transient( Console_Status::COOLDOWN . $result['key'] );
	Console_Status::refresh();
	$changed_home = static fn () => 'https://another.example/';
	add_filter( 'home_url', $changed_home );
	verify( 'wrong_property' === Console_Status::get()['state'], 'domain changes invalidate the previous site result' );
	remove_filter( 'home_url', $changed_home );
	$subscriber = get_user_by( 'login', 'aeo_subscriber' ); wp_set_current_user( $subscriber->ID );
	$before = $f['calls'];
	verify( 'restricted' === Console_Status::get()['state'] && is_wp_error( Console_Status::refresh() ) && $before === $f['calls'], 'unauthorised users cannot inspect the connection or spend Google quota' );
	wp_set_current_user( 1 );
	$_GET['segment'] = 'sitemap';
	ob_start(); Admin::part( 'page', array( 'slug' => 'mlab-seo-settings', 'admin_page' => mlab_seo_admin_pages()['mlab-seo-settings'] ) ); $html = ob_get_clean();
	unset( $_GET['segment'] );
	verify( $f['calls'] === $before && str_contains( $html, 'form="mlab-seo-console-check"' ), 'rendering the sitemap screen never triggers an API check' );
	verify( ! str_contains( $html, 'Google: no automatic ping' ) && ! str_contains( $html, 'Google Search Console is verified.' ), 'misleading static Google setup claims are gone' );
	file_put_contents( __DIR__ . '/console-ui.result.json', wp_json_encode( array( 'html' => $html ) ) );
	verify( 'neutral' === Console_Status::tone( 'unavailable' ) && 'neutral' === Console_Status::tone( 'check_failed' ) && 'neutral' === Console_Status::tone( 'stale' ), 'unknown, failed and stale statuses are neutral rather than false successes' );
}
run_console_tests();
