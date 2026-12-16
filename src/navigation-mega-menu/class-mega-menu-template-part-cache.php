<?php
/**
 * Object cache for the template parts that mega menus render.
 *
 * @package PRC\Platform\Blocks
 */

namespace PRC\Platform\Blocks;

/**
 * A MenuFragment is the HTML that `block_template_part()` prints for one
 * mega menu slug, plus every side effect that render had on the request:
 *
 * - unique ID counters (`wp_unique_id()`, `wp_unique_prefixed_id()`), which
 *   name `wp-elements-N`, `wp-block-search__input-N`, and later mega menu IDs;
 * - enqueued scripts, styles, and script modules, and inline CSS or JS added
 *   to registered handles;
 * - block-supports CSS rules (layout and elements) in the style engine;
 * - Interactivity API state and config.
 *
 * A hit replays those effects, so the page is the same as a fresh render.
 * The counters at the start of the render are part of the key: a fragment is
 * reused only where the same IDs come next, and a hit advances the counters
 * by the same amount.
 *
 * A fragment is not cached when the render reads the request (logged-in
 * user, search query, the current menu item, block bindings), uses a block
 * outside CACHEABLE_BLOCKS, or has a side effect that cannot be replayed.
 * Those requests render as before.
 */
class Mega_Menu_Template_Part_Cache {

	/**
	 * Object cache group. Also the last_changed group bumped on invalidation.
	 */
	public const CACHE_GROUP = 'prc_mega_menu_parts';

	/**
	 * Bump to drop every cached fragment when the stored shape changes.
	 */
	public const CACHE_VERSION = '1';

	/**
	 * Response header that reports hit, miss, and bypass counts.
	 */
	public const HEADER = 'X-PRC-Mega-Menu-Cache';

	/**
	 * Store names whose rules are block-supports CSS.
	 */
	private const STYLE_STORE = 'block-supports';

	/**
	 * Block types whose output depends only on the template part, the
	 * site, and the checks in is_cacheable_request() and marks_current_item().
	 */
	public const CACHEABLE_BLOCKS = array(
		'core/block',
		'core/button',
		'core/buttons',
		'core/column',
		'core/columns',
		'core/group',
		'core/heading',
		'core/html',
		'core/list',
		'core/list-item',
		'core/navigation',
		'core/navigation-link',
		'core/navigation-submenu',
		'core/paragraph',
		'core/search',
		'core/separator',
		'core/spacer',
		'core/template-part',
		'prc-block/grid-column',
		'prc-block/grid-controller',
		'prc-block/taxonomy-list',
		'prc-block/taxonomy-list-link',
	);

	/**
	 * Post types whose saves change what a menu template part renders.
	 */
	public const SOURCE_POST_TYPES = array( 'wp_template_part', 'wp_navigation', 'wp_block', 'wp_global_styles' );

	/**
	 * Hit, miss, and bypass counts for this request.
	 *
	 * @var array<string, int>
	 */
	private static array $stats = array(
		'hit'    => 0,
		'miss'   => 0,
		'bypass' => 0,
	);

	/**
	 * Blocks seen by the active capture.
	 *
	 * @var array{blocks: array<int, array{name: string, has_content: bool}>, nav_ids: array<int, int>, nav_urls: array<int, string>, reads_request: bool}|null
	 */
	private static ?array $capture = null;

	/**
	 * Register invalidation hooks.
	 *
	 * @param object|null $loader Plugin loader.
	 * @return void
	 */
	public static function register( $loader = null ): void {
		if ( null === $loader ) {
			return;
		}
		$loader->add_action( 'clean_post_cache', self::class, 'invalidate_for_post', 10, 2 );
		$loader->add_action( 'wp_update_nav_menu', self::class, 'invalidate' );
		$loader->add_action( 'switch_theme', self::class, 'invalidate' );
	}

	/**
	 * Drop every fragment on this site.
	 *
	 * @return void
	 */
	public static function invalidate(): void {
		wp_cache_set_last_changed( self::CACHE_GROUP );
	}

