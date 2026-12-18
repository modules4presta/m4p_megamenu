# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the module uses
[semantic versioning](https://semver.org/).

## [3.0.0] - 2026-12-18

### Added

- **Panel layouts**: a panel is built from rows of 12 grid units, columns of any width and blocks – links, category
  tree, brands, banner, formatted text, information pages, heading, and the blocks of the paid add-on
  `m4p_megamenupro` (products, recommended product, sales representative, downloads). Every layout is checked on save:
  unknown blocks, widths over 12 units and settings out of range are dropped, formatted text keeps only bold, italics,
  lists, paragraphs and safe links.
- **Panel templates**: five starting templates (category with a recommended product, category with brands, list of
  links, banner and links, help and contact). An entry bound to a template follows its changes and keeps its own
  versions of single blocks; deleting a template leaves its entries with a copy of the layout.
- The upgrade moves every panel to a layout: in the category row style a category panel is bound to "category with a
  recommended product" and keeps what differs (products under groups, counts, recommended product, its kicker, links
  under it); other panels and panels with a promo block get a layout of their own. The storefront output does not
  change.
- **Menu editor** in Design > Mega menu on the module page model: state tiles, the strip of bar entries in shop order
  with drag and drop and keyboard moves (Alt + arrows, move buttons), adding an entry by what it leads to with a
  search of the shop's categories, CMS pages, groups of pages, products, brands and suppliers, and a card per entry
  with a live preview of the bar, the start of the panel and the phone menu; the field in focus is highlighted in the
  preview. One save bar saves the whole bar at once and offers to discard the changes.
- Badges "sale" and "hot"; a badge without its own text shows its name in the visitor's language.
- **Panel builder** under the card of an entry with a panel: a palette of blocks grouped by navigation, products and
  content, the shop's templates with a map of their columns and the number of entries using them, and a canvas of rows
  and columns with a computer and a phone view. Rows start from layout presets; a column's width changes by dragging
  its edge, by the arrow keys on that edge or by the width control of its settings, never past 12 units in a row.
  Blocks are added by a click or by dragging from the palette or from "Add a block" at the bottom of each column,
  moved by dragging or with Alt + arrows (through the columns in reading order), and a deleted row, column or block
  can be brought back. A panel holds up to 6 rows, a row up to 12 columns, a column up to 8 blocks and 4 rows inside
  it, a panel up to 120 blocks.
- **Rows inside a column**: "Add a row" at the bottom of a column adds a row from a layout preset whose columns split
  the column into 12 units and hold blocks; it moves among the blocks of its column, its columns resize and take
  blocks by dragging, and it can be deleted and brought back. A layout keeps it in the `blocks` list of the column as
  `{"uid", "type": "row", "cols"}`; layouts without one stay as they are, a row inside such a row is dropped on save.
- **Adding a column to a full row**: the "+" button in the head of a row and of a row inside a column opens "Add a
  column" in its settings with the width of the new column and the columns it narrows: the widest column gives one
  unit at a time (the rightmost of equally wide ones), never below 1 unit; a new column as wide as the widest one
  shares the narrowing, so equal columns stay equal. The added column can be undone. Names on the canvas stay on one
  line and end with an ellipsis, the full name in the tooltip. Block cards show the real subcategories with their
  product counts, the chosen products, brands, files and pages. A side sheet holds the settings of the selected row,
  column or block, per-language texts with the language switch of the entry card, a formatted text editor that keeps
  what the shop keeps, and the devices a block shows on.
- Template binding in the builder: an entry bound to a template shows the template with its own versions of single
  blocks marked "Changed" and restorable; the layout of a template changes in "Edit the template" mode for every entry
  using it. An entry can be detached into its own copy, its own panel saved as a new template, or bound to a template
  after a confirmation that replaces its own layout.
- Under the last row of a panel a dashed area adds a row from a layout preset and a column to the last row: into its
  free units, or through "Add a column" when it is full.
- A template no entry uses can be deleted from the template list (needs the delete permission).
- Banner images upload to `img/m4p_megamenu/` (JPG, PNG, WebP or GIF up to 3 MB, the type checked from the file
  content), scaled to at most 1200 px wide and stored in every format of the shop's image settings.
