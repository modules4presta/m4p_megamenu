# Menu and mega menu for PrestaShop 8 & 9

**The menu is the one block every visitor uses, and the default one gives you a flat list of
categories. This module owns the whole menu: entries built from categories, CMS pages, brands,
suppliers and links of your own, with mega panels built from blocks and a drawer on phones.**

> **Meta description (155 chars):** PrestaShop menu module: build the menu bar from categories, CMS pages, brands and links, with mega panels and a mobile drawer. MIT licensed.

---

## What it replaces

`ps_mainmenu` keeps its entries in one configuration value and renders a dropdown per entry.
That is enough for a shop with a dozen categories and not enough once the catalogue has levels,
landing pages and brands that deserve a place in the menu. This module keeps the menu in tables,
gives every entry its own settings and renders both the bar and its panels from the server.

- **One menu, one place** – the bar, the panels and the mobile drawer come from the same tree.
- **Entries that are not categories** – CMS pages, brands, suppliers, links, plain headings.
- **Per entry** – icon, badge, subtitle, desktop or mobile, panel layout; customer groups and dates with the paid add-on.
- **Rendered by the server** – every link is in the page source, so a crawler sees the menu.

## What the module does

You build the bar of the menu, and an entry on the bar can open a mega panel. A panel is laid out
in rows of 12 units with columns of any width and blocks in the columns: links, the subcategories
of a category, brands, a banner, formatted text, information pages and headings. On a phone the same
blocks stand one under another in a level of the drawer. The paid add-on `m4p_megamenupro` adds
products in the shop's product card, a recommended product, the sales contact and downloads, the category tree
as tabs or a list with a preview with products under its groups, and customer groups and dates of entries,
links and banners.

### Key features

| | |
|---|---|
| Entry types | category, CMS page, CMS category, product, brand, supplier, all brands, all suppliers, link, heading without a link |
| Panels | per entry, from a template or with a layout of its own |
| Panel builder | rows of 12 units, columns of any width, rows inside columns, 11 kinds of blocks, templates with per-entry changes of single blocks |
| Languages | label, subtitle, address and badge text per language |
| Subtitles | entered in the editor, or taken from the catalogue for categories and products |
| Visibility | desktop or mobile; customer groups and dates from and to with the paid add-on |
| Icons | 65 built-in SVG icons, picked from a grid with names and a filter |
| Storefront | menu bar, panels, dropdowns and a mobile drawer with levels |
| Keyboard | arrows along the bar, down into a panel, `Esc` out, focus kept inside the drawer |
| Performance | one query per page view once the menu is cached |

### Two roles the module can take

| Role | What it does |
|---|---|
| **Draws the menu** | the module renders the bar, the panels and the drawer from its own templates |
| **Publishes the data** | the module renders nothing and exposes the tree as `window.M4P_MENU` for a theme that draws its own menu |

### Where the menu lands in your theme

The module registers on `displayTop`, `displayNav1` and `displayNav2`, and the **Look and behaviour**
tab picks which of them it draws on. A theme whose header calls none of them places the menu itself:

```smarty
{widget name='m4p_megamenu'}
```

Every template lives in `views/templates/front` and can be overridden by a theme in
`themes/<your-theme>/modules/m4p_megamenu/views/templates/front/...`: the bar (`menu.tpl`), the
category row (`row.tpl`), the drawers, a link, the badge of an entry (`_partials/badge.tpl`), the panel
(`_partials/panel.tpl`, on a phone `_partials/panel-phone.tpl`) and each block (`blocks/<type>.tpl`; a block type of
another module brings its own template). That is the supported way
to give a shop a menu that looks like nothing else while the module keeps managing its contents.

Colours, radii and shadows come from the theme's custom properties – `--surface`, `--border`,
`--text`, `--text-2`, `--accent`, `--r-lg`, `--shadow-lg` – each with a neutral fallback scoped to
the menu itself, so the module never fights the theme over a global variable.

### Behaviour you can set

