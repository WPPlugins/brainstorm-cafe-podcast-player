# Brainstorm Cafe Podcast Player — detailed changelog

Version 1.7.1 is the next public release after 1.6.2. Development builds 1.6.3, 1.6.4 and 1.7.0 were not public releases.

## 1.7.1

* Supports a direct in-place update from public version 1.6.2. Keeps the same plugin folder, main filename, settings option, shortcode, block identifier, CSS hooks and browser progress keys; no settings reset or content conversion is needed.
* Keeps sharing and device media controls off for existing 1.6.x configurations until enabled. New installations receive the new defaults; explicit choices from private 1.7.0 builds are retained.
* Prevents generated episode links from copying WordPress preview nonces, preview parameters or Customizer state; preserves public page and language parameters.
* Corrects custom-color text and link contrast on mid-grey surfaces and derives higher-contrast control borders.
* Finds the latest playable episode within up to 200 feed entries, even when non-audio entries exceed the library display limit.
* Clears the builder's loading state when an invalid draft cancels an in-flight preview.
* Includes the previously unpublished 1.7.0 features: visual player builder, library/latest/selected episode displays, custom colors, episode/timestamp sharing and supported browser/device media controls.
* Includes the previously unpublished 1.6.3 and 1.6.4 fixes for safe feed failure handling, valid cache reuse, historical dates, playback retry positions, chapter-download recovery, saved-progress retention, narrow show notes and keyboard volume feedback. Detailed development changes follow below.
* Retains WordPress 6.3 and PHP 7.4 minimum requirements and the free-forever GPL license.

## 1.7.0

Development build; changes first included in the public 1.7.1 release.

* Added an administrator-only visual Player builder with live preview, episode selection, theme/layout/visibility controls, custom colors and shortcode copying.
* Added library, latest-playable and single-episode display modes to shortcodes and the block.
* Added GUID-based sharing/pinned-episode IDs while preserving existing browser-resume keys. Missing or duplicate GUIDs fall back to enclosure identity.
* Added episode and optional timestamp sharing, manual-copy recovery, native sharing where supported and keyboard focus handling.
* Shared links select one matching embed, reveal filtered or paginated episodes, prioritize explicit timestamps over saved progress and never autoplay.
* Added Media Session metadata and guarded play, pause, stop and seek actions, with ownership handed to the active player.
* Added per-embed hex colors with automatically derived contrast for text, buttons, form fields and sticky surfaces.
* Protected preview requests with administrator capability and nonce checks, field-specific validation and existing safe feed retrieval; isolated previews in a sandboxed iframe.
* Added settings/block/shortcode controls for sharing and device integration; both enabled by default and individually switchable.
* Advanced the normalized feed cache schema; retained saved settings, existing shortcodes/blocks, CSS selectors and optional resume behavior.
* Added a getting-started guide, four real-interface directory screenshots and updated publication materials.
* Expanded browser coverage to Chromium, Firefox and Linux WebKit; retained WordPress 7.1 testing metadata, WordPress 6.3 minimum and PHP 7.4 minimum.

## 1.6.4

Development build; changes first included in the public 1.7.1 release.

* Fixed switching between distinct episodes that share an audio URL, including independent playback state and saved progress.
* Prevented returning to an older position in another embed after an episode finishes or its progress is reset near a playback boundary.
* Validated saved-progress entries before sorting them, so malformed entries no longer discard valid listening positions.
* Wrapped long publisher titles, author names and metadata to prevent horizontal page overflow on narrow screens.
* Added keyboard-focusable scrolling regions around show-note tables while preserving table semantics and a usable no-JavaScript layout.
* Added percentage-based volume feedback for assistive technology, synchronized with keyboard volume and mute controls.
* Rejected out-of-range duration values before integer conversion so extreme feed values cannot display negative times; advanced the normalized cache schema.
* Updated compatibility validation for WordPress 7.1.5 and retained the WordPress 6.3 and PHP 7.4 minimum requirements.
* Aligned all release markers at 1.6.4 and preserved existing settings, embeds, shortcode and CSS customization hooks.

## 1.6.3

Development build; changes first included in the public 1.7.1 release.

