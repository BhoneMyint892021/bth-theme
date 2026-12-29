<?php
/**
 * Tools > "BTH import" > "Fill content from TB templates" (Part 9).
 *
 * Reads data/bth-activity-content.json (the TB team's email templates,
 * converted by tools/convert-tb-templates.py) and fills the page content
 * fields of the Activity box (inc/activity-content.php): the activity's,
 * and a version's where the template is per version. Only EMPTY fields are
 * filled: a text typed in the box is never replaced (the preview lists it
 * as kept). The tagline and "What you'll do" are not changed: with "About
 * this experience" text, the page shows that instead of "What you'll do".
 *
 * The text rules are checked again here (no price, "+ 7% VAT", "pax",
 * link or emoji gets through: removed and listed). The report also shows
 * the converter's changes, the lengths (template vs page: b2 sets them)
 * and the pages without a template.
 *
 * Preview → Apply (ticked rows) → Undo (the last Apply). Admins only.
 *
 * @package BTH
 */

defined( 'ABSPATH' ) || exit;

/** Option: what the last Apply changed (for Undo). */
define( 'BTH_FILL_UNDO', 'bth_fill_undo' );

/**
 * The converted templates.
 *
 * @return array{activities:array,report:string[]}|null
 */
function bth_tb_content() {
	static $data = null;
	if ( null === $data ) {
		$file = BTH_DIR . '/data/bth-activity-content.json';
		$json = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
		$data = is_array( $json ) && isset( $json['activities'] ) ? $json : false;
	}
	return $data ? $data : null;
}

/**
 * The text rules, checked again: prices, VAT, pax, rates, links, emojis.
 *
 * @param string   $text  Text.
 * @param string[] $notes Changes made (added to).
 * @param string   $where Page / field (for the notes).
 * @return string
 */
function bth_tb_clean( $text, &$notes, $where ) {
	$rules = array(
		'/https?:\/\/\S+/u'                                     => __( 'link', 'bth' ),
		'/[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u' => __( 'emoji', 'bth' ),
		'/\s*\+\s*7\s*%\s*VAT\b/iu'                             => __( 'VAT', 'bth' ),
		'/\(?\s*based on [^)\n.]*\bpax\b[^)\n.]*\)?/iu'         => __( '"based on … pax"', 'bth' ),
		'/\b\d[\d,.]*\s*(?:THB|baht)\b(?:\s*\/\s*pax)?/iu'      => __( 'price', 'bth' ),
		'/฿\s*\d[\d,.]*/u'                                      => __( 'price', 'bth' ),
		'/\[X[^\]]*\]/u'                                        => __( 'placeholder price', 'bth' ),
	);
	foreach ( $rules as $pattern => $label ) {
		if ( preg_match( $pattern, $text, $m ) ) {
			/* translators: 1: page / field, 2: rule, 3: text removed. */
			$notes[] = sprintf( __( '%1$s: %2$s removed ("%3$s")', 'bth' ), $where, $label, trim( $m[0] ) );
			$text    = preg_replace( $pattern, '', $text );
		}
	}
	return trim( preg_replace( '/[ \t]{2,}/', ' ', $text ) );
}

/**
 * A template field as the Activity box stores it.
 *
 * @param array  $entry Template entry (activity or version).
 * @param string $field Field name.
 * @return string
 */
function bth_tb_field_text( $entry, $field ) {
	$value = $entry[ $field ] ?? '';
	if ( 'stages' === $field ) {
		$blocks = array();
		foreach ( (array) $value as $stage ) {
			$head     = trim( (string) ( $stage['title'] ?? '' ) ) . ( ! empty( $stage['icon'] ) ? ' | ' . $stage['icon'] : '' );
			$blocks[] = trim( $head . "\n" . trim( (string) ( $stage['text'] ?? '' ) ) );
		}
		return implode( "\n\n", $blocks );
	}
	if ( 'included' === $field ) {
		return implode( "\n", array_map( 'strval', (array) $value ) );
	}
	if ( 'schedule' === $field ) {
		$lines = array();
		foreach ( (array) $value as $row ) {
			$lines[] = trim( ( ! empty( $row['time'] ) ? $row['time'] . ' | ' : '' ) . (string) ( $row['item'] ?? '' ) );
		}
		return implode( "\n", $lines );
	}
	return trim( (string) $value );
}

/**
 * The plan: rows to fill, texts kept, notes.
 *
 * @return array{rows:array<string,array>,kept:array<int,array>,notes:string[],missing:string[],lengths:array<int,array>}
 */
