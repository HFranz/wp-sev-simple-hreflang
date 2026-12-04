=== Simple hreflang ===
Contributors: hfranz
Tags: hreflang, seo, multilingual, alternate, navigation
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect the language versions of your WordPress site. Add hreflang alternates to pages, posts and categories and let search engines do the rest.

== Description ==

**Simple hreflang** makes your multilingual WordPress website ready for international search engines. The plugin clearly identifies your language versions, helping search engines understand which pages belong together. This makes it easier for visitors to find the right language version, providing a better user experience and improving your international search visibility.

**How it works**

For each page, post, and category, you enter its alternate-language versions — as many as you need, each as an hreflang code and URL (e.g. `en-US` and `https://example.com/en/about/`). Simple hreflang then outputs them as `<link rel="alternate" hreflang="…">` tags in the `<head>` of that page, including the self-referencing link to the page itself that Google recommends. Custom post types and other taxonomies can be enabled with a filter.

**Features**

* Sidebar panel in the block editor for pages and posts.
* Dedicated form field when adding/editing categories (there's no block editor there).
* Also supports the static "Posts page" (Settings > Reading).
* Custom post types (e.g. WooCommerce products) and taxonomies (e.g. tags) can be enabled via filter — with a meta box for post types that use the classic editor.
* Validates hreflang codes against ISO 639-1, ISO 15924, and ISO 3166-1: typos like `en-UK` get a warning in the editor and are never output, and spellings like `en_us` are corrected to `en-US`.
* Automatic self-referencing hreflang link, based on the site's language — output only when the page actually has alternates.
* Language Link block for the Navigation block, shown only where a translation exists — with optional custom label, icon (e.g. a flag emoji), and tooltip.
* Prevents duplicate tags if the page's own language is accidentally entered as an alternate.
* No settings, no external calls — just activate it.
* Clean code and clean uninstall.

**Why no block for the hreflang tags themselves?**

hreflang annotations are only evaluated by search engines in the `<head>` (or via HTTP header or sitemap), not in the visible page content. A block inserted into the content would end up in the `<body>` and simply be ignored. That's why this plugin deliberately uses post/term meta for the hreflang data itself, instead of a block.

**Language Link block for the Navigation block**

Your visitors benefit from the same data: for block themes, the plugin adds a "hreflang Language Link" block that can be inserted inside the Navigation block. Set the target language (e.g. `en-US`) and the block links to the current page's hreflang alternate for that language. Optionally, give it a custom label (e.g. "English" instead of `en-US`), an icon, and a tooltip. If the current page has no matching alternate, the menu item is left out of the navigation entirely — not just hidden.

**Multisite**

The plugin is fully multisite-compatible. It can be network-activated (active on every site) or activated per site individually, whichever fits your setup — each site keeps its own hreflang data, since post/term meta is already scoped per site.

== Installation ==

1. Upload the `sev-simple-hreflang` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. When editing a page/post: open the sidebar, expand the "hreflang (alternate language versions)" panel. For categories: the field is directly in the form. For post types using the classic editor: the field is in a meta box below the content.

== Frequently Asked Questions ==

= Why don't I see a block for hreflang tags in the editor? =

There deliberately isn't one. hreflang tags must live in `<head>`, not in the content — a content block would be ignored by search engines.

= Can I add a language switcher to my navigation menu? =

Yes, if your theme is a block theme. Add the "hreflang Language Link" block inside the Navigation block, set the target hreflang code, and it links to the current page's matching alternate. A language code like `en` links to any English version (`en-US`, `en-GB`, …), a full code like `en-US` only to that one; an exact match always wins. Pages without a matching alternate simply don't show that menu item.

= Do I have to enter the alternates on every language version? =

Yes. Search engines only trust hreflang annotations that are confirmed in both directions: if your German page points to the English page, the English page must also point back to the German one. Simple hreflang does not add these return links automatically, so enter the alternates on each language version of the page.

= Which content types are supported? =

Out of the box: pages, posts, and categories, including a static front page and the static "Posts page". A front page showing your latest posts is not supported.

Custom post types and other taxonomies can be enabled with two filters, e.g. in your theme's `functions.php`:

`add_filter( 'sev_simple_hreflang_post_types', fn( $types ) => array_merge( $types, array( 'product' ) ) );`

`add_filter( 'sev_simple_hreflang_taxonomies', fn( $taxonomies ) => array_merge( $taxonomies, array( 'post_tag', 'product_cat' ) ) );`

Post types edited in the block editor get the sidebar panel, post types using the classic editor (such as WooCommerce products) get a meta box below the content.

= Which hreflang codes are valid? =

A language code according to ISO 639-1 (`en`), optionally followed by a country code according to ISO 3166-1 alpha-2 (`en-GB`) and/or a script according to ISO 15924 (`zh-Hant`, `zh-Hant-TW`), or `x-default`. The editor warns you about invalid codes such as `en-UK` (the correct code is `en-GB`) or `english`; these entries are saved but not output. Different spellings such as `en_us` are corrected to `en-US` automatically.

= Where does the language of the self-referencing link come from? =

From the site language in Settings > General (e.g. `de-DE`). Variants like "Deutsch (Sie)" (`de-DE-formal`) are output as the plain language code (`de-DE`). The code can't be changed in the plugin, so if you need a different one for the current site (e.g. `de-AT`), adjust the site language accordingly.

The self-referencing link is only output on pages that have at least one alternate; on its own, it would carry no information.

= Does this work with WPML/Polylang? =

The plugin works independently of multilingual plugins and manages hreflang values manually per page/post/category. If WPML or Polylang is active and already outputs hreflang, you may end up with duplicate tags — in that case, please use only one of the two solutions.

= Is x-default supported? =

Yes — just enter `x-default` as the hreflang code.

= Does this work on Multisite? =

Yes. The plugin can be network-activated or activated per site; each site manages its own hreflang data independently.

= What happens to my data when I delete the plugin? =

Deactivating the plugin keeps your hreflang data, so nothing is lost if you reactivate it. Deleting the plugin removes all hreflang data it stored for pages, posts, and categories — on a multisite network, on every site. No other data is touched.

== Screenshots ==

1. Sidebar panel in the block editor, with the hreflang alternates for a page.
2. The "hreflang Language Link" block in the block inserter, ready to be added to the Navigation block.

== Changelog ==

= 1.6.1 =
* Fix the Language Link block not being offered in the Navigation block when the menu is part of a template part (e.g. the header) or a pattern.
* Keep the Language Link block's settings editable inside template parts and patterns.

= 1.6.0 =
* Language Link block: a language code like `en` now also matches regional alternates such as `en-US` or `en-GB`. An exact match always wins; if there are several regional matches, the first one is used.
* Language Link block: the link's `hreflang` attribute now contains the code of the linked page (e.g. `en-US`) instead of the code entered in the block.

= 1.5.0 =
* Rename the plugin to "Simple hreflang".
* Support custom post types and taxonomies via the new `sev_simple_hreflang_post_types` and `sev_simple_hreflang_taxonomies` filters, with a meta box for post types that use the classic editor (e.g. WooCommerce products).
* Validate hreflang codes against ISO 639-1, ISO 15924, and ISO 3166-1: invalid codes (e.g. `en-UK`) show a warning in the editor and are no longer output; spellings like `en_us` are corrected to `en-US` on save.
* Only output the self-referencing hreflang link when the page has at least one alternate.
* Output locale variants such as `de-DE-formal` as a valid code (`de-DE`) in the self-referencing link.
* Fix newly added rows in the category form overwriting existing ones after a row was removed.
* Rewrite the readme description and document limitations in the FAQ.

= 1.4.0 =
* Add "Support" and star-rating links to the plugin's row on the Plugins list page.
* Remove the unused "Domain Path" plugin header; translations are loaded automatically from translate.wordpress.org.

= 1.3.0 =
* Remove local de_DE translation files from the repository; translations are now maintained on translate.wordpress.org.

= 1.2.0 =
* Fix broken readme short description caused by literal `<head>` markup being stripped by wp.org.
* Exclude translated .po/.mo/.json language files from the packaged ZIP; only the .pot source ships, translations are hosted on translate.wordpress.org.
* Bump the Language Link block to apiVersion 3 for iframe block editor compatibility (WordPress 6.3+).

= 1.1.0 =
* Add "hreflang Language Link" block for the Navigation block (block themes), linking to the current page's alternate for a chosen language and omitted when no matching alternate exists.

= 1.0.0 =
* Initial release.
