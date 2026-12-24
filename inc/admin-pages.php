<?php
/**
 * Structure of the SEO screens: pages in the admin menu, their segments and the settings each segment saves.
 *
 * A segment with keys renders its part inside a settings form that saves exactly these keys.
 * A segment without keys renders its part as is (own forms, lists).
 * A segment with 'admin' is only shown to administrators, even when editors may use the SEO screens.
 *
 * @package MomentumLab\SEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages of the SEO menu, keyed by menu slug, in menu order.
 *
 * @return array<string,array{title:string,menu:string,intro:string,segments:array<string,array{label:string,part:string,keys?:string[],after?:string,admin?:bool}>}>
 */
function mlab_seo_admin_legacy_pages(): array {
	return array(
		'mlab-seo'           => array(
			'title'    => __( 'Overview', 'mlab-seo' ),
			'menu'     => __( 'Overview', 'mlab-seo' ),
			'intro'    => '',
			'segments' => array(
				'overview' => array(
					'label' => __( 'Overview', 'mlab-seo' ),
					'part'  => 'overview',
				),
			),
		),
		'mlab-seo-pages'     => array(
			'title'    => __( 'Pages', 'mlab-seo' ),
			'menu'     => __( 'Pages', 'mlab-seo' ),
			'intro'    => __( 'Title, description and previews of all pages in one place. Click a row to edit it.', 'mlab-seo' ),
			'segments' => array(
				'list'    => array(
					'label' => __( 'All pages', 'mlab-seo' ),
					'part'  => 'pages-list',
				),
				'content' => array(
					'label' => __( 'Content check', 'mlab-seo' ),
					'part'  => 'tab-content',
				),
				'ai'      => array(
					'label' => __( 'AI suggestions', 'mlab-seo' ),
					'part'  => 'pages-ai',
				),
			),
		),
		'mlab-seo-search'    => mlab_seo_admin_page_search(),
		'mlab-seo-ai'        => mlab_seo_admin_page_ai(),
		'mlab-seo-sitemap'   => array(
			'title'    => __( 'Sitemap', 'mlab-seo' ),
			'menu'     => __( 'Sitemap', 'mlab-seo' ),
			'intro'    => __( 'The list of all pages for Google and Bing. Hidden pages are left out automatically.', 'mlab-seo' ),
			'segments' => array(
				'sitemap' => array(
					'label' => __( 'Sitemap', 'mlab-seo' ),
					'part'  => 'tab-sitemap',
					'keys'  => array( 'sitemap_types', 'sitemap_taxonomy', 'sitemap_users', 'sitemap_images', 'sitemap_videos' ),
				),
			),
		),
		'mlab-seo-redirects' => array(
			'title'    => __( 'Redirects', 'mlab-seo' ),
			'menu'     => __( 'Redirects', 'mlab-seo' ),
			'intro'    => __( 'Old addresses lead to the new page, so links and rankings are kept.', 'mlab-seo' ),
			'segments' => array(
				'redirects' => array(
					'label' => __( 'Redirects', 'mlab-seo' ),
					'part'  => 'tab-redirects',
				),
			),
		),
		'mlab-seo-settings'  => mlab_seo_admin_page_settings(),
		'mlab-seo-setup'     => mlab_seo_admin_page_setup(),
	);
}

/**
 * Search appearance: home page, templates, publisher.
 *
 * @return array
 */
function mlab_seo_admin_page_search(): array {
	return array(
		'title'    => __( 'Search appearance', 'mlab-seo' ),
		'menu'     => __( 'Search appearance', 'mlab-seo' ),
		'intro'    => __( 'How Google, social media and AI assistants show the website.', 'mlab-seo' ),
		'segments' => array(
			'home'      => array(
				'label' => __( 'Home page', 'mlab-seo' ),
				'part'  => 'search-home',
				'keys'  => array( 'site_name', 'separator', 'home_title', 'home_description', 'default_image', 'og_locale', 'twitter_site' ),
			),
			'templates' => array(
				'label' => __( 'Templates', 'mlab-seo' ),
				'part'  => 'tab-titles',
				'keys'  => array( 'titles', 'author_archive', 'date_archive', 'noindex_empty' ),
			),
			'schema'    => array(
				'label' => __( 'Structured data', 'mlab-seo' ),
				'part'  => 'search-schema',
			),
			'publisher' => array(
				'label' => __( 'Organisation', 'mlab-seo' ),
				'part'  => 'tab-publisher',
				'keys'  => array( 'org_type', 'org_name', 'org_alt_name', 'org_logo', 'org_email', 'org_phone', 'org_street', 'org_zip', 'org_city', 'org_region', 'org_country', 'org_hours', 'org_lat', 'org_lng', 'org_price_range', 'org_same_as', 'org_extra' ),
			),
		),
	);
}

