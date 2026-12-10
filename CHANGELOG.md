# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the module uses
[semantic versioning](https://semver.org/).

## [2.5.0] - 2026-12-10

### Added

- **Menu bar position**: the entries of the menu bar start in line with the page content or stand in the centre.
- A fresh install starts the menu with up to 7 top-level categories of the shop, each with a panel of its
  subcategories; a shop that already has menu entries keeps them.

### Changed

- The menu bar lines up with the page container of a theme that sets `--container` and `--gutter`, takes the
  theme's background, and underlines the entry of the current page. The open entry is underlined by one line that
  slides between the entries, as in the row look.
- Panels and dropdowns of the menu bar use the theme's medium radius and shadow and open a few pixels under the
  bar.
- The category part of a theme's phone drawer is drawn in both looks of the menu; its styles moved to
  `views/css/drawer.css`.
- Installing the module keeps a look of the menu set before the install, e.g. by a theme.

### Fixed

- The menu button of the bar below 992 px looks like the entries of the bar instead of a bordered box.
- The lists of the menu drawer keep their side padding in a theme that resets lists in its header, and a link
  with an icon starts at the left edge.

## [2.4.1] - 2026-12-09

### Changed

- The recommended product card in the category row panel keeps its height and stays in view while the category
  columns scroll.

## [2.4.0] - 2026-12-06

### Changed

- The category row panel ends above the bottom of the window: what does not fit scrolls inside the panel, without
  scrolling the page, and the panel carries `data-scroll-panel` for a theme that fades scrolled edges.
- Tabs of the category row keep their width; a row wider than the window scrolls sideways and the side with more
  tabs behind it fades.

## [2.3.1] - 2026-12-06

### Fixed

- The Polish and English catalogues carry "See all", the label themes give the column link in the tabs layout of
  the category panel.
- The Polish and English catalogues carry the message shown when there is no panel from an earlier version to move.

## [2.3.0] - 2026-12-04

### Added

- The motion of the category row panel is set by custom properties on the row: `--m4p-mm-duration`,
  `--m4p-mm-ease` (opening), `--m4p-mm-duration-out`, `--m4p-mm-ease-out` (closing) and `--m4p-mm-shift` (above 0
  the panel slides in from above by that distance instead of unrolling). `row.css` holds the defaults, so a theme
  can give the panel the motion of its own popovers. With reduced motion the panel only fades.

## [2.2.1] - 2026-11-27

### Changed

- "Clear cache" in Advanced Parameters › Performance also empties the menu cache, so the menu is built again with
  the shop's current images and settings.

## [2.2.0] - 2026-11-27

### Added

- The category row has its own stylesheet, `views/css/row.css`, loaded only with "Look of the menu → Category row":
  the row, the panel, the recommended product and the category part of the phone drawer look complete on any theme.
  Colours, fonts and radii follow the theme's custom properties (`--accent`, `--text`, `--bg`, `--font-body`,
  `--r-md` and others) with neutral fallbacks.
- Below 720px the panel shows its groups and the recommended product one under another.

### Changed

- Without m4p_core the recommended product shows its price to every visitor whose customer group sees prices, guests
  included; with m4p_core the sales model decides, as before.

## [2.1.4] - 2026-11-27

### Added

- With the m4p_core module 1.25.0 or later, a category image size the shop has not generated yet (for example
  after enabling a theme with its own image types) is generated on the first view of the menu.

## [2.1.3] - 2026-11-25

### Changed

- "Add" of the recommended product carries `data-delay-replay` for themes that load their scripts after the first
  interaction.

## [2.1.2] - 2026-11-25

### Changed

- The recommended product in the category panel and the category images in the phone drawer come as WebP when the
  shop generates WebP thumbnails, with the JPEG as the fallback.

## [2.1.1] - 2026-11-24

### Changed

- The category image in the phone drawer is the category thumbnail; without one, the cover.

## [2.1.0] - 2026-11-19

### Added

- Prices in the panel follow the m4p_core "Sales model": in the consumer view visitors see gross prices without logging in.
- A second look of the menu, the category row: entries with a panel open one full-width shell, the
  other entries stand at the end of the row as links. Chosen in the module configuration.
- In a panel of the category row: a link to the whole category with its number of products, the
  subcategories with their number of products and their first products, a recommended product
  with photo, reference, pack, price or a login link, quantity and an add-to-cart button, and
  links under it.
- Per entry in **Design → Mega menu**: number of products, products listed under each group,
  recommended product picked by name or reference (the first product with a photo when none is
  picked), the line above it per language, and links under it with label, address and icon.
