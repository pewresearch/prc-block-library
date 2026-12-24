<?php
/**
 * Block Name:        Details (Collapsible)
 * Requires at least: 6.7
 * Requires PHP:      8.2
 * Author:            Pew Research Center
 *
 * @package PRC\Platform\Blocks
 */

namespace PRC\Platform\Blocks;

use WP_HTML_Tag_Processor;

/**
 * Class that modifies the core/details block.
 */
class Core_Details {
	/**
	 * Pew-Knight Initiative collection URL. Opens in new tab when logo is clicked on Knight Co-Branded style.
	 *
	 * @var string
	 */
	const PEW_KNIGHT_COLLECTION_URL = 'https://www.pewresearch.org/collections/pew-knight-initiative/';

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public $block_name = 'core/details';
	/**
	 * The block manifest.
	 *
	 * @var array
	 */
	public $block_json;
	/**
	 * The editor script handle.
	 *
	 * @var string
	 */
	public $editor_style_handle;
	/**
	 * The frontend style handle (details disclosure icon dark mode).
	 *
	 * @var string
	 */
	public $style_handle;
	/**
	 * The editor script handle.
	 *
	 * @var string
	 */
	public $editor_script_handle;
	/**
	 * The view script handle.
	 *
	 * @var string
	 */
	public $view_script_handle;

	/**
	 * Constructor
	 *
	 * @param object $loader The loader object.
	 */
	public function __construct( $loader ) {
		$this->block_json = prc_block_library_manifest( 'core-details' );
		$this->init( $loader );
	}

	/**
	 * Initialize the block.
	 *
	 * @param object $loader The loader object.
	 */
	public function init( $loader = null ) {
		if ( null !== $loader ) {
			$loader->add_action( 'init', $this, 'register_assets' );
			$loader->add_action( 'init', $this, 'register_styles' );
			$loader->add_action( 'enqueue_block_assets', $this, 'enqueue_styles', 10 );
			$loader->add_action( 'enqueue_block_editor_assets', $this, 'register_editor_assets' );
			$loader->add_action( 'prc_print_engine_register_block_callbacks', $this, 'register_print_callbacks' );
			$loader->add_filter( 'block_type_metadata', $this, 'add_attributes', 100, 1 );
			$loader->add_filter( 'render_block', $this, 'render', 100, 3 );
		}
	}

	/**
	 * Register print-engine markup callback for core/details.
	 *
	 * Forces remaining details blocks open on `/print` so closed accordion
	 * content is visible to Paged.js / Firebase PDF capture.
	 *
	 * @hook prc_print_engine_register_block_callbacks
	 */
	public function register_print_callbacks() {
		if ( ! class_exists( '\PRC\Platform\Print_Engine\Block_Print_Registry' ) ) {
			return;
		}

		\PRC\Platform\Print_Engine\Block_Print_Registry::register(
			'core/details',
			array( $this, 'details_to_print_html' )
		);
	}

	/**
	 * Convert a core/details block to print-friendly HTML with open forced.
	 *
	 * Print-engine registry callbacks short-circuit in pre_render_block with an
	 * empty $content string, so this rebuilds from innerContent / innerBlocks
	 * when needed, then sets the open attribute.
	 *
	 * @param string   $content Rendered block HTML (empty on pre_render path).
	 * @param array    $block   Parsed block array.
	 * @param \WP_Post $post    The post being printed.
	 * @return string Print HTML with details forced open.
	 */
	public function details_to_print_html( string $content, array $block, \WP_Post $post ): string {
		unset( $post );

		if ( '' === $content ) {
			$content = $this->rebuild_details_html( $block );
		}

		if ( '' === $content ) {
			return '';
		}

		$processor = new WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( array( 'tag_name' => 'details' ) ) ) {
			return $content;
		}

