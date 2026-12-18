=== MediaSpark – Media Library Organizer, Folders, WebP & AVIF Converter ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/mediaspark/
Tags: media-folders, media-organizer, avif, webp-converter, bulk-alt-text
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 2.2.4
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organize your media library with folders, tags, and bulk alt text. Local on-upload WebP and AVIF converter via GD/Imagick — no API keys or quotas.

== Description ==

**MediaSpark** is a clean **Media Library organizer** and **local on-upload WebP and AVIF converter** for WordPress — built with native taxonomies and your server's own GD or Imagick image editor, with zero external APIs, zero monthly conversion quotas, no email walls, and zero frontend JavaScript.

Install, activate, and organize hundreds or thousands of images with unlimited nested media folders, flat media tags, instant List View dropdown filters, automatic and bulk alt text editing, and next-gen WebP and AVIF image conversion on upload.

= What is included in MediaSpark Free =

* **Unlimited Hierarchical Media Folders** — organize images, PDFs, and assets into nested folders (Blog, Products, Landing Pages, Clients) using a native taxonomy (`mediaspark_folder`) without changing a single file URL or moving files on disk.
* **Flat Media Tags** — cross-tag files by campaign, topic, or visual theme (`mediaspark_tag`) for quick retrieval.
* **Instant Media Library Dropdown Filters** — filter your Media Library List View directly by folder or tag with live item counts.
* **Local On-Upload WebP & AVIF Converter** — automatically convert newly uploaded JPEG and PNG images to WebP or AVIF using your server's native GD or Imagick library (`image_editor_output_format`), with configurable compression quality (60–95), live server support detection, and automatic fallback if AVIF is unavailable — unlimited images and zero external quotas.
* **Auto Alt Text & Auto Tags on Upload** — automatically generate clean alt text (when empty) and initial tags from uploaded filenames so new media stays accessible and search-friendly.
* **Bulk Alt Text, Folder & Tag Actions** — select multiple files in Media Library List View to bulk-assign a folder (or create a new one on the spot), bulk-assign tags, auto-set alt text from attachment titles, or apply custom alt text in one step.
* **Zero-JS Native Lazy Loading & Async Decoding** — optional filter-only `loading="lazy"` and `decoding="async"` attributes via `wp_get_attachment_image_attributes` with zero frontend JavaScript or CSS.
* **Media Analytics & Missing Alt-Text Dashboard** — view Total Images, Attached Media, Unattached Media, Missing Alt Text count, Folders, and Tags at a glance, plus Quick Actions and Quick Search.
* **Built for Large Media Libraries** — uses lightweight count queries instead of loading every attachment object into memory, keeping wp-admin responsive on large sites.
* **Multilingual Ready** — ships with 24 languages (English plus 23 compiled `.l10n.php` and `.mo` translations).

= MediaSpark Pro =

