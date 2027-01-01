# @prc/block-library

## 4.9.1

### Patch Changes

- 7d551f2: A block bit that is disabled in Settings no longer renders. Before, its saved text stayed on the page (an icon bit could show as `%icon%`), and also showed in excerpts, Markdown, email, Apple News and print tables of contents. Saved post content does not change.
- fc4f4ee: PRC Shared now provides the helpers that parse block content without disabled block bits and that expand synced patterns, block patterns and template parts. Quiz Builder, Apple News, Email Builder and Block Library use them.

## 4.9.0

### Minor Changes

- 8e184b4: Add the `prc-block/audience-paths` block, a grid of linked cards that routes each kind of reader to the right page. It is a port of the `docspress/audience-paths` block.

### Patch Changes

- e29f5ce: Audience Paths tiles now keep the block's text color instead of turning link blue, or purple once visited (PRC-1457).
- 6e2d3e1: Pages render a little faster on the server. Blocks that are not sticky skip the sticky-support HTML pass, and post content is no longer parsed a second time to look for story items. The rendered HTML does not change.
- 4bfe0b9: Group blocks are no longer Interactivity API roots, so the server no longer processes directives for all the markup inside every group. Interactive blocks inside groups still render their server state. Show more now declares Interactivity API support itself. The parent title on a multi-part report chapter writes its part label on the server.
- 419745f: Dark-mode styles now follow the site's dark-mode toggle, not only the visitor's OS setting. Before, a visitor with a dark OS who chose light mode still saw dark quiz answers, dark-mode icons, carets, logos, menus, the help center panel, and print view buttons. The toggle now marks the page with `data-color-scheme`, applies the stored choice before first paint, and the editor's Dark Mode Preview does the same in the canvas. World maps and the network diagram also follow the toggle. The print view's dark backdrop no longer turns white once pagination finishes.
- 2224b5e: Document that `core/group` is no longer an Interactivity API root and that blocks with server-evaluated directives must declare interactivity themselves.
- 71515fc: Saved form drafts now keep Select and Radio choices and show them again. Choosing a Select option no longer replaces the field's label in form emails and response logs.
- 16c0dd1: The Input Range Field block now keeps the Min Value, Max Value, Step, and slider value that producers set. Before, the editor reset them to the defaults (0, 100, 1, and 50) after a reload.
- 5f31e1c: The Step setting of the Input Range Field block now keeps the number you type. Before, 5 became 5.1.
- eced9ea: The Input Textarea Field block now keeps the Max Length, Min Length, Rows, and Cols values that producers set. Before, the editor reset them to the defaults (for example, a 5,000 character limit went back to 1,000). Fixes PRC-1458.
- e50f769: The Range field's current value now shows on the front end and follows the slider inside a form. The slider also starts at its saved value.
- 9c9ff83: The Select field's Disabled setting is now saved and applied on the front end. Posts where it was turned on before need it turned on again.
- 5c42d63: A closed Select now shows the label of the chosen option ("South"), not its stored value ("south"). The submitted value does not change.

## 4.8.5

### Patch Changes

- e0549a7: The Input Text Field and Textarea blocks now take their border, radius, padding, and font size from the theme's text input styles, so Global Styles changes apply to them. Date and time inputs keep the same look.

## 4.7.0

### Minor Changes

- 936ee90: Image blocks have a new Sharing toggle. When it is on, visitors see a share button in the image's lower-right corner on hover. The button opens Facebook, X, Threads, Bluesky, and Download options. Shared links point to the page, and the social card shows that image.

### Patch Changes

- 1d96db5: These plugins now require the renamed PRC Shared plugin, `prc-shared`, instead of `prc-scripts`.
- f8730c1: PRC Shared now loads the shared PRC primitives library for every PRC plugin when the plugins run outside PRC Platform. Plugins no longer bundle their own copy, so standalone installs need PRC Shared active.