	/**
	 * Drop every fragment when a template part, navigation, synced pattern, or global styles post changes.
	 *
	 * @hook clean_post_cache
	 * @param int           $post_id Post ID.
	 * @param \WP_Post|null $post    Post object.
	 * @return void
	 */
	public static function invalidate_for_post( $post_id, $post = null ): void {
		$post_type = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post_id );
		if ( in_array( $post_type, self::SOURCE_POST_TYPES, true ) ) {
			self::invalidate();
		}
	}

	/**
	 * The HTML `block_template_part( $slug )` prints, from the cache when possible.
	 *
	 * @param string $slug Template part slug.
	 * @return string
	 */
	public static function render( string $slug ): string {
		if ( ! self::is_cacheable_request() ) {
			return self::bypass( $slug );
		}

		$base_key = self::base_key( $slug );
		$meta     = wp_cache_get( 'meta_' . $base_key, self::CACHE_GROUP );

		if ( is_array( $meta ) ) {
			if ( ! empty( $meta['uncacheable'] ) || self::marks_current_item( $meta ) ) {
				return self::bypass( $slug );
			}
			$counters = self::read_counters();
			if ( null === $counters ) {
				return self::bypass( $slug );
			}
			$entry = wp_cache_get( self::entry_key( $base_key, $counters, $meta['prefixes'] ), self::CACHE_GROUP );
			if ( is_array( $entry ) && self::CACHE_VERSION === ( $entry['version'] ?? null ) ) {
				self::replay( $entry );
				self::count( 'hit' );
				return $entry['html'];
			}
		}

		return self::render_and_store( $slug, $base_key );
	}

	/**
	 * Whether this request may read and write fragments.
	 *
	 * @return bool
	 */
	public static function is_cacheable_request(): bool {
		$cacheable = '' !== self::build_sha()
			&& ! is_admin()
			&& ! wp_doing_ajax()
			&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			&& ! is_user_logged_in()
			&& ! is_preview()
			&& ! is_customize_preview()
			&& '' === (string) get_query_var( 's' )
			&& empty( get_query_var( 'taxonomyLink' ) );

		/**
		 * Filters whether mega menu template parts may come from the object cache.
		 *
		 * @param bool $cacheable Whether this request may use the cache.
		 */
		return (bool) apply_filters( 'prc_mega_menu_template_part_cache_enabled', $cacheable );
	}

	/**
	 * Whether a core navigation link in the fragment would mark the current page.
	 *
	 * Mirrors the `$is_active` checks in core's navigation-link and
	 * navigation-submenu render callbacks.
	 *
	 * @param array $meta Fragment meta.
	 * @return bool
	 */
	public static function marks_current_item( array $meta ): bool {
		$queried_id = (int) get_queried_object_id();
		if ( $queried_id > 0 && in_array( $queried_id, $meta['nav_ids'] ?? array(), true ) ) {
			return true;
		}
		if ( is_post_type_archive() && ! empty( $meta['nav_urls'] ) ) {
			$queried = get_queried_object();
			$archive = $queried instanceof \WP_Post_Type ? get_post_type_archive_link( $queried->name ) : false;
			if ( is_string( $archive ) && in_array( $archive, $meta['nav_urls'], true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Key for everything that names one version of a template part.
	 *
	 * @param string $slug Template part slug.
	 * @return string
	 */
	public static function base_key( string $slug ): string {
		return md5(
			implode(
				'|',
				array(
					self::CACHE_VERSION,
					self::build_sha(),
					get_stylesheet(),
					$slug,
					determine_locale(),
					'decoded' === get_post_type() ? 'decoded' : '',
					wp_cache_get_last_changed( self::CACHE_GROUP ),
					wp_cache_get_last_changed( 'terms' ),
				)
			)
		);
	}

	/**
	 * Deployed commit. Empty on the local dev-env, where code changes without a deploy.
	 *
	 * @return string
	 */
	private static function build_sha(): string {
		return defined( 'PRC_PLATFORM_BUILD_SHA' ) ? (string) \PRC_PLATFORM_BUILD_SHA : '';
	}

	/**
	 * Key for one fragment: the template part plus the counters it starts from.
	 *
	 * @param string             $base_key Base key.
	 * @param array              $counters Counters from read_counters().
	 * @param array<int, string> $prefixes Prefixed counters the fragment uses.
	 * @return string
	 */
	public static function entry_key( string $base_key, array $counters, array $prefixes ): string {
		$start = array( '' => $counters['id'] );
		foreach ( $prefixes as $prefix ) {
			$start[ 'p:' . $prefix ] = $counters['prefixed'][ $prefix ] ?? 0;
		}
		return 'entry_' . md5( $base_key . '|' . wp_json_encode( $start ) );
	}

	/**
	 * Current values of the `wp_unique_id()` and `wp_unique_prefixed_id()` counters.
	 *
	 * @return array{id: int, prefixed: array<string, int>}|null Null when the counters cannot be read.
	 */
	public static function read_counters(): ?array {
		try {
			$id_vars       = ( new \ReflectionFunction( 'wp_unique_id' ) )->getStaticVariables();
			$prefixed_vars = ( new \ReflectionFunction( 'wp_unique_prefixed_id' ) )->getStaticVariables();
		} catch ( \ReflectionException $e ) {
			return null;
		}
		if ( ! array_key_exists( 'id_counter', $id_vars ) || ! array_key_exists( 'id_counters', $prefixed_vars ) ) {
			return null;
		}
		$id       = $id_vars['id_counter'] ?? 0;
		$prefixed = $prefixed_vars['id_counters'] ?? array();
		if ( ! is_int( $id ) || ! is_array( $prefixed ) ) {
			return null;
		}
		return array(
			'id'       => $id,
			'prefixed' => $prefixed,
		);
	}

	/**
	 * Watch each block in the template part render.
	 *
	 * @hook render_block
	 * @param string $block_content Rendered block.
	 * @param array  $block         Parsed block.
	 * @return string
	 */
	public static function observe_block( $block_content, $block ) {
		if ( null === self::$capture || ! is_array( $block ) ) {
			return $block_content;
		}
		$name  = (string) ( $block['blockName'] ?? '' );
		$attrs = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();

		self::$capture['blocks'][] = array(
			'name'        => $name,
			'has_content' => '' !== trim( (string) $block_content ),
		);

		if ( '' !== $name && ! in_array( $name, self::CACHEABLE_BLOCKS, true ) ) {
			self::$capture['reads_request'] = true;
		}
		$is_navigation_link = in_array( $name, array( 'core/navigation-link', 'core/navigation-submenu' ), true );
		if ( ! empty( $attrs['metadata']['bindings'] ) && ! self::has_cacheable_bindings( $attrs['metadata']['bindings'], $is_navigation_link ) ) {
			self::$capture['reads_request'] = true;
		}
		if ( ! empty( $attrs['isChapter'] ) ) {
			self::$capture['reads_request'] = true;
		}
		if ( $is_navigation_link ) {
			if ( ! empty( $attrs['id'] ) ) {
				self::$capture['nav_ids'][] = (int) $attrs['id'];
			}
			if ( ! empty( $attrs['url'] ) && is_string( $attrs['url'] ) ) {
				self::$capture['nav_urls'][] = $attrs['url'];
			}
		}
		return $block_content;
	}

	/**
	 * Whether a block's bindings resolve the same way on every request.
	 *
	 * Core binds taxonomy navigation links to `core/term-data`, which reads
	 * the term named by the link's own `id`. The `terms` last_changed in the
	 * key covers that. Every other source (post data, post meta, pattern
	 * overrides, plugin sources) can read the current post or request.
	 *
	 * @param mixed $bindings           The block's metadata.bindings.
	 * @param bool  $is_navigation_link Whether the block is a navigation link or submenu.
	 * @return bool
	 */
	private static function has_cacheable_bindings( $bindings, bool $is_navigation_link ): bool {
		if ( ! $is_navigation_link || ! is_array( $bindings ) ) {
			return false;
		}
		foreach ( $bindings as $binding ) {
			if ( ! is_array( $binding ) || 'core/term-data' !== ( $binding['source'] ?? '' ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Render without the cache.
	 *
	 * @param string $slug Template part slug.
	 * @return string
	 */
	private static function render_uncached( string $slug ): string {
		ob_start();
		block_template_part( $slug );
		return (string) ob_get_clean();
	}

	/**
	 * Render without the cache and count it.
	 *
	 * @param string $slug Template part slug.
	 * @return string
	 */
	private static function bypass( string $slug ): string {
		self::count( 'bypass' );
		return self::render_uncached( $slug );
	}

	/**
	 * Render, record the side effects, and store the fragment when it is safe to replay.
	 *
	 * @param string $slug     Template part slug.
	 * @param string $base_key Base key.
	 * @return string
	 */
	private static function render_and_store( string $slug, string $base_key ): string {
		$counters_before = self::read_counters();
		$state_before    = self::read_interactivity_data();
		if ( null === $counters_before || null === $state_before || null !== self::$capture ) {
			return self::bypass( $slug );
		}

		$assets_before = self::snapshot_assets();
		self::$capture = array(
			'blocks'        => array(),
			'nav_ids'       => array(),
			'nav_urls'      => array(),
			'reads_request' => false,
		);
		add_filter( 'render_block', array( self::class, 'observe_block' ), PHP_INT_MAX, 2 );
		try {
			$html = self::render_uncached( $slug );
		} finally {
			remove_filter( 'render_block', array( self::class, 'observe_block' ), PHP_INT_MAX );
			$capture       = self::$capture;
			self::$capture = null;
		}

		self::count( 'miss' );

		$counters_after = self::read_counters();
		$state_after    = self::read_interactivity_data();
		$assets_after   = self::snapshot_assets();

		$entry = null;
		if ( ! $capture['reads_request'] && null !== $counters_after && null !== $state_after ) {
			$entry = self::build_entry( $html, $capture, $counters_before, $counters_after, $assets_before, $assets_after, $state_before, $state_after );
		}

		$meta = array(
			'uncacheable' => null === $entry,
			'prefixes'    => null === $entry ? array() : array_keys( $entry['counters']['prefixed'] ),
			'nav_ids'     => array_values( array_unique( $capture['nav_ids'] ) ),
			'nav_urls'    => array_values( array_unique( $capture['nav_urls'] ) ),
		);
		if ( null === $entry ) {
			// Some side effects depend on what rendered earlier on the page, so try again within the hour.
			wp_cache_set( 'meta_' . $base_key, $meta, self::CACHE_GROUP, HOUR_IN_SECONDS );
		} else {
			wp_cache_set( 'meta_' . $base_key, $meta, self::CACHE_GROUP, DAY_IN_SECONDS );
		}

		if ( null !== $entry && ! self::marks_current_item( $meta ) ) {
			wp_cache_set( self::entry_key( $base_key, $counters_before, $meta['prefixes'] ), $entry, self::CACHE_GROUP, DAY_IN_SECONDS );
		}

		return $html;
	}

	/**
	 * Build the stored fragment, or null when a side effect cannot be replayed.
	 *
	 * @param string $html            Rendered HTML.
	 * @param array  $capture         Blocks seen during the render.
	 * @param array  $counters_before Counters before the render.
	 * @param array  $counters_after  Counters after the render.
	 * @param array  $assets_before   Asset snapshot before the render.
	 * @param array  $assets_after    Asset snapshot after the render.
	 * @param array  $state_before    Interactivity data before the render.
	 * @param array  $state_after     Interactivity data after the render.
	 * @return array|null
	 */
	private static function build_entry( string $html, array $capture, array $counters_before, array $counters_after, array $assets_before, array $assets_after, array $state_before, array $state_after ): ?array {
		$prefixed = array();
		foreach ( $counters_after['prefixed'] as $prefix => $value ) {
			$delta = (int) $value - (int) ( $counters_before['prefixed'][ $prefix ] ?? 0 );
			if ( $delta < 0 ) {
				return null;
			}
			if ( $delta > 0 ) {
				$prefixed[ (string) $prefix ] = $delta;
			}
		}
		ksort( $prefixed );
		$id_delta = $counters_after['id'] - $counters_before['id'];
		if ( $id_delta < 0 ) {
			return null;
		}

		$assets = self::diff_assets( $assets_before, $assets_after, $capture['blocks'] );
		if ( null === $assets ) {
			return null;
		}

		$state  = self::diff_recursive( $state_after['state'], $state_before['state'] );
		$config = self::diff_recursive( $state_after['config'], $state_before['config'] );
		if ( ! self::is_plain_data( $state ) || ! self::is_plain_data( $config ) ) {
			return null;
		}

		return array(
			'version'     => self::CACHE_VERSION,
			'html'        => $html,
			'counters'    => array(
				'id'       => $id_delta,
				'prefixed' => $prefixed,
			),
			'assets'      => $assets,
			'style_rules' => self::collect_style_rules( $html ),
			'state'       => $state,
			'config'      => $config,
		);
	}

	/**
	 * Apply a stored fragment's side effects to this request.
	 *
	 * @param array $entry Stored fragment.
	 * @return void
	 */
	private static function replay( array $entry ): void {
		for ( $i = 0; $i < $entry['counters']['id']; $i++ ) {
			wp_unique_id();
		}
		foreach ( $entry['counters']['prefixed'] as $prefix => $delta ) {
			for ( $i = 0; $i < $delta; $i++ ) {
				wp_unique_prefixed_id( (string) $prefix );
			}
		}

		foreach ( $entry['assets']['scripts'] as $handle ) {
			wp_enqueue_script( $handle );
		}
		foreach ( $entry['assets']['styles'] as $handle ) {
			wp_enqueue_style( $handle );
		}
		foreach ( $entry['assets']['modules'] as $id ) {
			wp_enqueue_script_module( $id );
		}
		foreach ( $entry['assets']['inline'] as $inline ) {
			if ( 'style' === $inline['type'] ) {
				wp_add_inline_style( $inline['handle'], $inline['code'] );
			} elseif ( 'data' === $inline['type'] ) {
				$data = wp_scripts()->get_data( $inline['handle'], 'data' );
				wp_scripts()->add_data( $inline['handle'], 'data', ( is_string( $data ) ? $data : '' ) . $inline['code'] );
			} else {
				wp_add_inline_script( $inline['handle'], $inline['code'], $inline['type'] );
			}
		}

		foreach ( $entry['style_rules'] as $rule ) {
			if ( ! class_exists( $rule['store'] ) ) {
				continue;
			}
			$css_rule = $rule['store']::get_store( self::STYLE_STORE )->add_rule( $rule['selector'], $rule['group'] );
			if ( $css_rule ) {
				$css_rule->add_declarations( $rule['declarations'] );
			}
		}

		foreach ( $entry['state'] as $store_namespace => $state ) {
			wp_interactivity_state( (string) $store_namespace, $state );
		}
		foreach ( $entry['config'] as $store_namespace => $config ) {
			wp_interactivity_config( (string) $store_namespace, $config );
		}
	}

	/**
	 * Queues, inline code, and registered handles for scripts, styles, and script modules.
	 *
	 * @return array
	 */
	private static function snapshot_assets(): array {
		$scripts = wp_scripts();
		$styles  = wp_styles();

		$script_extras = array();
		foreach ( $scripts->registered as $handle => $dependency ) {
			$extra = array_intersect_key( (array) $dependency->extra, array_flip( array( 'before', 'after', 'data' ) ) );
			if ( array() !== $extra ) {
				$script_extras[ $handle ] = $extra;
			}
		}
		$style_extras = array();
		foreach ( $styles->registered as $handle => $dependency ) {
			if ( ! empty( $dependency->extra['after'] ) ) {
				$style_extras[ $handle ] = array( 'after' => $dependency->extra['after'] );
			}
		}

		return array(
			'scripts'            => $scripts->queue,
			'styles'             => $styles->queue,
			'modules'            => wp_script_modules()->get_queue(),
			'script_extras'      => $script_extras,
			'style_extras'       => $style_extras,
			'registered_scripts' => count( $scripts->registered ),
			'registered_styles'  => count( $styles->registered ),
		);
	}

	/**
	 * Assets a hit must enqueue, or null when the render changed assets in a way a hit cannot repeat.
	 *
	 * New queue entries are kept in render order. The handles of every block
	 * that rendered output are added too: on this request they may have been
	 * queued already, and WP_Block::render() queues them again on a request
	 * where they were not.
	 *
	 * @param array $before Snapshot before the render.
	 * @param array $after  Snapshot after the render.
	 * @param array $blocks Blocks seen during the render.
	 * @return array|null
	 */
	private static function diff_assets( array $before, array $after, array $blocks ): ?array {
		if ( $after['registered_scripts'] !== $before['registered_scripts'] || $after['registered_styles'] !== $before['registered_styles'] ) {
			return null;
		}
		foreach ( array( 'scripts', 'styles', 'modules' ) as $queue ) {
			if ( array() !== array_diff( $before[ $queue ], $after[ $queue ] ) ) {
				return null;
			}
		}

		$assets = array(
			'scripts' => array_values( array_diff( $after['scripts'], $before['scripts'] ) ),
			'styles'  => array_values( array_diff( $after['styles'], $before['styles'] ) ),
			'modules' => array_values( array_diff( $after['modules'], $before['modules'] ) ),
			'inline'  => array(),
		);

		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( $blocks as $block ) {
			if ( ! $block['has_content'] || '' === $block['name'] ) {
				continue;
			}
			$block_type = $registry->get_registered( $block['name'] );
			if ( ! $block_type ) {
				continue;
			}
			$assets['scripts'] = array_merge( $assets['scripts'], (array) $block_type->script_handles, (array) $block_type->view_script_handles );
			$assets['styles']  = array_merge( $assets['styles'], (array) $block_type->style_handles, (array) $block_type->view_style_handles );
			$assets['modules'] = array_merge( $assets['modules'], (array) $block_type->view_script_module_ids );
		}
		foreach ( array( 'scripts', 'styles', 'modules' ) as $queue ) {
			$assets[ $queue ] = array_values( array_unique( array_intersect( $assets[ $queue ], $after[ $queue ] ) ) );
		}

		foreach ( $after['script_extras'] as $handle => $extra ) {
			$old = $before['script_extras'][ $handle ] ?? array();
			foreach ( array( 'before', 'after' ) as $position ) {
				$added = self::appended_items( (array) ( $old[ $position ] ?? array() ), (array) ( $extra[ $position ] ?? array() ) );
				if ( null === $added ) {
					return null;
				}
				foreach ( $added as $code ) {
					$assets['inline'][] = array(
						'type'   => $position,
						'handle' => $handle,
						'code'   => $code,
					);
				}
			}
			$old_data = (string) ( $old['data'] ?? '' );
			$new_data = (string) ( $extra['data'] ?? '' );
			if ( $old_data !== $new_data ) {
				if ( ! str_starts_with( $new_data, $old_data ) ) {
					return null;
				}
				$assets['inline'][] = array(
					'type'   => 'data',
					'handle' => $handle,
					'code'   => substr( $new_data, strlen( $old_data ) ),
				);
			}
		}
		foreach ( $after['style_extras'] as $handle => $extra ) {
			$added = self::appended_items( (array) ( $before['style_extras'][ $handle ]['after'] ?? array() ), (array) $extra['after'] );
			if ( null === $added ) {
				return null;
			}
			foreach ( $added as $code ) {
				$assets['inline'][] = array(
					'type'   => 'style',
					'handle' => $handle,
					'code'   => $code,
				);
			}
		}
		foreach ( array_diff_key( $before['script_extras'], $after['script_extras'] ) + array_diff_key( $before['style_extras'], $after['style_extras'] ) as $removed ) {
			unset( $removed );
			return null;
		}

		return $assets;
	}

	/**
	 * Items appended to a list, or null when the list changed in another way.
	 *
	 * @param array $before List before.
	 * @param array $after  List after.
	 * @return array|null
	 */
	private static function appended_items( array $before, array $after ): ?array {
		$before = array_values( $before );
		$after  = array_values( $after );
		if ( array_slice( $after, 0, count( $before ) ) !== $before ) {
			return null;
		}
		$added = array_slice( $after, count( $before ) );
		foreach ( $added as $item ) {
			if ( ! is_string( $item ) ) {
				return null;
			}
		}
		return $added;
	}

	/**
	 * Block-supports CSS rules whose selectors name a class in the fragment.
	 *
	 * Rules are kept whether this render added them or an earlier block did,
	 * so a hit on a page without that earlier block still prints them.
	 *
	 * @param string $html Fragment HTML.
	 * @return array<int, array{store: string, selector: string, group: string, declarations: array<string, string>}>
	 */
	private static function collect_style_rules( string $html ): array {
		$classes   = array();
		$processor = new \WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag() ) {
			foreach ( $processor->class_list() ?? array() as $class_name ) {
				$classes[ $class_name ] = true;
			}
		}
		if ( array() === $classes ) {
			return array();
		}

		$rules = array();
		foreach ( array( 'WP_Style_Engine_CSS_Rules_Store', 'WP_Style_Engine_CSS_Rules_Store_Gutenberg' ) as $store_class ) {
			if ( ! class_exists( $store_class ) ) {
				continue;
			}
			foreach ( $store_class::get_store( self::STYLE_STORE )->get_all_rules() as $rule ) {
				$selector = (string) $rule->get_selector();
				if ( ! preg_match_all( '/\.(-?[_a-zA-Z][_a-zA-Z0-9-]*)/', $selector, $matches ) ) {
					continue;
				}
				if ( array() === array_intersect_key( array_flip( $matches[1] ), $classes ) ) {
					continue;
				}
				$rules[] = array(
					'store'        => $store_class,
					'selector'     => $selector,
					'group'        => method_exists( $rule, 'get_rules_group' ) ? (string) $rule->get_rules_group() : '',
					'declarations' => $rule->get_declarations()->get_declarations(),
				);
			}
		}
		return $rules;
	}

	/**
	 * Interactivity API state and config for every store namespace.
	 *
	 * @return array{state: array, config: array}|null Null when the data cannot be read.
	 */
	private static function read_interactivity_data(): ?array {
		if ( ! function_exists( 'wp_interactivity' ) ) {
			return null;
		}
		$api = wp_interactivity();
		try {
			$state  = ( new \ReflectionProperty( $api, 'state_data' ) )->getValue( $api );
			$config = ( new \ReflectionProperty( $api, 'config_data' ) )->getValue( $api );
		} catch ( \ReflectionException $e ) {
			return null;
		}
		if ( ! is_array( $state ) || ! is_array( $config ) ) {
			return null;
		}
		return array(
			'state'  => $state,
			'config' => $config,
		);
	}

	/**
	 * Keys of $after that are new or changed against $before, recursively.
	 *
	 * @param array $after  Data after.
	 * @param array $before Data before.
	 * @return array
	 */
	public static function diff_recursive( array $after, array $before ): array {
		$diff = array();
		foreach ( $after as $key => $value ) {
			if ( ! array_key_exists( $key, $before ) ) {
				$diff[ $key ] = $value;
			} elseif ( is_array( $value ) && is_array( $before[ $key ] ) ) {
				$sub = self::diff_recursive( $value, $before[ $key ] );
				if ( array() !== $sub ) {
					$diff[ $key ] = $sub;
				}
			} elseif ( $value !== $before[ $key ] ) {
				$diff[ $key ] = $value;
			}
		}
		return $diff;
	}

	/**
	 * Whether a value holds only scalars, nulls, and arrays.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_plain_data( $value ): bool {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! self::is_plain_data( $item ) ) {
					return false;
				}
			}
			return true;
		}
		return null === $value || is_scalar( $value );
	}

	/**
	 * Count a cache outcome and report the totals in a response header.
	 *
	 * @param string $outcome hit, miss, or bypass.
	 * @return void
	 */
	private static function count( string $outcome ): void {
		++self::$stats[ $outcome ];
		if ( ! headers_sent() ) {
			header(
				sprintf( '%s: hit=%d; miss=%d; bypass=%d', self::HEADER, self::$stats['hit'], self::$stats['miss'], self::$stats['bypass'] )
			);
		}
	}
}
