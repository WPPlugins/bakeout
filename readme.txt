=== Bakeout – Page Builder to Blocks Migration ===
Contributors: bekserviceltd
Tags: wpbakery, gutenberg, migration, page builder, shortcodes
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Move WPBakery Page Builder pages onto native WordPress blocks. Scan the site, preview side by side, convert, and undo at any time.

== Description ==

Pages built with WPBakery Page Builder (formerly Visual Composer) are stored as shortcodes such as `[vc_row]` and `[vc_column]`. Switch WPBakery off and every page fills up with those codes. Bakeout turns them into the blocks of the WordPress editor, so your pages no longer depend on WPBakery.

**Scan first.** Bakeout reads every page, post and custom post type and tells you how many pages use WPBakery, which elements they use, and how much converts automatically. It also tells you which elements belong to your theme or an add-on.

**Preview before anything changes.** See the page as it is and as it will be, side by side, scrolling together.

**Convert, and undo if you want.** Each conversion keeps a backup of the page and of WPBakery's settings for it. Undo puts the page back exactly. WordPress also keeps a revision.

**Nothing is lost.** An element Bakeout cannot convert stays on the page as a Shortcode block, exactly as it was, and the report says so.

= What converts in this free version =

* Rows, inner rows, sections and columns, with their widths, spacing, background colours, full-width rows and IDs
* Text blocks: paragraphs, headings, lists, quotes, images and separators become their own blocks
* Custom headings, single images (with links and captions), image galleries and image carousels
* Buttons (current and older styles), separators and empty space
* YouTube and Vimeo videos
* Raw HTML and the "Gutenberg" element
* Toggles and accordions (current and older)

Every block Bakeout writes is checked against the block editor's own rules, so pages open in the editor without "unexpected content" warnings.

= Bakeout Pro =

[Bakeout Pro](https://bekservice.uk/bakeout/) is a separate add-on. It converts tabs and tours, messages, calls to action, text separators, progress bars and pie charts, post grids and post sliders (as Query Loop blocks), media grids, maps, the WordPress widgets and rows with background images or parallax (as Cover blocks). It also keeps borders, corners, per-device column widths, offsets and hidden columns, and each page's own custom CSS. It converts the whole site in one go (including WPML and Polylang translations), checks what still needs WPBakery before you switch it off, moves the site-wide custom CSS, writes a report for your client, and adds WP-CLI commands.

= Your theme =

Bakeout moves the content of your pages, not your theme. Your header, footer, sidebar, fonts and colours come from the theme. If you switch to a new theme as well, those will change, and elements that belong to the old theme stop working. The scan lists them so you know before you start.

= Privacy =

Bakeout works entirely on your own server. It sends nothing anywhere and adds nothing to the front of your site.

== Installation ==

1. Install and activate Bakeout from Plugins → Add New.
2. Go to Tools → Bakeout and press "Scan the site".
3. Open a page's Preview, compare, and press Convert. Undo is next to it.

WPBakery does not need to be active. If it is, you can choose (Settings tab) to keep elements that have no block as the static HTML WPBakery shows, instead of as shortcodes.

== Frequently Asked Questions ==

= Do I need WPBakery to be active? =

No. Bakeout reads the shortcodes itself, so it works on a site where WPBakery is already switched off.

= What happens to elements Bakeout cannot convert? =

They stay on the page as Shortcode blocks, unchanged. They keep working while the plugin or theme they belong to is active. The scan and each page's report list them.

= Can I undo a conversion? =

Yes, page by page, with one click. Bakeout keeps a copy of the original page and of WPBakery's settings for it. Uninstalling Bakeout keeps those copies, so reinstalling it can still undo.

= Will my pages look exactly the same? =

The layout, text, images, links, spacing and colours carry over. Effects that have no block, such as parallax in the free version, hover animations or WPBakery's own icon fonts, do not. Always check the side-by-side preview before converting a page.

= Does it work with my theme's own elements? =

Elements that belong to a theme (Salient, Impreza, Uncode, The7 and others) are kept as Shortcode blocks and keep working while that theme is active.

= Does it convert translations? =

Yes. Translations made with WPML or Polylang are separate pages; the scan finds them all.

== Screenshots ==

1. The scan: how many pages use WPBakery, how much converts automatically, and what belongs to the theme.
2. Side-by-side preview of a page before and after converting, scrolling together.
3. A converted page in the block editor: every element is a normal block.
4. Every element on the site and what happens to it.
5. The converted page on the site.

== Changelog ==

= 0.1.2 =
* Security: every conversion path now cleans its HTML with WordPress's own post filter, not only Raw HTML: paragraphs, headings, list items, quotes, image captions, button text, toggle and accordion titles and kept shortcodes. Scripts, event handlers and javascript: or data: links are removed, and inline CSS keeps only what WordPress allows in a post. Link and image addresses with a protocol WordPress does not allow are dropped, and design values (colours, spacing, borders, heights) must be plain CSS values. This applies to the preview and to the saved page.

= 0.1.1 =
* Security: converted HTML is cleaned with WordPress's own post filter, so a Raw HTML element can no longer carry scripts or event handlers into a page or its preview.

= 0.1.0 =
* First release: site scan, side-by-side preview, conversion of WPBakery's layout, text, media, button, separator, video, raw HTML, toggle and accordion elements, backup and one-click undo.
