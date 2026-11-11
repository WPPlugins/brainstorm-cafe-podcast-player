=== Brainstorm Cafe Podcast Player ===
Contributors: bobdylansdead
Tags: podcast, podcast player, rss, audio, episodes
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A polished RSS podcast player with themes, layouts, search, sticky controls, and Podcasting 2.0 support—free forever.

== Description ==

Brainstorm Cafe Podcast Player turns a compatible public podcast RSS feed into a polished, searchable episode library for your WordPress website.

Add your feed once, choose the layout, theme, and details you want to show, then place the player with a block or shortcode. The plugin plays media from your existing podcast host; it does not require you to republish episodes in WordPress.

= Free forever—without catches =

Brainstorm Cafe Podcast Player is free and will always remain free. There is no premium edition, feature paywall, recurring subscription, license key, required account, or limited trial. New features and updates are available to everyone.

The plugin is open-source software released under GPLv2 or later, the same license family used by WordPress.

= Player and listening experience =

* One polished, full-width shared audio player with play, pause, 15-second rewind, 30-second forward, seek, elapsed-time, volume, mute, and playback-speed controls.
* Optional browser-local resume positions, disabled by default, with a listener-accessible clear button.
* Clear playback error messages with a direct audio-file recovery link.
* Optional compact sticky player that stays available after playback starts and stays opaque when the outer player is transparent.
* Complete episode titles displayed above the full-width controls.
* Responsive layouts for phones, tablets, and desktops.
* Accent-insensitive search, season filtering, visible result counts, and progressive "Show more" browsing.
* Expandable episode notes.
* Native browser audio controls as a no-JavaScript fallback.

= Themes, layouts, and visible details =

* Light and dark themes with matching search and filter controls.
* Optional transparent outer background for better site-theme integration.
* List, card, and compact episode layouts.
* Individual visibility controls for podcast artwork and description, episode artwork and notes, dates, duration, season and episode numbers, authors, links, and explicit-content labels.
* CSS custom properties and an in-dashboard CSS guide for safe visual customization.

= WordPress integration =

* A dedicated Podcast Player section in the WordPress dashboard.
* A dynamic Brainstorm Cafe Podcast Player block with per-block overrides.
* A flexible `[brainstorm_cafe_podcast_player]` shortcode with per-embed overrides.
* One site-wide feed plus an optional feed override for individual blocks or shortcodes.
* A saved-settings preview, one-hour normalized feed cache, and manual refresh control.
* Optional Apple Podcasts, Spotify, YouTube, RSS, and two administrator-defined links.

= Podcasting 2.0 =

* Transcript and caption links when supplied by the podcast feed.
* Chapter markers that listeners load on demand and can use to seek within an episode.

= Privacy-minded by default =

* No analytics, advertising, tracking pixels, external fonts, or third-party JavaScript.
* No Brainstorm Cafe account or hosted service is required.
* Feed retrieval is handled by WordPress, while audio and images continue to come from the publisher-selected hosts.

== Installation ==

1. Upload the `brainstorm-cafe-podcast-player` folder to `/wp-content/plugins/`, or install the ZIP through Plugins > Add New > Upload Plugin.
2. Activate Brainstorm Cafe Podcast Player.
3. Open Podcast Player in the main dashboard menu.
4. Enter the public RSS feed URL supplied by your podcast host, choose the player options, and save.
5. Insert the Brainstorm Cafe Podcast Player block or add `[brainstorm_cafe_podcast_player]` to a page.

== Block ==

Insert the **Brainstorm Cafe Podcast Player** block from the Embed category. The block uses the site-wide settings by default and provides inspector controls for:

* Feed URL
* Theme
* Layout
* Transparent background
* Sticky mode
* Resume listening on this browser
* Episodes shown at once
* Total episodes available
* Search
* Season filtering
* Podcasting 2.0 transcripts
* Podcasting 2.0 chapters

Leave an override empty, or set its episode number to 0, to inherit the dashboard setting.

== Shortcode ==

The basic shortcode uses every saved setting:

`[brainstorm_cafe_podcast_player]`

Override the most common options for one embed:

`[brainstorm_cafe_podcast_player theme="dark" layout="cards" transparent="yes" sticky="yes" per_page="12" max_episodes="60"]`

Use another public feed for one embed:

`[brainstorm_cafe_podcast_player feed="https://example.com/podcast/feed.xml"]`

Available attributes:

* `feed`: Public HTTP or HTTPS RSS feed URL.
* `theme`: `light` or `dark`.
* `layout`: `list`, `cards`, or `compact`.
* `transparent`: `yes` or `no`.
* `sticky`: `yes` or `no`.
* `resume`: `yes` or `no`. Overrides the optional browser-local progress setting.
* `per_page`: Episodes revealed at once, from 1 to 50.
* `max_episodes`: Episodes loaded from the feed, from 1 to 200.
* `search`: `yes` or `no`.
* `season_filter`: `yes` or `no`.
* `podcast_image`: `yes` or `no`.
* `podcast_description`: `yes` or `no`.
* `episode_images`: `yes` or `no`.
* `episode_descriptions`: `yes` or `no`.
* `transcripts`: `yes` or `no`.
* `chapters`: `yes` or `no`.
* `dates`: `yes` or `no`.
* `duration`: `yes` or `no`.
* `numbers`: `yes` or `no`.
* `episode_links`: `yes` or `no`.
* `author`: `yes` or `no`.
* `explicit`: `yes` or `no`.
* `subscribe`: `yes` or `no`.

