# PRC Block Library (`@prc/block-library`)

This plugin registers the main set of PRC custom blocks and changes many WordPress core blocks. Editors use the blocks, and themes and other PRC plugins use its block names, PHP functions and hooks.

## Code map

- Bootstrap: `prc-block-library.php`, then `includes/class-plugin.php`
- Live blocks: `src/`. Changes to core blocks: the `src/core-*` folders. Old blocks: `deprecated/src/`.
- Features that apply to many blocks: `includes/block-visibility/`, `includes/custom-text-formats/`, `includes/interactivity-api/`, `includes/pagination/`, `includes/supports/`
- REST: `src/taxonomy-search/class-taxonomy-search.php`, `src/taxonomy-index-az-list/class-taxonomy-index-az-list.php`
- Abilities: `src/story-item/class-ai.php`
- WP-CLI: `src/core-tabs/class-core-tabs-migrate-cli.php`, `src/icon/class-icon-migrate-cli.php`, `deprecated/src/sub-title/class-sub-title-migrate-cli.php`
- Depends on: `prc-shared`, `prc-block-tables`. It uses `prc-print-engine` only when its class exists.
- Used by: `prc-interactive-features`, `prc-datasets`, `prc-religious-landscape-study`, `prc-religious-projections`, `prc-email-builder`, `prc-block-forms`, `prc-block-tables`, and `themes/prc-design-system/`

## Rules: do not break

- A new block needs two steps. `includes/class-plugin.php` finds `class-<folder name>.php` in each block folder, but you must also add `new My_Block( $this->get_loader() )` to `define_core_blocks()`, `define_prc_blocks()` or `define_deprecated_blocks()`. A folder that starts with `_` or `.` is skipped.
- Block PHP loads from `src/` only when the environment type is `local`. Other environments load it from `build` (build output, not in git). Block registration reads `build` everywhere. `src/core-tabs/util.php` and `src/core-dialog/util.php` also load from `build` everywhere, so build after you edit them.
- The `src/core-*` folders do not register blocks. Their block metadata files, such as `src/core-tabs/block.json`, are asset lists that `prc_block_library_manifest()` in `includes/utils.php` reads. The classes change `core/*` blocks with filters. In `register_block_type_args`, use `uses_context` and `provides_context`. The camelCase names have no effect.
- The five feature folders in `includes/` listed above are separate npm workspaces. The `build` script of this plugin does not build them. After you change one, build its own workspace, for example `npx turbo build --filter=@prc/block-library-supports`.
- Blocks in `deprecated/src/` stay registered for existing content. Do not remove them or rename their blocks. The `sub-title` folder registers `prc-block/subtitle`, without a hyphen. `prc-block/tabs` still renders through `deprecated/src/tabs/`.
- Some blocks cache markup for logged-out visitors. When you change story item markup, change `$cache_invalidate` in `src/story-item/class-story-item.php`. Add a block to `CACHEABLE_BLOCKS` in `src/navigation-mega-menu/class-mega-menu-template-part-cache.php` only if its output does not depend on the request.
- Other plugins call `create_dialog()` in `src/core-dialog/util.php`, `render_tabs()` in `src/core-tabs/util.php`, `Story_Item::bump_cache_version()` and `Core_Button::get_button_text()`. They also use the `prc_platform_breadcrumbs` filter. Keep these names and arguments.

## Test

- PHP: `npm run test:php -- prc-block-library` (needs a WordPress test install and database)
- Other PHP tests are standalone scripts. Run one at a time: `php tests/prc-block-library/phpunit/test-taxonomy-search-cache.php`
- JS unit: `npm run test -w @prc/block-library`
- E2E (dev-env must run): `npx playwright test tests/prc-block-library/e2e`
- Build: `npx turbo build --filter=@prc/block-library`
- Add a changeset (`npx changeset`) when you change source files.

## Docs

- Developer docs: `docs/plugins/prc-block-library/`
