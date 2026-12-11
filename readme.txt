=== Dynamic Post Grid – Shortcode Builder and Widget for Elementor ===
Contributors: maidulcu
Tags: post-grid, posts-grid, masonry, post-slider, elementor
Requires at least: 6.3
Tested up to: 7.1
Stable tag: 1.9.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show posts, pages or WooCommerce products as a grid, masonry, list or slider. Build it in the admin, then paste a shortcode or use Elementor.

== Description ==

Dynamic Post Grid shows your posts, pages, custom post types or WooCommerce products as a grid, masonry, list or slider. You design the grid once in the admin and display it with a shortcode, or you place it with the Elementor widget.

**Quick start (about two minutes):**

1. Go to **Grid Shortcodes > Add New**, give the grid a title and choose what to show (posts, pages, products or a custom post type).
2. Pick a layout and the number of columns, then choose what each card shows: image, title, excerpt, read more and more.
3. Publish, then copy the shortcode `[depg_grid id="123"]` into any page, post or widget area. No grids yet? Click **Add a sample grid** on the Grid Shortcodes screen and start from a working one.

There are three ways to show a grid:

* **Grid Shortcodes (no page builder needed):** go to **Grid Shortcodes > Add New**, choose the post type and categories, set columns and layout, arrange what each card shows, then copy the shortcode `[depg_grid id="123"]` into a page, post or widget area.
* **Blocks (block editor):** add the Dynamic Post Grid, Dynamic List Layout, Dynamic Masonry Layout or Dynamic Grid Filter block and pick one of your grids in the block settings.
* **Elementor widget:** add the Post Grid widget (in the "Post Grid" group of the Elementor panel) and style it with Elementor's controls. Requires Elementor 3.0 or higher.

= What you can do =

* Layouts: grid, masonry (CSS columns), list and slider.
* Choose columns (1 to 4), number of posts, order and order by.
* Build each card from layout elements: thumbnail, title, meta, excerpt, read more, terms, divider, spacer, custom HTML, button, price, rating, custom field.
* 10 hover effects for thumbnails.
* 8 style presets, and save your own presets.
* Category filter buttons (or a dropdown) that update the grid without a page reload.
* Numbered pagination, a Load More button, or infinite scroll.
* Help tabs and short hints inside the grid builder, and a one-click sample grid.
* WooCommerce products with price, rating and sale badge elements.
* Advanced query settings: taxonomy queries, date range, author, search, include and exclude IDs, post status, meta query.
* Grid output is cached for one hour and cleared when you save a post.

== Installation ==

1. Go to **Plugins > Add New** and search for "Dynamic Post Grid".
2. Install and activate the plugin.
3. **Elementor users:** The widget appears under "Post Grid" in the Elementor panel.
4. **Shortcode users:** Go to **Grid Shortcodes > Add New** in your admin to create a layout, then copy the shortcode.
5. **Block editor users:** add the Dynamic Post Grid block and choose your grid in the block settings.

== Frequently Asked Questions ==

= Do I need Elementor? =

No. The Grid Shortcodes builder works on its own. Elementor 3.0 or higher is only needed for the Elementor widget. The `[depg_grid]` shortcode works in the block editor's Shortcode block, the classic editor, widgets and other page builders.

= How do I create a grid? =

Go to Grid Shortcodes > Add New. Give it a title, choose the post type and layout in the query settings, add the elements you want on each card, and publish. Copy the shortcode and paste it into a page, post or widget area.

= Where is the Elementor widget? =

In the "Post Grid" group of the Elementor panel.

= Which layouts are available? =

Grid, masonry, list and slider. Choose one in the Post Query settings, or override it in the shortcode:

`[depg_grid id="123" layout_mode="masonry"]`

The slider needs the slider settings (slides, arrows, dots), so build the grid with the Slider layout. Switching an existing grid to `slider` from the shortcode alone shows a normal grid.

= How do I add a grid in the block editor? =

Add the Dynamic Post Grid block (or the List, Masonry or Filter block). In the block settings, choose your grid under **Shortcode Layout**. You can change the layout, columns and order for that one block under **Attribute Overrides**. The grid must be published and you need permission to edit posts to see the list of grids.