| Setting | Values |
|---|---|
| Opening | on hover and keyboard focus, or on click |
| Opens after / closes after | 0 to 2000 ms |
| Animation | none, fade in, slide down |
| Panel width | as wide as its contents, or across the menu |
| Menu bar position | in line with the page content, or centred |

Animations use `transform` and `opacity` only, and `prefers-reduced-motion` switches them off.
While the pointer is inside an open panel the entries next to it do not take over, so moving
diagonally into a panel does not swap it for its neighbour.

### Icons

The icons are [Lucide](https://lucide.dev), stored as SVG markup inside the module and written
into the page by PHP. Only the icons the menu actually uses reach the storefront; the full set is
loaded in the back office. A node carries the icon twice – `icon` holds the slug the entry was saved
with, `icon_svg` the markup of the built-in set – so a theme with an icon set of its own overrides
`link.tpl` and draws `icon` from that set, keeping `icon_svg` for a slug it
does not carry. Lucide is ISC licensed and a part of the set carries Feather's MIT notice – both
ship in [LICENSE.lucide](LICENSE.lucide) and have to stay with the module. The set is generated by
a script, so adding an icon is a line in a list.

## Compatibility

| | |
|---|---|
| PrestaShop | 1.7.6 – 9.x |
| PHP | 7.4+ |
| Requirements | none; `ps_mainmenu` is only needed to import an existing menu |
| Tested on | PrestaShop 8.2.3 (PHP 8.1, two shops) and 9.1.3 |
| Multistore | supported – the menu belongs to the shop you are editing; `bin/console prestashop:module install` attaches the module to the first shop only, so install it from Module Manager in the "All shops" context |
| Themes | any; the storefront panel shows from 992px up, below that the drawer takes over |

The module overrides no core class. Uninstalling puts `ps_mainmenu` back on the hooks the module took it off. Its tables and configuration keys are removed when it is uninstalled;
backups of the menu stay in `var/modules/m4p_megamenu/backups/` and banner images in `img/m4p_megamenu/`.

## Installation

1. Upload and install the module from **Modules → Module Manager**. A fresh install starts the
   menu with the top-level categories of the shop, each with a panel of its subcategories.
2. Open **Design → Mega menu** (or **Configure** in the module list). If the shop runs `ps_mainmenu`,
   press **Fill the menu from ps_mainmenu** in the **Tools** tab: its entries, including links, CMS pages,
   brands and suppliers, become the menu.
3. Build the menu in the **Menu** tab: drag entries, pick types, add panels and their blocks.
4. In **Look and behaviour** set the module's role to drawing the menu and pick the hook your theme calls,
   then press **Take ps_mainmenu off the storefront** in **Tools** so the shop shows one menu instead of two.

`ps_mainmenu` stays installed, only unhooked, so putting the old menu back is one click away.

Upgrading from 1.x converts the stored panels into menu entries and leaves the storefront to the
theme, so nothing changes until the role is switched.

## The editor

**Design → Mega menu** shows the entries of the menu bar as a strip in shop order. An entry moves by
dragging, with Alt + arrow keys on it, or with the move buttons of its card; a dashed frame marks an
entry hidden from customers. **Add an entry** starts from where it should lead: a category, a CMS page,
a group of pages, a product, a brand, a supplier, all brands, all suppliers, an address of your own or
a heading without a link, picked by searching the catalogue of the shop.

The card of the selected entry holds what it leads to, its name and subtitle per language, icon,
badge (new, sale, hot, with an optional text), the panel switch, the active switch, and under
**Visibility and link** the devices and the new tab and nofollow options; the customer groups and dates of
an entry are set with the paid add-on.
Each field says in one sentence what it changes, and a preview next to the card shows the entry on
the bar, the start of its panel and its row in the phone menu while you type; the field you are on is
highlighted in the preview. Under the card stands the builder of the panel the entry opens.

The builder shows the panel as rows of 12 units. **Add a row** offers layout presets; a column's width
changes by dragging its right edge, with the left and right arrow keys on that edge, or in the column's
settings. The **+** button in the head of a row opens its settings on **Add a column**: the width of the
new column (up to 12 minus the number of columns, so each column keeps at least one unit) and the
columns it narrows. When the free units are not enough, the widest column gives one unit at a time (the
rightmost of equally wide ones), so 9 + 3 with a new column of 3 becomes 6 + 3 + 3. A new column as wide as
the widest one takes part too, so equal columns stay equal: 4 + 4 + 4 with a new column of 4 becomes 3 + 3 + 3 + 3. Blocks come from the
palette on the left by a click (into the selected column), by dragging, or from **Add a block** at the
bottom of each column, and move by dragging or with Alt + arrow keys; the move and delete buttons of the
side sheet do the same, and a deleted row, column or block or an added column can be brought back with
**Undo**.

**Add a row** at the bottom of a column puts a row inside that column, like an inner section: its columns
split the width of the column into 12 units and hold blocks (one level, no rows inside them). It sits
among the blocks of the column, moves up and down among them, and its columns resize and take blocks the
same way. Alt + left and right arrows move a block through the columns in reading order, the columns of
a row inside a column included. On a phone and in the phone view the blocks of such a row follow at its
place, column by column. A panel holds up to 6 rows, a row up to 12 columns, a column up to 8 blocks and
4 rows inside it, a panel up to 120 blocks, a list up to 30 items. With the paid add-on each link of a
links block has a **Visibility** section: active, computer and phone, customer groups and dates; the list
and the canvas card mark the links that are not always shown. The **Computer / Phone** switch shows
the stacked phone order and greys out the blocks hidden on that device. Block cards show real catalogue
data: the subcategories with their product counts, the chosen products, brands, files and pages.

A panel follows a template or has a layout of its own. In a bound entry the settings of a block change
for that entry only (the block is marked **Changed** and can be restored from the template); the layout
changes in **Edit the template** mode, for every entry using it. **Detach from the template** gives the
entry its own copy, **Save this panel as a template** turns an own panel into a template, and a template
picked in the palette replaces the panel after a confirmation. Banner images are uploaded to
`img/m4p_megamenu/`.

Nothing is written until **Save changes**: the whole bar with its panels and templates is checked on
the server (types, linked objects of this shop, lengths, addresses, icons, badges, devices, dates, groups,
templates, addresses and dates in panel blocks) and saved in one transaction, so a refused field leaves the menu as it was and the editor points at the field.
Entries keep their ids; a deleted entry takes the entries below it, its texts, groups and panel zones
with it. Leaving the page with unsaved changes asks first.

### The category row

**Look of the menu → Category row** draws one row instead of a bar: an entry with a panel opens it
across the page, the other entries (links to promotions, a page, a brand) stand at the end of the row.
The panel shows the layout of the entry (see Panel blocks below).

The module brings the markup, `views/css/row.css` and `views/js/row.js`; the content of a panel is
styled by `views/css/panel.css` in both looks of the menu. The stylesheet takes
colours, fonts and radii from the theme's custom properties (`--accent`, `--text`, `--text-2`, `--bg`,
`--border-soft`, `--font-body`, `--font-display`, `--r-md`, `--container`, `--gutter`), each with a
neutral fallback scoped to the row; a theme restyles the row in its own stylesheet, loaded after the
module's, on the same classes (`m4p-cats`, `m4p-mega`, `m4p-mp`, `dw-*`). A theme with a compact header puts a button with
`data-m4p-cats-toggle` inside an element with the class `hd`: the script opens the row under it
(class `cats-open`) and closes everything on the `m4p:header-mode` event. The add-to-cart button is
the shop's own `data-button-action="add-to-cart"`, so the cart refreshes as it does on a product list.

