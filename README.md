# Menu and mega menu for PrestaShop 8 & 9

**The menu is the one block every visitor uses, and the default one gives you a flat list of
categories. This module owns the whole menu: entries built from categories, CMS pages, brands,
suppliers and links of your own, with a mega panel, a promo block and a drawer on phones.**

> **Meta description (155 chars):** PrestaShop menu module: build the menu bar from categories, CMS pages, brands and links, with mega panels and a mobile drawer. MIT licensed.

---

## What it replaces

`ps_mainmenu` keeps its entries in one configuration value and renders a dropdown per entry.
That is enough for a shop with a dozen categories and not enough once the catalogue has levels,
landing pages and brands that deserve a place in the menu. This module keeps the menu in tables,
gives every entry its own settings and renders both the bar and its panels from the server.

- **One menu, one place** – the bar, the panels and the mobile drawer come from the same tree.
- **Entries that are not categories** – CMS pages, brands, suppliers, links, plain headings.
- **Per entry** – icon, badge, subtitle, customer groups, dates, desktop or mobile, panel layout.
- **Rendered by the server** – every link is in the page source, so a crawler sees the menu.

## What the module does

You build the menu as a tree of three levels: the bar, the columns of a panel and the links
inside a column. An entry on the bar can open a mega panel instead of a dropdown, and a panel can
carry a promo block with a heading, a line of text, a button and an image.

A column can list what you put in it, or take its entries from the catalogue: the subcategories of
a category, the pages of a CMS category, with a limit of your choosing.

### Key features

| | |
|---|---|
| Entry types | category, CMS page, CMS category, product, brand, supplier, all brands, all suppliers, link, heading without a link |
| Panels | per entry, three layouts, promo block with dates |
| Languages | label, subtitle, address and badge text per language |
| Subtitles | entered in the editor, or taken from the catalogue for categories and products |
| Visibility | customer groups, date from and to, desktop or mobile |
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

The module registers on `displayTop`, `displayNav1` and `displayNav2`, and the configuration picks
which of them it draws on. A theme whose header calls none of them places the menu itself:

```smarty
{widget name='m4p_megamenu'}
```

Every template lives in `views/templates/front` and can be overridden by a theme in
`themes/<your-theme>/modules/m4p_megamenu/views/templates/front/...`: the bar, one panel, a
column, a link, the promo block, the drawer, and the two panel layouts. That is the supported way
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
`link.tpl` and `layouts/tabs.tpl` and draws `icon` from that set, keeping `icon_svg` for a slug it
does not carry. Lucide is ISC licensed and a part of the set carries Feather's MIT notice – both
ship in [LICENSE.lucide](LICENSE.lucide) and have to stay with the module. The set is generated by
a script, so adding an icon is a line in a list.

## Compatibility

| | |
|---|---|
| PrestaShop | 1.7.6 – 9.x |
| PHP | 7.4+ |
| Requirements | none; `ps_mainmenu` is only needed to import an existing menu |
| Multistore | supported – the menu belongs to the shop you are editing |
| Themes | any; the storefront panel shows from 992px up, below that the drawer takes over |

The module overrides no core class. It owns five tables plus a cache table, two configuration
keys for its role and mount point, four for behaviour, and removes all of them when uninstalled.

## Installation

1. Upload and install the module from **Modules → Module Manager**. A fresh install starts the
   menu with the top-level categories of the shop, each with a panel of its subcategories.
2. Open its configuration. If the shop runs `ps_mainmenu`, press **Fill the menu from
   ps_mainmenu**: its entries, including links, CMS pages, brands and suppliers, become the menu.
3. Build the menu in **Design → Mega menu**: drag entries, pick types, add panels and columns.
4. Set the module's role to drawing the menu, pick the hook your theme calls, and press
   **Take ps_mainmenu off the storefront** so the shop shows one menu instead of two.

`ps_mainmenu` stays installed, only unhooked, so putting the old menu back is one click away.

Upgrading from 1.x converts the stored panels into menu entries and leaves the storefront to the
theme, so nothing changes until the role is switched.

## The editor

