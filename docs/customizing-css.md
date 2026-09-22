# Customizing Brainstorm Cafe Podcast Player with CSS

Brainstorm Cafe Podcast Player deliberately uses CSS custom properties and stable, prefixed class names. You can restyle it without editing plugin files.

Add your rules in one of these places:

1. **Appearance → Customize → Additional CSS** on a classic theme.
2. Your child theme's stylesheet.
3. The custom CSS area supplied by your block theme or site builder.

Plugin updates replace files inside `brainstorm-cafe-podcast-player`, so do not edit `assets/css/player.css` directly.

## Design tokens

Override these properties on `.braicapo-player` to update both themes and all three layouts:

```css
.braicapo-player {
  --braicapo-accent: #c2410c;
  --braicapo-accent-hover: #9a3412;
  --braicapo-accent-contrast: #ffffff;
  --braicapo-radius: 8px;
  --braicapo-font: Georgia, serif;
}
```

The main token list is:

| Property | Purpose |
| --- | --- |
| `--braicapo-accent` | Buttons, links, and focus accents |
| `--braicapo-accent-hover` | Hover color for interactive elements |
| `--braicapo-accent-contrast` | Text displayed on the accent color |
| `--braicapo-bg` | Main player and episode background |
| `--braicapo-surface` | Subtle panels and expanded show notes |
| `--braicapo-surface-strong` | Shared audio player background |
| `--braicapo-text` | Primary text |
| `--braicapo-muted` | Dates, metadata, and supporting copy |
| `--braicapo-border` | Dividers and borders |
| `--braicapo-shadow` | Outer player shadow |
| `--braicapo-radius` | Main corner radius |
| `--braicapo-font` | Font stack, inherited from the theme by default |
| `--braicapo-sticky-bg` | Opaque sticky-bar background |
| `--braicapo-sticky-surface` | Sticky playback-speed surface |
| `--braicapo-sticky-border` | Sticky-bar borders |
| `--braicapo-field-bg` | Search and season-control surface |
| `--braicapo-field-text` | Search and season-control text |
| `--braicapo-field-placeholder` | Search placeholder |
| `--braicapo-field-border` | Search and season-control border |

## Target a theme

```css
/* Only players using the light theme. */
.braicapo-player.braicapo-theme-light {
  --braicapo-bg: #fffdf8;
  --braicapo-surface: #fff7e6;
}

/* Only players using the dark theme. */
.braicapo-player.braicapo-theme-dark {
  --braicapo-accent: #f59e0b;
  --braicapo-accent-hover: #fbbf24;
}
```

## Target a layout

```css
/* Stronger borders in the Cards layout. */
.braicapo-player.braicapo-layout-cards .braicapo-episode {
  border-width: 2px;
}

/* More space between rows in the List layout. */
.braicapo-player.braicapo-layout-list .braicapo-episodes {
  gap: 1.25rem;
}

/* Slightly larger titles in the Compact layout. */
.braicapo-player.braicapo-layout-compact .braicapo-episode-title {
  font-size: 1.05rem;
}
```

## Customize transparent mode

Enable **Transparent player background** under Podcast Player → Settings, or add `transparent="yes"` to an individual shortcode. The outer player background, border, and shadow disappear while subtle control surfaces remain for readability.

To remove those remaining surfaces too:

```css
.braicapo-player.braicapo-is-transparent {
  --braicapo-surface: transparent;
  --braicapo-surface-strong: transparent;
}
```

## Responsive changes

```css
/* Hide episode artwork on small screens while retaining podcast artwork. */
@media (max-width: 520px) {
  .braicapo-player .braicapo-episode-image {
    display: none;
  }

  .braicapo-player .braicapo-episode.braicapo-has-image {
    grid-template-columns: 1fr;
  }
}
```

## Useful selectors

| Selector | Element |
| --- | --- |
| `.braicapo-player` | Complete player and design tokens |
| `.braicapo-is-transparent` | Players using the transparent-background option |
| `.braicapo-podcast-header` | Podcast cover, title, author, and description |
| `.braicapo-podcast-artwork` | Podcast cover container |
| `.braicapo-subscribe-links` | Platform and custom links |
| `.braicapo-shared-player` | Shared now-playing audio controls |
| `.braicapo-now-playing` | Full-width current episode title |
| `.braicapo-custom-audio-controls` | Custom playback-control row |
| `.braicapo-main-play` | Main play/pause button |
| `.braicapo-transport` | Rewind, play/pause, forward group |
| `.braicapo-skip-button` | 15-second rewind and 30-second forward |
| `.braicapo-playback-feedback` | Audio failure message and recovery link |
| `.braicapo-results-count` | Visible/matching episode count |
| `.braicapo-resume-note` | Optional local progress notice and clear control |
| `.braicapo-progress` | Episode seek bar |
| `.braicapo-volume-control` | Mute button and volume slider |
| `.braicapo-browse-controls` | Search and season filter |
| `.braicapo-episodes` | Episode collection |
| `.braicapo-episode` | One episode row or card |
| `.braicapo-episode-image` | Episode artwork container |
| `.braicapo-episode-title` | Episode title |
| `.braicapo-episode-meta` | Number, date, duration, and explicit label |
| `.braicapo-episode-notes` | Expandable show notes |
| `.braicapo-episode-resources` | Podcasting 2.0 transcript and chapter panels |
| `.braicapo-resource-panel` | Expanded transcript or chapter surface |
| `.braicapo-chapter-button` | Chapter seek buttons |
| `.braicapo-play-button` | Episode play/pause button |
| `.braicapo-load-more` | Progressive episode-loading button |

Keep `.braicapo-player` at the start of custom selectors to prevent rules from affecting other components on the site.

The sticky bar uses its own opaque surface tokens even when transparent mode is enabled. Keep these surfaces opaque for legibility. Keep visible focus outlines and avoid hiding functional controls solely to reduce the bar height.