- Settings for the product features that hold the pack and the unit of the recommended product.
- The phone drawer part of the category row as `{widget name='m4p_megamenu' m4p_variant='drawer'}`
  and `m4p_variant='drawer-levels'`.
- Motion of the category row: one shell whose height follows the open panel, content that drifts
  away from the pointer, one underline moving between the tabs, a clipped close, cross-fades only
  with `prefers-reduced-motion`.
- `m4p_core` settings `HEADER_SCRIM` (dimmed page under an open panel) and `MEGA_PROMO`
  (recommended product) are read when present.

### Changed

- The entry badge uses the theme's small radius `--r-sm` (4 px by default).

### Fixed
- The panel closes when the pointer leaves the header onto the dimmed page, after the same close delay.

## [2.0.1] - 2026-10-28

### Changed

- A panel fades in and out at both ends of the hover, and respects
  `prefers-reduced-motion`.

## [2.0.0] - 2026-10-16

### Added

- The module manages the whole shop menu: the bar, its panels and the mobile drawer, rendered on
  the storefront by the module itself.
- Menu entries in their own tables, with a tree of three levels: bar, column, link.
- Entry types: category, CMS page, CMS category, product, brand, supplier, all brands, all
  suppliers, link and heading without a link.
- Per entry: icon, badge, subtitle, customer groups, dates, desktop or mobile, panel layout, new
  tab and `nofollow`.
- Label, subtitle, address and badge text per language.
- A column can take its entries from the catalogue – subcategories of a category, pages of a CMS
  category or products of a category – with a limit.
- A promo block per panel: heading, text, button, address, image and dates.
- Three panel layouts, `classic`, `split` and `tabs`, chosen per entry and overridable by a theme.
  In `tabs` the columns become a rail of sections and the panel shows one section at a time, picked
  by hover or by the arrow keys.
- Subtitles taken from the catalogue: a category entry can carry its description, additional
  description or meta description, a product entry its short description or meta description. Tags
  are removed and the text is cut to 160 characters, and a subtitle entered in the editor is kept.
- Back office: a menu editor under **Design → Mega menu** with drag and drop, an icon picker with
  names and a filter, and per-language fields.
- Import of an existing `ps_mainmenu` menu, including its own links, and a one-click unhook of
  `ps_mainmenu` that leaves it installed.
- Storefront settings: the hook the menu is drawn on, opening on hover or click, open and close
  delays, animation and panel width.
- `{widget name='m4p_megamenu'}` for a theme whose header calls none of the menu hooks.
- Front templates for every part of the menu, overridable from a theme.
- Both the stored slug and the ready SVG on every node, `icon` and `icon_svg`, so a theme override
  draws the icon from its own set while the module's templates keep drawing it from the built-in
  one.
- Keyboard support on the bar: arrows, `Home`, `End`, down into a panel, `Esc` out; the drawer
  keeps focus inside and locks page scrolling.
- `aria-current` on the entry pointing at the page being shown.
- A payload cached per shop, language and customer groups in `m4p_menu_cache`, emptied when the
  menu changes or an object it points at does.
- Two hooks for other modules: `actionM4pMenuPayload` and `displayM4pMenuPanelZone`.
- An action that adds missing tables, hooks and the back-office page on a shop whose files are
  newer than its database.
- English and Polish catalogues for the back office and the storefront.
- 65 built-in icons from [Lucide](https://lucide.dev) as SVG markup inside the module, with their
  ISC and MIT notices in `LICENSE.lucide`.

### Changed

- The storefront gets the menu as HTML from the server; the script only opens and closes it.
- Colours and shapes read the theme's custom properties, with fallbacks scoped to the menu root.
- The module works without `ps_mainmenu`; it imports its menu and replaces it.
- Every string goes through `trans()`, including the messages the editor shows.
- The module is licensed under MIT, with the author set to Modules4Presta.

### Removed

- The storefront panel built in the browser from `window.MEGA_CONFIG`, together with
  `MEGA_DATA`, `m4pCatalogUrl` and the `M4P_MEGAMENU_RENDER` setting. A theme that draws the menu
  itself reads `window.M4P_MENU` instead.
- The single-page configuration form of 1.x; the menu is edited in **Design → Mega menu**.

## [1.0.0] - 2026-07-08

### Added

- Per-category mega panel: columns with an icon, a heading and subcategory links, plus a banner.
- Back-office page for picking the categories and building their panels.
- `window.MEGA_CONFIG`, `window.MEGA_DATA` and `window.m4pCatalogUrl` for the theme.
