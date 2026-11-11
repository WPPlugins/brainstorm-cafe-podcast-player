# Brainstorm Cafe Podcast Player 1.6.2 — audit and detailed changelog

Prepared: **11 November 2026**. Code baseline: **1.6.1**. The public WordPress.org listing and downloadable package were **1.6.0** when checked. Version 1.6.2 includes the intervening 1.6.1 fixes; you can publish 1.6.2 directly without publishing 1.6.1 first.

## WordPress compatibility

The latest stable WordPress release checked is **7.1.4**, released 28 October 2026. WordPress 7.2 is still a prerelease and is not claimed as supported by this audit. The plugin's readme correctly keeps `Tested up to: 7.1`: WordPress.org adds the maintenance-release number when displaying that field. Requirements remain WordPress **6.3** and PHP **7.4**.

| Environment | Work completed |
|---|---|
| WordPress 7.1.4 / PHP 8.3.33 | All 57 PHP integration assertions, 34 Chromium scenarios, six responsive/accessibility fixtures |
| WordPress 7.1.4 / PHP 8.5.10 | All 57 PHP integration assertions |
| WordPress 6.3.14 / PHP 7.4.33 | All 57 PHP integration assertions on the minimum supported WordPress release line |
| WordPress 7.1.4 / native PHP 8.4.24 | Full default Plugin Check 2.2.0 suite with runtime checks enabled; four actual block-editor/front-end scenarios |
| PHP 7.4.33 and 8.3.33 | Eight PHP files parsed; multisite uninstall and cleanup edge cases passed |

The three PHP integration environments use WordPress Playground and SQLite. The separate native PHP installation also uses WordPress's SQLite integration. Production MySQL/MariaDB, Safari, Firefox, the site's real feed and active theme are not covered by those fixtures. Minimum-line testing used 6.3.14, not the original unpatched 6.3.0.

## New fixes in 1.6.2

### Feed content and cached data

1. **Recover from malformed normalized caches.** Cached feeds are now checked for the expected feed URL, field types, episode count, episode metadata and transcript/chapter structure before use. Incomplete or malformed entries are discarded and rebuilt. A malformed cached episode previously reached the renderer and could raise a PHP type error.
2. **Validate cached error messages.** Only string error messages are reused. An array or another unexpected value is no longer cast to a string and exposed as a warning or misleading message.
3. **Contain malformed show-note markup.** The formatting allowlist is followed by WordPress tag balancing. Unmatched opening or closing tags from a publisher can no longer escape the intended description container in the reproduced case and disrupt the rest of the player.
4. **Bound the expensive formatting step.** Description fragments larger than 128 KiB are displayed as escaped plain text instead of passing through HTML balancing. Their text remains available; rich formatting and images in that exceptionally large fragment are removed. This limit is per description, not per audio file. Entity handling remains stable when descriptions are sanitized again during rendering.
5. **Advance the normalized cache schema from 4 to 5.** Feed data rebuilds automatically using the new handling. Settings do not need migration.

These are defensive and reliability fixes demonstrated by local fixtures. This audit does not establish a live-site compromise or constitute a security certification.

### Playback and local resume

6. **Resume correctly when returning to an earlier duplicate embed.** If player A starts an episode, player B takes over and moves forward, returning to A now reads the latest shared saved position. Previously, A's earlier resume attempt could prevent that second restore.
7. **Respect a listener's explicit seek.** A manual seek, skip or chapter choice made in a paused player takes priority over an automatic resume restore when playback starts. Another embed's saved position no longer replaces the listener's chosen point.
8. **Honor a failed clear for the current page session.** When browser storage prevents removal of saved progress, the player still reports that failure, and it suppresses restoration of the old position during that page session. The saved browser data is not falsely reported as deleted; a page reload may still see it until deletion succeeds or the listener clears site data.

### Administration and release materials

