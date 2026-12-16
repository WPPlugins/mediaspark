=== MediaSpark – Media Folders, WebP/AVIF & Alt Text ===
Contributors: aacers
Donate link: https://pluginjoy.com/plugins/mediaspark/
Tags: media library, media folders, webp, avif, alt text
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 2.2.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organize your WordPress media library with folders, tags, instant filters, on-upload WebP/AVIF conversion, bulk alt text, and lazy loading.

== Description ==

**MediaSpark** keeps your WordPress Media Library fast, structured, and accessible — without email walls, admin banner ads, or bloated frontend scripts.

Built on a clean, WordPress-native architecture using custom taxonomies and lightweight filters. Install, activate, and organize hundreds of media files in seconds.

### What's included in MediaSpark Free

* **Hierarchical Media Folders** — create nested folders to group blog images, products, landing pages, and client assets.
* **Flat Media Tags** — cross-tag files by campaign, topic, or theme.
* **Media Library Dropdown Filters** — filter your Media Library list view directly by folder or tag.
* **Auto Alt Text & Auto Tags on Upload** — automatically generate clean alt text and tags from filenames whenever new images are uploaded.
* **Bulk Edit Actions** — select multiple media files and bulk-assign folders, bulk-assign tags, auto-set alt text from title, or set custom alt text in one step.
* **On-Upload WebP & AVIF Conversion** — automatically convert new JPEG/PNG uploads to WebP or AVIF using your server's native GD or Imagick library with configurable quality and zero external quotas.
* **Native Lazy Loading & Async Decoding** — optional filter-only `loading="lazy"` and `decoding="async"` attributes with zero frontend JavaScript.
* **Media Analytics Dashboard** — see total images, attached vs unattached counts, images missing alt text, folders, and tags at a glance.
* **Fast on large libraries** — lightweight queries designed to avoid memory spikes even on sites with thousands of images.

### MediaSpark Pro

[MediaSpark Pro](https://pluginjoy.com/plugins/mediaspark/) builds directly on MediaSpark with AI-powered optimization and automation:

* **AI Vision Alt Text** — generates descriptive, SEO-friendly alt text from actual image content in 30+ languages.
* **AI Automatic Image Tagging** — tags your library by scene, subject, and style.
* **WebP & AVIF Bulk Compression** — convert and compress your media library for faster Core Web Vitals.
* **Batch Watermarking** — apply text or logo watermarks across selected images.
* **Shared PluginJoy AI credit pool** — credits work across [Clarity SEO](https://wordpress.org/plugins/clarity-seo/), [SiteFix](https://wordpress.org/plugins/a11y-enhancer/), [SafeSnap](https://wordpress.org/plugins/safesnap/), [Global Time Ghost](https://wordpress.org/plugins/global-time-ghost/), and [HealthSpark](https://wordpress.org/plugins/healthspark/).
* **Priority support & 30-day money-back guarantee.**

[View MediaSpark Pro features and pricing →](https://pluginjoy.com/plugins/mediaspark/)

== Installation ==

1. Go to **Plugins → Add New** and search for **MediaSpark**.
2. Click **Install Now**, then **Activate**.
3. Open **Media → MediaSpark** to inspect your library stats and enable automatic alt text, auto-tagging, or native lazy loading.
4. Create folders under **Media → Media Folders** and filter or bulk-organize files in **Media → Library**.

== Frequently Asked Questions ==

= Does MediaSpark move or rename my files on disk? =

No. MediaSpark uses native WordPress taxonomies (`mediaspark_folder` and `mediaspark_tag`) so your file URLs, embeds, and SEO links never break.

= Does MediaSpark add JavaScript or CSS to my site's frontend? =

No. MediaSpark adds zero frontend JavaScript and zero frontend CSS. Native lazy loading works purely through WordPress's `wp_get_attachment_image_attributes` filter.

= How do bulk actions work? =

Open **Media → Library** (List View), check the items you want to update, and select a MediaSpark action from the **Bulk Actions** dropdown: Assign to Folder, Assign Tags, Set Alt Text from Title, or Set Custom Alt Text.

= What is the difference between Free and Pro? =

MediaSpark Free includes unlimited hierarchical folders, flat tags, Media Library dropdown filters, bulk folder/tag/alt editing, auto alt text from filenames, native lazy loading, and the analytics dashboard. [MediaSpark Pro](https://pluginjoy.com/plugins/mediaspark/) adds AI Vision alt text, AI tagging, WebP/AVIF bulk compression, batch watermarking, and priority support.

== Screenshots ==

1. MediaSpark Dashboard with image counts, missing alt-text counter, and quick actions.
2. Media Library list view with MediaSpark folder/tag filters and bulk actions.
3. Settings tab for auto alt text, auto tags, and native lazy loading.

== Changelog ==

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

= 2.2.1 =
Adds native on-upload WebP & AVIF conversion using your server's GD or Imagick library, with configurable quality.

= 2.2.0 =
Recommended update: adds Media Library folder/tag dropdown filters, native lazy loading, missing alt-text tracking, major memory optimization for large libraries, and security hardening.
