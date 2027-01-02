<?php
/**
 * Run against a disposable installed WordPress: php tests/integration.php.
 * Set MLAB_SEO_TEST_WP_ROOT if WordPress is not at /wordpress.
 * Provider requests are intercepted; no credentials or paid calls are needed.
 */
define( 'MLAB_SEO_ANTHROPIC_KEY', 'test-anthropic-key-never-sent' );
define( 'MLAB_SEO_OPENAI_KEY', 'test-openai-key-never-sent' );
require_once ( getenv( 'MLAB_SEO_TEST_WP_ROOT' ) ?: '/wordpress' ) . '/wp-load.php';
require_once dirname( __DIR__ ) . '/mlab-seo.php';

use MomentumLab\SEO\Answer;
use MomentumLab\SEO\AI;
use MomentumLab\SEO\Content_Audit;
use MomentumLab\SEO\Post_Meta;
use MomentumLab\SEO\Schema;
use MomentumLab\SEO\Settings;
use MomentumLab\SEO\Visibility;
use MomentumLab\SEO\Visibility_AI;

$checks = 0;
function verify( $condition, $message ) {
	global $checks;
	++$checks;
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $message );
	}
}
function api_request( $method, $id ) {
	return rest_do_request( new WP_REST_Request( $method, '/mlab-seo/v1/ai/visibility/' . $id ) );
}
function configure_ai( $provider = 'claude', $limit = 100000 ) {
	Settings::save_keys( array( 'ai_provider' => $provider, 'ai_model' => '', 'ai_consent' => 1, 'ai_limit' => $limit ), array( 'ai_provider', 'ai_model', 'ai_consent', 'ai_limit' ) );
	delete_transient( AI::COOLDOWN );
	delete_option( AI::LOCK );
}

$calls = array();
$mock_mode = 'ok';
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$calls, &$mock_mode ) {
	if ( ! in_array( $url, array( 'https://api.anthropic.com/v1/messages', 'https://api.openai.com/v1/chat/completions' ), true ) ) {
		return new WP_Error( 'test_no_network', 'Network disabled in tests' );
	}
	$calls[] = array( 'url' => $url, 'args' => $args );
	if ( 'network' === $mock_mode ) { return new WP_Error( 'test_failure', 'private provider details' ); }
	if ( 'auth' === $mock_mode ) { return array( 'response' => array( 'code' => 401 ), 'body' => '{"error":"secret-provider-details"}' ); }
	if ( 'throw' === $mock_mode ) { throw new RuntimeException( 'Simulated worker exception' ); }
	$data = array(
		'heading' => 'A factual answer', 'answer' => 'Use original evidence and clear answers.', 'reviewed' => '2020-01-01',
		'sources' => array( array( 'url' => 'https://example.org/evidence', 'label' => 'Evidence' ), array( 'url' => 'https://invented.example/fake', 'label' => 'Fabrication' ) ),
		'faqs' => array( array( 'question' => 'What helps?', 'answer' => 'Original evidence.' ) ),
		'recommendations' => array( 'Check all facts.' ),
	);
	$text = 'malformed' === $mock_mode ? 'not JSON' : wp_json_encode( $data );
	$body = str_contains( $url, 'anthropic' ) ? array( 'stop_reason' => 'truncated' === $mock_mode ? 'max_tokens' : 'end_turn', 'content' => array( array( 'type' => 'text', 'text' => $text ) ) ) : array( 'choices' => array( array( 'finish_reason' => 'truncated' === $mock_mode ? 'length' : 'stop', 'message' => array( 'content' => $text ) ) ) );
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $body ) );
}, 10, 3 );

add_filter( 'mlab_seo_is_pro', '__return_true' );
wp_set_current_user( 1 );
update_option( 'blog_public', 1 );
( new Post_Meta() )->register();
if ( ! WP_Block_Type_Registry::get_instance()->is_registered( Answer::BLOCK ) ) { ( new Answer() )->register(); }

$source = array( array( 'url' => 'https://example.org/evidence', 'label' => 'Evidence' ) );
$attributes = array( 'heading' => 'The question', 'answer' => 'A factual answer with evidence.', 'sources' => $source, 'reviewed' => '2020-01-01' );
$block = serialize_block( array( 'blockName' => Answer::BLOCK, 'attrs' => $attributes, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
$content = '<!-- wp:paragraph --><p>Original text. <a href="https://example.org/evidence">Evidence</a></p><!-- /wp:paragraph -->' . $block;
$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'AEO test', 'post_content' => wp_slash( $content ) ) );
verify( ! is_wp_error( $id ) && $id > 0, 'creates test post' );