= My grid shows nothing, or a message about the ID. What do I check? =

Open **Grid Shortcodes** and check that the ID in your shortcode matches a grid, and that the grid is published, not a draft or in the trash. Editors see a short note on the page when the ID is wrong; visitors see nothing. Then check that your categories and filters match some published posts. The **Help** button on the Grid Shortcodes screens has the same steps.

= How do hover effects work? =

Hover effects are configured per Thumbnail element. In the layout builder, click **Settings** on a Thumbnail element and select a hover effect from the dropdown. Available effects:

* **Zoom In** — Image scales up on hover.
* **Zoom Out** — Image starts zoomed and scales to normal on hover.
* **Grayscale to Color** — Image transitions from black-and-white to full color.
* **Blur** — Image blurs on hover.
* **Brightness** — Image brightens on hover.
* **Overlay Fade** — Dark overlay with link icon fades in.
* **Overlay Slide Up** — Dark overlay slides up from bottom.
* **Overlay Slide Left** — Dark overlay slides in from the right.
* **Overlay Scale** — Circular overlay expands from center (Material Design style).
* **Border Draw** — Blue border appears on hover.

= How does the category filter work? =

Enable filtering in the Post Query section by checking "Show category filter buttons". On the frontend, clicking a filter button reloads the grid content via AJAX without a page refresh. The filter respects your category restrictions: if you limit the grid to specific categories, only those categories appear as filter buttons.

= How does Load More work? =

Select "Load More" as the pagination mode in the Post Query section. A "Load More (X remaining)" button appears below the grid. Clicking it loads the next page of posts via AJAX and appends them to the grid. The button disappears when all posts are loaded.

= How does Infinite Scroll work? =

Select "Infinite Scroll" as the pagination mode in the Post Query section. As the visitor scrolls near the bottom of the grid, new posts are loaded via AJAX and appended to the grid. A spinner shows while loading.

= Do the shortcode attributes work with the filter and Load More? =

Yes. Options you write in the shortcode, such as `per_page`, `columns` or `layout_mode`, are kept when visitors use the filter, page numbers or Load More.

= How does caching work? =

Grid output is cached using WordPress transients for 1 hour by default. The cache is cleared when a post is saved, deleted or changes status, when a grid shortcode is updated, and when you click "Clear All Grid Cache" in the Shortcode Builder.

You can change the cache duration with the `depg_cache_duration` filter:

`add_filter( 'depg_cache_duration', function() { return 30 * MINUTE_IN_SECONDS; } );`

= Can I save my own layout presets? =

Yes. Build a layout in the Shortcode Builder, click **Save Current as Preset**, enter a name, and save. Your custom presets appear in the **My Presets** dropdown alongside the built-in presets.

= Does it work with WooCommerce products? =

Yes. Select "Product" as the post type in the query settings. The shortcode builder includes Price and Rating elements for WooCommerce products.

= Does it send data to other sites? =

No. The plugin does not contact other sites. The slider library (Swiper) is included with the plugin.

= Will it slow my site down? =

The grid's styles and scripts load only on pages that show a grid. Grid output is cached for an hour by default.

= Does it work with block themes? =

Yes. Add the grid with the shortcode block, the Grid, List or Masonry blocks, or the Elementor widget.

== Shortcode Reference ==

= Basic usage =

`[depg_grid id="123"]`

= All attributes =

`[depg_grid id="123" layout_mode="grid" columns="3" per_page="6" orderby="date" order="DESC" filter="yes" filter_tax="category" load_more="yes" infinite_scroll="yes"]`

| Attribute | Type | Default | Description |
|---|---|---|---|
| `id` | integer | (required) | Shortcode post ID |
| `layout_mode` | string | grid | Layout mode: `grid`, `masonry`, `list`, or `slider` (`slider` needs a grid built with the Slider layout) |
| `columns` | integer | 3 | Number of columns (1-4) |
| `per_page` | integer | 6 | Posts per page (-1 for all) |
| `orderby` | string | date | Sort by: `date`, `title`, `ID`, `modified`, `rand`, `menu_order` |
| `order` | string | DESC | Sort direction: `ASC` or `DESC` |
| `filter` | string | no | Show filter buttons: `yes`, `1`, or `true` |
| `filter_tax` | string | auto | Taxonomy for filter buttons |
| `load_more` | string | no | Show Load More button: `yes`, `1`, or `true` |
| `infinite_scroll` | string | no | Enable infinite scroll: `yes`, `1`, or `true` |