9. **Make feed-refresh feedback accurate.** The dashboard says the cache was cleared and points to Feed status for the connection result. It no longer promises that a successful preview refresh occurred when the feed may be unavailable.
10. **Correct the dashboard's retention explanation.** Positions older than 30 days are ignored and removed on a later successful save or clear. The help no longer implies background deletion while the website is unused.
11. **Align release metadata at 1.6.2.** Plugin header, runtime asset version, block metadata and readme stable tag match. Existing settings, shortcode, block identifier and CSS customization API are retained.
12. **Update publication materials.** The ready-to-publish WordPress.org readme documents the changes and description limits. Replacement BrainstormCafe page copy covers current features and removes obsolete shortcode aliases. Download links use the WordPress.org listing to avoid another hard-coded stale ZIP link.
13. **Improve the test harness.** It now verifies the actual WordPress/PHP versions before accepting results and isolates malformed-feed browser fixtures from normal visual checks. These changes are confined to the review bundle; no test code ships in the plugin.

## Included improvements since public version 1.6.0

Version 1.6.2 also includes all 1.6.1 changes:

- A dedicated feed-HTML allowlist removes publisher classes, IDs, inline styles, player hooks, forms and embedded controls; descriptions are sanitized again at output.
- Browser controls are scoped to their owning player and ignore control-shaped markup within feed descriptions.
- Feed/media URLs must be absolute HTTP/HTTPS URLs without embedded credentials. Audio sources and recovery links are validated before use; chapter files remain HTTPS-only.
- Feed documents are limited to 10 MiB, requests to at most 10 seconds and three redirects, with WordPress destination validation and HTTPS certificate checking. Configuration must supply the direct RSS/Atom URL.
- Manual refresh clears the plugin cache and both relevant WordPress feed-cache forms, and forced retrieval bypasses the parser cache. Temporary request hooks are removed even when fetching raises an exception.
- Cache cleanup accepts only the exact plugin key format. Checkbox and uninstall values must explicitly mean true; malformed values no longer accidentally enable cleanup or resume.
- Multisite cleanup restores the previous blog context after exceptions and tolerates malformed stored feed URLs.
- Duplicate-player takeover saves the active position before looking up resume data. Oversized local progress data is ignored, and failed deletion is reported accurately.
- The non-streaming chapter fallback checks UTF-8 bytes, not character count, against the 1 MiB limit. Final chapter-response URLs are validated.
- Long minute durations such as `125:07` are accepted and displayed correctly.

The complete earlier release notes remain in the plugin's `docs/changelog.md` and `readme.txt`.

## Audit coverage and findings

| Area reviewed | Result |
|---|---|
| Admin permissions and request validation | Existing capability checks, Settings API validation and refresh nonce protection retained; no new public write endpoint added |
| Remote feed retrieval | Existing safe WordPress HTTP handling, TLS checks, size/timeout/redirect limits and scoped hooks verified by fixtures |
| Feed HTML and output escaping | New balancing and large-fragment handling; unsafe attributes and control impersonation regressions still pass |
| Stored settings and normalized caches | Malformed settings recover; new cache-shape validation prevents renderer crashes |
| Front-end source and chapter handling | Unsafe media URLs, invalid timestamps, response limits, retry and error recovery checks pass |
| Resume privacy and coordination | Default-off storage behavior retained; duplicate handoff, manual seek and blocked-clear regressions fixed |
| Uninstall and multisite | 205 sites visited; exactly 103 opted-in sites cleaned; context restored; six false cleanup values preserve settings |
| Block integration | API v3 preview renders with styles inside the 7.1.4 editor iframe; changes save and render on the front end |
| Responsive layout and accessibility | Six theme/layout/width fixtures, including 320px and a narrow desktop column; no horizontal overflow or automated axe violations |
| WordPress.org packaging | Unique prefixes, text domain, contributor, contact, version fields and clean archive checked |

## Validation evidence

- **57 PHP assertions per integration configuration:** 21 existing behavior checks, 29 security/cache checks and 7 new cache/HTML checks.
- **34 Chromium scenarios:** 16 general player scenarios, 8 edge cases, 6 earlier security scenarios and 4 new regressions.
- **4 native WordPress editor scenarios:** iframe preview and styles, attribute updates and save, published output, and absence of uncaught JavaScript errors.
- **Plugin Check 2.2.0:** default stable checks completed with runtime checks explicitly enabled, in update mode, with no errors or warnings. No check/category exclusions or ignored warnings were used. Experimental checks are not included.
- **Additional static scans:** escaping, translation-domain and configured unique-prefix scans report zero errors and warnings.
- **Syntax and package checks:** PHP, JavaScript, CSS and JSON parsing; metadata alignment; one plugin root; archive integrity; exact source-byte match; exclusion of tests and dependencies.

