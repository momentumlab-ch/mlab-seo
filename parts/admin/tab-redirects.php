<?php
/**
 * Redirects tab: rules and 404 log (Pro).
 *
 * @package MomentumLab\SEO
 * @var bool $pro Pro active.
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside Admin::part(), the variables are local.

Redirects::tidy_log();
$rules     = Redirects::rules();
$lists     = Missing_Pages::sorted();
$log       = $lists['pages'];
$log_pages = (int) ceil( count( $log ) / Redirects::PER_PAGE );
$log_page  = isset( $_GET['log_page'] ) ? absint( $_GET['log_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only paging.
$log_page  = max( 1, min( $log_page, $log_pages ) );
$log       = array_slice( $log, ( $log_page - 1 ) * Redirects::PER_PAGE, Redirects::PER_PAGE, true );
$targets   = Redirects::suggestions( array_map( 'strval', array_keys( $log ) ) );
$closed    = array(
	array(
		$lists['single'],
		/* translators: %d: number of addresses */
		sprintf( _n( '%d single request, mostly bots', '%d single requests, mostly bots', count( $lists['single'] ), 'mlab-seo' ), count( $lists['single'] ) ),
		__( 'Asked for only once, without a link and without a page of the same name. If an address is asked for again, it moves up to the list by itself.', 'mlab-seo' ),
	),
	array(
		$lists['technical'],
		/* translators: %d: number of addresses */
		sprintf( _n( '%d technical address, nothing to do', '%d technical addresses, nothing to do', count( $lists['technical'] ), 'mlab-seo' ), count( $lists['technical'] ) ),
		__( 'Bots, browsers or image remains of an old website ask for these addresses. "Not found" is the right answer and does not harm your ranking. If one of them was a real page or file, move it to the list.', 'mlab-seo' ),
	),
);
?>
<p><?php esc_html_e( 'Send visitors and search engines from old addresses to the new page, so links and rankings are kept.', 'mlab-seo' ); ?></p>
<?php if ( ! $pro ) : ?>
	<div class="mlab-seo__locked"><p><strong><?php esc_html_e( 'Redirects and the 404 log are Pro features.', 'mlab-seo' ); ?></strong></p><p><?php echo Admin::activate_pro_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the method. ?></p></div>
<?php endif; ?>
<?php foreach ( Redirects::hidden_homes() as $hidden ) : ?>
	<div class="notice inline notice-warning mlab-seo-hidden-home"><p>
		<?php
		/* translators: 1: old address of the redirect, 2: language */
		echo wp_kses( sprintf( __( 'The redirect %1$s hides the home page in %2$s: visitors are sent away from it. Remove the redirect in the list below if the page should be visible.', 'mlab-seo' ), '<code>' . esc_html( $hidden['from'] ) . '</code>', esc_html( $hidden['language'] ) ), array( 'code' => array() ) );
		?>
	</p></div>