== Screenshots ==

1. A grid with category filter buttons and numbered pagination on the front end
2. Pick a grid in the block editor, with the layout selector in the block settings
3. Grid builder: choose what to show, with short hints next to each setting
4. Grid builder: arrange what each card shows by dragging elements
5. Help tabs on the Grid Shortcodes screen
6. Elementor widget: grid layout
7. Elementor widget: list layout
8. Elementor widget: slider layout
9. Style presets in the grid builder
10. Advanced settings: meta query and cache control

== Changelog ==

= 1.9.3 =
* Change: Swiper (the slider library) is now bundled with the plugin instead of loaded from a CDN, so the plugin makes no requests to other sites.
* Change: the grid's styles and scripts now load only on pages that show a grid.
* Fix: numbered pagination works, and its links stay on the last page.
* Fix: the Filter block finds its grid anywhere on the page and its dropdown style works.
* Fix: the layout chosen in the Grid block is used.
* Fix: shortcode options such as `per_page`, `columns` or `layout_mode` are kept when visitors filter, change page or click Load More.
* Fix: the same grid with and without `filter="yes"` no longer shares cached output.
* Fix: a draft or trashed grid no longer shows through its shortcode.
* New: help tabs on the Grid Shortcodes screens, hints next to the filter and pagination settings, and an "Add a sample grid" button when you have no grids yet.
* New: a bad grid ID now shows editors a short note on how to fix it.
* Change: the plugin now requires WordPress 6.3 or higher.
* Housekeeping: removes its cached output when deleted; development files are no longer shipped.

= 1.9.2 =
* Fix: the Grid, List and Masonry blocks now show the grid on the front end instead of the text "depg_grid id=...".
* Fix: the block editor script and style now load from the correct URL.
* Security: grids never list more than 50 posts per page.
* Plugin file now declares Requires PHP 7.4.
* Security: grids only show published posts of public post types to visitors; the REST route is limited to published grids and 50 posts per page.

= 1.9.1 =
* Compatibility: tested with WordPress 7.1.

= 1.9.0 =
* [Feature] Advanced Query Tab — full WP_Query control from the Shortcode Builder (no code needed).
* [Feature] Taxonomy Query repeater — filter by multiple taxonomies and terms with AND/OR relation.
* [Feature] Date Query — filter posts by date range (after/before) or year/month/day.
* [Feature] Author, Search, Include IDs, Post Status, and Has Password filters.
* [Fix] Advanced query settings (exclude, offset, post_parent, ignore_sticky_posts, meta_query) now actually apply to WP_Query — previously saved but never used.
* [Fix] AJAX filter now applies all advanced query filters (was previously ignored in AJAX requests).
* [Fix] Removed dead `has_password` code that checked `=== '0'` and never triggered.
* [Fix] Taxonomy query merge with existing category filter now preserves all clauses correctly.
* [Fix] Date query month/day save edge case (value 0 was saved instead of empty).
* [Performance] Extracted shared `apply_advanced_query_filters()` method for reuse across render paths.
* [Testing] Added standalone test suite with 21 test cases covering all advanced query filters.

= 1.8.0 =
* [Feature] Plugin renamed to "Dynamic Post Grid – Gutenberg Blocks, Shortcodes & Elementor Addon" for better SEO and discoverability.
* [Fix] Gutenberg blocks not rendering in editor — removed conflicting editorScript/editorStyle from block.json, script loading now handled via enqueue_block_editor_assets.
* [Fix] Slider layout not working in shortcode — shortcode renderer now falls back to saved slider_settings when layout_mode is slider.
* [Fix] Swiper CSS/JS not loading — moved Swiper enqueue from render_slider() (too late, after wp_head) to enqueue_assets() (before wp_head).
* [Fix] Slider navigation broken on first page load with filter enabled — removed fragile inline script, Swiper now initializes via depg-filter.js on DOMContentLoaded and window.load.
* [Fix] AJAX filter now re-initializes Swiper after replacing slider content.
* [Fix] Case-sensitivity bug in depg-filter.js — DEPG_Filter vs DEPG_FILTER caused ReferenceError on frontend.
* [Fix] Cache stale after settings change — cache key now includes layout_mode and columns, ensuring different settings produce different cache entries.
* [Fix] block.json trailing commas — removed invalid trailing commas from all 4 block.json files.
* [Tweak] depg-filter.js now depends on Swiper script to guarantee load order.
* [Tweak] Slider config stored as data attributes on container instead of inline script.