The motion of the panel is set by custom properties on `.m4p-cats`; `row.css` holds the defaults and a theme
overrides them in its own stylesheet:

| Property | Default | Effect |
|---|---|---|
| `--m4p-mm-duration` / `--m4p-mm-ease` | `280ms` / `cubic-bezier(.16, 1, .3, 1)` | opening |
| `--m4p-mm-duration-out` / `--m4p-mm-ease-out` | `200ms` / `cubic-bezier(.4, 0, 1, 1)` | closing |
| `--m4p-mm-shift` | `0px` | above 0 the panel slides in from above by that distance instead of unrolling |

With reduced motion the panel only fades.

For the phone drawer the theme places `{widget name='m4p_megamenu' m4p_variant='drawer'}` (the list of
entries with a panel, categories with their photos, and the links) and `m4p_variant='drawer-levels'` (one
level per entry with a panel, opened by `[data-dl]`). Switching levels belongs to the theme's drawer.

### Panel blocks on the storefront

| Block | What it shows |
|---|---|
| Links | a title and links with an icon, new tab and nofollow; a link shows only while it is active, within its dates, to its customer groups and on its devices, and a link without an address is left out |
| Category tree | the subcategories the visitor's group sees of the entry's category or a chosen one, with the number of products, as columns (1–4); with the paid add-on also tabs or a list with a preview of the pointed group, and the first products of each group. Its head links to the category with its number of products. On a phone: the rows of the drawer |
| Brands | logos of the brands of a category's products (most products first) or chosen ones, linking to the brand page |
| Banner | an image from `img/m4p_megamenu/` with its WebP and AVIF copies, title, text and button; shown only between its dates, set with the paid add-on |
| Text | formatted text, cleaned on save and again on display |
| Information pages | active pages of a CMS category |
| Heading | a title and a dividing line |

