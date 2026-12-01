# Get started with Brainstorm Cafe Podcast Player

## Add your podcast

1. Install and activate the plugin, then open **Podcast Player** in the dashboard.
2. Paste the direct public RSS or Atom feed URL from your podcast host. Use the feed URL, not the podcast website address.
3. Choose your default theme, layout, visible details and listening-platform links. Save settings.
4. Review the saved-settings preview. If the feed has just changed, choose **Refresh feed now**.

The default player uses a searchable episode library. The plugin is free forever; no account, license key or subscription is needed.

## Build and place a player

1. Open **Podcast Player → Player builder**.
2. Leave Feed URL empty to use the saved default, or enter another podcast's public feed.
3. Choose **Episode library**, **Latest episode** or **Single episode**. For Single episode, select an episode from the list.
4. Choose the theme and layout. Enable custom colors to set the accent and background. Text, fields and controls are adjusted for contrast; check transparent players against your actual page background.
5. Open **Playback and browsing** or **Visible details** to override options for this player.
6. Wait for **Preview ready**, then choose **Copy shortcode**. Changing a field disables copying until the new preview is ready.
7. Add a **Shortcode** block to a page and paste the generated shortcode. Preview the page, test playback and publish when ready.

The builder changes this embed's shortcode; it does not save new site-wide defaults. Its preview is interactive but disables sticky mode, saved progress, sharing and device controls. Those features apply to the published page. The preview uses an isolated frame, so also check the result inside your site's theme.

Alternatively, insert the **Brainstorm Cafe Podcast Player** block and use its sidebar controls. For a single episode, copy the 12-character episode ID from a generated builder shortcode into the block's Episode ID field.

## Useful examples

Default episode library:

```text
[brainstorm_cafe_podcast_player]
```

Always show the latest playable episode:

```text
[brainstorm_cafe_podcast_player display="latest"]
```

Latest episode with custom colors:

```text
[brainstorm_cafe_podcast_player display="latest" accent="#0077aa" background="#142135"]
```

Disable sharing and device integration for one embed:

```text
[brainstorm_cafe_podcast_player sharing="no" media_controls="no"]
```

Use the builder to generate a single-episode example with a real ID from your feed. Episode IDs are not episode numbers. Selection searches up to 200 entries in the current feed; it cannot recover an episode removed by the host. A stable publisher GUID keeps selection working after a title or audio URL edit. Missing or duplicated GUIDs use enclosure identity instead, so changing that URL can invalidate the selection.

## Share an episode or moment

1. Choose **Share** beside an episode.
2. For the current episode, select **Start at selected time** to include the position captured when the panel opened. Close and reopen the panel to capture a later position.
3. Copy the link, select it manually if copying is blocked, or choose the native Share option when your browser supports it.
4. Opening the link selects that episode and time, but does not autoplay. Press Play to listen.

Links depend on the same page URL, feed URL and an episode still available in a player on that page. If necessary, increase **Total episodes available** to include an older episode (up to 200). A shared position takes priority over optional saved progress. A broken or unavailable episode link produces a message rather than playing another episode.

## Device controls and optional resume

Sharing and device media controls are enabled on new installations. When updating from 1.6.x, they stay off until you enable them so existing players retain their behavior. Explicit saved choices from 1.7.0 are preserved. You can change either in Podcast Player settings, the builder, block controls or shortcode attributes. Supported browsers expose episode metadata and play/pause/seek controls through the operating system. Exact device buttons and background playback depend on the browser and operating system; the on-page controls continue working without Media Session support.

Resume is a separate option and remains off by default. When enabled, listening positions stay in this website origin's browser localStorage. They do not sync across devices or go to Brainstorm Cafe. Use **Clear saved progress** to remove a podcast's positions; if the browser blocks that action, use its website-data controls.

## Troubleshooting

- **Empty or stale feed:** confirm the direct feed URL, save settings and refresh the cache. Private/internal addresses are not supported. Feed documents are limited to 10 MiB; audio files are not subject to that limit.
- **Single episode unavailable:** pick an episode again in the builder. Check whether your host removed the item, changed its GUID or reused GUIDs.
- **Preview cannot load:** confirm administrator access, reload the builder to renew its nonce and verify the feed. A failed preview disables shortcode copying so you cannot copy an outdated draft.
- **Audio or chapters fail:** try the direct audio or chapter-file link. Hosting, HTTPS and cross-origin restrictions can affect playback or chapter downloads.
- **Colors look different on the page:** test the published preview within your theme, especially with transparency enabled. Clear site/CDN caches after updates if old styles remain.

Support: https://wordpress.org/support/plugin/brainstorm-cafe-podcast-player/ or matt@brainstormcafe.com.

## Updating from public version 1.6.2

Install 1.7.1 over the existing plugin using the normal WordPress update or **Replace current with uploaded**. Do not uninstall first. The plugin folder, main filename, saved settings, shortcode, block name, CSS hooks and browser listening-position keys are unchanged. Existing library embeds do not need editing. Feed caches rebuild automatically. Sharing and device controls are optional for existing 1.6.x settings; enable them when ready.
