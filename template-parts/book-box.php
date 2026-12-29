<?php
/**
 * "Book this hunt" box of a keyword page: one activity with its versions,
 * the price table of its first version (or "Ask for a quote"), Get a quote
 * and WhatsApp.
 *
 * @package BTH
 *
 * @var array $args { @type array $activity Activity (bth_get_activity()). }
 */

defined( 'ABSPATH' ) || exit;

$bth_a     = $args['activity'];
$bth_first = $bth_a['versions'][0] ?? null;
$bth_tiers = ( $bth_first && ! $bth_a['pending'] ) ? array_filter(
	$bth_first['tiers'],
	static function ( $tier ) {
		return $tier['price'] > 0;
	}
) : array();
$bth_tag   = bth_text( $bth_a['tagline'] );
?>
<div class="book-box">
	<p class="book-box__eyebrow"><?php esc_html_e( 'Book this hunt', 'bth' ); ?></p>
	<a class="book-box__title" href="<?php echo esc_url( $bth_a['url'] ); ?>"><?php echo esc_html( $bth_a['title'] ); ?></a>
	<?php if ( '' !== $bth_tag ) : ?>
		<p class="book-box__text"><?php echo esc_html( $bth_tag ); ?></p>
	<?php endif; ?>
	<?php if ( count( $bth_a['versions'] ) > 1 ) : ?>
		<ul class="book-box__versions" role="list">
			<?php foreach ( $bth_a['versions'] as $bth_v ) : ?>
				<li>
					<span><?php echo esc_html( $bth_v['label'] . ( '' !== bth_text( $bth_v['duration'] ) ? ' · ' . $bth_v['duration'] : '' ) ); ?></span>
					<?php if ( ! $bth_a['pending'] && $bth_v['first'] > 0 ) : ?>
						<b><?php echo esc_html( bth_price( $bth_v['first'] ) ); ?></b>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php elseif ( $bth_first && '' !== bth_text( $bth_first['duration'] ) ) : ?>
		<p class="book-box__meta"><?php echo esc_html( $bth_first['duration'] . ( '' !== bth_text( $bth_a['area'] ) ? ' · ' . $bth_a['area'] : '' ) ); ?></p>
	<?php endif; ?>
	<?php if ( $bth_tiers ) : ?>
		<table class="book-box__table">
			<caption>
				<?php
				/* translators: %s: version label. */
				echo esc_html( ( count( $bth_a['versions'] ) > 1 ? sprintf( __( 'Price per person: %s', 'bth' ), $bth_first['label'] ) : __( 'Price per person', 'bth' ) ) . ' (' . bth_vat_words( true ) . ')' );
				?>
			</caption>
			<tbody>
				<?php foreach ( $bth_tiers as $bth_tier ) : ?>
					<tr><td><?php echo esc_html( bth_group_label( $bth_tier['group'] ) ); ?></td><td class="num"><?php echo esc_html( bth_price( $bth_tier['price'] ) ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p class="book-box__ask"><?php esc_html_e( 'Ask for a quote', 'bth' ); ?></p>
	<?php endif; ?>
	<?php
	bth_quote_link( 'keyword_book', 'btn btn--gold btn--block', '', array( 'hunt' => $bth_a['slug'] ) );
	/* translators: %s: activity name. */
	bth_whatsapp_link( 'keyword_book', 'btn btn--green btn--block', __( 'Ask on WhatsApp', 'bth' ), sprintf( __( 'Hi! I would like to know more about the %s.', 'bth' ), $bth_a['title'] ) );
	?>
</div>