* Kept validated feed-cache hits independent of network destination lookups, so a temporary DNS or URL-validation failure does not hide an unexpired cached player. Fresh and forced requests still require WordPress safe-URL checks.
* Converted exceptions during feed fetching/parsing into safe, briefly cached error messages while always removing temporary request hooks.
* Preserved negative Unix timestamps so publication dates before 1970 display the correct year; advanced the normalized cache schema to rebuild affected data automatically.
* Preserved the current listening position when retrying a failed audio source, with or without optional saved progress.
* Preserved chapter selections across initial audio-download failures, while respecting newer resume positions from another embed.
* Replaced malformed or blank chapter titles with localized fallback labels without discarding otherwise valid chapter markers.
* Cancelled failed and timed-out chapter streams, handled cancellation failures, and discarded responses that arrive after timeout.
* Added regression coverage for feed caching, exception recovery, historical dates, playback retry and malformed chapter downloads.
* Aligned the plugin header, runtime asset version, block metadata and stable tag at 1.6.3; retained the existing settings, shortcode and block identifiers.

## 1.6.2

* Validated normalized cached feed and episode structures before rendering; malformed entries are discarded and rebuilt instead of causing PHP warnings or type errors.
* Rejected malformed cached error values rather than casting them to text.
* Balanced allowed show-note markup so unmatched publisher tags do not disrupt the surrounding player layout.
* Displayed description fragments larger than 128 KiB as safe plain text to bound HTML balancing work, with stable entity handling on repeated sanitization.
* Fixed returning to an earlier duplicate player so it resumes from the latest shared position.
* Preserved explicit manual seeks, skips and chapter choices instead of overriding them with automatic resume.
* Suppressed old-position restoration for the current page session after a blocked progress-clear operation, while retaining accurate failure feedback.
* Corrected feed-refresh notices and dashboard help about browser-storage retention.
* Advanced the normalized cache schema, retaining existing settings, shortcodes, blocks and CSS selectors.
* Verified WordPress 7.1.4, the minimum WordPress 6.3 release line and PHP 7.4/8.3/8.5 integration, plus the current block-editor iframe on native PHP 8.4.
* Completed Plugin Check 2.2.0 with runtime checks enabled; updated detailed release notes and publication copy.


## 1.6.1

* Restricted feed-description HTML and sanitized it again when rendered, removing player hooks, page styling, forms and embedded controls while preserving basic formatting.
* Scoped JavaScript controls to their owning player and excluded description content and nested player lookalikes.
* Required absolute HTTP/HTTPS feed and media URLs without embedded credentials; validated audio sources and recovery links before use.
* Limited feed responses to 10 MiB, request timeouts to 10 seconds and redirects to three; enforced safe URL checks and TLS verification, and disabled website-to-feed discovery.
* Fixed manual refresh to clear legacy and current WordPress global feed caches and bypass the parser cache during a forced refresh.
* Scoped temporary feed hooks to the requested feed and removed them even after exceptions.
* Restricted normalized-cache cleanup to valid plugin cache keys and bounded the cache-key registry.
* Required explicit true values for checkbox settings and uninstall cleanup; malformed false values no longer enable deletion or resume.
* Preserved multisite blog context after cleanup exceptions and handled malformed saved feed URLs safely.
* Saved the active player's progress before a duplicate embed resumes the same episode.
* Reported blocked progress clearing accurately and bounded stored progress input before JSON parsing.
* Enforced chapter UTF-8 byte limits in the non-streaming fallback and validated the final response URL.
* Accepted valid minute-based durations longer than 99 minutes.
* Updated the normalized-feed cache schema and clarified feed limits, supported show-note formatting and browser-storage retention.
* Retained existing settings, embeds, WordPress 7.1 tested metadata, WordPress 6.3 minimum, PHP 7.4 minimum and the free-forever commitment.

## 1.6.0

