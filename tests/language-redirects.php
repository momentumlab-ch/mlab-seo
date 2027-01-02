<?php
/**
 * Redirects page: warning about redirects that hide the home page of a language, and the pages of the 404 list.
 * Runs last in integration.php and extends the WPML stand-in of workflows.php by French.
 */
use MomentumLab\SEO\Dashboard;
use MomentumLab\SEO\Multilingual;
use MomentumLab\SEO\Redirects;

if ( 'wpml' === Multilingual::plugin() ) {
	add_filter( 'wpml_active_languages', fn () => array( 'de' => array( 'native_name' => 'Deutsch' ), 'en' => array( 'native_name' => 'English' ), 'fr' => array( 'native_name' => 'Français' ) ), 20 );
	add_filter( 'wpml_permalink', fn ( $url, $code ) => 'de' === $code ? $url : home_url( '/' . $code . '/' ), 20, 2 );
}

/** Language named in the warning for one rule. */
function hidden_language( $from, $to = '/', $more = array() ) {
	Redirects::save( wp_slash( array( $more + array( 'from' => $from, 'to' => $to, 'code' => 301 ) ) ) );
	return array_column( Redirects::hidden_homes(), 'language' );
}

/** Output of the redirects tab. */
function redirects_tab( $pro = true ) {
	ob_start();
	require dirname( __DIR__ ) . '/parts/admin/tab-redirects.php';
	return (string) ob_get_clean();
}

verify( array( 'Français' ) === hidden_language( '/fr' ), 'redirect of a language home is found' );
verify( array( 'Français' ) === hidden_language( 'FR/' ), 'other spelling of the address is found' );
verify( array( 'Français' ) === hidden_language( '/fr', '', array( 'code' => 410 ) ), 'a deleted language home is found' );
verify( array( 'English', 'Français' ) === hidden_language( '^/(en|fr)$', '/', array( 'regex' => 1 ) ), 'a pattern is found for every language' );
verify( array() === hidden_language( '/fr/alt' ), 'a page below the language home is fine' );
verify( array() === hidden_language( '/it' ), 'a language that is not active is fine' );
verify( array() === hidden_language( '/fr', '/fr/' ), 'a redirect to itself never runs' );
verify( array() === hidden_language( '/wordpress' ), 'other redirects are fine' );

verify( ! str_contains( redirects_tab(), 'mlab-seo-hidden-home' ), 'no warning without a reason' );
hidden_language( '/fr' );
$tab = redirects_tab();
verify( str_contains( $tab, 'mlab-seo-hidden-home' ) && str_contains( $tab, 'Français' ) && str_contains( $tab, '<code>/fr</code>' ), 'the tab names the redirect and the language' );
verify( 1 === count( array_filter( Dashboard::checks(), fn ( $item ) => str_contains( $item['text'], 'Français' ) && 'bad' === $item['state'] ) ), 'the dashboard shows the problem' );
add_filter( 'mlab_seo_is_pro', '__return_false', 99 );
verify( array() === Redirects::hidden_homes(), 'without Pro no redirect runs, so there is no warning' );
remove_filter( 'mlab_seo_is_pro', '__return_false', 99 );
delete_option( Redirects::OPTION );

$entry = array( 'first' => time(), 'last' => time(), 'ref' => '' );
$paths = array();
for ( $i = 1; $i <= 45; $i++ ) { $paths[ sprintf( '/weg-%02d', $i ) ] = $entry + array( 'count' => 100 - $i ); }
update_option( Redirects::LOG, $paths );
$listed = function ( $page ) {
	$_GET['log_page'] = $page;
	preg_match_all( '#<code>(/weg-\d+)</code>#', redirects_tab(), $found );
	unset( $_GET['log_page'] );
	return $found[1];
};
verify( array_keys( $paths ) === array_merge( $listed( 1 ), $listed( 2 ), $listed( 3 ) ), 'the pages show every missing address once, most requests first' );
verify( $listed( 3 ) === $listed( 99 ) && $listed( 1 ) === $listed( 0 ), 'a page that does not exist leads to the nearest one' );
verify( 45 === count( (array) get_transient( Redirects::SUGGESTIONS ) ), 'turning a page keeps the suggestions of the other pages' );
$_POST['mlab_seo_log_page'] = '2';
verify( array( 'log_page' => 2 ) === call_private( MomentumLab\SEO\Admin_Actions::class, 'log_page' ), 'after saving, the list stays on its page' );
unset( $_POST['mlab_seo_log_page'] );
verify( array() === call_private( MomentumLab\SEO\Admin_Actions::class, 'log_page' ), 'the first page needs no argument' );
update_option( Redirects::LOG, array_slice( $paths, 0, 20 ) );
verify( ! str_contains( redirects_tab(), 'mlab-seo-pager' ), 'a short list has no pages' );
delete_option( Redirects::LOG );
Redirects::flush_suggestions();