= 1.7.0 =
* [Feature] Gutenberg Blocks — 4 native blocks: Dynamic Post Grid, Dynamic Post List, Dynamic Post Masonry, and Dynamic Post Filter.
* [Feature] Numbered pagination — AJAX-powered page links with prev/next, ellipsis, and current page indicator.
* [Feature] Dropdown filter style — compact <select> dropdown alternative to filter buttons.
* [Feature] URL deep-linking — filter state persists in browser URL (?depg_123=456) for shareable filtered views.
* [Feature] Browser back/forward support — navigation history restores filter state automatically.
* [Feature] 3 new grid presets — Magazine (large first + 2-col), Card Overlay (image + title overlay), Title List (compact title-focused).
* [Feature] Filter Style selector — choose between Buttons or Dropdown in Shortcode Builder and Gutenberg blocks.
* [Feature] Standalone Filter block — place a filter bar anywhere on the page, connected to any grid.
* [Feature] Pagination attribute — `[depg_grid id="123" pagination="numbers"]` for shortcode override.
* [Feature] Review prompt — admin notice after creating 3+ grids, with one-click dismiss.
* [Feature] Infinite Scroll pagination — automatic loading via Intersection Observer, configurable threshold.
* [Feature] Slider layout mode — moved from block palette to layout mode selector with dedicated options card.
* [UI] Pagination Mode selector — None, Numbered, Load More, or Infinite Scroll (4 options).
* [UI] Complete Shortcode Builder redesign — modern 5-tab interface (Query, Layout, Builder, Style, Advanced).
* [UI] Visual layout mode cards with icons for Grid, Masonry, List, and Slider.
* [Fix] REST API now includes pagination_mode and slider_settings in response.
* [Fix] Cache key now differentiates between pagination modes.
* [Fix] Fixed JavaScript variable redeclaration bug in frontend filter JS.
* [Fix] Cache clear AJAX action now uses its own dedicated nonce instead of reusing the presets nonce.
* [Fix] Cache invalidation now uses tracked keys with delete_transient() instead of raw SQL, ensuring proper clearing when object caching (Redis/Memcached) is active.

= 1.6.0 =
* [Feature] Masonry layout mode — Pinterest-style CSS column layout, responsive (3/2/1 columns).
* [Feature] List layout mode — horizontal layout with featured image on left, content on right, responsive stacking on mobile.
* [Feature] 10 thumbnail hover effects — Zoom In, Zoom Out, Grayscale to Color, Blur, Brightness, Overlay Fade, Overlay Slide Up, Overlay Slide Left, Overlay Scale, Border Draw.
* [Feature] Transient-based caching for grid output (1 hour default, filterable).
* [Feature] Auto cache invalidation on post save, delete, and status change.
* [Feature] "Clear All Grid Cache" button in Shortcode Builder.
* [Feature] REST API endpoint — `GET /wp-json/depg/v1/grid/{id}` for headless/decoupled usage.
* [Feature] Abilities API — 5 AI-agent-ready abilities for WordPress 6.9+ (render-grid, get-grid-data, create-shortcode, export-layout, import-layout).
* [Feature] Shortcode attribute `layout_mode` — override layout mode via `[depg_grid id="123" layout_mode="masonry"]`.
* [Fix] Exclude IDs, Offset, Ignore Sticky Posts, Post Parent, and Meta Query fields now save correctly in the Shortcode Builder.
* [Fix] `$featured_image` undefined variable notice for posts without thumbnails in REST API response.
* [Fix] Help page now documents current shortcode attributes instead of legacy Elementor widget attributes.
* [Security] Abilities API — all block types individually sanitized with proper escaping (wp_kses_post for HTML, esc_url_raw for URLs, sanitize_key for keys, etc.).
* [Security] Abilities API — import-layout now passes blocks through `sanitize_block_for_ability()` before storage.
* [Security] Abilities API — block type whitelist prevents unknown types from being stored.
* [Security] Abilities API — layout_mode values sanitized with `sanitize_key()` in create-shortcode and import-layout.
* [Security] Admin save logic — layout_mode sanitized with `sanitize_key()` on save.
* [UI] Admin form modernized with flexbox grid layout (no more table-based form).
* [UI] Renamed "Query Settings" to "Post Query" for clarity.
* [Performance] Cache layer reduces database queries for repeated grid renders.