* Added 15-second rewind and 30-second forward buttons, with safe beginning/end limits.
* Added optional browser-local resume positions, disabled by default, with settings, block and shortcode controls and a clear-progress button.
* Added playback error messages and direct audio-file recovery links; blocked storage no longer prevents normal playback.
* Fixed pending chapter jumps affecting newly selected episodes, and start chapter playback from the original user gesture.
* Added a 15-second chapter timeout, 1 MiB response limit, retry behavior and stricter chapter timestamp validation.
* Kept playback speed consistent when changing episodes and synchronized the displayed ready, playing, paused and finished states.
* Prevented multiple sticky players overlapping after switching between embeds.
* Added accent-insensitive episode search and accessible counts of visible/matching episodes.
* Improved focus after chapter loading, sticky dismissal and Show more; respect reduced-motion preferences during scrolling.
* Hardened settings and shortcode handling against unexpected array values and malformed saved options.
* Prevented a feed override from inheriting another podcast's platform and custom subscription links.
* Preserved season zero and case-sensitive transcript URLs; exclude known non-audio document enclosures and validate durations.
* Updated the normalized feed cache schema so corrected episode data is rebuilt automatically.
* Fixed multisite uninstall to process sites in batches beyond the first 100, while respecting each site's cleanup choice.
* Added translated clipboard success/failure feedback and fallback copying when the Clipboard API is denied.
* Improved transport controls in narrow columns and small viewports, focus visibility and long-content wrapping.
* Expanded privacy, CSS, shortcode and release documentation. Retained WordPress 7.1 compatibility metadata, WordPress 6.3 minimum and PHP 7.4 minimum.

## 1.5.4

* Confirmed compatibility with WordPress 7.1.

## 1.5.3

* Removed an invalid contributor entry so the readme lists only the verified WordPress.org plugin owner.

## 1.5.2

* Added the plugin owner's WordPress.org username to the contributors list.
* Re-audited collision-sensitive declarations and confirmed that they use the plugin-specific Brainstorm Cafe or `braicapo` prefix.

## 1.5.1

* Updated the author contact email to matt@brainstormcafe.com.

## 1.5.0

* Standardized WordPress handles, actions, stored option and transient keys, JavaScript globals, HTML classes, data attributes, and CSS custom properties on the unique `braicapo` prefix.
* Removed pre-release shortcode aliases that did not meet WordPress.org collision-avoidance requirements.
* Renamed internal PHP files to use the same plugin-specific prefix.

## 1.4.3

* Renamed plugin-wide PHP constants to use the complete Brainstorm Cafe Podcast Player prefix required by WordPress Plugin Checker.

## 1.4.2

* Updated the Plugin URI to the dedicated Brainstorm Cafe podcast plugin page so it is distinct from the Author URI.

## 1.4.1

* Updated uninstall function and multisite variable prefixes to match the rebranded plugin slug and satisfy WordPress Plugin Checker naming rules.

## 1.4.0

* Rebranded the plugin as Brainstorm Cafe Podcast Player with the new `brainstorm-cafe-podcast-player` distribution slug and text domain.
* Added `[brainstorm_cafe_podcast_player]` as the plugin shortcode.
* Added a clear free-forever commitment with no paywalls, subscriptions, license keys, or required accounts.
* Expanded the WordPress.org description, feature overview, privacy notes, and documentation.

## 1.3.2

* Matched the search and season controls to the selected light or dark player theme.
* Protected browse controls from conflicting WordPress theme form styles.
* Replaced the font-dependent search character with a consistent SVG icon.

## 1.3.1

* Made the sticky player substantially shorter with a compact responsive layout.
* Kept sticky controls fully opaque when the transparent-background option is enabled.
* Replaced font-dependent play and pause characters with consistent SVG icons.
* Removed inherited underlines from player controls and episode utility links.

## 1.3.0

* Added Podcasting 2.0 transcript and on-demand chapter support.
* Added global, block, and shortcode visibility controls for transcripts and chapters.
* Updated the dynamic block to Block API version 3.
* Added the required languages directory and corrected uninstall global prefixes for Plugin Check.
* Added the complete GPLv2 license text and an explicit GPLv2-or-later grant.
* Fixed front-end browsing initialization when search and season filters are both hidden.

## 1.2.0

* Moved the settings screen to its own top-level Podcast Player dashboard menu.
* Added a Brainstorm Cafe credit panel above the settings.
* Added an in-dashboard Shortcode guide beside the CSS guide.
* Added transparent-background settings with block and shortcode overrides.

## 1.1.0

* Redesigned the shared player so the complete episode title spans the player width.
* Added integrated play, seek, time, volume, mute, and playback-speed controls.
* Retained native browser controls as a progressive-enhancement fallback.
* Improved responsive and sticky-player presentation.

## 1.0.0

* Initial release.