Products, Recommended product, Sales contact and Downloads come from the paid add-on `m4p_megamenupro`. Without
it the editor lists them with a PRO mark and a link to the add-on (marked "Soon" until it has a page), keeps such blocks in the layouts and the shop
leaves them out. The settings of the add-on (groups and dates of entries, links and banners, the tree display
and products under groups) show locked in the editor; groups and dates saved earlier still apply on the
storefront, and the category tree shows as columns without products.

A block with nothing to show is left out, and so is a block switched off for the device. A panel whose
entry is not a category, or whose layout has no tree of the entry's own category, gets a head linking
to the entry. Columns stack on screens narrower than 720px. The tabs and the list with a preview (paid add-on) switch
by click, keyboard (arrows, Home, End) and, for the list, by pointing; every pane is in the page, so
with JavaScript blocked the first one stays open.

From 3.0.0 the entries below a bar entry are links blocks of its panel: the upgrade turns each
second-level entry with entries below it into a links block titled with its name, gathers the
second-level entries without any into one more block, adds the blocks as new rows of up to four
columns at the end of the entry's own layout (an entry bound to a template gets its own copy first)
and deletes the moved entries. A list longer than 30 links goes on in blocks without a title under the
first one. Each link keeps whether it is active, its devices, customer groups and dates; a second-level
entry gives its devices to its block, and its state, groups and dates narrow those of the links below it
(the later start, the earlier end, the groups both allow). Entries whose blocks do not fit into the panel
(6 rows, 8 blocks in a column) stay in the menu and are named in the shop's log.

### Subtitles from the catalogue

A subtitle entered in the menu editor is used as it is. Where there is none, the module can take
one from the object the entry points at: for a category its description, additional description or
meta description, for a product its short description or meta description. The choice is made once
in the **Look and behaviour** tab and holds for the whole menu. Tags are removed, whitespace is
collapsed and the text is cut to 160 characters on a word.

## Look and behaviour

The second tab of **Design → Mega menu**; **Configure** in the module list opens it.

| Field | Description |
|---|---|
| **Module role** | whether the module draws the menu or only publishes its data |
| **Hook the theme draws it on** | `displayTop`, `displayNav1` or `displayNav2`; a theme can use the widget instead |
| **Look of the menu** | a bar with a panel under each entry, or the category row |
| **Menu bar position, panel width** | bar look: entries in line with the page content or centred, panels as wide as their contents or across the menu |
| **Panel opens, opens after, closes after, animation** | how a panel opens; the trigger and the animation apply to the bar look |
| **Subtitle of a category / a product in a panel** | nothing, or a description field of the catalogue |

## Tools