function bth_fill_plan() {
	$out  = array(
		'rows'    => array(),
		'kept'    => array(),
		'notes'   => array(),
		'missing' => array(),
		'lengths' => array(),
	);
	$data = bth_tb_content();
	if ( ! $data ) {
		return $out;
	}
	$labels = bth_content_fields();
	foreach ( $data['activities'] as $slug => $act ) {
		$page = bth_import_our_page( (string) $slug, BTH_ACTIVITY_TEMPLATE );
		if ( ! $page ) {
			$out['missing'][] = (string) $slug;
			continue;
		}
		$title    = get_the_title( $page );
		$versions = get_post_meta( $page->ID, '_bth_versions', true );
		$versions = is_array( $versions ) ? $versions : array();
		$entries  = array( '' => $act ) + (array) ( $act['versions'] ?? array() );
		foreach ( $entries as $label => $entry ) {
			$index = null;
			if ( '' !== $label ) {
				foreach ( $versions as $i => $version ) {
					if ( strtolower( trim( (string) ( $version['label'] ?? '' ) ) ) === strtolower( (string) $label ) ) {
						$index = $i;
					}
				}
				if ( null === $index ) {
					/* translators: 1: page, 2: version. */
					$out['notes'][] = sprintf( __( '%1$s: no version "%2$s" on the page: its template text is not used.', 'bth' ), $title, $label );
					continue;
				}
			}
			foreach ( array_keys( $labels ) as $field ) {
				$where = $title . ( '' !== $label ? ' – ' . $label : '' ) . ' / ' . $labels[ $field ][0];
				$new   = bth_tb_clean( bth_tb_field_text( $entry, $field ), $out['notes'], $where );
				if ( '' === $new ) {
					continue;
				}
				$now = '' === $label ? (string) get_post_meta( $page->ID, bth_content_key( $field ), true ) : (string) ( $versions[ $index ]['content'][ $field ] ?? '' );
				$row = array(
					'page'  => $page,
					'label' => (string) $label,
					'field' => $field,
					'name'  => $labels[ $field ][0],
					'now'   => trim( $now ),
					'new'   => $new,
				);
				if ( '' === trim( $now ) ) {
					$out['rows'][ $page->ID . ':' . $label . ':' . $field ] = $row;
				} elseif ( trim( $now ) !== $new ) {
					$out['kept'][] = $row; // Typed in the box: never replaced.
				}
			}
		}
		// Lengths: the template's vs the page's (b2 "Update pages from data" sets them).
		foreach ( $versions as $version ) {
			$label = (string) ( $version['label'] ?? '' );
			$want  = (string) ( $act['versions'][ $label ]['length'] ?? ( $act['length'] ?? '' ) );
			if ( 'ancient-city-scavenger-hunt' === $slug && 'Hunt only' !== $label && empty( $act['versions'][ $label ]['length'] ) ) {
				$want = ''; // "+ …" versions: no template length.
			}
			$out['lengths'][] = array( $title, $label, trim( (string) ( $version['duration'] ?? '' ) ), $want );
		}
		if ( ! $versions ) {
			$out['lengths'][] = array( $title, '', (string) get_post_meta( $page->ID, '_bth_length', true ), (string) ( $act['length'] ?? '' ) );
		}
	}
	return $out;
}

/**
 * Applies the ticked rows (only into fields still empty).
 *
 * @param string[] $keys Row keys.
 * @return string[] Report lines.
 */
function bth_fill_apply( $keys ) {
	$plan   = bth_fill_plan()['rows'];
	$backup = array();
	$lines  = array();
	foreach ( $keys as $key ) {
		if ( ! isset( $plan[ $key ] ) ) {
			continue;
		}
		$row = $plan[ $key ];
		$id  = (int) $row['page']->ID;
		if ( '' === $row['label'] ) {
			$meta     = bth_content_key( $row['field'] );
			$backup[] = array(
				'id'  => $id,
				'key' => $meta,
				'old' => metadata_exists( 'post', $id, $meta ) ? get_post_meta( $id, $meta, true ) : null,
			);
			update_post_meta( $id, $meta, wp_slash( $row['new'] ) );
		} else {
			$versions = get_post_meta( $id, '_bth_versions', true );
			$versions = is_array( $versions ) ? $versions : array();
			$backup[] = array(
				'id'  => $id,
				'key' => '_bth_versions',
				'old' => $versions,
			);
			foreach ( $versions as $i => $version ) {
				if ( strtolower( trim( (string) ( $version['label'] ?? '' ) ) ) === strtolower( $row['label'] ) && '' === trim( (string) ( $version['content'][ $row['field'] ] ?? '' ) ) ) {
					$versions[ $i ]['content'][ $row['field'] ] = $row['new'];
				}
			}
			update_post_meta( $id, '_bth_versions', wp_slash( $versions ) );
		}
		/* translators: 1: page (and version), 2: field. */
		$lines[] = sprintf( __( '%1$s: %2$s filled.', 'bth' ), get_the_title( $id ) . ( '' !== $row['label'] ? ' – ' . $row['label'] : '' ), $row['name'] );
	}
	if ( $backup ) {
		update_option( BTH_FILL_UNDO, $backup, false );
	}
	/* translators: %d: fields. */
	array_unshift( $lines, sprintf( _n( '%d field filled.', '%d fields filled.', count( $lines ), 'bth' ), count( $lines ) ) );
	$lines[] = bth_purge_caches_line();
	return $lines;
}