Automated accessibility results apply to the tested fixtures, not an accessibility certification. Plugin Check is not WordPress.org approval. Cross-tab or cross-device resume synchronization is not implemented. No production site or WordPress.org repository was changed by this work.

## Before publishing

Install the ZIP over the existing plugin on staging using **Replace current with uploaded**. Do not uninstall first. Check your actual RSS feed, refresh, search, playback, chapters, sticky player and any enabled resume setting. Then use the accompanying WordPress.org update guide. Both 1.6.0 and 1.6.1 installations can update directly to 1.6.2.

## Sources checked

- [WordPress release archive](https://wordpress.org/download/releases/)
- [Public plugin listing](https://wordpress.org/plugins/brainstorm-cafe-podcast-player/advanced/)
- [Readme metadata behavior](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/)
- [WordPress tag balancing](https://developer.wordpress.org/reference/functions/force_balance_tags/)

---

# Previous release: 1.6.1

The following historical report describes the earlier release and its own test environment. Current validation results are above.

# Brainstorm Cafe Podcast Player 1.6.1 — detailed changelog

Baseline: **1.6.0**. This maintenance release hardens the boundary between remote podcast content and player controls, and fixes cache refresh, progress handoff and cleanup behavior.

## Security improvements

- **Restricted remote HTML.** Podcast descriptions and episode notes now use a formatting-specific allowlist. Text, headings, lists, links, images and tables remain supported. Classes, IDs, inline styles, `data-*` player hooks, forms, embedded controls and event attributes are removed. The previous general post-HTML sanitizer allowed attributes that could imitate player controls.
- **Sanitized cached descriptions at output.** Rendering reapplies the restricted allowlist, so cached or externally modified descriptions do not bypass the new boundary. The normalized-feed cache schema advances from 3 to 4.
- **Scoped browser controls.** Player initialization selects controls only within their owning player, excludes description regions and ignores player lookalikes nested inside descriptions. Audio, episode and chapter selectors also require their expected element types.
- **Validated media sources.** Feed/media URL normalization accepts absolute HTTP or HTTPS URLs with a hostname and no embedded credentials. Browser playback validates episode URLs before assigning the audio source or recovery link. Chapter URLs remain HTTPS-only; the final response URL is checked before its content is used.
- **Bounded feed retrieval.** Feed response bodies are limited to 10 MiB, HTTP request timeouts to at most 10 seconds, and redirects to at most three. Requests enable WordPress's unsafe-URL rejection and HTTPS certificate verification. Website-page feed discovery is disabled; configuration must supply the actual feed URL. These are feed-document limits, not audio-file limits.
- **Contained temporary filters.** Cache-lifetime and HTTP hooks apply only to the requested feed and are removed in a `finally` block, including when fetching raises an exception.
- **Limited cache deletion.** Normalized cache registries accept only the plugin's exact cache-key format and retain at most 200 keys. Clearing or uninstalling ignores unrelated keys and malformed registry entries.
- **Required explicit cleanup consent.** Settings and uninstall accept explicit true values rather than treating strings such as `false` as enabled. Malformed feed URL values no longer produce array-conversion warnings during uninstall. Multisite cleanup restores blog context even if a site's cleanup raises an exception.

These are fixes and defensive improvements identified in source review and regression fixtures. This review did not establish that any live site was compromised.

## Reliability and privacy fixes

- **Refresh really refreshes.** Manual refresh clears both the legacy per-site WordPress feed cache and the global cache used by newer WordPress versions, as well as the plugin's normalized cache. Forced retrieval bypasses the parser cache. A new regression confirms that a subsequent embed with another episode limit cannot bring the old feed back.
- **Duplicate players keep the latest position.** When another embed takes over playback, the active embed saves its current position before the new player looks up resume data. This fixes resuming from an older checkpoint.
- **Clear-progress feedback is accurate.** If browser storage blocks deletion, the player reports failure and directs the listener to browser-data controls. It no longer claims that the stored data was cleared. Pending restores and stale writes remain suppressed for the current page session.
- **Oversized local data is ignored.** Stored progress input larger than 65,536 characters is rejected before JSON parsing, allowing playback to continue. Existing limits of 100 saved positions and 30-day record age remain.
- **Chapter fallback counts bytes.** Browsers without response streaming now check UTF-8 byte size before parsing chapter JSON. Multibyte text can no longer bypass the existing 1 MiB limit through a character-count check. This fallback checks after receiving the text; streaming-capable browsers stop oversized downloads while reading.
- **Long minute durations work.** Valid durations such as `125:07` display as `2:05:07`; invalid seconds and malformed values remain rejected.
- **Storage wording matches behavior.** Block-editor help explains that old positions are ignored after 30 days and removed on a later successful save or clear, rather than implying timed background deletion.

## Compatibility and visible changes

- Version is **1.6.1** in the plugin header, asset version constant, block metadata and readme stable tag.
- `Tested up to: 7.1`, `Requires at least: 6.3` and `Requires PHP: 7.4` are retained. Integration checks in this pass used WordPress **7.1.4** and PHP **8.3.33**.
- Settings, the `[brainstorm_cafe_podcast_player]` shortcode, the existing block identifier, theme/layout choices and CSS customization API are retained. Resume remains off by default; an existing explicit choice is preserved.
- Feeds must be direct public RSS/Atom URLs within the documented limits. Publisher-specific classes, inline styles and embedded widgets in descriptions no longer render. Site owners can continue styling the plugin's own selectors through their theme or custom CSS.
- Contributor remains `bobdylansdead`; contact remains `matt@brainstormcafe.com`. The Plugin URI and Author URI remain distinct.
- The plugin remains free forever and GPLv2-or-later. No accounts, subscriptions, analytics or runtime dependencies were added.

## Validation completed

| Check | Result |
|---|---|
| PHP parsing | All 8 PHP files pass on PHP 7.4.33 and 8.3.33 |
| JavaScript, CSS, block JSON | Syntax/parsing checks pass |
| WordPress integration | 50 assertions pass: 21 existing and 29 additional security/cache checks |
| Chromium browser tests | 30 scenarios pass: 24 existing and 6 additional security/reliability scenarios |
| Responsive and accessibility fixtures | Six configurations, including 320px and a narrow desktop column; no horizontal overflow or automated axe violations |
| Multisite uninstall | 205 sites visited; exactly 103 opted-in sites cleaned; blog context restored |
| Cleanup edge cases | Both PHP runtimes preserve settings for six false cleanup values, tolerate malformed URL data, and restrict cache deletion |
| Plugin Check 2.1.0 PHP rules | Both official PHP ruleset scans report 0 errors and 0 warnings |
| Additional WordPress static checks | Escaping, translation-domain and configured unique-prefix scans report 0 errors and 0 warnings |
| Release archive | Clean ZIP, one plugin root, source-byte comparison, metadata, contact, prefix and integrity checks |

The static scans are not the full Plugin Check dashboard/runtime suite or a WordPress.org approval. The automated accessibility scan is not an accessibility certification. Real-feed, active-theme, hosting and Safari/Firefox checks remain part of staging validation; browser scenarios here ran in Chromium. The minimum WordPress version was not separately exercised in this pass. No WordPress.org commit or production deployment was performed.

## Updating

On a staging site, upload `brainstorm-cafe-podcast-player.zip` through **Plugins → Add New → Upload Plugin**, then choose **Replace current with uploaded**. Existing settings and embeds are retained; uninstalling first is unnecessary. Exercise the real feed, refresh, chapters and optional resume, then run the full Plugin Check suite before publishing. Clear site/CDN caches if old assets remain visible.

The accompanying `brainstorm-cafe-podcast-player-1.6.1-wordpress-org-update.md` provides publication steps. The separate review-files ZIP contains test sources and results; it is not an installable plugin and should not be uploaded to WordPress.org.

---

# Previous release: 1.6.0

The following is the historical 1.6.0 report; its validation environment and limitations apply to that release. See the current results above for 1.6.1.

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