| Card | What it does |
|---|---|
| **Backup** | the newest copy of the menu with its settings, kept in `var/modules/m4p_megamenu/backups/<id_shop>/` and made automatically before an import, a restore and a fill from another menu (the newest 20 are kept), and **Restore the newest copy**; restoring makes a copy first, so restoring the newest copy again brings the menu back |

The cards below come with the paid add-on `m4p_megamenupro` and take the place of **Backup**; without it the tab
shows them as one locked card.

| Card | What it does |
|---|---|
| **Export** | downloads the menu of the shop as `m4p-megamenu-<shop>-<YYYY-MM-DD-HHMM>.json`, optionally with the look and behaviour settings |
| **Import** | checks a menu file first (counts, shop objects found by id or by another key, missing objects, languages, customer groups, banner images), then replaces the whole menu or adds the entries at the end of the bar; what needs a missing object is left out and listed |
| **Backups** | every copy with its download, restore and deletion, and copies made by hand, which stay until deleted |
| **Unused banner images** | images of `img/m4p_megamenu/` that neither the menu of any shop nor a backup uses and that are older than a day, to delete |

| Card | What it does |
|---|---|
| **Moving from another menu and repair** | fill the menu from `ps_mainmenu` or from the 2.x panels (both after a backup), take `ps_mainmenu` off the storefront or put it back, add missing tables, hooks and the back-office page |

## For developers

The storefront payload (`window.M4P_MENU` when the module only publishes the data) is a list of bar
entries. Each carries `id`, `type`, `id_object`, `label`, `description`, `url`, `icon` (the stored
slug), `icon_svg` (the markup of the built-in set), `badge`, `target_blank`, `nofollow`, `devices`
(1 computer, 2 phone, 3 both), `has_panel`, `date_from`, `date_to`, `children` (entries taken from the
catalogue for an entry without a panel) and `panel`. A category entry with a panel also has `count`,
`image` and `image_webp`.

`panel` is `null` or:

```json
{
  "desktop": true, "phone": true, "head": false, "title_link": false,
  "rows": [{ "uid": "r1", "desktop": true, "cols": [{ "uid": "c1", "width": 9, "blocks": [
    { "uid": "tree", "type": "category_tree", "desktop": true, "phone": true, "...": "data of the type" }
  ]}]}]
}
```

`width` is the number of the 12 grid units; `head` asks for a head linking to the entry above the
rows, `title_link` for the title of the drawer level to link to the entry. The `blocks` list of a column
may also hold a row inside the column, at its place among the blocks:

```json
{ "uid": "r1-1", "type": "row", "desktop": true, "cols": [
  { "uid": "c1-1", "width": 6, "blocks": [ { "uid": "pages", "type": "info_pages", "...": "..." } ] },
  { "uid": "c1-2", "width": 6, "blocks": [] }
]}
```

Its `width` values split the width of the column holding it into 12 units, its columns hold blocks only,
and `desktop` says whether any of its blocks shows on a computer. The blocks in reading order (a row inside
a column column by column at its place) are what a phone shows. The data of a block by `type`:

| Type | Fields |
|---|---|
| `links` | `heading`, `items[]`: `label`, `url`, `icon`, `icon_svg`, `target_blank`, `nofollow`, `desktop`, `phone`, `date_from`, `date_to` (only the active links of the visitor's groups within their dates) |
| `category_tree` | `heading`, `own` (the entry's category), `category`: `id`, `label`, `url`, `count`; `groups[]`: `id`, `label`, `url`, `count`, `products[]` (`label`, `url`); `columns`, `display` (`columns`, `tabs`, `split`), `show_count` |
| `brands` | `heading`, `items[]`: `id`, `name`, `url`, `image`, `image_2x`, `image_webp`, `image_webp_2x` (empty without a logo) |
| `banner` | `image` (`src`, `webp`, `avif`, `width`, `height`, or `null`), `alt`, `title`, `text`, `cta`, `url`, `date_from`, `date_to` |
| `text` | `heading`, `html` (cleaned markup) |
| `info_pages` | `heading`, `items[]`: `label`, `url` |
| `heading` | `text`, `separator` |

The payload is built once per shop, language and set of customer groups, stored in `m4p_menu_cache` for
at most six hours (new products, sales and best sellers change without an object hook), and emptied when
the menu changes, when a category, product, brand, supplier or CMS page the menu or a panel block shows is
added, changed or deleted, and when the shop's cache is cleared. What depends on the moment or on the visitor
is applied on every page view: dates of entries, banners and links, and what block types of other modules
fill per view.

Hooks offered to other modules:

| Hook | When | What for |
|---|---|---|
| `actionM4pMenuPayload` | after the tree is built, before it is cached | add or change entries; the result is what every visitor of that shop, language and group gets |
| `displayM4pMenuPanelZone` | inside a panel, with `id_menu_item` | put a block of your own under the rows |
| `actionM4pMegaMenuBlockTypes` | when a menu is built and drawn; `types` and `extenders` by reference | register a handler (`M4pMenuBlockType`) for a block type of `M4pPanelLayout::specs()`: its catalogue reads for the cached menu, what changes on a page view, its storefront template; or add an `M4pMenuBlockExtender` to `extenders[type]` to read more for a block of this module, change its data and pick its template |
| `actionM4pMegaMenuTools` | when the Tools tab is drawn and on its actions; `tools` by reference | add an `M4pMenuTools`: its cards (a template and the texts of its script, which registers in `window.M4pMenuTools`), the lists it adds to the state of the tab, and its actions, called as `action=tool&tool=<name>` after the token, the permission it names and the shop context are checked |
| `actionM4pMegaMenuEditor` | when the menu editor opens; `data` by reference | add data and texts (`data.text`) for the editor; the block's look on the canvas and its settings come from a script registering `window.M4pMenuPanelBlocks[type] = { body, form }`, and the settings of free blocks and entries the script adds in `window.M4pMenuParts` (`entryVisibility`, `linkVisibility`, `bannerDates`, `treeOptions`) |

### The menu file

The export is a JSON document with `format` (`m4p_megamenu`), `format_version` (1), `module_version`,
`exported_at`, `shop`, `languages` (ISO code, name, default), `entries`, `templates`, `objects`, `images`
and, when asked for, `settings`. Entries and templates have the shape the editor saves, with every text keyed
by language ISO code. `objects` describes each shop object the menu points at, by kind (category, cms,
cms_category, product, manufacturer, supplier, attachment, group, feature) and id: its names per language,
its `link_rewrite` where the object has one, the product `reference` and the attachment `file_name`.

An import finds each object by the same id when one of its names matches, otherwise by the reference, the
file name, the `link_rewrite` or a name in any language – only a single match counts. A shop language the
file does not have gets the texts of the file's default language. The import is written through the same
check and transaction as a save of the editor, after a backup of the current menu.

The number of queries does not depend on the size of the menu: entries and groups take one query
each, and so does every object type the menu and its panel blocks point at.

## Frequently asked questions

**Do I have to remove `ps_mainmenu`?**
No. Unhook it from the storefront and it stays installed, which is also how you import its
entries and how you go back.

**Can a column list subcategories automatically?**
Yes. Set the column to take its entries from the catalogue and give it a limit; new subcategories
appear in the menu without touching the configuration.

**Does the menu work without JavaScript?**
Every link is in the page source and a panel opens on keyboard focus, so the menu is usable. The
script adds hover, delays, the drawer and the keyboard shortcuts.

**Why is the panel missing on my phone?**
It is a desktop panel. Below 992px the module shows a full-screen drawer with levels instead.

**Can one shop have a different menu than another?**
Yes. The menu belongs to a shop, so each shop in a multistore has its own.

**Can I add my own icon?**
Yes. The set is built by `make_lucide_icons.py` from the `lucide-static` package – add the name to
the list in that script and run it, or paste the markup into `classes/M4pMegaMenuIcons.php`.

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright
notice. The bundled icons are ISC and MIT licensed – see [LICENSE.lucide](LICENSE.lucide).

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

**Keywords:** prestashop menu module, prestashop mega menu, prestashop navigation, prestashop category menu, prestashop mobile menu

Built by [Nice Code](https://nice-code.com/pl/oferta/moduly-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