		$processor->set_attribute( 'open', true );
		return $processor->get_updated_html();
	}

	/**
	 * Rebuild details markup from saved innerContent and rendered inner blocks.
	 *
	 * Preserves the saved summary, classes, and wrapper attributes that would
	 * otherwise be skipped by the print-engine pre_render short-circuit.
	 *
	 * @param array $block Parsed details block.
	 * @return string Rebuilt block HTML.
	 */
	private function rebuild_details_html( array $block ): string {
		$inner_blocks  = $block['innerBlocks'] ?? array();
		$inner_content = $block['innerContent'] ?? array();

		if ( empty( $inner_content ) ) {
			return '';
		}

		$html         = '';
		$inner_index  = 0;
		foreach ( $inner_content as $chunk ) {
			if ( is_string( $chunk ) ) {
				$html .= $chunk;
				continue;
			}

			if ( isset( $inner_blocks[ $inner_index ] ) && is_array( $inner_blocks[ $inner_index ] ) ) {
				$html .= render_block( $inner_blocks[ $inner_index ] );
			}
			++$inner_index;
		}

		return $html;
	}

	/**
	 * Register the block's assets.
	 *
	 * @hook init
	 */
	public function register_assets() {
		$this->editor_script_handle = register_block_script_handle( $this->block_json, 'editorScript' );
		$this->editor_style_handle  = register_block_style_handle( $this->block_json, 'editorStyle' );
		$this->style_handle         = register_block_style_handle( $this->block_json, 'style' );
		$this->view_script_handle   = register_block_script_module_id( $this->block_json, 'viewScriptModule' );
	}

	/**
	 * Register additional attributes for the "core/details" block.
	 *
	 * @hook block_type_metadata
	 * @param mixed $metadata Metadata.
	 * @return mixed
	 */
	public function add_attributes( $metadata ) {
		if ( 'core/details' !== $metadata['name'] ) {
			return $metadata;
		}

		if ( ! array_key_exists( 'closeWhenFocusLost', $metadata['attributes'] ) ) {
			$metadata['attributes']['closeWhenFocusLost'] = array(
				'type'    => 'boolean',
				'default' => false,
			);
		}

		return $metadata;
	}

	/**
	 * Returns the base CSS that replaces the native disclosure marker with our icons.
	 * Applied globally to all core/details blocks to prevent iOS emoji glyph fallback.
	 *
	 * @return string The CSS styles.
	 */
	public static function get_base_icon_styles() {
		$cache_key = 'icon_css_details_base_' . PRC_BLOCK_LIBRARY_VERSION;
		$cached    = wp_cache_get( $cache_key, 'prc_block_library' );
		if ( is_string( $cached ) ) {
			return $cached;
		}
		$open_icon  = \PRC\Platform\Icons\get_icon_as_data_uri( 'prc', 'caret-down', 'black' );
		$close_icon = \PRC\Platform\Icons\get_icon_as_data_uri( 'prc', 'caret-up', 'black' );
		$css        = wp_sprintf(
			'.wp-block-details > summary { list-style: none; } .wp-block-details > summary::-webkit-details-marker { display: none; } .wp-block-details > summary { display: flex; align-items: center; font-size: 1rem; gap: 0.25em; } .wp-block-details > summary::after { content: ""; display: block; margin-left: 0.3em; width: 0.875em; height: 0.875em; background-image: url(%1$s); background-size: contain; background-repeat: no-repeat; flex-shrink: 0; } .wp-block-details[open] > summary::after { background-image: url(%2$s); }',
			$open_icon,
			$close_icon
		);
		wp_cache_set( $cache_key, $css, 'prc_block_library', DAY_IN_SECONDS );
		return $css;
	}

	/**
	 * Returns the CSS styles for adding the plus/minus icon to any defined style of the details block.
	 *
	 * @param string $style_name     The style name.
	 * @param string $mask_position  CSS `mask-position` for the marker. Defaults to `center`.
	 * @return string The CSS styles.
	 */
	public static function get_new_icon_styles( $style_name, $mask_position = 'center' ) {
		$cache_key = 'icon_css_details_outline_v1_' . $style_name . '_' . $mask_position . '_' . PRC_BLOCK_LIBRARY_VERSION;
		$cached    = wp_cache_get( $cache_key, 'prc_block_library' );
		if ( is_string( $cached ) ) {
			return $cached;
		}
		$open_mask  = \PRC\Platform\Icons\get_icon_mask_declarations( 'prc', 'circle-plus-outline', $mask_position );
		$close_mask = \PRC\Platform\Icons\get_icon_mask_declarations( 'prc', 'circle-minus-outline', $mask_position );
		$css        = wp_sprintf(
			'.wp-block-details.is-style-%1$s > summary::-webkit-details-marker { display: none } .wp-block-details.is-style-%1$s > summary { font-weight: bold; display: flex; align-items: center; font-size: 1rem; gap: 0.25em; } .wp-block-details.is-style-%1$s > summary:after { content: ""; display: block; margin-left: 0.3em; width: 0.875em; height: 0.875em; %2$s } .wp-block-details.is-style-%1$s[open] > summary:after { %3$s }',
			$style_name,
			$open_mask,
			$close_mask
		);
		wp_cache_set( $cache_key, $css, 'prc_block_library', DAY_IN_SECONDS );
		return $css;
	}

	/**
	 * Enqueue frontend styles, including those that apply our icons to all core/details blocks.
	 * Prevents iOS Safari from falling back to emoji glyphs for the disclosure marker.
	 *
	 * @hook enqueue_block_assets
	 */
	public function enqueue_styles() {
		if ( ! empty( $this->style_handle ) ) {
			wp_enqueue_style( $this->style_handle );
		}
		if ( is_admin() ) {
			wp_enqueue_style( $this->editor_style_handle );
		}
		$handle = 'prc-core-details-icons';
		wp_register_style( $handle, false, array(), PRC_BLOCK_LIBRARY_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, self::get_base_icon_styles() );
	}

	/**
	 * Build dark-scheme CSS that follows the dark-mode toggle.
	 *
	 * `prefers-color-scheme` only reports the OS, so the OS rule yields to
	 * `data-color-scheme` on <html>, which the toggle and the editor Dark Mode
	 * Preview set. `:where()` keeps each selector's original specificity.
	 *
	 * @param array<string, string> $rules Map of selector to declarations.
	 * @return string
	 */
	private static function get_dark_scheme_css( $rules ) {
		$os_rules   = '';
		$attr_rules = '';
		foreach ( $rules as $selector => $declarations ) {
			$os_rules   .= sprintf( ':where(:root:not([data-color-scheme="light"])) %s { %s } ', $selector, $declarations );
			$attr_rules .= sprintf( ':where(:root[data-color-scheme="dark"]) %s { %s } ', $selector, $declarations );
		}
		return '@media (prefers-color-scheme: dark) { ' . $os_rules . '} ' . $attr_rules;
	}

	/**
	 * Register the block's style assets.
	 * This is for the front end.
	 *
	 * @hook init
	 */
	public function register_styles() {
		register_block_style(
			$this->block_name,
			array(
				'name'         => 'plus-icon',
				'label'        => 'Plus/Minus Icon',
				'inline_style' => '.wp-block-details.is-style-plus-icon > summary { font-weight: bold; } ' . self::get_new_icon_styles( 'plus-icon' ) . self::get_dark_scheme_css(
					array(
						'.wp-block-details.is-style-plus-icon > summary:after' => 'color: #fff;',
					)
				),
			)
		);

		$logo_url_light = content_url( 'images/logos/pew-knight.svg' );
		$logo_url_dark  = content_url( 'images/logos/pew-knight-logo-dark.svg' );
		$logo_light_css = wp_sprintf(
			'.wp-block-details.is-style-pew-knight-co-branded > summary:before { display: flex; background-image: url(%s); width: 183px; height: 35px; content: ""; background-repeat: no-repeat; background-size: contain; background-position: center;} .wp-block-details.is-style-pew-knight-co-branded > summary:after { width: 100%% !important; flex-shrink: 1; } .wp-block-details.is-style-pew-knight-co-branded > summary { text-indent: -9999px; }',
			esc_url( $logo_url_light )
		);
		$logo_dark_css  = self::get_dark_scheme_css(
			array(
				'.wp-block-details.is-style-pew-knight-co-branded > summary:before' => wp_sprintf( 'background-image: url(%s);', esc_url( $logo_url_dark ) ),
				'.wp-block-details.is-style-pew-knight-co-branded > summary:after' => 'color: #fff;',
			)
		);

		register_block_style(
			$this->block_name,
			array(
				'name'         => 'pew-knight-co-branded',
				'label'        => 'Knight Co-Branded',
				'inline_style' => self::get_new_icon_styles( 'pew-knight-co-branded', 'right' ) . $logo_light_css . $logo_dark_css,
			)
		);
	}

	/**
	 * Render the block with Interactivity API directives.
	 *
	 * @hook render_block
	 * @param string   $block_content The block content.
	 * @param array    $block         The block.
	 * @param WP_Block $block_obj     The block object.
	 * @return string The filtered block content.
	 */
	public function render( $block_content, $block, $block_obj ) {
		if ( 'core/details' !== $block['blockName'] ) {
			return $block_content;
		}

		$close_when_focus_lost = $block['attrs']['closeWhenFocusLost'] ?? false;
		$className             = $block['attrs']['className'] ?? ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Gutenberg block attribute key.
		$is_knight_style       = str_contains( $className, 'is-style-pew-knight-co-branded' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Gutenberg block attribute key.
		$has_entity_iframe     = (bool) preg_match( '/wp-block-prc-block-entity-as-iframe/', $block_content );

		if ( ! $close_when_focus_lost && ! $is_knight_style && ! $has_entity_iframe ) {
			return $block_content;
		}

		wp_enqueue_script_module( $this->view_script_handle );

		$processor = new WP_HTML_Tag_Processor( $block_content );

		if ( $processor->next_tag( array( 'tag_name' => 'details' ) ) ) {
			$initial_open = null !== $processor->get_attribute( 'open' );

			$needs_interactive = $close_when_focus_lost || $is_knight_style || $has_entity_iframe;

			if ( $needs_interactive ) {
				$processor->set_attribute( 'data-wp-interactive', 'core/details' );

				$context = array();
				if ( $close_when_focus_lost || $is_knight_style ) {
					$context['closeWhenFocusLost'] = $close_when_focus_lost;
				}
				if ( $is_knight_style ) {
					$context['knightCollectionUrl'] = self::PEW_KNIGHT_COLLECTION_URL;
				}
				if ( $has_entity_iframe ) {
					$context['isOpen'] = $initial_open;
				}
				$processor->set_attribute( 'data-wp-context', wp_json_encode( $context ) );

				if ( $close_when_focus_lost ) {
					$processor->set_attribute( 'data-wp-on-document--click', 'actions.handleOutsideClick' );
				}
			}

			if ( $has_entity_iframe ) {
				$processor->set_attribute( 'data-wp-on--toggle', 'actions.syncDetailsOpenFromToggle' );
				$processor->set_attribute( 'data-wp-watch---sync-entity-iframes', 'callbacks.syncEntityIframeWithDetails' );
			}

			$needs_summary_attrs = $has_entity_iframe || $is_knight_style;
			if ( $needs_summary_attrs && $processor->next_tag( array( 'tag_name' => 'summary' ) ) ) {
				if ( $has_entity_iframe ) {
					$processor->set_attribute( 'data-wp-on--pointerenter', 'callbacks.prefetchEntityIframeOnSummaryPointer' );
				}
				if ( $is_knight_style ) {
					$processor->set_attribute( 'data-wp-on--click', 'actions.handleSummaryClick' );
				}
			}
		}

		return $processor->get_updated_html();
	}

	/**
	 * Filters the core/details block output to remove errant <a/> tags that may be
	 * added when copy/pasting from Word doc.
	 *
	 * @hook render_block
	 * @param string   $block_content The block content.
	 * @param array    $block         The block.
	 * @param WP_Block $block_obj   The block object.
	 * @return string The filtered block content.
	 */
	public function filter_details_output( $block_content, $block, $block_obj ) {
		if ( $this->block_name === $block['name'] ) {
			// If there are <a>...</a> tags like this with no properties whatsoever we need to remove the a tags but keep the text.
			$block_content = preg_replace( '/<a\s*>([^<]*)<\/a>/', '$1', $block_content );
		}
		return $block_content;
	}

	/**
	 * Register the block's editor assets.
	 *
	 * @hook enqueue_block_editor_assets
	 */
	public function register_editor_assets() {
		wp_enqueue_script( $this->editor_script_handle );
	}
}