= 1.5.0 =
* [Feature] AJAX category filtering — category filter buttons that reload posts without page refresh.
* [Feature] Load More pagination — AJAX-powered load more button with remaining post count.
* [Feature] Reset to Default — one-click reset in the layout builder restores the default block configuration.
* [Feature] New `filter`, `filter_tax`, and `load_more` shortcode attributes.
* [Feature] Frontend filter and load more settings configurable from the Shortcode Builder UI.
* [UI] Redesigned Post Query section with modern flexbox form grid layout.
* [UI] Renamed "Query Settings" to "Post Query" for clarity.
* [Fix] Removed unused auto-preset detection that cleared the dropdown on block changes.

= 1.4.0 =
* [Feature] Slider carousel block — Swiper 11 carousel with configurable slides per view, autoplay, loop, arrows, and dots.
* [Feature] Button block — customizable text, optional custom URL, and target selection.
* [Feature] Price block — WooCommerce product price with optional prefix/suffix.
* [Feature] Rating block — WooCommerce star rating with optional review count.
* [Feature] Custom Field block — display any post meta value with an optional label.
* [Fix] Shortcode builder now works without Elementor.
* [Fix] Meta block date checkbox label missing opening tag in JS palette template.

= 1.3.0 =
* [Feature] Standalone Shortcode Builder with visual drag-and-drop layout blocks.
* [Feature] 8 built-in style presets and custom user presets.
* [Feature] Category/taxonomy filtering in the shortcode builder.
* [Fix] Block settings now save correctly on every input change.
* [Fix] Block settings keys map correctly between JS and PHP.

= 1.2.6 =
* [Fix] Restore Slick core stylesheet registration.
* [Fix] Respect taxonomy relation setting and harden term markup escaping.

= 1.2.5 =
* [Fix] Add to Cart button icon overwrite fix.

= 1.2.4 =
* [Fix] Category, tag, and status-based filtering issues.
* [Style] Product grid, list, and slider layout improvements.

= 1.2.3 =
* [Fix] Product grid bug fix.
* [Style] CSS updates.

= 1.2.2 =
* [Feature] WooCommerce product grid support with layout template.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.9.3 =
Slider library is now bundled (no CDN), pagination, the filter block and shortcode options now work with Load More and filters, and the builder has help text and a sample grid. Requires WordPress 6.3.

= 1.9.0 =
Advanced Query Tab — taxonomy queries, date queries, author/search/status filters, and critical bug fixes for filters not applying.

= 1.8.0 =
Critical fixes: slider now works in shortcodes, Swiper loads correctly, blocks appear in Gutenberg editor, filter + slider combo works, and cache invalidates on settings change.

= 1.7.0 =
4 Gutenberg Blocks (Grid, List, Masonry, Filter), numbered pagination, dropdown filter, URL deep-linking, 3 new grid presets, and review prompt.

= 1.6.0 =
Masonry and List layouts, 10 hover effects, transient caching, REST API, Abilities API (AI-agent-ready), security hardening, and multiple bug fixes.

= 1.5.0 =
AJAX filtering, Load More pagination, Reset to Default, and a modernized admin form layout.

= 1.4.0 =
New block types: Slider carousel (Swiper), Button, Price, Rating, and Custom Field. The shortcode builder now loads independently of Elementor.

= 1.3.0 =
Major update — new standalone Shortcode Builder with drag-and-drop blocks, style presets, and WooCommerce support. No changes required for existing Elementor widget users.
