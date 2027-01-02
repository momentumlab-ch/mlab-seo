<?php
/**
 * 404 list: technical requests are kept apart from missing pages. Runs after language-redirects.php.
 */
use MomentumLab\SEO\Admin_Actions;
use MomentumLab\SEO\Dashboard;
use MomentumLab\SEO\Missing_Pages;
use MomentumLab\SEO\Redirects;

foreach ( array( '/ads.txt', '/ai.txt', '/apple-touch-icon.png', '/apple-touch-icon-precomposed.png', '/fr/apple-touch-icon-120x120.png', '/favicon.ico', '/_profiler/open', '/_ignition/health-check', '/.vite/manifest.json', '/.aws/credentials', '/config.json', '/assets/jq.js', '/assets/jq.js.map', '/gtm.js', '/ru/sitemap.xml', '/es/sitemap_index.xml', '/*', '/fr/quality_auto/4313b0_0fad2782fa074cc9899ee50bb1a2d887~mv2.jpg', '/h_56', '/fr/h_132', '/w_1190', '/usm_0.66_1.00_0.01', '/fr/challenge-page/al_c', '/challenge-page/h_30', '/bak', '/bk', '/bac', '/bc', '/old-site', '/main', '/test', '/sito', '/sitio', '/apple-app-site-association', '/tel:+41330000000' ) as $path ) {
	verify( Missing_Pages::is_technical( $path ), $path . ' is a technical request' );
}
foreach ( array( '/files/team_2013.pdf', '/privates-training', '/kopie-von-bilder-1', '/index.html', '/strecke__parcours.html', '/cookies', '/fr/21', '/challenge-page/2d941d46-d110-3857-acf6-f03cb5d4335c', '/bilder/sieger.jpg', '/h_marti', '/w', '/al_capone', '/vendor', '/config', '/sitemap', '/team.aspx', '/küche', '/careers', '/2021', '/news/test', '/testbericht', '/hotel', '/altes-main' ) as $path ) {
	verify( ! Missing_Pages::is_technical( $path ), $path . ' may have been a real page or file' );
}

verify( '' === Missing_Pages::origin( '/files/a.pdf', '/files/a.pdf' ), 'an address that names itself as origin is no broken link' );
verify( '' === Missing_Pages::origin( '/files/a.pdf', '/files/a.pdf, https://example.org/files/a.pdf' ), 'a doubled origin is read correctly' );
verify( '/news' === Missing_Pages::origin( '/files/a.pdf', '/news' ), 'a real broken link stays' );
verify( 'example.com' === Missing_Pages::origin( '/files/a.pdf', 'example.com' ), 'another website stays' );
$own = (string) wp_parse_url( home_url(), PHP_URL_HOST );
verify( '' === Missing_Pages::origin( '/a', 'www.' . $own ), 'the own website with www is no other website' );
$referrer = $_SERVER['HTTP_REFERER'] ?? null;
$_SERVER['HTTP_REFERER'] = 'https://www.' . $own . rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' ) . '/News/';
verify( '/news' === Redirects::referrer(), 'a link on the own website with www is recorded with its page' );
if ( null === $referrer ) { unset( $_SERVER['HTTP_REFERER'] ); } else { $_SERVER['HTTP_REFERER'] = $referrer; }

$hit = fn ( $count, $last, $ref = '' ) => array( 'count' => $count, 'first' => time(), 'last' => $last, 'ref' => $ref );
$log = array( '/alte-seite' => $hit( 2, 1 ) );
for ( $i = 1; $i <= 150; $i++ ) { $log[ "/h_$i" ] = $hit( 1, 1000 + $i ); }
$log = Missing_Pages::trim( $log );
verify( isset( $log['/alte-seite'] ) && Redirects::LOG_SIZE + 1 === count( $log ) && isset( $log['/h_150'] ) && ! isset( $log['/h_50'] ), 'technical requests do not push missing pages out of the log' );

update_option( Redirects::LOG, array( '/alte-seite' => $hit( 2, time(), '/alte-seite' ), '/zweite' => $hit( 1, time(), '/news' ), '/ads.txt' => $hit( 37, time(), '/ads.txt' ), '/h_56' => $hit( 1, time() ) ) );
verify( array( '/alte-seite', '/zweite' ) === array_keys( Missing_Pages::pages() ) && array( '/ads.txt', '/h_56' ) === array_keys( Missing_Pages::technical() ), 'both lists are separate' );
verify( 1 === Redirects::count_new( WEEK_IN_SECONDS ), 'the monitor only hears about missing pages' );
verify( 1 === count( array_filter( Dashboard::checks(), fn ( $item ) => str_starts_with( $item['text'], '2 ' ) && str_contains( $item['text'], '404' ) ) ), 'the dashboard counts only missing pages' );
list( $main, $technical ) = explode( '<details', redirects_tab() . '<details' );
verify( str_contains( $main, '<code>/alte-seite</code>' ) && ! str_contains( $main, '/ads.txt' ), 'the list shows only missing pages' );
verify( str_contains( $technical, '/ads.txt' ) && str_contains( $technical, '/h_56' ) && ! str_contains( $technical, '/zweite' ), 'technical requests are in the closed part' );
verify( 1 === substr_count( $main, 'Broken link on' ) && str_contains( $main, 'Broken link on /news' ), 'only the real broken link is named' );