[MediaSpark Pro](https://pluginjoy.com/plugins/mediaspark/) builds directly on MediaSpark Free with AI-powered optimization and bulk image processing for existing libraries:

* **AI Vision Alt Text (30+ Languages)** — generates descriptive, SEO-friendly alt text from actual image content.
* **AI Automatic Image Tagging** — tags your library automatically by scene, subject, and style.
* **Bulk WebP & AVIF Compression + EXIF Stripping** — batch-convert and compress existing images across your entire Media Library for faster Core Web Vitals.
* **Batch Text & Logo Watermarking** — apply text or logo watermarks across selected images in bulk.
* **Shared PluginJoy AI Credit Pool** — credits work across [Clarity SEO](https://wordpress.org/plugins/clarity-seo/), [SiteFix](https://wordpress.org/plugins/a11y-enhancer/), [Global Time Ghost](https://wordpress.org/plugins/global-time-ghost/), and [HealthSpark](https://wordpress.org/plugins/healthspark/).
* **Priority Support & 30-Day Money-Back Guarantee.**

[View MediaSpark Pro features and pricing →](https://pluginjoy.com/plugins/mediaspark/)

== Installation ==

1. Go to **Plugins → Add New** and search for **MediaSpark**.
2. Click **Install Now**, then **Activate**.
3. Open **Media → MediaSpark** to view your library overview (including your Missing Alt Text count) and click the **Settings** tab to enable local on-upload WebP or AVIF conversion, Auto Add Alt Text, Auto Add Tags, or Native Lazy Loading.
4. Create nested folders under **Media → Media Folders**, add tags under **Media → Media Tags**, and filter or bulk-organize files in **Media → Library** (List View).

== Frequently Asked Questions ==

= How does the free on-upload WebP and AVIF converter work? =

MediaSpark uses WordPress's native `image_editor_output_format` and `wp_editor_set_quality` filters to convert newly uploaded JPEG and PNG images directly on your own server via PHP GD or Imagick. In **Media → MediaSpark → Settings**, choose WebP or AVIF and set your preferred quality (60–95). MediaSpark detects your server's WebP and AVIF support live and falls back gracefully if AVIF is unavailable — with unlimited conversions, no API keys, and no external servers.

= Does organizing files into media folders change my image URLs or move files on disk? =

No. MediaSpark uses native WordPress taxonomies (`mediaspark_folder` and `mediaspark_tag`) rather than physically moving files inside `/wp-content/uploads/`. Your existing image URLs, embeds, page builder links, and SEO rankings remain completely untouched, and your folders remain safe if you ever deactivate the plugin.

= How do I find and fix missing alt text in bulk? =

Open **Media → MediaSpark** to see your live **Missing Alt Text** counter. To fix images in bulk, open **Media → Library** in **List View**, select the images you want to update, and choose either **MediaSpark: Set Alt Text from Title** (instant cleanup from attachment titles) or **MediaSpark: Set Custom Alt Text** from the **Bulk Actions** dropdown. You can also turn on **Auto Add Alt Text** in Settings so every newly uploaded image receives clean alt text automatically.

= Does MediaSpark add frontend JavaScript or CSS for lazy loading? =

No. MediaSpark adds zero frontend JavaScript and zero frontend CSS. When **Native Lazy Loading** is enabled, it adds standard HTML `loading="lazy"` and `decoding="async"` attributes purely through WordPress's server-side `wp_get_attachment_image_attributes` filter.

= Will MediaSpark slow down a large WordPress Media Library? =

No. MediaSpark's dashboard computes image, attached, unattached, and missing alt-text counts using lightweight single-row queries and direct counts rather than loading every attachment post object into PHP memory (`posts_per_page => -1` is never used). Admin CSS is loaded exclusively on MediaSpark's own screens.

= What is the difference between MediaSpark Free and MediaSpark Pro? =

MediaSpark Free includes unlimited hierarchical media folders, flat tags, Media Library List View dropdown filters, bulk folder/tag/alt-text actions, local on-upload WebP and AVIF conversion via GD/Imagick, auto alt text and tags from filenames, zero-JS native lazy loading, and the analytics dashboard. [MediaSpark Pro](https://pluginjoy.com/plugins/mediaspark/) adds AI Vision alt text in 30+ languages, AI automatic image tagging, bulk WebP/AVIF compression with EXIF stripping for existing library images, batch watermarking, and priority support.

== Screenshots ==

1. MediaSpark Dashboard with Total Images, Attached Media, Unattached, Missing Alt Text, Folders, and Tags counters plus quick actions.
2. Media Library List View with MediaSpark Folder and Tag dropdown filters and bulk actions for folders, tags, and alt text.
3. MediaSpark Settings for local GD/Imagick on-upload WebP and AVIF conversion, quality control, auto alt text, auto tags, and native lazy loading.

== Changelog ==

= 2.2.4 =
* **Improved:** Aligned plugin header title with directory listing, expanded FAQ and documentation, and refreshed screenshots for MediaSpark Free v2.2.4 (Dashboard, Media Library List View filters, and WebP/AVIF Settings).
* **Improved:** Added zero-nag Support Forum and Rate links in Plugins list row meta and MediaSpark's admin footer, and removed pre-selected rating query parameters from review links.
* **Improved:** Reduced plugin package size by removing raw `.po` source files from `languages/` while keeping compiled `.l10n.php`, `.mo`, and `.pot` translation files intact.

= 2.2.3 =
* **Compatibility:** Tested and verified compatible with WordPress 7.2.

= 2.2.2 =
* **New:** Complete native translations for 23 languages (24 incl. English: NL, DE, FR, ES, IT, PT-BR, JA, PL, KO, ZH-CN, ZH-TW, TR, SV, DA, NB, FI, CS, ID, VI, RU, RO, UK, AR) with fast WordPress 6.5+ `.l10n.php` files and updated `.pot` catalog.
* **Improved:** Full WordPress 7.2 i18n compatibility (`Domain Path: /languages` and `init` textdomain loading).

= 2.2.1 =
* **New:** Native GD/Imagick on-upload WebP & AVIF conversion (`image_editor_output_format`) with configurable quality (60–95) and live server support detection.

= 2.2.0 =
* **New:** Media Library Folder & Tag dropdown filters in List View (`restrict_manage_posts`).
* **New:** Filter-only native lazy loading (`loading="lazy" decoding="async"`) option in Settings.
* **New:** Missing Alt Text counter on the MediaSpark Dashboard.
* **New:** Clean extension hooks (`mediaspark_pro_tabs`, `mediaspark_pro_tab_content`, `mediaspark_after_dashboard`) for MediaSpark Pro.
* **Security:** Moved `ABSPATH` guard above all `require_once` calls in `mediaspark.php`.
* **Security:** Added `current_user_can( 'edit_post', $id )` per-attachment authorization checks to all bulk actions and bulk-assign POST submissions, plus `current_user_can( 'upload_files' )` on review dismissal AJAX.
* **Security:** Scoped bulk-assign transients per user ID to prevent collisions between concurrent editors, and moved POST processing to `admin_init` with `wp_safe_redirect()`.
* **Performance:** Replaced memory-heavy `posts_per_page => -1` queries in `get_stats()` with lightweight count queries to prevent out-of-memory errors on large libraries.
* **Improved:** Automatically hides all Free upgrade links, tabs, and cards when MediaSpark Pro is active.
* **Improved:** Updated `wp_count_terms()` calls for modern WordPress, escaped all outputs, removed post-editor review injection, added `uninstall.php`, and verified WordPress 7.2 / PHP 8.4 compatibility.

= 2.1.2 =
* Readme metadata cleanup — fix contributors order; optimized search tags.

= 2.1.1 =
* Added review helper module.

= 2.1.0 =
* Refreshed dashboard UI and Pro comparison card.

= 2.0.1 =
* Added bulk assign folders and tags workflow.

= 2.0.0 =
* Redesigned dashboard with stats cards and settings tabs.

== Upgrade Notice ==

= 2.2.4 =
Slimmer package size, refreshed documentation, Support & Review links, and updated Free screenshots.

= 2.2.1 =
Adds native on-upload WebP & AVIF conversion using your server's GD or Imagick library, with configurable quality.

= 2.2.0 =
Recommended update: adds Media Library folder/tag dropdown filters, native lazy loading, missing alt-text tracking, major memory optimization for large libraries, and security hardening.