**Design → Mega menu** holds the tree on the left and the form of the selected entry on the right.
Dragging moves an entry between levels and parents; a move that would break a rule – four levels,
a panel below the bar, an entry inside itself – is refused and the tree returns to what the
database holds. Every entry carries its own languages, groups, dates and devices.

**Entries below** decides where the children of a category or a CMS category come from: the ones
added in the editor, the subcategories or pages of the catalogue, or the products of that category.
A limit caps how many of them the menu shows.

### The category row

**Look of the menu → Category row** draws one row instead of a bar: an entry with a panel opens it
across the page, the other entries (links to promotions, a page, a brand) stand at the end of the row.
A panel of a category entry shows:

| Part | Where it comes from |
|---|---|
| "Everything in: …" with the number of products | the category, its subcategories included; the number can be switched off per entry |
| Groups | the subcategories, or the entries added below in the editor, each with its number of products |
| Products under a group | the first products of that subcategory, as many as the entry sets; entries added below a group replace them |
| Recommended product | picked per entry by name or reference, otherwise the first product with a photo; price when the visitor's customer group sees prices (with m4p_core: by its sales model) |
| Links under it | per entry: label, address, icon |

The module brings the markup, `views/css/row.css` and `views/js/row.js`. The stylesheet takes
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
categories with their photos and the links) and `m4p_variant='drawer-levels'` (one level per
category, opened by `[data-dl]`). Switching levels belongs to the theme's drawer.

### Panel layouts

| Layout | What the panel shows |
|---|---|
| `classic` | the columns side by side, the promo block under them |
| `split` | the columns on the left, the promo block beside them |
| `tabs` | the columns as a rail of sections, one section at a time on the right, picked by hover or by the arrow keys |

A section in the `tabs` layout shows the name of its category, the subtitle of that category and
its entries with their own subtitles, so a panel built from a category of products reads as a list
of what each product is for. Every section is in the page, so with JavaScript blocked the first one
stays open and the rest are reachable from the drawer.

### Subtitles from the catalogue

A subtitle entered in the menu editor is used as it is. Where there is none, the module can take
one from the object the entry points at: for a category its description, additional description or
meta description, for a product its short description or meta description. The choice is made once
in the module configuration and holds for the whole menu. Tags are removed, whitespace is
collapsed and the text is cut to 160 characters on a word.

## Configuration options

| Field | Description |
|---|---|
| **Module role** | whether the module draws the menu or only publishes its data |
| **Hook** | `displayTop`, `displayNav1` or `displayNav2`; a theme can use the widget instead |
| **Look of the menu** | a bar with a panel under each entry, or the category row |
| **Pack and unit of the recommended product** | the product features shown next to the reference and after the price |
| **Opening, delays, animation, panel width** | how a panel opens on the storefront |
| **Menu bar position** | the entries of the bar start in line with the page content or stand in the centre |
| **Subtitle of a category in a panel** | nothing, the description, the additional description or the meta description |
| **Subtitle of a product in a panel** | nothing, the short description or the meta description |
| **Fill the menu from ps_mainmenu** | replaces the menu of this shop with the entries of ps_mainmenu |
| **Move the configured panels into the menu** | replaces the menu with the panels configured in 1.x |
| **Take ps_mainmenu off the storefront** | unhooks it without uninstalling |
| **Add missing tables, hooks and the back-office page** | for a shop whose files are newer than its database |

## For developers

The storefront payload is one tree. Each node carries `id`, `type`, `label`, `description`, `url`,
`icon` (the stored slug), `icon_svg` (the markup of the built-in set), `badge`, `target_blank`,
`nofollow`, `devices`, `has_panel`, `layout`, `promo` and `children`. It is built once per shop, language and set of customer groups, stored in
`m4p_menu_cache`, and emptied when the menu changes, when an object it points at is added,
changed or deleted, and when the shop's cache is cleared.

Two hooks are offered:

| Hook | When | What for |
|---|---|---|
| `actionM4pMenuPayload` | after the tree is built, before it is cached | add or change entries; the result is what every visitor of that shop, language and group gets |
| `displayM4pMenuPanelZone` | inside a panel, with `id_menu_item` | put a block of your own next to the columns |

The number of queries does not depend on the size of the menu: entries, groups and promo blocks
take one query each, and so does every object type the menu points at.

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