$clean = Answer::clean( array( 'answer' => '<script>alert(1)</script>Hello', 'sources' => array( array( 'url' => 'javascript:alert(1)' ), array( 'url' => '/relative' ) ), 'reviewed' => '2099-01-01' ) );
verify( 'Hello' === $clean['answer'] && ! $clean['sources'] && '' === $clean['reviewed'], 'rejects markup, unsafe URLs and future review dates' );
verify( '' === Answer::clean( array( 'reviewed' => '2025-02-30' ) )['reviewed'], 'rejects impossible review dates' );
verify( '' === Answer::render( array( 'sources' => $source ) ), 'empty answers do not publish source-only markup' );
$html = do_blocks( $block );
verify( str_contains( $html, 'A factual answer with evidence.' ) && str_contains( $html, 'https://example.org/evidence' ) && str_contains( $html, '2020-01-01' ), 'block renders visible answer, references and explicit date' );
verify( str_contains( Visibility::text( get_post( $id ) ), 'A factual answer with evidence.' ), 'dynamic answers included in content checks and provider context' );
verify( Content_Audit::words( get_post( $id ) ) >= 10, 'answer counts in existing content audit' );
$graph = array( array( '@id' => get_permalink( $id ) . '#webpage', '@type' => 'WebPage' ) );
$seo = array( 'post_id' => $id, 'url' => get_permalink( $id ), 'noindex' => false );
$extended = ( new Answer() )->schema( $graph, $seo );
verify( $extended[0]['abstract'] === $attributes['answer'] && $extended[0]['citation'] === array_column( $source, 'url' ), 'schema matches visible answer and references' );
verify( ! isset( $extended[0]['lastReviewed'] ), 'answer review date does not assert whole-page review' );
$full_graph = Schema::graph( MomentumLab\SEO\Context::for_post( $id ) );
verify( count( array_filter( $full_graph, fn ( $node ) => ( $node['@id'] ?? '' ) === get_permalink( $id ) . '#webpage' ) ) === 1, 'extends existing graph without duplicating page node' );
ob_start(); Visibility::report( get_post( $id ) ); $report = ob_get_clean();
verify( str_contains( $report, 'Indexing eligibility' ) && ! str_contains( $report, 'javascript:' ), 'admin checklist renders safely' );
verify( ( new Answer() )->schema( $graph, array_merge( $seo, array( 'noindex' => true ) ) ) === $graph, 'noindex does not gain answer schema' );
wp_update_post( array( 'ID' => $id, 'post_password' => 'protected' ) );
verify( ( new Answer() )->schema( $graph, $seo ) === $graph, 'protected page does not gain answer schema' );
wp_update_post( array( 'ID' => $id, 'post_password' => '' ) );

$response_clean = Visibility_AI::clean( array( 'answer' => 'safe', 'sources' => array_merge( $source, array( array( 'url' => 'https://invented.example/fake' ) ) ), 'reviewed' => '2020-01-01', 'faqs' => array( 'bad', array( 'question' => array(), 'answer' => 'bad' ), array( 'question' => '<b>Q</b>', 'answer' => '<script>bad</script>A' ) ), 'recommendations' => array( array(), 'Review facts' ) ), $source );
verify( count( $response_clean['sources'] ) === 1 && '' === $response_clean['reviewed'] && count( $response_clean['faqs'] ) === 1 && 'A' === $response_clean['faqs'][0]['answer'], 'validates provider output independently of prompt' );

wp_set_current_user( 0 );
verify( api_request( 'POST', $id )->get_status() >= 400, 'anonymous generation denied' );
verify( api_request( 'GET', $id )->get_status() >= 400, 'anonymous draft read denied' );
verify( api_request( 'DELETE', $id )->get_status() >= 400, 'anonymous discard denied' );
$subscriber = wp_insert_user( array( 'user_login' => 'aeo_subscriber', 'user_pass' => 'testing-only', 'role' => 'subscriber' ) );
wp_set_current_user( $subscriber );
verify( api_request( 'POST', $id )->get_status() >= 400, 'subscriber generation denied' );
wp_set_current_user( 1 );
remove_filter( 'mlab_seo_is_pro', '__return_true' );
add_filter( 'mlab_seo_is_pro', '__return_false' );
verify( api_request( 'POST', $id )->get_status() === 403, 'Pro required for AI workflow' );
remove_filter( 'mlab_seo_is_pro', '__return_false' );
add_filter( 'mlab_seo_is_pro', '__return_true' );

