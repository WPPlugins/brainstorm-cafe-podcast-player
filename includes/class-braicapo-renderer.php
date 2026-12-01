<?php
/**
 * Front-end podcast player markup.
 *
 * @package BrainstormCafePodcastPlayer
 */

namespace BrainstormCafe\SimplePodcastPlayer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders normalized feed data with settings or per-embed overrides.
 */
final class Renderer {
	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Feed service.
	 *
	 * @var Feed_Repository
	 */
	private $feeds;

	/**
	 * Unique player counter.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Create the renderer.
	 *
	 * @param Settings        $settings Settings service.
	 * @param Feed_Repository $feeds    Feed service.
	 */
	public function __construct( Settings $settings, Feed_Repository $feeds ) {
		$this->settings = $settings;
		$this->feeds    = $feeds;
	}

	/**
	 * Render a player.
	 *
	 * @param array $overrides Per-embed options.
	 * @param bool  $preview   Whether this is the dashboard preview.
	 * @return string
	 */
	public function render( $overrides = array(), $preview = false ) {
		$config = $this->effective_config( is_array( $overrides ) ? $overrides : array() );
		if ( $preview ) {
			$config['sticky_player'] = false;
			$config['remember_progress'] = false;
			$config['show_sharing'] = false;
			$config['media_controls'] = false;
		}

		if ( ! $config['rss_url'] ) {
			return $this->render_notice(
				__( 'Add a podcast RSS feed in the Brainstorm Cafe Podcast Player settings to get started.', 'brainstorm-cafe-podcast-player' ),
				'empty'
			);
		}

		$feed = $this->feeds->get( $config['rss_url'], 'library' === $config['display'] ? $config['max_episodes'] : 200 );
		if ( is_wp_error( $feed ) ) {
			$message = __( 'The podcast is temporarily unavailable. Please try again later.', 'brainstorm-cafe-podcast-player' );
			if ( $preview || current_user_can( 'manage_options' ) ) {
				$message .= ' ' . $feed->get_error_message();
			}
			return $this->render_notice( $message, 'error' );
		}

		wp_enqueue_style( 'braicapo-player' );
		wp_enqueue_script( 'braicapo-player' );

		++self::$instance;
		$instance_id = 'braicapo-player-' . self::$instance;
		$episodes    = isset( $feed['episodes'] ) && is_array( $feed['episodes'] ) ? $feed['episodes'] : array();
		if ( 'single' === $config['display'] ) {
			$episodes = array_slice( array_values( array_filter( $episodes, static function ( $episode ) use ( $config ) { return $episode['share_id'] === $config['episode'] || $episode['id'] === $config['episode']; } ) ), 0, 1 );
			if ( ! $episodes ) {
				return $this->render_notice( __( 'The selected episode is no longer available in this feed. Choose another episode in the player builder.', 'brainstorm-cafe-podcast-player' ), 'empty' );
			}
		} elseif ( 'latest' === $config['display'] ) {
			$latest = $this->first_playable_episode( $episodes );
			$episodes = $latest ? array( $latest ) : array_slice( $episodes, 0, 1 );
		}
		if ( 'library' !== $config['display'] ) {
			$config['show_search'] = false;
			$config['show_season_filter'] = false;
		}
		$first_audio = $this->first_playable_episode( $episodes );
		$seasons     = $this->get_seasons( $episodes );
		$classes     = array(
			'braicapo-player',
			'braicapo-theme-' . $config['theme'],
			'braicapo-layout-' . $config['layout'],
			'braicapo-display-' . $config['display'],
		);
		if ( $config['sticky_player'] ) {
			$classes[] = 'braicapo-is-sticky';
		}
		if ( $config['transparent_background'] ) {
			$classes[] = 'braicapo-is-transparent';
		}
		if ( $preview ) {
			$classes[] = 'braicapo-is-preview';
		}

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			data-braicapo-player
			style="<?php echo esc_attr( self::color_styles( $config ) ); ?>"
			data-braicapo-display="<?php echo esc_attr( $config['display'] ); ?>"
			data-braicapo-media-controls="<?php echo $config['media_controls'] ? 'true' : 'false'; ?>"
			data-braicapo-podcast-title="<?php echo esc_attr( $feed['title'] ); ?>"
			data-braicapo-podcast-image="<?php echo esc_url( $feed['image'] ); ?>"
			data-braicapo-resume="<?php echo $config['remember_progress'] ? 'true' : 'false'; ?>"
			data-braicapo-feed-id="<?php echo esc_attr( md5( $config['rss_url'] ) ); ?>"
			data-per-page="<?php echo esc_attr( $config['episodes_per_page'] ); ?>"
			aria-label="<?php echo esc_attr( sprintf( /* translators: %s: podcast title. */ __( '%s podcast player', 'brainstorm-cafe-podcast-player' ), $feed['title'] ) ); ?>"
		>
			<?php $this->render_podcast_header( $feed, $config ); ?>
			<?php $this->render_subscribe_links( $feed, $config ); ?>
			<?php $this->render_shared_player( $first_audio, $config ); ?>
			<p class="braicapo-link-status" data-braicapo-link-status role="status" hidden></p>
			<?php if ( $config['show_sharing'] ) { $this->render_share_panel( $instance_id ); } ?>
			<?php if ( $config['remember_progress'] ) : ?>
				<p class="braicapo-resume-note" data-braicapo-resume-note hidden><span data-braicapo-resume-status role="status"><?php esc_html_e( 'Progress is saved on this browser when storage is available.', 'brainstorm-cafe-podcast-player' ); ?></span> <button type="button" class="braicapo-clear-progress" data-braicapo-clear-progress><?php esc_html_e( 'Clear saved progress', 'brainstorm-cafe-podcast-player' ); ?></button></p>
			<?php endif; ?>

			<?php if ( $episodes ) : ?>
				<?php $this->render_browse_controls( $instance_id, $config, $seasons ); ?>
				<p class="braicapo-results-count" data-braicapo-results-count role="status" aria-live="polite" aria-atomic="true" hidden></p>
				<div class="braicapo-episodes" data-braicapo-episodes>
					<?php foreach ( $episodes as $index => $episode ) : ?>
						<?php $this->render_episode( $episode, $index, $config ); ?>
					<?php endforeach; ?>
				</div>
				<p class="braicapo-no-results" data-braicapo-no-results hidden><?php esc_html_e( 'No episodes match your search.', 'brainstorm-cafe-podcast-player' ); ?></p>
				<div class="braicapo-load-more-wrap">
					<button type="button" class="braicapo-load-more" data-braicapo-load-more hidden><?php esc_html_e( 'Show more episodes', 'brainstorm-cafe-podcast-player' ); ?></button>
				</div>
			<?php else : ?>
				<p class="braicapo-empty-episodes"><?php esc_html_e( 'No episodes were found in this feed.', 'brainstorm-cafe-podcast-player' ); ?></p>
			<?php endif; ?>
		</section>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Render the reusable, non-modal sharing panel.
	 *
	 * @param string $id Player instance ID.
	 * @return void
	 */
	private function render_share_panel( $id ) {
		?>
		<section class="braicapo-share-panel" data-braicapo-share-panel aria-label="<?php esc_attr_e( 'Share episode', 'brainstorm-cafe-podcast-player' ); ?>" hidden>
			<strong data-braicapo-share-title></strong>
			<label for="<?php echo esc_attr( $id . '-share-url' ); ?>"><?php esc_html_e( 'Episode link', 'brainstorm-cafe-podcast-player' ); ?></label>
			<input id="<?php echo esc_attr( $id . '-share-url' ); ?>" data-braicapo-share-url type="text" readonly>
			<label><input type="checkbox" data-braicapo-share-time> <?php esc_html_e( 'Start at selected time', 'brainstorm-cafe-podcast-player' ); ?> <span data-braicapo-share-time-label></span></label>
			<div class="braicapo-share-actions">
				<button type="button" data-braicapo-copy-link><?php esc_html_e( 'Copy link', 'brainstorm-cafe-podcast-player' ); ?></button>
				<button type="button" data-braicapo-native-share hidden><?php esc_html_e( 'Share with another app', 'brainstorm-cafe-podcast-player' ); ?></button>
				<button type="button" data-braicapo-close-share><?php esc_html_e( 'Close', 'brainstorm-cafe-podcast-player' ); ?></button>
			</div>
			<p data-braicapo-share-status role="status"></p>
		</section>
		<?php
	}

	/**
	 * Build a bounded color palette from validated hexadecimal overrides.
	 * Text and accent contrast are derived from the selected background.
	 *
	 * @param array $config Effective settings.
	 * @return string
	 */
	public static function color_styles( $config ) {
		if ( empty( $config['accent'] ) && empty( $config['background'] ) ) { return ''; }
		$dark = 'dark' === $config['theme'];
		$background = $config['background'] ?: ( $dark ? '#17151f' : '#ffffff' );
		$accent = $config['accent'] ?: ( $dark ? '#a78bfa' : '#6d3df5' );
		$rgb = static function ( $hex ) {
			$hex = ltrim( $hex, '#' );
			if ( 3 === strlen( $hex ) ) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
			return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		};
		$mix = static function ( $first, $second, $amount ) use ( $rgb ) {
			$a = $rgb( $first ); $b = $rgb( $second );
			return sprintf( '#%02x%02x%02x', (int) round( $a[0] + ( $b[0] - $a[0] ) * $amount ), (int) round( $a[1] + ( $b[1] - $a[1] ) * $amount ), (int) round( $a[2] + ( $b[2] - $a[2] ) * $amount ) );
		};
		$luma = static function ( $hex ) use ( $rgb ) {
			$c = array_map( static function ( $value ) { $value /= 255; return $value <= 0.04045 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 ); }, $rgb( $hex ) );
			return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
		};
		$ratio = static function ( $a, $b ) use ( $luma ) { $x = $luma( $a ); $y = $luma( $b ); return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 ); };
		$text = $ratio( $background, '#000000' ) >= $ratio( $background, '#ffffff' ) ? '#000000' : '#ffffff';
		$surface = $mix( $background, $text, 0.04 );
		$strong = $mix( $background, $text, 0.08 );
		// Near mid-grey, tinting toward the foreground can make text unreadable.
		// Reverse only the unsafe tints so familiar light/dark palettes stay intact.
		$away = '#000000' === $text ? '#ffffff' : '#000000';
		if ( $ratio( $text, $surface ) < 4.5 ) { $surface = $mix( $background, $away, 0.04 ); }
		if ( $ratio( $text, $strong ) < 4.5 ) { $strong = $mix( $background, $away, 0.08 ); }
		$base_accent = $accent;
		for ( $step = 0; $step <= 20 && min( $ratio( $accent, $background ), $ratio( $accent, $surface ), $ratio( $accent, $strong ) ) < 4.5; ++$step ) { $accent = $mix( $base_accent, $text, $step / 20 ); }
		$contrast = $ratio( $accent, '#000000' ) >= $ratio( $accent, '#ffffff' ) ? '#000000' : '#ffffff';
		$border = $mix( $background, $text, 0.3 );
		for ( $step = 7; $step <= 20 && min( $ratio( $border, $background ), $ratio( $border, $surface ), $ratio( $border, $strong ) ) < 3; ++$step ) { $border = $mix( $background, $text, $step / 20 ); }
		$values = array( 'accent' => $accent, 'accent-hover' => $accent, 'accent-contrast' => $contrast, 'bg' => $background, 'surface' => $surface, 'surface-strong' => $strong, 'text' => $text, 'muted' => $text, 'border' => $border, 'sticky-bg' => $background, 'sticky-surface' => $surface, 'sticky-border' => $border, 'field-bg' => $surface, 'field-text' => $text, 'field-placeholder' => $text, 'field-border' => $border );
		$css = '';
		foreach ( $values as $key => $value ) { $css .= '--braicapo-' . $key . ':' . $value . ';'; }
		return $css;
	}

	/**
	 * Merge global settings with shortcode or block overrides.
	 *
	 * @param array $overrides Raw overrides.
	 * @return array
	 */
	private function effective_config( $overrides ) {
		$overrides = array_filter( $overrides, 'is_scalar' );
		$config = $this->settings->get_all();
		$config['display'] = isset( $overrides['display'] ) && in_array( $overrides['display'], array( 'library', 'latest', 'single' ), true ) ? $overrides['display'] : 'library';
		$config['episode'] = isset( $overrides['episode'] ) && preg_match( '/^[a-f0-9]{12}$/D', (string) $overrides['episode'] ) ? (string) $overrides['episode'] : '';
		foreach ( array( 'accent', 'background' ) as $color ) {
			$config[ $color ] = isset( $overrides[ $color ] ) ? ( sanitize_hex_color( (string) $overrides[ $color ] ) ?: '' ) : '';
		}

		if ( ! empty( $overrides['feed'] ) ) {
			$feed_url = esc_url_raw( $overrides['feed'], array( 'http', 'https' ) );
			if ( $feed_url !== $config['rss_url'] ) {
				$config['apple_url'] = '';
				$config['spotify_url'] = '';
				$config['youtube_url'] = '';
				$config['custom_links'] = array();
			}
			$config['rss_url'] = $feed_url;
		}
		if ( ! empty( $overrides['theme'] ) && in_array( $overrides['theme'], array( 'light', 'dark' ), true ) ) {
			$config['theme'] = $overrides['theme'];
		}
		if ( ! empty( $overrides['layout'] ) && in_array( $overrides['layout'], array( 'list', 'cards', 'compact' ), true ) ) {
			$config['layout'] = $overrides['layout'];
		}

		if ( isset( $overrides['per_page'] ) && absint( $overrides['per_page'] ) > 0 ) {
			$config['episodes_per_page'] = max( 1, min( 50, absint( $overrides['per_page'] ) ) );
		}
		if ( isset( $overrides['max_episodes'] ) && absint( $overrides['max_episodes'] ) > 0 ) {
			$config['max_episodes'] = max( $config['episodes_per_page'], min( 200, absint( $overrides['max_episodes'] ) ) );
		}

		$boolean_map = array(
			'transparent'          => 'transparent_background',
			'sticky'               => 'sticky_player',
			'resume'               => 'remember_progress',
			'sharing'              => 'show_sharing',
			'media_controls'       => 'media_controls',
			'search'               => 'show_search',
			'season_filter'        => 'show_season_filter',
			'podcast_image'        => 'show_podcast_image',
			'podcast_description'  => 'show_podcast_description',
			'episode_images'       => 'show_episode_images',
			'episode_descriptions' => 'show_episode_descriptions',
			'transcripts'          => 'show_transcripts',
			'chapters'             => 'show_chapters',
			'dates'                => 'show_dates',
			'duration'             => 'show_duration',
			'numbers'              => 'show_episode_numbers',
			'episode_links'        => 'show_episode_links',
			'author'               => 'show_author',
			'explicit'             => 'show_explicit',
			'subscribe'            => 'show_subscribe_links',
		);

		foreach ( $boolean_map as $attribute => $setting ) {
			if ( isset( $overrides[ $attribute ] ) && '' !== (string) $overrides[ $attribute ] && 'inherit' !== $overrides[ $attribute ] ) {
				$config[ $setting ] = $this->to_bool( $overrides[ $attribute ], $config[ $setting ] );
			}
		}

		$config['episodes_per_page'] = max( 1, min( 50, absint( $config['episodes_per_page'] ) ) );
		$config['max_episodes']      = max( $config['episodes_per_page'], min( 200, absint( $config['max_episodes'] ) ) );

		return $config;
	}

	/**
	 * Render podcast identity.
	 *
	 * @param array $feed   Normalized feed.
	 * @param array $config Effective settings.
	 * @return void
	 */
	private function render_podcast_header( $feed, $config ) {
		$has_art = $config['show_podcast_image'] && ! empty( $feed['image'] );
		?>
		<header class="braicapo-podcast-header <?php echo $has_art ? 'braicapo-has-artwork' : ''; ?>">
			<?php if ( $has_art ) : ?>
				<div class="braicapo-podcast-artwork">
					<img src="<?php echo esc_url( $feed['image'] ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: podcast title. */ __( '%s cover art', 'brainstorm-cafe-podcast-player' ), $feed['title'] ) ); ?>" width="240" height="240">
				</div>
			<?php endif; ?>
			<div class="braicapo-podcast-copy">
				<p class="braicapo-kicker"><?php esc_html_e( 'Podcast', 'brainstorm-cafe-podcast-player' ); ?></p>
				<h2 class="braicapo-podcast-title">
					<?php if ( ! empty( $feed['link'] ) ) : ?><a href="<?php echo esc_url( $feed['link'] ); ?>"><?php endif; ?>
					<?php echo esc_html( $feed['title'] ); ?>
					<?php if ( ! empty( $feed['link'] ) ) : ?></a><?php endif; ?>
				</h2>
				<?php if ( $config['show_author'] && ! empty( $feed['author'] ) ) : ?>
					<p class="braicapo-podcast-author"><?php echo esc_html( $feed['author'] ); ?></p>
				<?php endif; ?>
				<?php if ( $config['show_podcast_description'] && ! empty( $feed['description'] ) ) : ?>
					<div class="braicapo-podcast-description"><?php echo wp_kses_post( Feed_Repository::sanitize_description( $feed['description'] ) ); ?></div>
				<?php endif; ?>
			</div>
		</header>
		<?php
	}

	/**
	 * Render platform and custom subscription links.
	 *
	 * @param array $feed   Normalized feed.
	 * @param array $config Effective settings.
	 * @return void
	 */
	private function render_subscribe_links( $feed, $config ) {
		if ( ! $config['show_subscribe_links'] ) {
			return;
		}

		$links = array();
		if ( ! empty( $config['apple_url'] ) ) {
			$links[] = array( 'label' => __( 'Apple Podcasts', 'brainstorm-cafe-podcast-player' ), 'url' => $config['apple_url'] );
		}
		if ( ! empty( $config['spotify_url'] ) ) {
			$links[] = array( 'label' => __( 'Spotify', 'brainstorm-cafe-podcast-player' ), 'url' => $config['spotify_url'] );
		}
		if ( ! empty( $config['youtube_url'] ) ) {
			$links[] = array( 'label' => __( 'YouTube', 'brainstorm-cafe-podcast-player' ), 'url' => $config['youtube_url'] );
		}
		if ( $config['show_rss_link'] && ! empty( $feed['feed_url'] ) ) {
			$links[] = array( 'label' => __( 'RSS', 'brainstorm-cafe-podcast-player' ), 'url' => $feed['feed_url'] );
		}
		foreach ( $config['custom_links'] as $link ) {
			if ( ! empty( $link['label'] ) && ! empty( $link['url'] ) ) {
				$links[] = $link;
			}
		}

		if ( ! $links ) {
			return;
		}
		?>
		<nav class="braicapo-subscribe-links" aria-label="<?php esc_attr_e( 'Listen and subscribe', 'brainstorm-cafe-podcast-player' ); ?>">
			<span class="braicapo-subscribe-label"><?php esc_html_e( 'Listen on', 'brainstorm-cafe-podcast-player' ); ?></span>
			<?php foreach ( $links as $link ) : ?>
				<a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $link['label'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'brainstorm-cafe-podcast-player' ); ?></span></a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Render shared HTML audio controls.
	 *
	 * @param array|null $episode First playable episode.
	 * @param array      $config  Effective settings.
	 * @return void
	 */
	private function render_shared_player( $episode, $config ) {
		if ( ! $episode ) {
			return;
		}
		?>
		<div class="braicapo-shared-player-slot">
			<div class="braicapo-shared-player" data-braicapo-shared-player>
				<button type="button" class="braicapo-sticky-dismiss" data-braicapo-dismiss-sticky aria-label="<?php esc_attr_e( 'Return player to its place on the page', 'brainstorm-cafe-podcast-player' ); ?>">&times;</button>
				<div class="braicapo-now-playing">
					<span><?php esc_html_e( 'Ready to play', 'brainstorm-cafe-podcast-player' ); ?></span>
					<strong data-braicapo-now-title><?php echo esc_html( $episode['title'] ); ?></strong>
				</div>

				<div class="braicapo-custom-audio-controls" data-braicapo-custom-controls role="group" aria-label="<?php esc_attr_e( 'Audio controls', 'brainstorm-cafe-podcast-player' ); ?>">
					<div class="braicapo-transport">
						<button type="button" class="braicapo-skip-button" data-braicapo-skip="-15" aria-label="<?php esc_attr_e( 'Rewind 15 seconds', 'brainstorm-cafe-podcast-player' ); ?>" disabled><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 9a8 8 0 1 1 0 6M4 3v6h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg><span aria-hidden="true">15</span></button>
					<button type="button" class="braicapo-main-play" data-braicapo-main-play aria-label="<?php esc_attr_e( 'Play current episode', 'brainstorm-cafe-podcast-player' ); ?>" aria-pressed="false">
						<span class="braicapo-main-play-symbol" aria-hidden="true">
							<svg class="braicapo-control-icon braicapo-control-icon-play" viewBox="0 0 24 24" focusable="false"><path d="M8 5v14l11-7z"></path></svg>
							<svg class="braicapo-control-icon braicapo-control-icon-pause" viewBox="0 0 24 24" focusable="false"><path d="M7 5h4v14H7zm6 0h4v14h-4z"></path></svg>
						</span>
					</button>

						<button type="button" class="braicapo-skip-button" data-braicapo-skip="30" aria-label="<?php esc_attr_e( 'Forward 30 seconds', 'brainstorm-cafe-podcast-player' ); ?>" disabled><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 9a8 8 0 1 0 0 6M20 3v6h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg><span aria-hidden="true">30</span></button>
					</div>
					<div class="braicapo-timeline">
						<input class="braicapo-progress" data-braicapo-progress type="range" min="0" max="0" value="0" step="0.1" aria-label="<?php esc_attr_e( 'Seek through episode', 'brainstorm-cafe-podcast-player' ); ?>" disabled>
						<div class="braicapo-time-display" aria-live="off">
							<time data-braicapo-current-time>0:00</time>
							<span aria-hidden="true">/</span>
							<time data-braicapo-duration>&ndash;:&ndash;&ndash;</time>
						</div>
					</div>

					<div class="braicapo-volume-control">
						<button type="button" class="braicapo-mute-button" data-braicapo-mute aria-label="<?php esc_attr_e( 'Mute audio', 'brainstorm-cafe-podcast-player' ); ?>" aria-pressed="false">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
								<path class="braicapo-volume-speaker" d="M4 9v6h4l5 4V5L8 9H4z"></path>
								<path class="braicapo-volume-waves" d="M16 8.2a5 5 0 0 1 0 7.6M18.7 5.5a9 9 0 0 1 0 13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path>
								<path class="braicapo-volume-muted" d="m17 9 5 5m0-5-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path>
							</svg>
						</button>
						<label>
							<span class="screen-reader-text"><?php esc_html_e( 'Volume', 'brainstorm-cafe-podcast-player' ); ?></span>
							<input class="braicapo-volume-slider" data-braicapo-volume type="range" min="0" max="1" value="1" step="0.05" aria-label="<?php esc_attr_e( 'Volume', 'brainstorm-cafe-podcast-player' ); ?>">
						</label>
					</div>

					<label class="braicapo-speed-control">
						<span class="screen-reader-text"><?php esc_html_e( 'Playback speed', 'brainstorm-cafe-podcast-player' ); ?></span>
						<select data-braicapo-speed aria-label="<?php esc_attr_e( 'Playback speed', 'brainstorm-cafe-podcast-player' ); ?>">
							<option value="0.75">0.75&times;</option>
							<option value="1" selected>1&times;</option>
							<option value="1.25">1.25&times;</option>
							<option value="1.5">1.5&times;</option>
							<option value="1.75">1.75&times;</option>
							<option value="2">2&times;</option>
						</select>
					</label>
				</div>

				<div class="braicapo-playback-feedback" data-braicapo-feedback hidden>
					<p data-braicapo-playback-status role="status" aria-live="polite"></p>
					<a data-braicapo-open-audio href="<?php echo esc_url( $episode['audio_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open audio file', 'brainstorm-cafe-podcast-player' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'brainstorm-cafe-podcast-player' ); ?></span></a>
				</div>
				<audio class="braicapo-audio" data-braicapo-audio controls preload="none" src="<?php echo esc_url( $episode['audio_url'] ); ?>">
					<?php esc_html_e( 'Your browser does not support the audio element.', 'brainstorm-cafe-podcast-player' ); ?>
				</audio>
			</div>
		</div>
		<?php
	}

	/**
	 * Render search and season filtering.
	 *
	 * @param string $instance_id Player ID.
	 * @param array  $config      Effective settings.
	 * @param array  $seasons     Available season values.
	 * @return void
	 */
	private function render_browse_controls( $instance_id, $config, $seasons ) {
		if ( ! $config['show_search'] && ( ! $config['show_season_filter'] || ! $seasons ) ) {
			return;
		}
		?>
		<div class="braicapo-browse-controls" data-braicapo-browse-controls>
			<?php if ( $config['show_search'] ) : ?>
				<label class="braicapo-search" for="<?php echo esc_attr( $instance_id . '-search' ); ?>">
					<span class="screen-reader-text"><?php esc_html_e( 'Search episodes', 'brainstorm-cafe-podcast-player' ); ?></span>
					<span class="braicapo-search-icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" focusable="false"><circle cx="10.5" cy="10.5" r="5.75" stroke-width="1.8"></circle><path d="m15 15 4.25 4.25" stroke-width="1.8" stroke-linecap="round"></path></svg>
					</span>
					<input id="<?php echo esc_attr( $instance_id . '-search' ); ?>" type="search" placeholder="<?php esc_attr_e( 'Search episodes…', 'brainstorm-cafe-podcast-player' ); ?>" data-braicapo-search autocomplete="off">
				</label>
			<?php endif; ?>
			<?php if ( $config['show_season_filter'] && $seasons ) : ?>
				<label class="braicapo-season-filter" for="<?php echo esc_attr( $instance_id . '-season' ); ?>">
					<span class="screen-reader-text"><?php esc_html_e( 'Filter by season', 'brainstorm-cafe-podcast-player' ); ?></span>
					<select id="<?php echo esc_attr( $instance_id . '-season' ); ?>" data-braicapo-season>
						<option value=""><?php esc_html_e( 'All seasons', 'brainstorm-cafe-podcast-player' ); ?></option>
						<?php foreach ( $seasons as $season ) : ?>
							<option value="<?php echo esc_attr( $season ); ?>"><?php echo esc_html( sprintf( /* translators: %s: season number. */ __( 'Season %s', 'brainstorm-cafe-podcast-player' ), $season ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render one episode for any layout.
	 *
	 * @param array $episode Normalized episode.
	 * @param int   $index   Zero-based feed index.
	 * @param array $config  Effective settings.
	 * @return void
	 */
	private function render_episode( $episode, $index, $config ) {
		$search_text = trim( $episode['title'] . ' ' . wp_strip_all_tags( $episode['description'] ) . ' ' . $episode['author'] );
		$number      = $this->episode_number( $episode );
		$has_image   = $config['show_episode_images'] && ! empty( $episode['image'] );
		?>
		<article
			class="braicapo-episode <?php echo $has_image ? 'braicapo-has-image' : ''; ?>"
			data-braicapo-episode
			data-braicapo-index="<?php echo esc_attr( $index ); ?>"
			data-braicapo-search="<?php echo esc_attr( $search_text ); ?>"
			data-braicapo-season="<?php echo esc_attr( $episode['season'] ); ?>"
		>
			<?php if ( $has_image ) : ?>
				<div class="braicapo-episode-image">
					<img src="<?php echo esc_url( $episode['image'] ); ?>" alt="" width="180" height="180" loading="lazy">
				</div>
			<?php endif; ?>

			<div class="braicapo-episode-body">
				<div class="braicapo-episode-meta">
					<?php if ( $config['show_episode_numbers'] && $number ) : ?><span><?php echo esc_html( $number ); ?></span><?php endif; ?>
					<?php if ( $config['show_dates'] && $episode['timestamp'] ) : ?><time datetime="<?php echo esc_attr( wp_date( 'c', $episode['timestamp'] ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $episode['timestamp'] ) ); ?></time><?php endif; ?>
					<?php if ( $config['show_duration'] && $episode['duration'] ) : ?><span><?php echo esc_html( $episode['duration'] ); ?></span><?php endif; ?>
					<?php if ( $config['show_explicit'] && $episode['explicit'] ) : ?><span class="braicapo-explicit"><?php esc_html_e( 'Explicit', 'brainstorm-cafe-podcast-player' ); ?></span><?php endif; ?>
				</div>

				<h3 class="braicapo-episode-title"><?php echo esc_html( $episode['title'] ); ?></h3>

				<?php if ( $config['show_author'] && $episode['author'] ) : ?>
					<p class="braicapo-episode-author"><?php echo esc_html( $episode['author'] ); ?></p>
				<?php endif; ?>

				<?php if ( $config['show_episode_descriptions'] && $episode['description'] ) : ?>
					<details class="braicapo-episode-notes">
						<summary><?php esc_html_e( 'Show notes', 'brainstorm-cafe-podcast-player' ); ?></summary>
						<div class="braicapo-episode-description"><?php echo wp_kses_post( Feed_Repository::sanitize_description( $episode['description'] ) ); ?></div>
					</details>
				<?php endif; ?>

				<?php $this->render_episode_resources( $episode, $config ); ?>

				<div class="braicapo-episode-actions">
					<?php if ( $episode['audio_url'] ) : ?>
						<button
							type="button"
							class="braicapo-play-button"
							data-braicapo-play
							data-braicapo-episode-id="<?php echo esc_attr( $episode['id'] ); ?>"
							data-braicapo-share-id="<?php echo esc_attr( $episode['share_id'] ); ?>"
							data-audio-url="<?php echo esc_url( $episode['audio_url'] ); ?>"
							data-episode-title="<?php echo esc_attr( $episode['title'] ); ?>"
							data-braicapo-episode-image="<?php echo esc_url( $episode['image'] ); ?>"
							aria-pressed="false"
						>
							<span class="braicapo-play-icon" aria-hidden="true">
								<svg class="braicapo-control-icon braicapo-control-icon-play" viewBox="0 0 24 24" focusable="false"><path d="M8 5v14l11-7z"></path></svg>
								<svg class="braicapo-control-icon braicapo-control-icon-pause" viewBox="0 0 24 24" focusable="false"><path d="M7 5h4v14H7zm6 0h4v14h-4z"></path></svg>
							</span>
							<span data-braicapo-play-label><?php esc_html_e( 'Play episode', 'brainstorm-cafe-podcast-player' ); ?></span><span class="screen-reader-text">: <?php echo esc_html( $episode['title'] ); ?></span>
						</button>
						<a class="braicapo-audio-fallback" href="<?php echo esc_url( $episode['audio_url'] ); ?>"><?php esc_html_e( 'Open audio file', 'brainstorm-cafe-podcast-player' ); ?></a>
					<?php else : ?>
						<span class="braicapo-no-audio"><?php esc_html_e( 'Audio unavailable', 'brainstorm-cafe-podcast-player' ); ?></span>
					<?php endif; ?>

					<?php if ( $config['show_sharing'] && $episode['audio_url'] ) : ?>
						<button type="button" class="braicapo-share-button" data-braicapo-share="<?php echo esc_attr( $episode['share_id'] ); ?>" hidden><?php esc_html_e( 'Share', 'brainstorm-cafe-podcast-player' ); ?><span class="screen-reader-text">: <?php echo esc_html( $episode['title'] ); ?></span></button>
					<?php endif; ?>
					<?php if ( $config['show_episode_links'] && $episode['link'] ) : ?>
						<a class="braicapo-episode-link" href="<?php echo esc_url( $episode['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Episode page ↗', 'brainstorm-cafe-podcast-player' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'brainstorm-cafe-podcast-player' ); ?></span></a>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php
	}

	/**
	 * Render Podcasting 2.0 transcript and chapter resources.
	 *
	 * Chapter JSON is requested by the visitor's browser only after they choose
	 * to load it. This avoids hidden third-party requests and keeps page loading
	 * independent of the number of episodes in the feed.
	 *
	 * @param array $episode Normalized episode.
	 * @param array $config  Effective settings.
	 * @return void
	 */
	private function render_episode_resources( $episode, $config ) {
		$transcripts = $config['show_transcripts'] && ! empty( $episode['transcripts'] ) && is_array( $episode['transcripts'] ) ? $episode['transcripts'] : array();
		$chapters    = $config['show_chapters'] && ! empty( $episode['chapters']['url'] ) && ! empty( $episode['audio_url'] ) ? $episode['chapters'] : array();

		if ( ! $transcripts && ! $chapters ) {
			return;
		}
		?>
		<div class="braicapo-episode-resources">
			<?php if ( $transcripts ) : ?>
				<details class="braicapo-episode-resource braicapo-transcript-resource">
					<summary><?php esc_html_e( 'Transcript', 'brainstorm-cafe-podcast-player' ); ?></summary>
					<div class="braicapo-resource-panel">
						<ul class="braicapo-transcript-list">
							<?php foreach ( $transcripts as $transcript ) : ?>
								<li>
									<a href="<?php echo esc_url( $transcript['url'] ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo esc_html( $this->transcript_label( $transcript ) ); ?>
										<span aria-hidden="true">↗</span><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'brainstorm-cafe-podcast-player' ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</details>
			<?php endif; ?>

			<?php if ( $chapters ) : ?>
				<details
					class="braicapo-episode-resource braicapo-chapters-resource"
					data-braicapo-chapters
					data-chapters-url="<?php echo esc_url( $chapters['url'] ); ?>"
					data-audio-url="<?php echo esc_url( $episode['audio_url'] ); ?>"
					data-episode-title="<?php echo esc_attr( $episode['title'] ); ?>"
				>
					<summary><?php esc_html_e( 'Chapters', 'brainstorm-cafe-podcast-player' ); ?></summary>
					<div class="braicapo-resource-panel">
						<p class="braicapo-resource-note"><?php esc_html_e( 'Chapter data is hosted by the podcast publisher and is loaded only when you choose.', 'brainstorm-cafe-podcast-player' ); ?></p>
						<div class="braicapo-resource-actions">
							<button type="button" class="braicapo-load-chapters" data-braicapo-load-chapters><?php esc_html_e( 'Load chapters', 'brainstorm-cafe-podcast-player' ); ?></button>
							<a href="<?php echo esc_url( $chapters['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open chapter file ↗', 'brainstorm-cafe-podcast-player' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'brainstorm-cafe-podcast-player' ); ?></span></a>
						</div>
						<p class="braicapo-chapters-status" data-braicapo-chapters-status aria-live="polite"></p>
						<ol class="braicapo-chapter-list" data-braicapo-chapter-list hidden></ol>
					</div>
				</details>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Build a concise label for one Podcasting 2.0 transcript resource.
	 *
	 * @param array $transcript Normalized transcript resource.
	 * @return string
	 */
	private function transcript_label( $transcript ) {
		$is_captions = isset( $transcript['rel'] ) && 'captions' === strtolower( (string) $transcript['rel'] );
		$label       = $is_captions ? __( 'Captions', 'brainstorm-cafe-podcast-player' ) : __( 'Transcript', 'brainstorm-cafe-podcast-player' );
		$details     = array();
		$type        = isset( $transcript['type'] ) ? strtolower( (string) $transcript['type'] ) : '';

		$formats = array(
			'text/html'             => 'HTML',
			'text/plain'            => __( 'Text', 'brainstorm-cafe-podcast-player' ),
			'text/vtt'              => 'WebVTT',
			'application/json'      => 'JSON',
			'application/x-subrip'  => 'SRT',
			'application/srt'       => 'SRT',
		);
		if ( isset( $formats[ $type ] ) ) {
			$details[] = $formats[ $type ];
		} elseif ( $type ) {
			$details[] = $type;
		}
		if ( ! empty( $transcript['language'] ) ) {
			$details[] = (string) $transcript['language'];
		}

		return $details ? $label . ' (' . implode( ' · ', $details ) . ')' : $label;
	}

	/**
	 * Find the first episode with an audio enclosure.
	 *
	 * @param array $episodes Normalized episodes.
	 * @return array|null
	 */
	private function first_playable_episode( $episodes ) {
		foreach ( $episodes as $episode ) {
			if ( ! empty( $episode['audio_url'] ) ) {
				return $episode;
			}
		}
		return null;
	}

	/**
	 * Build a sorted list of season identifiers.
	 *
	 * @param array $episodes Normalized episodes.
	 * @return array
	 */
	private function get_seasons( $episodes ) {
		$seasons = array();
		foreach ( $episodes as $episode ) {
			if ( '' !== (string) $episode['season'] ) {
				$seasons[] = (string) $episode['season'];
			}
		}
		$seasons = array_values( array_unique( $seasons ) );
		natcasesort( $seasons );
		return array_values( $seasons );
	}

	/**
	 * Produce a concise season/episode label.
	 *
	 * @param array $episode Normalized episode.
	 * @return string
	 */
	private function episode_number( $episode ) {
		$parts = array();
		if ( '' !== (string) $episode['season'] ) {
			$parts[] = sprintf( /* translators: %s: season number. */ __( 'S%s', 'brainstorm-cafe-podcast-player' ), $episode['season'] );
		}
		if ( '' !== (string) $episode['episode'] ) {
			$parts[] = sprintf( /* translators: %s: episode number. */ __( 'E%s', 'brainstorm-cafe-podcast-player' ), $episode['episode'] );
		}

		return implode( ' · ', $parts );
	}

	/**
	 * Render an empty or error state.
	 *
	 * @param string $message Notice text.
	 * @param string $type    Notice type.
	 * @return string
	 */
	private function render_notice( $message, $type ) {
		wp_enqueue_style( 'braicapo-player' );
		return '<div class="braicapo-player braicapo-theme-light braicapo-player-notice braicapo-player-notice--' . esc_attr( $type ) . '"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Parse a human-friendly boolean override.
	 *
	 * @param mixed $value    Override.
	 * @param bool  $fallback Current setting.
	 * @return bool
	 */
	private function to_bool( $value, $fallback ) {
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( '1', 'true', 'yes', 'on', 'show', 'enabled' ), true ) ) {
			return true;
		}
		if ( in_array( $value, array( '0', 'false', 'no', 'off', 'hide', 'disabled' ), true ) ) {
			return false;
		}
		return (bool) $fallback;
	}
}
