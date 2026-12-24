# Dark Mode Toggle

`prc-block/dark-mode-toggle`

A button block that lets visitors override their OS color-scheme preference for the current site. Flipping `color-scheme` on `<html>` swaps every `light-dark()` color token. It does not change `@media (prefers-color-scheme)`, which always reports the OS. So the toggle also sets a `data-color-scheme` attribute that non-color rules key off.

## How it works

- The block ships with `viewScriptModule` view code that uses the WordPress Interactivity API (namespace `prc-block/dark-mode-toggle`).
- On click, it sets `document.documentElement.style.colorScheme` to `only light` or `only dark` and sets `<html data-color-scheme="light|dark">`. Choosing "follow OS" clears both. The editor's `feature-dark-mode-preview` plugin does the same on the canvas iframe.
- The user's choice is persisted in `localStorage` under the key `prc-color-scheme-preference` (values: `light`, `dark`, or absent for "follow OS").
- An inline script at `wp_head` priority 1 applies the persisted preference before first paint, on every front-end page (including the print view), so there is no flash before hydration.
- On page load, an `init` callback re-applies the persisted preference and registers a `matchMedia` listener so the icon/label still react to OS-level changes when no override is set.

## Writing dark-mode styles that follow the toggle

- Colors: use `light-dark(<light>, <dark>)`. Do not use `@media (prefers-color-scheme: dark)` for colors.
- Non-color properties (`filter`, `background-image`, sizes): pair an OS fallback with the attribute. Wrap the prefixes in `:where()` so specificity does not change.

```scss
@media (prefers-color-scheme: dark) {
	:where(:root:not([data-color-scheme='light'])) .my-block img {
		filter: invert(1);
	}
}
:where(:root[data-color-scheme='dark']) .my-block img {
	filter: invert(1);
}
```

- JavaScript: use `getColorScheme()` / `subscribeToColorScheme()` or the `useColorScheme()` hook from `@prc/charting-utilities`, not `matchMedia('(prefers-color-scheme: dark)')`.

## Attributes

| Attribute    | Type    | Default      | Description                                                                       |
| ------------ | ------- | ------------ | --------------------------------------------------------------------------------- |
| `showLabel`  | boolean | `true`       | Show the text label next to the icon.                                             |
| `darkLabel`  | string  | `Dark mode`  | Label shown when the site is currently in light mode (clicking switches to dark). |
| `lightLabel` | string  | `Light mode` | Label shown when the site is currently in dark mode (clicking switches to light). |

## Block supports

Border (color, style, width) and border radius use `__experimentalBorder` with `supports.selectors` so generated classes and inline rules apply to the inner `<button>`, not only the wrapper. Background and text color supports target the same button. Padding uses the existing spacing support on the block root; editors can add horizontal/vertical padding on the button in the Site Editor / block settings.

## Caveats

- Requires a theme that already opts into `:root { color-scheme: light dark }` and uses `light-dark()` tokens (the PRC Design System theme does).
- Styles that still use a bare `prefers-color-scheme` query follow the OS, not the toggle. `tests/platform/e2e/color-scheme-parity.spec.ts` checks the known surfaces.