/**
 * Undo of the last Apply.
 *
 * @return string[]
 */
function bth_fill_undo() {
	$backup = get_option( BTH_FILL_UNDO );
	if ( ! is_array( $backup ) || ! $backup ) {
		return array( __( 'Nothing to undo.', 'bth' ) );
	}
	foreach ( array_reverse( $backup ) as $change ) {
		if ( ! get_post( (int) $change['id'] ) ) {
			continue;
		}
		if ( null === $change['old'] ) {
			delete_post_meta( (int) $change['id'], $change['key'] );
		} else {
			update_post_meta( (int) $change['id'], $change['key'], wp_slash( $change['old'] ) );
		}
	}
	delete_option( BTH_FILL_UNDO );
	/* translators: %d: fields. */
	return array( sprintf( _n( '%d field put back.', '%d fields put back.', count( $backup ), 'bth' ), count( $backup ) ), bth_purge_caches_line() );
}

/**
 * Handles the buttons: [report lines, show the plan].
 *
 * @return array{0:string[],1:bool}
 */
function bth_fill_handle() {
	if ( isset( $_POST['bth_fill_preview'] ) ) {
		check_admin_referer( 'bth_fill', 'bth_fill_nonce' );
		return array( array(), true );
	}
	if ( isset( $_POST['bth_fill_apply'] ) ) {
		check_admin_referer( 'bth_fill', 'bth_fill_nonce' );
		$keys = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['bth_fill'] ?? array() ) );
		return array( $keys ? bth_fill_apply( $keys ) : array( __( 'No row ticked: nothing was done.', 'bth' ) ), true );
	}
	if ( isset( $_POST['bth_fill_undo'] ) ) {
		check_admin_referer( 'bth_fill', 'bth_fill_nonce' );
		return array( bth_fill_undo(), true );
	}
	return array( array(), false );
}

/**
 * Prints a text cell (first 220 characters, the rest on hover).
 *
 * @param string $text Text.
 */
function bth_fill_cell( $text ) {
	if ( '' === $text ) {
		echo '<span class="description">—</span>';
		return;
	}
	$short = mb_strlen( $text ) > 220 ? mb_substr( $text, 0, 220 ) . '…' : $text;
	echo '<pre style="margin:0;white-space:pre-wrap;max-width:520px" title="' . esc_attr( $text ) . '">' . esc_html( $short ) . '</pre>';
}

/**
 * The section.
 *
 * @param string[] $lines Report lines.
 * @param bool     $show  Show the plan.
 */