- **Block types of other modules**: a module registers a panel block type on `actionM4pMegaMenuBlockTypes` (a class
  implementing `M4pMenuBlockType`: catalogue reads for the cached menu, what changes per page view, its storefront
  template) and adds data and texts to the editor on `actionM4pMegaMenuEditor`; its editor script registers how the
  block looks on the canvas and its settings in `window.M4pMenuPanelBlocks`. Without the paid add-on its blocks stay
  in the layouts, the palette lists them with a PRO mark, the canvas shows them locked with a link to the add-on
  ("Soon" while `M4pMenuExtensions::PRO_URL` is empty), and the storefront leaves them out. An `M4pMenuBlockExtender`
  in `extenders[type]` of the same hook reads more for a block of this module, changes its data and picks its
  template; the editor script adds settings of entries and free blocks in `window.M4pMenuParts`. Without the add-on
  the groups and dates of entries, links and banners and the tree display show locked in the editor, saved values
  still apply, and the category tree shows as columns without products.
- **Panels on the storefront** are drawn from the layout of the entry, in the category row, in the bar and in the
  phone drawer: one template per block type (`views/templates/front/blocks/`), a 12-unit grid with the column widths
  of the layout and a grid of its own for a row inside a column, columns one under another below 720px, and on a phone
  the blocks of the panel shown on a phone in reading order in the level of the entry, the blocks of a row inside a
  column at its place. The category tree shows the subcategories as columns (tabs, a list with a preview and products
  under groups with the paid add-on), on a phone as the rows of the drawer; brands show their logos; the banner serves
  its WebP and AVIF copies and shows only between its dates; formatted text is cleaned again on display.
- A panel of an entry that is not a category, or without a tree of the entry's own category, has a head linking to the
  entry; in the phone drawer the title of its level links to it.
- The data a theme gets in the data role carries every block with what it shows (README, For developers).
- A new category entry with a panel starts bound to the "Category with a recommended product" template.
- The menu cache is also emptied when a brand or CMS page a panel block shows changes, and is built again after six
  hours, measured by the database clock.
- Each link of a links block has its own visibility, set with the paid add-on in a collapsed "Visibility" section:
  active, computer and phone, customer groups and dates (an end before the start or a group that is gone is refused on
  save). The link list and the canvas card mark links that are hidden, on one device only, dated or for chosen groups;
  the storefront shows a link only while it is active, within its dates, to its groups and on its devices, and leaves
  out a block with no link left.
- **Look and behaviour** tab on the menu page with the role of the module, the hook, the look, the bar position, the
  panel width, the opening, its delays and animation, and the subtitles taken from the catalogue, in cards with their
  own save bar. Every value is checked against its list or range on the server. **Configure** in the module list opens
  this tab; the active tab is kept in the address.
- **Tools** tab:
  - **Backup**: the newest copy of the menu with its date, cause and number of entries, and **Restore the newest
    copy** (after a copy of the current menu, so restoring the newest copy again brings it back).
  - Export, import, the list of backups and unused banner images come from the paid add-on `m4p_megamenupro` through
    `actionM4pMegaMenuTools` (an `M4pMenuTools` with its cards, lists and actions); without it the tab shows them as
    one locked card with the PRO mark.
  - The cards of the add-on use the menu file format and the backups of this module:
    - **Export** of the menu of the shop as a JSON file (`m4p-megamenu-<shop>-<date>.json`): entries, templates and
      panel layouts with block versions, texts by language code, the shop objects the menu points at with their names
      per language, `link_rewrite`, product reference and file name, banner images and, optionally, the look and
      behaviour settings.
    - **Import** of such a file in two steps: a check that writes nothing (counts, objects found by id or by another
      key, objects and customer groups not found, languages missing on either side, banner images not on the shop),
      then a replace of the whole menu or an addition at the end of the bar, optionally with the settings. What needs
      a missing object is left out and listed; ids are mapped to this shop; the write goes through the same check and
      transaction as a save of the editor. A file over 5 MB, not JSON or of another format is refused with what to
      fix.
    - **Backups** in `var/modules/m4p_megamenu/backups/<id_shop>/`: made by hand or automatically before an import, a
      restore and a fill from another menu; the newest 20 automatic ones are kept. Download, restore (after a backup
      of the current menu) and delete (needs the delete permission).
    - **Unused banner images**: images of `img/m4p_megamenu/` that neither the menu of any shop nor a backup uses,
      with their formats and size, deleted by selection or all at once; an image uploaded in the last day stays off
      the list, as it may belong to a panel not saved yet.
  - Filling the menu from `ps_mainmenu` or from the 2.x panels (after a backup, with panel layouts), taking
    `ps_mainmenu` off the storefront and putting it back on the hooks it had, and adding missing tables, hooks and the
    back-office page, with the state of the installation and a confirmation in place. Uninstalling the module puts
    `ps_mainmenu` back on its hooks too.
  - Every write checks the token, the permission and that the menu did not change since the tab showed it; writes that
    replace the menu (import replace, restore, fills) need the delete permission. After such a write the menu tab
    reloads.