== CSS customization ==

Open Podcast Player > CSS guide for copyable examples and a selector reference. The neighboring Shortcode guide tab documents every shortcode attribute. A longer CSS guide is included at `docs/customizing-css.md` inside the plugin. Detailed release notes are included at `docs/changelog.md`.

Add custom rules in Appearance > Customize > Additional CSS, a child theme, or the site editor. Do not edit the plugin files because updates replace them.

The main design tokens can be overridden in one place:

`.braicapo-player { --braicapo-accent: #c2410c; --braicapo-radius: 8px; --braicapo-font: Georgia, serif; }`

== Feed behavior ==

WordPress retrieves and caches the RSS feed. The plugin also caches its normalized episode data for one hour. Use **Refresh feed now** on the settings page after publishing an episode when an immediate refresh is needed.

Use the actual public RSS or Atom URL, not a podcast website page. Feed requests accept responses up to 10 MiB, use a timeout of at most 10 seconds and follow at most three redirects. These limits apply to the feed document, not the episode audio files. HTTPS requests verify certificates, and WordPress validates the server-side destination.

Descriptions and show notes retain basic formatting, links, tables and images. Malformed tags are balanced to protect the surrounding player layout. Description fragments larger than 128 KiB are shown as plain text to bound formatting work; the text is retained. Publisher-supplied styles, classes, IDs, player attributes, forms and embedded controls are removed so feed content cannot impersonate the player or restyle the page.

The player supports standard RSS and Atom enclosures plus common iTunes podcast tags for artwork, duration, season, episode number, author, episode type, and explicit-content status. It also detects Podcasting 2.0 `podcast:transcript` and `podcast:chapters` episode tags. Missing optional data is simply omitted.

When a feed override selects a different podcast, site-wide Apple, Spotify, YouTube, and custom destination links are omitted so listeners are not sent to the primary podcast. The RSS link follows the selected feed.

Chapter JSON is never downloaded during the initial page load. A listener first opens the Chapters panel and selects **Load chapters**. Supported chapter markers become buttons that seek the shared audio player to the chapter start time.

== External services ==

This plugin does not depend on a service operated by Brainstorm Cafe. It works with URLs supplied by the site administrator or declared by the podcast publisher:

* WordPress requests the administrator-configured podcast RSS URL to parse and cache the feed. The podcast host receives the website server's request data, such as its IP address and HTTP user agent.
* A visitor's browser requests podcast audio and images from the URLs declared in the RSS feed when those resources are displayed or played.
* When a visitor selects **Load chapters**, the browser requests the HTTPS chapter JSON URL declared by that episode's `podcast:chapters` tag. The chapter host receives the visitor's request, without cookies or a referrer from this plugin. The request may fail if the publisher has not enabled browser access to the chapter file.
* Transcript, episode, and listening-platform links take visitors to their configured destinations only when selected.

Those independently operated podcast and platform hosts have their own terms and privacy policies. Site administrators should review the policies of the feed and services they choose to display.

== Privacy ==

Brainstorm Cafe Podcast Player does not collect analytics or send usage data to Brainstorm Cafe. Search, season filtering, pagination, audio controls, and chapter navigation run in the visitor's browser.

The optional **Resume where listeners left off** setting is off by default. When enabled, the plugin uses this website origin's browser localStorage (`braicapo_resume_v1`) for episode identifiers, listening positions, and last-save timestamps. It keeps at most 100 positions; positions older than 30 days are ignored and removed on the next successful save or clear action. This data stays in the browser and is not sent to WordPress or Brainstorm Cafe. It does not sync between devices or browsers. Listeners can choose **Clear saved progress** for a podcast, or clear the website's browser data. With this option disabled, the plugin neither reads nor writes resume data. Playback continues if storage is unavailable.

If the browser prevents saved progress from being cleared, the player reports the failure and directs the listener to the website's browser-data controls instead of reporting success.

== Support ==

For documentation and support, visit https://brainstormcafe.com/podcast-plugin/ or email matt@brainstormcafe.com.

== License ==

Copyright 2026 Matt Lawhead and Brainstorm Cafe.

Brainstorm Cafe Podcast Player is free software released under the GNU General Public License, version 2 or any later version. The complete GPLv2 text is included in `LICENSE.txt`.

== Uninstall behavior ==

Settings are preserved by default. To remove the plugin option and its cached feed data during uninstall, first enable **Delete settings when the plugin is uninstalled** under Data cleanup.

== Frequently Asked Questions ==

= Will this plugin remain free? =

Yes. Brainstorm Cafe Podcast Player is and will remain free, without a premium edition, feature paywall, subscription, license key, or required account. Updates and new features are available to everyone.

