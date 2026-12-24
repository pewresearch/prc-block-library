<?php
/**
 * Server render for the Audience Paths block.
 *
 * @package PRC\Platform\Blocks
 *
 * Variables exposed by WordPress:
 *   array    $attributes Block attributes.
 *   string   $content    Block default content (unused).
 *   WP_Block $block      Block instance.
 */

$accents = array( 'blue', 'gold', 'coral', 'green' );
// RichText stores entities (&amp;); decode once here, esc_html() re-encodes on output.
$plain        = static fn( $value ) => html_entity_decode( sanitize_text_field( (string) $value ), ENT_QUOTES, 'UTF-8' );
$eyebrow      = $plain( $attributes['eyebrow'] ?? '' );
$heading      = $plain( $attributes['title'] ?? '' );
$description  = $plain( $attributes['description'] ?? '' );
$paths        = is_array( $attributes['paths'] ?? null ) ? array_slice( $attributes['paths'], 0, 6 ) : array();
$columns      = min( 3, max( 1, absint( $attributes['columns'] ?? 2 ) ) );
$text_align   = 'center' === ( $attributes['textAlign'] ?? '' ) ? 'center' : 'left';
$show_numbers = ! empty( $attributes['showNumbers'] );
$show_icons   = ! array_key_exists( 'showIcons', $attributes ) || ! empty( $attributes['showIcons'] );
$show_links   = ! array_key_exists( 'showLinks', $attributes ) || ! empty( $attributes['showLinks'] );

if ( empty( $paths ) ) {
	return '';
}

$classes = array(
	'prc-audience-paths--columns-' . $columns,
	'prc-audience-paths--align-' . $text_align,
);
if ( ! empty( $attributes['compact'] ) ) {
	$classes[] = 'prc-audience-paths--compact';
}
if ( ! $show_numbers ) {
	$classes[] = 'prc-audience-paths--no-numbers';
}
if ( ! $show_icons ) {
	$classes[] = 'prc-audience-paths--no-icons';
}
if ( ! $show_links ) {
	$classes[] = 'prc-audience-paths--no-links';
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );
?>
<section <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $eyebrow || $heading || $description ) : ?>
		<header class="prc-audience-paths__header">
			<?php if ( $eyebrow ) : ?>
				<p class="prc-audience-paths__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
			<?php endif; ?>
			<?php if ( $heading ) : ?>
				<h2 class="prc-audience-paths__title"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>
			<?php if ( $description ) : ?>
				<p class="prc-audience-paths__description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</header>
	<?php endif; ?>
	<div class="prc-audience-paths__grid" role="list">
		<?php foreach ( $paths as $index => $raw_item ) : ?>
			<?php
			$item         = is_array( $raw_item ) ? $raw_item : array();
			$item_url     = esc_url( $item['url'] ?? '' );
			$item_accent  = in_array( $item['accent'] ?? '', $accents, true ) ? $item['accent'] : 'blue';
			$item_library = sanitize_key( $item['iconLibrary'] ?? 'prc' );
			$item_icon    = sanitize_text_field( $item['icon'] ?? '' );
			$item_title   = $plain( $item['title'] ?? '' );
			$item_desc    = $plain( $item['description'] ?? '' );
			$item_cta     = $plain( $item['cta'] ?? '' );
			$card_tag     = $item_url ? 'a' : 'div';
			$card_attrs   = $item_url ? ' href="' . $item_url . '"' : '';
			if ( $item_url && ! empty( $item['newTab'] ) ) {
				$card_attrs .= ' target="_blank" rel="noopener noreferrer"';
			}
			?>
			<div class="prc-audience-paths__item" role="listitem">
				<<?php echo esc_attr( $card_tag ); ?> class="prc-audience-paths__card prc-audience-paths__card--<?php echo esc_attr( $item_accent ); ?>"<?php echo $card_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<span class="prc-audience-paths__number" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<?php if ( $show_icons && $item_icon ) : ?>
						<span class="prc-audience-paths__icon" aria-hidden="true">
							<?php echo \PRC\Platform\Icons\render( $item_library, $item_icon, 1.25 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
					<?php endif; ?>
					<div class="prc-audience-paths__card-copy">
						<?php if ( $item_title ) : ?>
							<h3 class="prc-audience-paths__card-title"><?php echo esc_html( $item_title ); ?></h3>
						<?php endif; ?>
						<?php if ( $item_desc ) : ?>
							<p class="prc-audience-paths__card-description"><?php echo esc_html( $item_desc ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( $show_links && $item_cta ) : ?>
						<span class="prc-audience-paths__cta">
							<span class="prc-audience-paths__cta-label"><?php echo esc_html( $item_cta ); ?></span>
							<span class="prc-audience-paths__cta-icon" aria-hidden="true">
								<?php echo \PRC\Platform\Icons\render( 'prc', 'arrow-up-right-from-square', 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
						</span>
					<?php endif; ?>
				</<?php echo esc_attr( $card_tag ); ?>>
			</div>
		<?php endforeach; ?>
	</div>
</section>
