# Brainstorm Cafe Podcast Player 1.6.0

Release prepared: 21 September 2026  
Baseline reviewed: 1.5.4  
WordPress tested metadata: 7.1  
Minimum WordPress: 6.3  
Minimum PHP: 7.4

This release expands the original compatibility-only update into playback improvements, optional local resume, and fixes across feed parsing, settings, accessibility, multisite cleanup, and documentation. The wider feature scope warrants 1.6.0 rather than another 1.5.x maintenance version.

## New listening controls

- Added **15-second rewind** and **30-second forward** buttons beside Play/Pause, with SVG icons and accessible labels.
- Skip controls remain disabled until a usable duration is available. Seeking is clamped to the episode's start and end.
- Added **Resume where listeners left off** in dashboard settings, a block override, and the shortcode attribute `resume="yes"` or `resume="no"`.
- Resume is **off by default**. Enabling it saves positions in this website origin's browser localStorage, using feed and episode identifiers rather than a server-side account.
- Resume requires an explicit Play action; it does not autoplay on page load. Completed episodes and positions close to the end are cleared instead of repeatedly resuming at the end.
- Storage is bounded to 100 saved positions. Records older than 30 days are ignored and removed on the next successful save or clear action. Stored data can remain on disk while the site is unused; this is not a timed background deletion service.
- Added a listener-facing **Clear saved progress** button for each podcast. Other embeds of the same feed on the page honor the clear operation, including pending restores.
- Progress ownership prevents inactive duplicate embeds on the same page from overwriting the active episode's saved position.
- Playback continues if localStorage is denied, unavailable, full, or contains invalid data. Admin and block previews do not save listening progress.

## Playback and sticky-player reliability

- Added visible failure feedback and an **Open audio file** recovery link. The link follows the selected episode.
- Added clearer ready, playing, paused, loading, and finished states.
- Guarded rejected playback promises so an older playback attempt cannot report an error against a newly selected episode.
- Retained the selected playback speed when changing episodes and receiving new media metadata.
- Centralized delayed chapter seeking and associated it with the selected episode. Switching episodes cancels a stale pending seek.
- Chapter playback starts directly from the listener's gesture while metadata loads, improving compatibility with browsers that restrict delayed playback.
- Multiple player embeds now leave one active sticky player and pause the other audio streams.
- Dismissing sticky mode moves keyboard focus to the main playback control.
- Kept the opaque sticky surface when the outer player uses transparency.

## Chapters and feed handling

- Tightened chapter URL handling to absolute HTTPS URLs without embedded credentials.
- Added a 15-second chapter-request timeout and response-size checks, with streaming downloads limited to 1 MiB when browser streaming APIs are available.
- Invalid chapter timestamps—including null, blank, negative, and non-finite values—are ignored. Chapters marked `toc: false` remain hidden. At most 250 visible chapters are rendered in time order.
- Chapter loading failures leave a retry control and the existing direct chapter-file link available.
- Chapter labels continue to be rendered as text. Requests omit cookies and a referrer; files are fetched only when requested.
- Preserved **season 0** rather than treating it as missing metadata.
- Preserved transcript URLs that differ by case in their path, because these can represent different files.
- Excluded known non-audio enclosures such as PDF documents from the generic media fallback; retained supported audio enclosures and untyped/generic fallbacks.
- Tightened duration parsing so malformed values no longer produce misleading durations. Supported numeric seconds, `M:SS`, and `H:MM:SS` values remain available.
- Updated the normalized-feed cache schema, causing the corrected data to rebuild without a manual settings migration.
- When a block or shortcode selects another podcast feed, it no longer inherits the primary podcast's Apple Podcasts, Spotify, YouTube, or custom destination links. The RSS link uses the selected feed.

## Browsing, accessibility, and presentation

- Made search accent-insensitive, so a search such as `cafe` can match `Café`.
- Added visible **Showing X of Y episodes** feedback with a screen-reader status region.
- Cached normalized search text and constrained the page-size value to the documented range.
- Improved focus handoff after loading chapters and revealing more episodes.
- Respect reduced-motion preferences when scrolling to newly revealed episodes.
- Added styles for the transport group, resume controls, and playback feedback.
- Made narrow columns and block embeds respond to their actual available width. This fixes crowded desktop-column headers and controls while preserving fixed sticky positioning.
- Improved long-description wrapping, image sizing, and scrollable preformatted content.
- Retained light/dark themes, transparent outer surfaces, and existing list, cards, and compact layouts.