- A save of the editor is refused when the menu changed in another tab or through the tools in the meantime, so no
  entry added elsewhere is lost; saves and tool writes of a shop run one at a time.
- The server refuses with a message what the editor never sends: layouts over its limits, formatted text over 4000
  characters, dates that do not exist, addresses with a backslash, HTML tags in entry texts and two templates with the
  same name. A banner image comes from `img/m4p_megamenu/` only.
- A banner has a description of its image per language, read out when the banner has no title and no text.
- Keyboard in the category row: arrows move along the row, Tab and arrow down lead from an open entry into its panel
  and out of it to the next entry, and a panel closes once the focus leaves the menu.
- A template can be renamed from the panel builder of an entry bound to it; an empty name and the name of another
  template are refused at the field.
- The title of a panel, the headings of blocks and the groups of a category tree are headings for screen readers
  (`role="heading"`, levels 2 and 3), with no change in their look.
- `_partials/badge.tpl`: the badge of an entry in every look, for a theme to draw with its own labels.

### Changed

- The whole bar is saved in one transaction with its panels and templates after a check on the server of every field
  (linked objects of the shop, text lengths, addresses, icons, badges, devices, dates, customer groups, templates the
  entries point at, addresses and dates in panel blocks); a refused field leaves the menu unchanged and is shown at
  the field or at the panel block. Entries and templates keep their ids; a template no entry uses any more is deleted
  when it is removed, which needs the delete permission.
- The entries below a bar entry are moved into its panel as links blocks: a second-level entry with entries below it
  becomes a block titled with its name, the others are gathered as links in one block, a list longer than 30 links
  goes on in blocks without a title under the first one, the blocks are added as new rows at the end of the entry's
  own layout and the moved entries are deleted. Each link keeps whether it is active, its devices, customer groups and
  dates; the devices of a second-level entry become those of its block, its state, groups and dates narrow those of
  the links below it. Entries whose blocks do not fit into the panel stay in the menu and are named in the shop's log.
- Dates of entries, banners and links are checked on every page view, so a cached menu follows them.
- The visibility checkboxes of an entry read "Computer" and "Phone".
- The category tree of the starting templates shows four columns.
- The recommended product of the "Category with a recommended product" template and of migrated panels shows on a
  computer only, as in the 2.x phone drawer.
- The recommended product (`m4p_megamenupro`) is drawn in the shop's product card
  (`catalog/_partials/miniatures/product.tpl`, with `compact=true` for a theme that offers a lower photo) under its
  label, with the shop's price, stock, quantity and login rules.
- The category row and its phone drawer show the icon and the badge of every entry, and all entries in one colour; a
  badge's colour follows its type (new, sale, hot).
- On PrestaShop 1.7–8 the menu page keeps its own headings and the page title "Mega menu".
- A link of the phone drawer shows the focus ring only for keyboard focus.
- Clearing the shop cache empties the menu cache only while the module's tables exist.

### Removed

- The module configuration page (`configure.tpl`, `admin.css`); its settings and actions are in the tabs of the menu
  page.
- The setting `M4P_MEGAMENU_RENDER` of 2.0.0, which nothing reads.
- The settings of the pack and the unit of the recommended product (`M4P_MEGAMENU_FEATURE_PACK`,
  `M4P_MEGAMENU_FEATURE_UNIT`) and the quantity script of its own card: the shop's product card shows them.
- The tree editor with one form per entry and its endpoints (save, delete and reorder of single entries, product
  search).
- The storefront panel layouts `classic`, `split` and `tabs`, the promo block and the links under the recommended
  product of 2.x (`layouts/`, `zones/` templates and their styles); their content lives in panel layouts.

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
