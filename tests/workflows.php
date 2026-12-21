<?php
/** Regression checks run inside integration.php's disposable WordPress installation. */
use MomentumLab\SEO\Admin;
use MomentumLab\SEO\Admin_Actions;
use MomentumLab\SEO\AI_Suggestions;
use MomentumLab\SEO\Crawlers;
use MomentumLab\SEO\Meta_Box;
use MomentumLab\SEO\Multilingual;
use MomentumLab\SEO\Rest;
use MomentumLab\SEO\Sitemap;
use MomentumLab\SEO\Settings;
use MomentumLab\SEO\Post_Meta;

function run_workflow_regressions( $id ) {
	global $calls;
require_once ABSPATH . 'wp-admin/includes/template.php';
$pages = mlab_seo_admin_pages();
$visible = array_keys( array_filter( $pages, fn ( $page ) => empty( $page['hidden'] ) ) );
verify( $visible === array( 'mlab-seo', 'mlab-seo-pages', 'mlab-seo-settings' ), 'exactly three primary workspaces' );
foreach ( mlab_seo_admin_legacy_pages() as $old_slug => $old_page ) {
	foreach ( $old_page['segments'] as $key => $segment ) {
		if ( ! isset( $segment['keys'] ) ) { continue; }
		$new = $pages['mlab-seo-settings']['segments'][ $key ] ?? $pages[ $old_slug ]['segments'][ $key ] ?? array();
		verify( ( $new['keys'] ?? null ) === $segment['keys'], 'preserved setting keys: ' . $old_slug . '/' . $key );
	}
}
verify( Admin_Actions::segment_admin_only( 'mlab-seo-settings', 'ai' ) && Admin_Actions::segment_admin_only( 'mlab-seo-settings', 'import' ), 'restricted settings retain administrator requirement' );
verify( str_contains( Admin::url( 'mlab-seo-ai', 'crawlers' ), 'page=mlab-seo-settings' ) && str_contains( Admin::url( 'mlab-seo-ai', 'visibility' ), 'page=mlab-seo-pages' ), 'legacy links route to new workspaces' );
$_GET['segment'] = 'home';
ob_start(); Admin::part( 'page', array( 'slug' => 'mlab-seo-settings', 'admin_page' => $pages['mlab-seo-settings'] ) ); $screen = ob_get_clean();
verify( substr_count( $screen, '<section class="mlab-seo-segment"' ) === 1 && ! str_contains( $screen, 'data-segment="import"' ), 'only the selected settings part renders, including without JavaScript' );
unset( $_GET['segment'] );

$test_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Regression page', 'post_content' => 'WORKFLOW_PUBLIC_TEXT' ) );
$schema = wp_json_encode( array( '@type' => 'Thing', 'name' => 'A "quoted" name with a \\ slash' ) );
Meta_Box::store( $test_id, 'schema', $schema );
verify( json_decode( Post_Meta::get( $test_id, 'schema' ), true )['name'] === 'A "quoted" name with a \\ slash', 'JSON survives metadata slashing and sanitisation' );
( new Post_Meta() )->register();
wp_set_current_user( 0 );
$response = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/pages/' . $test_id ) );
verify( ! array_key_exists( Post_Meta::PREFIX . 'focus', $response->get_data()['meta'] ?? array() ), 'anonymous REST reads cannot expose internal SEO metadata' );
$denied = new WP_REST_Request( 'POST', '/mlab-seo/v1/posts/' . $test_id ); $denied->set_param( 'fields', array( 'title' => 'Unauthorised' ) );
verify( rest_do_request( $denied )->get_status() >= 400, 'anonymous writes are denied' );
wp_set_current_user( 1 );
$editable = new WP_REST_Request( 'GET', '/wp/v2/pages/' . $test_id ); $editable->set_param( 'context', 'edit' );
verify( array_key_exists( Post_Meta::PREFIX . 'focus', rest_do_request( $editable )->get_data()['meta'] ?? array() ), 'editor REST context retains SEO fields for Gutenberg' );

$robots = ( new Crawlers() )->robots_txt( "User-agent: *\nDisallow: /protected-by-another-plugin/\n", true );
verify( str_contains( $robots, 'Disallow: /protected-by-another-plugin/' ), 'robots preserves upstream directives' );
verify( ! str_contains( $robots, "Allow: /\n" ), 'allowed AI bots inherit restrictions instead of receiving a site-wide override' );
verify( ( new Crawlers() )->robots_txt( "User-agent: *\nDisallow: /\n", false ) === "User-agent: *\nDisallow: /\n", 'private site robots stays blocked' );
$protected_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_password' => 'password', 'post_title' => 'Protected', 'post_content' => 'SECRET_PROTECTED_TEXT' ) );
$args = ( new Sitemap() )->exclude_protected( array( 'post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 50 ) );
verify( ! in_array( $protected_id, get_posts( $args ), true ), 'password-protected pages stay out of sitemap queries' );
Settings::save_keys( wp_slash( array( 'sitemap_types' => array( 'page' ), 'titles' => array() ) ), array( 'sitemap_types', 'titles' ) );
Crawlers::flush_cache();
verify( str_contains( Crawlers::llms_full(), 'WORKFLOW_PUBLIC_TEXT' ), 'public content appears in full export' );
Meta_Box::store( $test_id, 'llms', 'hide' );
verify( ! str_contains( Crawlers::llms_full(), 'WORKFLOW_PUBLIC_TEXT' ), 'metadata visibility changes invalidate full export immediately' );
Meta_Box::store( $test_id, 'llms', '' );
verify( str_contains( Crawlers::llms_full(), 'WORKFLOW_PUBLIC_TEXT' ), 'unhidden public content is exported again' );
wp_delete_post( $test_id, true );
verify( ! str_contains( Crawlers::llms_full(), 'WORKFLOW_PUBLIC_TEXT' ), 'deleted content invalidates full export' );
Settings::save_keys( wp_slash( array( 'titles' => array( 'types' => array( 'page' => array( 'noindex' => '1' ) ) ) ) ), array( 'titles' ) );
verify( ! Crawlers::listed_posts()['main'] && ! Crawlers::listed_posts()['optional'], 'globally excluded post types cannot fall back to pages' );
Settings::save_keys( array( 'titles' => array() ), array( 'titles' ) );
update_option( 'blog_public', 0 );
verify( Crawlers::llms_full() === '' && ! Crawlers::listed_posts()['main'], 'private site exports no page content even from a previous cache' );
update_option( 'blog_public', 1 );
$private_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_content' => 'SECRET_PRIVATE_TEXT', 'post_title' => 'Private' ) );
$before = count( $calls );
verify( is_wp_error( AI_Suggestions::write( $private_id ) ) && is_wp_error( AI_Suggestions::write( $protected_id ) ) && count( $calls ) === $before, 'legacy AI drafts also block private and protected content before contacting a provider' );

// Treat SQL-looking input as data, preserve unrelated fields, and support a guarded undo.
$edit = new WP_REST_Request( 'POST', '/mlab-seo/v1/posts/' . $id );
$edit->set_param( 'fields', array( 'title' => "A ' OR 1=1 -- title", 'description' => 'A "quoted" description', 'not_allowed' => 'ignore' ) );
$old_title = Post_Meta::get( $id, 'title' );
$edit_response = rest_do_request( $edit );
verify( $edit_response->get_status() === 200 && Post_Meta::get( $id, 'title' ) === "A ' OR 1=1 -- title" && get_post( $protected_id ), 'SQL-looking text is stored as data through WordPress APIs: ' . wp_json_encode( array( $edit_response->get_status(), $edit_response->get_data(), Post_Meta::get( $id, 'title' ) ) ) );
verify( count( Rest::history( $id ) ) === 1 && ! metadata_exists( 'post', $id, Post_Meta::PREFIX . 'not_allowed' ), 'only allowed fields are stored and one undo snapshot is kept' );
wp_set_current_user( 0 );
verify( is_wp_error( Rest::undo( $id ) ), 'anonymous undo denied' );
wp_set_current_user( 1 );
verify( ! is_wp_error( Rest::undo( $id ) ) && Post_Meta::get( $id, 'title' ) === $old_title, 'undo restores previous SEO values' );
rest_do_request( $edit ); Meta_Box::store( $id, 'title', 'Changed by a different edit' );
verify( is_wp_error( Rest::undo( $id ) ) && Post_Meta::get( $id, 'title' ) === 'Changed by a different edit', 'undo does not overwrite subsequent edits' );
$invalid = new WP_REST_Request( 'POST', '/mlab-seo/v1/posts/' . $id );
$invalid->set_param( 'fields', array( 'title' => 'Must not partially save', 'description' => str_repeat( 'x', 10001 ) ) );
verify( rest_do_request( $invalid )->get_status() === 400 && Post_Meta::get( $id, 'title' ) === 'Changed by a different edit', 'oversized requests are rejected before any field changes' );
$backup = Settings::export();
verify( ! isset( $backup['settings']['indexnow_key'] ) && ! isset( $backup['settings']['ai_key'] ) && $backup['plugin'] === 'mlab-seo', 'settings export excludes secrets and identifies format' );

// Exercise the WPML adapter contract without requiring a licensed third-party plugin.
if ( ! defined( 'ICL_SITEPRESS_VERSION' ) ) { define( 'ICL_SITEPRESS_VERSION', 'test-adapter' ); }
add_filter( 'wpml_active_languages', fn () => array( 'de' => array( 'native_name' => 'Deutsch' ), 'en' => array( 'native_name' => 'English' ) ) );
add_filter( 'wpml_default_language', fn () => 'de' );
add_filter( 'wpml_current_language', fn () => 'en' );
add_filter( 'wpml_post_language_details', fn ( $details, $post_id ) => array( 'language_code' => $post_id === $id ? 'en' : 'de' ), 10, 2 );
verify( Multilingual::languages() === array( 'de' => 'Deutsch', 'en' => 'English' ) && Multilingual::current() === 'en', 'language adapter keeps default order and current language' );
verify( Multilingual::post_language( $id ) === 'en', 'SEO drafts retain the post language' );

require_once ABSPATH . 'wp-admin/includes/admin.php';
set_current_screen( 'toplevel_page_mlab-seo' );
// Core dispatch must find hidden pages, not merely render their template directly.
global $pagenow, $plugin_page, $parent_file, $menu, $submenu, $_wp_menu_nopriv, $_wp_submenu_nopriv;
$_wp_menu_nopriv = $_wp_menu_nopriv ?? array();
$_wp_submenu_nopriv = $_wp_submenu_nopriv ?? array();
$old_route = array( $pagenow ?? null, $plugin_page ?? null, $parent_file ?? null );
( new Admin() )->menu();
$seo_menu = array_column( $submenu[ Admin::PAGE ], 2 );
verify( $seo_menu === array( 'mlab-seo', 'mlab-seo-pages', 'mlab-seo-settings' ), 'only three SEO submenu entries are visible' );
$pagenow = 'admin.php';
foreach ( array_keys( $pages ) as $route ) {
	$plugin_page = $route;
	$parent_file = '';
	verify( null !== get_plugin_page_hook( $route, 'admin.php' ), 'WordPress dispatch resolves screen: ' . $route );
	verify( user_can_access_admin_page(), 'administrator can access registered screen: ' . $route );
	if ( function_exists( 'wp_admin_page_exists' ) ) {
		verify( wp_admin_page_exists(), 'WordPress recognises registered screen: ' . $route );
	}
}
foreach ( array_keys( $pages['mlab-seo-setup']['segments'] ) as $step ) {
	$_GET['page'] = 'mlab-seo-setup';
	$_GET['segment'] = $step;
	ob_start(); ( new Admin() )->render(); $setup_html = ob_get_clean();
	verify( str_contains( $setup_html, 'id="mlab-seo-' . $step . '"' ), 'setup step renders through public callback: ' . $step );
}
$old_nopriv = array( $_wp_menu_nopriv, $_wp_submenu_nopriv );
wp_set_current_user( get_user_by( 'login', 'aeo_subscriber' )->ID );
( new Admin() )->menu();
$plugin_page = 'mlab-seo-setup';
$parent_file = '';
verify( ! user_can_access_admin_page(), 'hidden setup route still denies a subscriber' );
ob_start(); ( new Admin() )->render(); $denied_setup = ob_get_clean();
verify( '' === $denied_setup, 'setup callback retains capability check' );
wp_set_current_user( 1 );
list( $_wp_menu_nopriv, $_wp_submenu_nopriv ) = $old_nopriv;
unset( $_GET['page'], $_GET['segment'] );
list( $pagenow, $plugin_page, $parent_file ) = $old_route;

foreach ( $visible as $workspace ) {
	foreach ( array_keys( $pages[ $workspace ]['segments'] ) as $part_key ) {
		$_GET['segment'] = $part_key;
		ob_start(); Admin::part( 'page', array( 'slug' => $workspace, 'admin_page' => $pages[ $workspace ] ) ); $rendered = ob_get_clean();
		verify( str_contains( $rendered, 'id="mlab-seo-' . $part_key . '"' ), 'workspace segment renders: ' . $workspace . '/' . $part_key );
	}
}
unset( $_GET['segment'] );
foreach ( array( 'de_CH' => 'Inhalte', 'de_DE' => 'Inhalte', 'fr_FR' => 'Contenus', 'it_IT' => 'Contenuti' ) as $locale => $expected ) {
	$catalog = new MO();
	$loaded_catalog = $catalog->import_from_file( MLAB_SEO_DIR . 'languages/mlab-seo-' . $locale . '.mo' );
	verify( $loaded_catalog && $catalog->translate( 'Content' ) === $expected, 'workflow catalogue loads: ' . $locale . ' ' . var_export( array( $loaded_catalog, $catalog->translate( 'Content' ), count( $catalog->entries ) ), true ) );
}

ob_start(); Admin::part( 'pages-sheet' ); $sheet_html = ob_get_clean();
file_put_contents( __DIR__ . '/workflows-ui.result.json', wp_json_encode( array( 'html' => $sheet_html, 'page' => Rest::post_data( get_post( $id ) ) ) ) );
wp_delete_post( $protected_id, true ); wp_delete_post( $private_id, true );

}
run_workflow_regressions( $id );