= Why does my newest episode not appear immediately? =

Feeds are cached for performance. Choose **Refresh feed now** under Podcast Player in the dashboard.

= Can I add more than one podcast? =

The settings screen stores one site-wide feed. A block or shortcode can override the feed URL for an individual embed.

= Does the player autoplay? =

No. Playback only starts after a visitor selects an episode.

= Does search send data anywhere? =

No. Search and season filtering happen locally in the visitor's browser against the episodes already on the page.

= What happens if an episode has no audio enclosure? =

The episode remains visible, but its action is labeled "Audio unavailable."

= Why do chapters ask me to load them? =

Podcasting 2.0 chapter files are hosted separately from the RSS feed. Loading them only after a listener chooses avoids hidden third-party requests and keeps the initial episode list fast. If browser access is unavailable, the original chapter file can still be opened directly. Chapter requests time out after 15 seconds and accept files up to 1 MiB. Modern browsers enforce the byte limit during streaming; the fallback checks the UTF-8 byte size before parsing. Up to 250 visible chapter markers are displayed.

== Changelog ==

= 1.6.2 =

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


= 1.6.1 =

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

= 1.6.0 =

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

= 1.5.4 =

* Confirmed compatibility with WordPress 7.1.

= 1.5.3 =

* Removed an invalid contributor entry so the readme lists only the verified WordPress.org plugin owner.

= 1.5.2 =

* Added the plugin owner's WordPress.org username to the contributors list.
* Re-audited collision-sensitive declarations and confirmed that they use the plugin-specific Brainstorm Cafe or `braicapo` prefix.

= 1.5.1 =

* Updated the author contact email to matt@brainstormcafe.com.

= 1.5.0 =

* Standardized WordPress handles, actions, stored option and transient keys, JavaScript globals, HTML classes, data attributes, and CSS custom properties on the unique `braicapo` prefix.
* Removed pre-release shortcode aliases that did not meet WordPress.org collision-avoidance requirements.
* Renamed internal PHP files to use the same plugin-specific prefix.

= 1.4.3 =

* Renamed plugin-wide PHP constants to use the complete Brainstorm Cafe Podcast Player prefix required by WordPress Plugin Checker.

= 1.4.2 =

* Updated the Plugin URI to the dedicated Brainstorm Cafe podcast plugin page so it is distinct from the Author URI.

= 1.4.1 =

* Updated uninstall function and multisite variable prefixes to match the rebranded plugin slug and satisfy WordPress Plugin Checker naming rules.

= 1.4.0 =

* Rebranded the plugin as Brainstorm Cafe Podcast Player with the new `brainstorm-cafe-podcast-player` distribution slug and text domain.
* Added `[brainstorm_cafe_podcast_player]` as the plugin shortcode.
* Added a clear free-forever commitment with no paywalls, subscriptions, license keys, or required accounts.
* Expanded the WordPress.org description, feature overview, privacy notes, and documentation.

= 1.3.2 =

* Matched the search and season controls to the selected light or dark player theme.
* Protected browse controls from conflicting WordPress theme form styles.
* Replaced the font-dependent search character with a consistent SVG icon.

= 1.3.1 =

* Made the sticky player substantially shorter with a compact responsive layout.
* Kept sticky controls fully opaque when the transparent-background option is enabled.
* Replaced font-dependent play and pause characters with consistent SVG icons.
* Removed inherited underlines from player controls and episode utility links.

= 1.3.0 =

* Added Podcasting 2.0 transcript and on-demand chapter support.
* Added global, block, and shortcode visibility controls for transcripts and chapters.
* Updated the dynamic block to Block API version 3.
* Added the required languages directory and corrected uninstall global prefixes for Plugin Check.
* Added the complete GPLv2 license text and an explicit GPLv2-or-later grant.
* Fixed front-end browsing initialization when search and season filters are both hidden.

= 1.2.0 =

* Moved the settings screen to its own top-level Podcast Player dashboard menu.
* Added a Brainstorm Cafe credit panel above the settings.
* Added an in-dashboard Shortcode guide beside the CSS guide.
* Added transparent-background settings with block and shortcode overrides.

= 1.1.0 =

* Redesigned the shared player so the complete episode title spans the player width.
* Added integrated play, seek, time, volume, mute, and playback-speed controls.
* Retained native browser controls as a progressive-enhancement fallback.
* Improved responsive and sticky-player presentation.

= 1.0.0 =

* Initial release.

== Upgrade Notice ==

= 1.6.2 =

Cache recovery, malformed show-note handling and resume fixes, with all 1.6.1 hardening included. Verified with WordPress 7.1.4. Existing settings and embeds remain; unusually large descriptions use plain text.


= 1.6.1 =

Security and reliability fixes for feed HTML, URLs, caching, cleanup and resume. Use a direct RSS/Atom URL; feeds are limited to 10 MiB and custom feed styling is removed. Existing settings and embeds are retained.

= 1.6.0 =

Playback and accessibility improvements, optional browser-local resume, and reliability fixes. Existing settings and embeds are retained; resume remains off until enabled.