function bth_fill_section( $lines, $show ) {
	$data = bth_tb_content();
	?>
	<hr>
	<h2 id="bth-fill"><?php esc_html_e( 'Fill content from TB templates', 'bth' ); ?></h2>
	<p><?php esc_html_e( 'The TB team’s email templates (data/bth-activity-content.json) into the page content of the Activity box: About this experience, Highlights, What’s included, Why / Who, Schedule. Only empty fields are filled; a text you typed is kept. Prices and lengths never come from here (lengths: b2). Untick what you do not want, Apply; Undo puts back the last Apply.', 'bth' ); ?></p>
	<?php if ( ! $data ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'data/bth-activity-content.json is missing or not valid.', 'bth' ); ?></p></div>
		<?php
		return;
	endif;
	?>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<form method="post" action="#bth-fill">
		<?php wp_nonce_field( 'bth_fill', 'bth_fill_nonce' ); ?>
		<?php if ( $show ) : ?>
			<?php $plan = bth_fill_plan(); ?>
			<?php if ( $plan['missing'] ) : ?>
				<div class="notice notice-warning inline"><p>
					<?php
					/* translators: %s: slugs. */
					echo esc_html( sprintf( __( 'No page for: %s (create it with a) first).', 'bth' ), implode( ', ', $plan['missing'] ) ) );
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( $plan['rows'] ) : ?>
				<table class="widefat striped">
					<thead><tr><td class="check-column"><input type="checkbox" checked onclick="document.querySelectorAll('.bth-fill-row').forEach(function(c){c.checked=this.checked}.bind(this))"></td><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Field', 'bth' ); ?></th><th><?php esc_html_e( 'Now', 'bth' ); ?></th><th><?php esc_html_e( 'From the template', 'bth' ); ?></th></tr></thead>
					<tbody>
						<?php $bth_last = 0; ?>
						<?php foreach ( $plan['rows'] as $key => $row ) : ?>
							<tr<?php echo $bth_last !== (int) $row['page']->ID ? ' style="border-top:2px solid #8c8f94"' : ''; ?>>
								<th scope="row" class="check-column"><input class="bth-fill-row" type="checkbox" name="bth_fill[]" value="<?php echo esc_attr( $key ); ?>" checked></th>
								<td><?php if ( $bth_last !== (int) $row['page']->ID ) : ?><a href="<?php echo esc_url( get_edit_post_link( $row['page']->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $row['page'] ) ); ?></strong></a><?php endif; ?><?php echo '' !== $row['label'] ? '<br><span class="description">' . esc_html( $row['label'] ) . '</span>' : ''; ?></td>
								<td><?php echo esc_html( $row['name'] ); ?></td>
								<td><?php bth_fill_cell( $row['now'] ); ?></td>
								<td><?php bth_fill_cell( $row['new'] ); ?></td>
							</tr>
							<?php $bth_last = (int) $row['page']->ID; ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply the ticked rows', 'bth' ), 'primary', 'bth_fill_apply', false ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'Every content field already has a text: nothing to fill.', 'bth' ); ?></strong></p>
			<?php endif; ?>
			<?php if ( $plan['kept'] ) : ?>
				<h3><?php esc_html_e( 'Kept (typed in the box, not replaced)', 'bth' ); ?></h3>
				<ul>
					<?php foreach ( $plan['kept'] as $row ) : ?>
						<li><?php echo esc_html( get_the_title( $row['page'] ) . ( '' !== $row['label'] ? ' – ' . $row['label'] : '' ) . ' / ' . $row['name'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Lengths: template vs page', 'bth' ); ?></h3>
			<p class="description"><?php esc_html_e( 'The template length is the page length (Ben, 30 Oct 2026). A difference: run b2) "Update pages from data". "—" = no template length (the page keeps its own).', 'bth' ); ?></p>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th><?php esc_html_e( 'Page', 'bth' ); ?></th><th><?php esc_html_e( 'Version', 'bth' ); ?></th><th><?php esc_html_e( 'On the page', 'bth' ); ?></th><th><?php esc_html_e( 'Template', 'bth' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $plan['lengths'] as $row ) : ?>
						<tr><td><?php echo esc_html( $row[0] ); ?></td><td><?php echo esc_html( '' !== $row[1] ? $row[1] : '—' ); ?></td><td><?php echo esc_html( '' !== $row[2] ? $row[2] : '—' ); ?></td><td><?php echo '' === $row[3] ? '—' : ( $row[3] === $row[2] ? esc_html( $row[3] ) : '<strong style="color:#b32d2e">' . esc_html( $row[3] ) . '</strong>' ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $plan['notes'] ) : ?>
				<h3><?php esc_html_e( 'Rules applied now', 'bth' ); ?></h3>
				<ul>
					<?php foreach ( array_unique( $plan['notes'] ) as $note ) : ?>
						<li><?php echo esc_html( $note ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<details>
				<summary><strong><?php esc_html_e( 'Conversion report (prices, lengths, names, typos, claims cut, pages without a template)', 'bth' ); ?></strong></summary>
				<ul style="list-style:disc;margin-left:20px">
					<?php foreach ( (array) ( $data['report'] ?? array() ) as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php else : ?>
			<?php submit_button( __( 'Preview', 'bth' ), 'secondary', 'bth_fill_preview', false ); ?>
		<?php endif; ?>
		<?php if ( get_option( BTH_FILL_UNDO ) ) : ?>
			<?php submit_button( __( 'Undo last fill', 'bth' ), 'secondary', 'bth_fill_undo', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Put back the fields the last fill changed?', 'bth' ) ) . "');" ) ); ?>
		<?php endif; ?>
	</form>
	<?php
}