/**
 * AI and crawlers: crawler rules with access check, robots.txt, llms.txt, IndexNow.
 *
 * @return array
 */
function mlab_seo_admin_page_ai(): array {
	return array(
		'title'    => __( 'AI & crawlers', 'mlab-seo' ),
		'menu'     => __( 'AI & crawlers', 'mlab-seo' ),
		'intro'    => __( 'Who may read the website, and what AI assistants learn about it.', 'mlab-seo' ),
		'segments' => array(
			'visibility' => array(
				'label' => __( 'AEO & GEO', 'mlab-seo' ),
				'part'  => 'ai-visibility',
			),
			'crawlers' => array(
				'label' => __( 'Crawlers', 'mlab-seo' ),
				'part'  => 'ai-crawlers',
				'keys'  => array( 'ai_bots' ),
				'after' => 'access-check',
			),
			'robots'   => array(
				'label' => 'robots.txt',
				'part'  => 'ai-robots',
				'keys'  => array( 'robots_extra' ),
			),
			'llms'     => array(
				'label' => 'llms.txt',
				'part'  => 'ai-llms',
				'keys'  => array( 'llms_enabled', 'llms_summary', 'llms_facts', 'llms_full' ),
			),
			'indexnow' => array(
				'label' => 'IndexNow',
				'part'  => 'ai-indexnow',
				'keys'  => array( 'indexnow', 'indexnow_key' ),
			),
		),
	);
}

/**
 * Rarely needed settings: links and images, verification, languages, import, licence.
 *
 * @return array
 */
function mlab_seo_admin_page_settings(): array {
	return array(
		'title'    => __( 'Settings', 'mlab-seo' ),
		'menu'     => __( 'Settings', 'mlab-seo' ),
		'intro'    => __( 'Rarely needed. Everything has a sensible default.', 'mlab-seo' ),
		'segments' => array(
			'general'   => array(
				'label' => __( 'General', 'mlab-seo' ),
				'part'  => 'settings-general',
				'keys'  => array( 'external_nofollow', 'external_blank', 'image_alt', 'rss_source', 'breadcrumb_home', 'breadcrumb_sep', 'remove_generator', 'settings_role', 'admin_bar', 'attachment_pages', 'woo_schema' ),
			),
			'verify'    => array(
				'label' => __( 'Verification', 'mlab-seo' ),
				'part'  => 'settings-verify',
				'keys'  => array( 'verify_google', 'verify_bing', 'verify_yandex', 'verify_pinterest' ),
				'admin' => true, // A foreign code would hand the website over in Search Console.
			),
			'languages' => array(
				'label' => __( 'Languages', 'mlab-seo' ),
				'part'  => 'settings-languages',
				'keys'  => array( 'hreflang_langs', 'hreflang_default' ),
			),
			'ai'        => array(
				'label' => __( 'AI writing', 'mlab-seo' ),
				'part'  => 'settings-ai',
				'keys'  => array( 'ai_provider', 'ai_model', 'ai_limit', 'ai_consent' ),
				'admin' => true,
			),
			'import'    => array(
				'label' => __( 'Import', 'mlab-seo' ),
				'part'  => 'tab-import',
				'admin' => true,
			),
			'license'   => array(
				'label' => __( 'Licence', 'mlab-seo' ),
				'part'  => 'tab-license',
				'admin' => true,
			),
		),
	);
}

/**
 * Quick setup in four steps. Each step reuses the settings of another page and saves automatically.
 *
 * @return array
 */