$original_settings = Settings::all();
configure_ai();
verify( Settings::get( 'org_name' ) === $original_settings['org_name'] && Settings::get( 'ai_bots' ) === $original_settings['ai_bots'], 'AI changes preserve unrelated settings' );
Settings::save_keys( array( 'ai_consent' => 0 ), array( 'ai_consent' ) );
verify( api_request( 'POST', $id )->get_status() === 403 && count( $calls ) === 0, 'no provider calls without configured consent' );
configure_ai();
$original = get_post_field( 'post_content', $id );
$response = api_request( 'POST', $id );
verify( $response->get_status() === 200, 'Claude generates a draft' );
$draft = $response->get_data()['draft'];
verify( count( $draft['data']['sources'] ) === 1 && '' === $draft['data']['reviewed'], 'generated draft drops invented source and review date' );
verify( get_post_field( 'post_content', $id ) === $original && ! Post_Meta::get( $id, 'schema' ), 'AI generation never changes public content or schema' );
$request = end( $calls );
verify( $request['url'] === 'https://api.anthropic.com/v1/messages' && $request['args']['redirection'] === 0 && $request['args']['timeout'] === 45 && $request['args']['limit_response_size'] === 65536, 'fixed endpoint and bounded transport' );
$payload = json_decode( $request['args']['body'], true );
verify( $payload['max_tokens'] === 2000 && isset( $payload['system'], $request['args']['headers']['x-api-key'] ), 'Anthropic Messages API contract' );
verify( ! str_contains( wp_json_encode( get_option( AI::LOG ) ), 'test-anthropic-key' ) && ! str_contains( wp_json_encode( get_option( AI::LOG ) ), 'Original text' ), 'metadata-only log excludes keys and content' );
verify( ! get_option( AI::LOCK ), 'successful request releases lease' );
verify( api_request( 'POST', $id )->get_status() === 429, 'cooldown rejects repeated paid calls' );
verify( ! is_wp_error( AI::ask( 'translate', 'translate', 'one' ) ) && ! is_wp_error( AI::ask( 'translate', 'translate', 'two' ) ), 'existing sequential translation batches bypass the AEO cooldown' );
wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $original . '<p>Changed.</p>' ) ) );
verify( api_request( 'GET', $id )->get_data()['stale'] === true, 'changed saved content invalidates draft' );
verify( api_request( 'DELETE', $id )->get_status() === 200 && ! get_post_meta( $id, Visibility_AI::META, true ), 'explicit discard deletes draft only' );

foreach ( array( 'private', 'protected' ) as $mode ) {
	wp_update_post( array( 'ID' => $id, 'post_status' => 'private' === $mode ? 'private' : 'publish', 'post_password' => 'protected' === $mode ? 'secret' : '' ) );
	$before = count( $calls );
	verify( api_request( 'POST', $id )->get_status() === 400 && count( $calls ) === $before, 'private/protected content never exported: ' . $mode );
}
wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_password' => '' ) );

configure_ai( 'openai' );
verify( api_request( 'POST', $id )->get_status() === 200, 'OpenAI generates a draft' );
$request = end( $calls ); $payload = json_decode( $request['args']['body'], true );
verify( $request['url'] === 'https://api.openai.com/v1/chat/completions' && $payload['max_completion_tokens'] === 2000 && $payload['response_format']['type'] === 'json_object', 'OpenAI JSON request contract and output cap' );

foreach ( array( 'network', 'auth', 'truncated', 'malformed' ) as $mode ) {
	$mock_mode = $mode; configure_ai();
	$before = get_post_meta( $id, Visibility_AI::META, true );
	verify( api_request( 'POST', $id )->get_status() === 502 && ! get_option( AI::LOCK ), 'provider failure releases lease: ' . $mode );
	verify( get_post_meta( $id, Visibility_AI::META, true ) === $before, 'failed generation preserves previous draft: ' . $mode );
}
$mock_mode = 'ok'; configure_ai( 'claude', 1 );
$before = count( $calls );
verify( api_request( 'POST', $id )->get_status() === 429 && count( $calls ) === $before, 'monthly allowance blocks before HTTP request' );
configure_ai();
add_option( AI::LOCK, ( time() + 100 ) . ':another-worker', '', false );
verify( api_request( 'POST', $id )->get_status() === 429 && get_option( AI::LOCK ), 'parallel worker is blocked without deleting owner lease' );
delete_option( AI::LOCK );
add_option( AI::LOCK, ( time() - 1 ) . ':expired-worker', '', false );
verify( api_request( 'POST', $id )->get_status() === 200, 'expired lease recovered' );
configure_ai();
$mock_mode = 'throw';
try { AI::ask( 'test', 'safe', 'data' ); } catch ( RuntimeException $e ) {}
verify( ! get_option( AI::LOCK ), 'exception releases lease' );
$mock_mode = 'ok'; configure_ai(); delete_option( AI::USAGE );
AI::ask( 'test', 'é', 'ü' );
verify( AI::used() === 2, 'Unicode allowance uses characters, not bytes' );

require __DIR__ . '/workflows.php';
require __DIR__ . '/search-console.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
require __DIR__ . '/hardening.php';
require __DIR__ . '/openai-model.php';
require __DIR__ . '/language-redirects.php';
require __DIR__ . '/missing-pages.php';
wp_delete_post( $id, true );
wp_delete_user( $subscriber );
echo "PASS: {$checks} integration assertions\n";
file_put_contents( __DIR__ . '/integration-' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.result.json', wp_json_encode( array( 'assertions' => $checks, 'php' => PHP_VERSION, 'wordpress' => get_bloginfo( 'version' ), 'result' => 'PASS' ) ) . "\n" );