Missing_Pages::keep( '/ads.txt' );
verify( isset( Missing_Pages::pages()['/ads.txt'] ) && ! isset( Missing_Pages::technical()['/ads.txt'] ), 'one click moves an address to the list' );
Redirects::ignore( '/ads.txt' );
verify( ! isset( Redirects::log()['/ads.txt'] ) && in_array( '/ads.txt', Redirects::ignored(), true ), 'a moved address can be ignored' );

$_POST['mlab_seo_404_pick'] = array( '/alte-seite', '/zweite', '', array( 'x' ) );
verify( array( '/alte-seite', '/zweite' ) === call_private( Admin_Actions::class, 'picked_404' ), 'the selected addresses arrive' );
unset( $_POST['mlab_seo_404_pick'] );
verify( array() === call_private( Admin_Actions::class, 'picked_404' ), 'nothing selected is an empty list' );

update_option( Redirects::LOG, array( '/h_56' => $hit( 1, time() ) ) );
$tab = redirects_tab();
verify( str_contains( $tab, 'No missing pages recorded yet.' ) && str_contains( $tab, '<details' ), 'only technical requests: nothing to do' );
verify( ! array_filter( Dashboard::checks(), fn ( $item ) => str_contains( $item['text'], '(404)' ) ), 'technical requests alone are no task in the dashboard' );

delete_option( Missing_Pages::REAL );
$page = wp_insert_post( array( 'post_title' => 'Anreise', 'post_name' => 'anreise-plan', 'post_type' => 'page', 'post_status' => 'publish' ) );
$log  = array( '/careers' => $hit( 2, time() ), '/pricing' => $hit( 1, time() ), '/self' => $hit( 1, time(), '/self' ), '/linked' => $hit( 1, time(), 'example.com' ), '/fr/anreise-plan' => $hit( 1, time() ), '/2021' => $hit( 1, time() ), '/ai.txt' => $hit( 9, time() ) );
update_option( Redirects::LOG, $log );
verify( array( '/careers', '/linked', '/fr/anreise-plan' ) === array_keys( Missing_Pages::pages() ), 'asked for again, linked or a page of the same name: worth a look' );
verify( array( '/pricing', '/self', '/2021' ) === array_keys( Missing_Pages::single() ), 'single requests without a trace are apart' );
list( $main, $single, $technical ) = explode( '<details', redirects_tab() );
verify( ! str_contains( $main, '/pricing' ) && str_contains( $single, '/pricing' ) && ! str_contains( $single, '/ai.txt' ) && str_contains( $technical, '/ai.txt' ), 'the tab shows three parts' );
$queries = get_num_queries();
Missing_Pages::pages();
verify( get_num_queries() - $queries <= 3, 'one query for all single requests, not one each' );
Missing_Pages::keep( '/2021' );
Missing_Pages::keep( '/unknown' );
verify( isset( Missing_Pages::pages()['/2021'] ) && array( '/2021' ) === get_option( Missing_Pages::REAL ), 'a single request can be moved, only recorded addresses are stored' );
$log['/pricing']['count'] = 2;
update_option( Redirects::LOG, $log );
verify( isset( Missing_Pages::pages()['/pricing'] ), 'the second request moves an address up' );
$flood = array( '/alte-seite' => $hit( 2, 1 ) );
for ( $i = 1; $i <= 150; $i++ ) { $flood[ "/geraten-$i" ] = $hit( 1, 1000 + $i ); }
$flood = Missing_Pages::trim( $flood );
verify( isset( $flood['/alte-seite'] ) && Redirects::LOG_SIZE + 1 === count( $flood ), 'guessed addresses do not push missing pages out of the log' );
wp_delete_post( $page, true );

// robots.txt is public: bots read the blocked paths there and ask for them.
$reads = 0;
$rules = function () use ( &$reads ) { ++$reads; return "User-agent: *\nDisallow: /\nDisallow: /*?s=\n\nUser-agent: GPTBot\nDisallow: /nur-ki/\n\nUser-agent: Bingbot\nUser-agent: *\ndisallow: " . rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' ) . "/geheim/ # Kunden\n"; };
remove_all_filters( 'robots_txt' );
add_filter( 'robots_txt', $rules, 99 );
update_option( Redirects::LOG, array( '/showcase' => $hit( 3, time(), '/robots.txt' ), '/geheim' => $hit( 4, time() ), '/geheim/a' => $hit( 2, time() ), '/geheim/b' => $hit( 1, time(), '/news' ), '/geheimnis' => $hit( 2, time() ), '/nur-ki' => $hit( 2, time() ) ) );
verify( '' === Missing_Pages::origin( '/showcase', '/robots.txt' ), 'robots.txt holds no links, so it is no broken link' );
verify( array( '/geheim', '/showcase', '/geheim/a' ) === array_keys( Missing_Pages::technical() ), 'paths from robots.txt are technical' );
verify( array( '/geheimnis', '/nur-ki', '/geheim/b' ) === array_keys( Missing_Pages::pages() ), 'a linked address, a similar name and rules for one bot stay in the list' );
$reads = 0;
Missing_Pages::pages();
verify( 1 === $reads, 'robots.txt is read once for the whole list' );
Missing_Pages::keep( '/showcase' );
verify( isset( Missing_Pages::pages()['/showcase'] ), 'an address from robots.txt can be moved to the list' );
remove_filter( 'robots_txt', $rules, 99 );
foreach ( array( Redirects::LOG, Redirects::IGNORE, Missing_Pages::REAL ) as $option ) { delete_option( $option ); }
Redirects::flush_suggestions();