<?php endforeach; ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="mlab_seo_redirects" />
	<?php wp_nonce_field( 'mlab_seo_redirects' ); ?>
	<fieldset <?php disabled( ! $pro ); ?>>
		<p><label><input type="checkbox" name="mlab_seo_auto_redirect" value="1" <?php checked( (bool) Settings::get( 'auto_redirect' ) ); ?> /> <?php esc_html_e( 'Add a redirect automatically when the address of a published page changes', 'mlab-seo' ); ?></label></p>
		<table class="widefat striped mlab-seo-redirects" data-per-page="<?php echo (int) Redirects::PER_PAGE; ?>">
			<thead><tr><th><?php esc_html_e( 'Old address', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Target', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Type', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Pattern', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Hits', 'mlab-seo' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'mlab-seo' ); ?></span></th></tr></thead>
			<tbody>
				<?php foreach ( array_merge( $rules, array( array() ) ) as $i => $rule ) : ?>
					<tr>
						<td><input type="text" class="widefat" name="mlab_seo_redirects[<?php echo (int) $i; ?>][from]" value="<?php echo esc_attr( $rule['from'] ?? '' ); ?>" placeholder="/alte-seite" aria-label="<?php esc_attr_e( 'Old address', 'mlab-seo' ); ?>" /></td>
						<td><input type="text" class="widefat" name="mlab_seo_redirects[<?php echo (int) $i; ?>][to]" value="<?php echo esc_attr( $rule['to'] ?? '' ); ?>" placeholder="/neue-seite/" aria-label="<?php esc_attr_e( 'Target', 'mlab-seo' ); ?>" /></td>
						<td><select name="mlab_seo_redirects[<?php echo (int) $i; ?>][code]" aria-label="<?php esc_attr_e( 'Type', 'mlab-seo' ); ?>">
							<option value="301" <?php selected( (int) ( $rule['code'] ?? 301 ), 301 ); ?>><?php esc_html_e( '301 permanent', 'mlab-seo' ); ?></option>
							<option value="302" <?php selected( (int) ( $rule['code'] ?? 301 ), 302 ); ?>><?php esc_html_e( '302 temporary', 'mlab-seo' ); ?></option>
							<option value="307" <?php selected( (int) ( $rule['code'] ?? 301 ), 307 ); ?>><?php esc_html_e( '307 temporary', 'mlab-seo' ); ?></option>
							<option value="410" <?php selected( (int) ( $rule['code'] ?? 301 ), 410 ); ?>><?php esc_html_e( '410 deleted', 'mlab-seo' ); ?></option>
						</select></td>
						<td><label><input type="checkbox" name="mlab_seo_redirects[<?php echo (int) $i; ?>][regex]" value="1" <?php checked( ! empty( $rule['regex'] ) ); ?> /> <?php esc_html_e( 'Regex', 'mlab-seo' ); ?></label></td>
						<td data-label="<?php esc_attr_e( 'Hits', 'mlab-seo' ); ?>"><?php echo (int) Redirects::hits( $rule ); ?></td>
						<td><button type="button" class="button-link mlab-seo-row-remove" aria-label="<?php esc_attr_e( 'Remove', 'mlab-seo' ); ?>">×</button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<input type="hidden" name="mlab_seo_redirects_end" value="1" />
		<p class="description"><?php esc_html_e( 'Regex: the old address is a regular expression, for example ^/blog/(.*)$ with the target /news/$1.', 'mlab-seo' ); ?></p>
		<p><button type="button" class="button mlab-seo-row-add"><?php esc_html_e( 'Add redirect', 'mlab-seo' ); ?></button> <?php submit_button( __( 'Save redirects', 'mlab-seo' ), 'primary', 'submit', false ); ?></p>

		<h2 id="mlab-seo-404"><?php esc_html_e( 'Pages not found (404)', 'mlab-seo' ); ?></h2>
		<?php if ( $log ) : ?>
			<p class="description"><?php esc_html_e( 'Addresses that led nowhere, with a suggested target. Check the target and click "Redirect": the redirect is added and the address leaves the list. "Ignore" stops logging an address, for example for bot requests.', 'mlab-seo' ); ?></p>
			<table class="widefat striped mlab-seo-404">
				<thead><tr><th class="mlab-seo-404__pick"><span class="screen-reader-text"><?php esc_html_e( 'Select', 'mlab-seo' ); ?></span></th><th><?php esc_html_e( 'Address', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Requests', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Last', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Redirect to', 'mlab-seo' ); ?></th><th></th></tr></thead>
				<tbody>
					<?php foreach ( $log as $log_path => $row ) : ?>
						<?php
						$ref = Missing_Pages::origin( (string) $log_path, (string) ( $row['ref'] ?? '' ) );
						?>
						<tr>
							<?php /* translators: %s: address */ ?>
							<td class="mlab-seo-404__pick"><input type="checkbox" name="mlab_seo_404_pick[]" value="<?php echo esc_attr( $log_path ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Select %s', 'mlab-seo' ), $log_path ) ); ?>" /></td>
							<td><code><?php echo esc_html( $log_path ); ?></code>
							<?php if ( '' !== $ref ) : ?>
								<br /><span class="description">
								<?php
								/* translators: %s: page or website the visitor came from */
								echo esc_html( sprintf( str_starts_with( $ref, '/' ) ? __( 'Broken link on %s', 'mlab-seo' ) : __( 'Link from %s', 'mlab-seo' ), $ref ) );
								?>
								</span>
							<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Requests', 'mlab-seo' ); ?>"><?php echo (int) $row['count']; ?></td>
							<td data-label="<?php esc_attr_e( 'Last', 'mlab-seo' ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $row['last'] ) ); ?></td>
							<td><input type="text" class="widefat" name="mlab_seo_404_target[<?php echo esc_attr( md5( $log_path ) ); ?>]" value="<?php echo esc_attr( $targets[ $log_path ] ?? '' ); ?>" placeholder="/neue-seite/" aria-label="<?php esc_attr_e( 'Redirect to', 'mlab-seo' ); ?>" /></td>
							<td class="mlab-seo-404__actions"><button type="submit" class="button button-small" name="mlab_seo_404_fix" value="<?php echo esc_attr( $log_path ); ?>"><?php esc_html_e( 'Redirect', 'mlab-seo' ); ?></button> <button type="submit" class="button-link" name="mlab_seo_404_ignore" value="<?php echo esc_attr( $log_path ); ?>"><?php esc_html_e( 'Ignore', 'mlab-seo' ); ?></button></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="mlab-seo-404__bulk"><label class="mlab-seo-404-all" hidden><input type="checkbox" /> <?php esc_html_e( 'Select all on this page', 'mlab-seo' ); ?></label> <button type="submit" class="button button-small" name="mlab_seo_404_ignore_picked" value="1"><?php esc_html_e( 'Ignore selected', 'mlab-seo' ); ?></button></p>
			<?php if ( $log_pages > 1 ) : ?>
				<input type="hidden" name="mlab_seo_log_page" value="<?php echo (int) $log_page; ?>" />
				<nav class="mlab-seo-pager" aria-label="<?php esc_attr_e( 'Pages not found (404)', 'mlab-seo' ); ?>">
					<?php for ( $number = 1; $number <= $log_pages; $number++ ) : ?>
						<a class="button button-small" href="<?php echo esc_url( strtok( Admin::url( 'mlab-seo-redirects', '', array( 'log_page' => $number ) ), '#' ) . '#mlab-seo-404' ); ?>"<?php echo $number === $log_page ? ' aria-current="page"' : ''; ?>><?php echo (int) $number; ?></a>
					<?php endfor; ?>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'No missing pages recorded yet.', 'mlab-seo' ); ?></p>
		<?php endif; ?>
		<?php foreach ( $closed as list( $entries, $summary, $help ) ) : ?>
			<?php
			if ( ! $entries ) {
				continue;
			}
			?>
			<details class="mlab-seo-technical">
				<summary><?php echo esc_html( $summary ); ?></summary>
				<p class="description"><?php echo esc_html( $help ); ?></p>
				<table class="widefat striped mlab-seo-404">
					<thead><tr><th><?php esc_html_e( 'Address', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Requests', 'mlab-seo' ); ?></th><th><?php esc_html_e( 'Last', 'mlab-seo' ); ?></th><th></th></tr></thead>
					<tbody>
						<?php foreach ( $entries as $log_path => $row ) : ?>
							<tr>
								<td><code><?php echo esc_html( $log_path ); ?></code></td>
								<td data-label="<?php esc_attr_e( 'Requests', 'mlab-seo' ); ?>"><?php echo (int) $row['count']; ?></td>
								<td data-label="<?php esc_attr_e( 'Last', 'mlab-seo' ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $row['last'] ) ); ?></td>
								<td class="mlab-seo-404__actions"><button type="submit" class="button-link" name="mlab_seo_404_keep" value="<?php echo esc_attr( $log_path ); ?>"><?php esc_html_e( 'Move to the list', 'mlab-seo' ); ?></button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</details>
		<?php endforeach; ?>
		<?php if ( array_filter( $lists ) ) : ?>
			<p><label><input type="checkbox" name="mlab_seo_clear_log" value="1" /> <?php esc_html_e( 'Clear the log when saving', 'mlab-seo' ); ?></label></p>
		<?php endif; ?>
	</fieldset>
</form>