function mlab_seo_admin_page_setup(): array {
	$search = mlab_seo_admin_page_search()['segments'];
	$ai     = mlab_seo_admin_page_ai()['segments'];
	return array(
		'title'    => __( 'Quick setup', 'mlab-seo' ),
		'menu'     => __( 'Setup', 'mlab-seo' ),
		'intro'    => __( 'Four short steps. Everything saves by itself, and you can skip any step.', 'mlab-seo' ),
		'wizard'   => true,
		'segments' => array(
			'organisation' => array(
				'label' => __( '1. Organisation', 'mlab-seo' ),
				'part'  => $search['publisher']['part'],
				'keys'  => $search['publisher']['keys'],
			),
			'home'         => array(
				'label' => __( '2. Home page', 'mlab-seo' ),
				'part'  => $search['home']['part'],
				'keys'  => $search['home']['keys'],
			),
			'visibility'   => array(
				'label' => __( '3. AI and Bing', 'mlab-seo' ),
				'part'  => 'setup-visibility',
				'keys'  => array_merge( $ai['crawlers']['keys'], $ai['indexnow']['keys'] ),
			),
			'finish'       => array(
				'label' => __( '4. Check', 'mlab-seo' ),
				'part'  => 'setup-finish',
			),
		),
	);
}

/**
 * Three primary workspaces. Legacy definitions remain available to existing form/API clients.
 * Setting keys and storage are unchanged; only navigation and wording change.
 *
 * @return array
 */
function mlab_seo_admin_pages(): array {
	$pages = mlab_seo_admin_legacy_pages();
	$search = $pages['mlab-seo-search']['segments'];
	$crawlers = $pages['mlab-seo-ai']['segments'];
	$settings = $pages['mlab-seo-settings']['segments'];
	$pages['mlab-seo']['title'] = __( 'Everything important at a glance', 'mlab-seo' );
	$pages['mlab-seo']['intro'] = __( 'See what needs attention, understand why, and improve one page at a time.', 'mlab-seo' );
	$pages['mlab-seo-pages']['title'] = __( 'Content', 'mlab-seo' );
	$pages['mlab-seo-pages']['menu'] = __( 'Content', 'mlab-seo' );
	$pages['mlab-seo-pages']['segments']['content']['label'] = __( 'Checks', 'mlab-seo' );
	$pages['mlab-seo-pages']['segments']['ai']['label'] = __( 'AI drafts', 'mlab-seo' );
	$pages['mlab-seo-pages']['segments']['visibility'] = $crawlers['visibility'];
	$pages['mlab-seo-pages']['segments']['visibility']['label'] = __( 'Answers for AI search', 'mlab-seo' );
	$groups = array(
		'website' => __( 'Website', 'mlab-seo' ),
		'search' => __( 'Search engines', 'mlab-seo' ),
		'ai' => __( 'AI assistance', 'mlab-seo' ),
		'advanced' => __( 'Advanced', 'mlab-seo' ),
	);
	$sections = array(
		'website' => array( 'home' => $search['home'], 'publisher' => $search['publisher'], 'languages' => $settings['languages'] ),
		'search' => array( 'templates' => $search['templates'], 'sitemap' => $pages['mlab-seo-sitemap']['segments']['sitemap'], 'crawlers' => $crawlers['crawlers'], 'robots' => $crawlers['robots'], 'llms' => $crawlers['llms'], 'indexnow' => $crawlers['indexnow'], 'verify' => $settings['verify'] ),
		'ai' => array( 'ai' => $settings['ai'] ),
		'advanced' => array( 'general' => $settings['general'], 'schema' => $search['schema'], 'redirects' => $pages['mlab-seo-redirects']['segments']['redirects'], 'import' => $settings['import'], 'license' => $settings['license'] ),
	);
	$pages['mlab-seo-settings']['intro'] = __( 'Start with your website details. Technical options are available when you need them.', 'mlab-seo' );
	$pages['mlab-seo-settings']['groups'] = $groups;
	$pages['mlab-seo-settings']['segments'] = array();
	foreach ( $sections as $group => $segments ) {
		foreach ( $segments as $key => $segment ) {
			$segment['group'] = $group;
			$pages['mlab-seo-settings']['segments'][ $key ] = $segment;
		}
	}
	$pages['mlab-seo-settings']['segments']['home']['label'] = __( 'Name and search preview', 'mlab-seo' );
	$pages['mlab-seo-settings']['segments']['templates']['label'] = __( 'Defaults for pages', 'mlab-seo' );
	$pages['mlab-seo-settings']['segments']['crawlers']['label'] = __( 'Access for AI services', 'mlab-seo' );
	$pages['mlab-seo-settings']['segments']['llms']['label'] = __( 'Website summary for AI', 'mlab-seo' );
	foreach ( $pages as $slug => &$page ) {
		$page['hidden'] = ! in_array( $slug, array( 'mlab-seo', 'mlab-seo-pages', 'mlab-seo-settings' ), true );
	}
	unset( $page );
	return $pages;
}