## Settings and administration

- Hardened settings sanitization against arrays or other unexpected compound values where scalar values are expected.
- Normalized malformed saved options before use, including booleans, selection values, episode limits, URLs, and custom-link labels.
- Filtered unsupported compound shortcode/block override values before casting them.
- Added localized clipboard success and failure feedback in the dashboard guides, with fallback copying when the Clipboard API is unavailable or denied.
- Preserved keyboard focus while copying, instead of disabling the focused control.

## Multisite and compatibility

- Fixed uninstall cleanup to visit networks larger than 100 sites by processing site IDs in ordered batches.
- Continue to respect each site's own cleanup setting and restore blog context after each site. Sites with cleanup disabled retain their settings.
- Preserved the `braicapo_settings` option, the `[brainstorm_cafe_podcast_player]` shortcode, and the existing block identifier so current embeds and settings continue to work.
- Preserved unique collision-sensitive prefixes, the contributor `bobdylansdead`, the support address `matt@brainstormcafe.com`, and distinct Plugin/Author URI values.
- Aligned the plugin header, runtime asset version, block metadata, and stable tag at **1.6.0**.
- Retained Block API v3, WordPress 7.1 tested metadata, WordPress 6.3 minimum, and PHP 7.4 minimum.

## Documentation and licensing

- Expanded the readme feature list, privacy explanation, shortcode reference, block options, feed-override behavior, changelog, and upgrade notice.
- Updated the CSS customization reference with the current selectors and surface variables.
- Added this detailed release changelog and a separate step-by-step WordPress.org SVN publishing guide.
- Retained the **free forever** commitment and GPLv2-or-later license. No paid edition, subscriptions, license keys, account requirements, or analytics were added.

## Validation and practical limits

- Parsed all eight PHP files using PHP 7.4.33 and PHP 8.3.33 runtimes; JavaScript, CSS, and block JSON syntax checks completed.
- Passed 21 integration assertions in WordPress 7.1.1 with PHP 8.3.33, including feed normalization, hostile/malformed settings, overrides, registered shortcode/block metadata, output sanitization, and private feed-URL rejection.
- Passed the multisite uninstall regression test on both PHP runtimes: 205 sites visited in three batches, with cleanup on exactly the 103 sites that opted in and blog context restored after every site.
- Passed 24 browser scenarios in Chromium 153, covering actual media playback, skip boundaries, optional resume and its storage limits, chapter errors, keyboard focus, clipboard fallback, multiple players, and the no-JavaScript fallback.
- Rendered six representative theme/layout/width configurations, including a 320px phone viewport and a narrow desktop column. All passed the horizontal-overflow checks; the automated WCAG A/AA scan found no violations in those fixtures. This is an automated scan, not a full accessibility certification.
- Clean-built the installable ZIP with one plugin root and 19 files. Verified archive integrity, source-byte parity, version alignment, unique prefixes, contact details, and absence of test/dependency files.
- The official Plugin Check command did not complete in this environment: its PHP_CodeSniffer dependency failed while opening CLI stdin. This is **not a Plugin Check pass**. Run it on the staging installation before publishing.
- Browser-local resume does not sync between devices or browsers. Cross-tab playback coordination is not included.
- Public chapter loading still depends on the publisher's HTTPS hosting and cross-origin access configuration.
- Automated checks do not replace checking your real feed, active WordPress theme, hosting configuration, and mobile browsers before release. No changes have been committed to WordPress.org by this review.

## Updating an existing installation

Upload the ZIP through WordPress and choose **Replace current with uploaded**. Existing settings and embeds are retained; resume remains off until enabled. Avoid uninstalling first if the optional deletion setting is enabled. Clear site/CDN caches after updating if old CSS or JavaScript remains visible.

Historical release notes from 1.0.0 through 1.5.4 remain in `readme.txt`.
