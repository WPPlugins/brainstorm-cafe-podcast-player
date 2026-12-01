<?php
/**
 * Dashboard settings and administration UI.
 *
 * @package BrainstormCafePodcastPlayer
 */

namespace BrainstormCafe\SimplePodcastPlayer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns the single-podcast v1 configuration.
 */
final class Settings {
	/** WordPress option name. */
	const OPTION_NAME = 'braicapo_settings';

	/** Settings page slug. */
	const PAGE_SLUG = 'brainstorm-cafe-podcast-player';

	/**
	 * Feed service.
	 *
	 * @var Feed_Repository
	 */
	private $feeds;

	/**
	 * Player renderer, attached after construction to avoid a circular dependency.
	 *
	 * @var Renderer|null
	 */
	private $renderer = null;

	/**
	 * Create the settings service.
	 *
	 * @param Feed_Repository $feeds Feed service.
	 */
	public function __construct( Feed_Repository $feeds ) {
		$this->feeds = $feeds;
	}

	/**
	 * Set the front-end renderer used by the saved-settings preview.
	 *
	 * @param Renderer $renderer Player renderer.
	 * @return void
	 */
	public function set_renderer( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_braicapo_refresh_feed', array( $this, 'refresh_feed' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BRAINSTORM_CAFE_PODCAST_PLAYER_FILE ), array( $this, 'add_plugin_action_link' ) );
	}

	/**
	 * Default configuration.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'rss_url'                   => '',
			'theme'                     => 'light',
			'layout'                    => 'list',
			'transparent_background'    => false,
			'sticky_player'             => false,
			'remember_progress'         => false,
			'show_sharing'              => true,
			'media_controls'            => true,
			'episodes_per_page'         => 20,
			'max_episodes'              => 100,
			'show_search'               => true,
			'show_season_filter'        => true,
			'show_podcast_image'        => true,
			'show_podcast_description'  => true,
			'show_episode_images'       => true,
			'show_episode_descriptions' => true,
			'show_transcripts'          => true,
			'show_chapters'             => true,
			'show_dates'                => true,
			'show_duration'             => true,
			'show_episode_numbers'      => true,
			'show_episode_links'        => true,
			'show_author'               => true,
			'show_explicit'             => true,
			'show_subscribe_links'      => true,
			'show_rss_link'             => true,
			'apple_url'                 => '',
			'spotify_url'               => '',
			'youtube_url'               => '',
			'custom_links'              => array(
				array(
					'label' => '',
					'url'   => '',
				),
				array(
					'label' => '',
					'url'   => '',
				),
			),
			'cleanup_on_uninstall'      => false,
		);
	}

	/**
	 * Return saved settings merged with defaults.
	 *
	 * @return array
	 */
	public function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$defaults = self::defaults();
		// Preserve existing embeds when upgrading from a release without these controls.
		// Explicit saved choices and per-embed overrides still take precedence.
		foreach ( array( 'show_sharing', 'media_controls' ) as $key ) {
			if ( $saved && ! array_key_exists( $key, $saved ) ) {
				$defaults[ $key ] = false;
			}
		}
		$data     = $defaults;
		foreach ( $defaults as $key => $default ) {
			if ( isset( $saved[ $key ] ) && is_scalar( $saved[ $key ] ) ) {
				$data[ $key ] = is_bool( $default ) ? in_array( $saved[ $key ], array( true, 1, '1', 'yes', 'on', 'true' ), true ) : $saved[ $key ];
			}
		}
		$data['theme']             = $this->allowed_value( $data['theme'], array( 'light', 'dark' ), 'light' );
		$data['layout']            = $this->allowed_value( $data['layout'], array( 'list', 'cards', 'compact' ), 'list' );
		$data['episodes_per_page'] = $this->bounded_int( $data['episodes_per_page'], 1, 50, 20 );
		$data['max_episodes']      = $this->bounded_int( $data['max_episodes'], $data['episodes_per_page'], 200, 100 );
		foreach ( array( 'rss_url', 'apple_url', 'spotify_url', 'youtube_url' ) as $key ) {
			$data[ $key ] = esc_url_raw( (string) $data[ $key ], array( 'http', 'https' ) );
		}
		$data['custom_links'] = array();
		$links = isset( $saved['custom_links'] ) && is_array( $saved['custom_links'] ) ? array_slice( array_values( $saved['custom_links'] ), 0, 2 ) : array();
		foreach ( $links as $link ) {
			$link = is_array( $link ) ? $link : array();
			$data['custom_links'][] = array(
				'label' => isset( $link['label'] ) && is_scalar( $link['label'] ) ? sanitize_text_field( $link['label'] ) : '',
				'url'   => isset( $link['url'] ) && is_scalar( $link['url'] ) ? esc_url_raw( $link['url'], array( 'http', 'https' ) ) : '',
			);
		}

		if ( ! isset( $data['custom_links'] ) || ! is_array( $data['custom_links'] ) ) {
			$data['custom_links'] = self::defaults()['custom_links'];
		}
		$data['custom_links'] = array_pad( array_slice( $data['custom_links'], 0, 2 ), 2, array( 'label' => '', 'url' => '' ) );

		return $data;
	}

	/**
	 * Add the top-level dashboard page.
	 *
	 * @return void
	 */
	public function add_settings_page() {
		add_menu_page(
			__( 'Brainstorm Cafe Podcast Player', 'brainstorm-cafe-podcast-player' ),
			__( 'Podcast Player', 'brainstorm-cafe-podcast-player' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-controls-volumeon',
			58
		);
	}

	/**
	 * Register the settings array with WordPress.
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			'braicapo_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'default'           => self::defaults(),
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * Validate and normalize dashboard input.
	 *
	 * @param mixed $input Raw option value.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		foreach ( $input as $key => $value ) {
			if ( 'custom_links' !== $key && ! is_scalar( $value ) ) {
				unset( $input[ $key ] );
			}
		}
		$old      = $this->get_all();
		$defaults = self::defaults();
		$output   = $defaults;

		$raw_feed = isset( $input['rss_url'] ) ? trim( (string) $input['rss_url'] ) : '';
		$feed_url = esc_url_raw( $raw_feed, array( 'http', 'https' ) );
		if ( $raw_feed && ( ! $feed_url || ! wp_http_validate_url( $feed_url ) ) ) {
			add_settings_error(
				self::OPTION_NAME,
				'braicapo_invalid_feed_url',
				__( 'The RSS feed URL was not saved because it is not a valid public HTTP or HTTPS URL.', 'brainstorm-cafe-podcast-player' ),
				'error'
			);
			$feed_url = $old['rss_url'];
		}
		$output['rss_url'] = $feed_url;

		$output['theme']  = $this->allowed_value( isset( $input['theme'] ) ? $input['theme'] : '', array( 'light', 'dark' ), $defaults['theme'] );
		$output['layout'] = $this->allowed_value( isset( $input['layout'] ) ? $input['layout'] : '', array( 'list', 'cards', 'compact' ), $defaults['layout'] );

		$output['episodes_per_page'] = $this->bounded_int( isset( $input['episodes_per_page'] ) ? $input['episodes_per_page'] : 20, 1, 50, 20 );
		$output['max_episodes']      = $this->bounded_int( isset( $input['max_episodes'] ) ? $input['max_episodes'] : 100, $output['episodes_per_page'], 200, 100 );

		$checkboxes = array(
			'transparent_background',
			'sticky_player',
			'remember_progress',
			'show_sharing',
			'media_controls',
			'show_search',
			'show_season_filter',
			'show_podcast_image',
			'show_podcast_description',
			'show_episode_images',
			'show_episode_descriptions',
			'show_transcripts',
			'show_chapters',
			'show_dates',
			'show_duration',
			'show_episode_numbers',
			'show_episode_links',
			'show_author',
			'show_explicit',
			'show_subscribe_links',
			'show_rss_link',
			'cleanup_on_uninstall',
		);
		foreach ( $checkboxes as $key ) {
			$output[ $key ] = isset( $input[ $key ] ) && in_array( $input[ $key ], array( true, 1, '1', 'yes', 'on', 'true' ), true );
		}

		foreach ( array( 'apple_url', 'spotify_url', 'youtube_url' ) as $key ) {
			$output[ $key ] = $this->sanitize_optional_url( isset( $input[ $key ] ) ? $input[ $key ] : '', $key );
		}

		$output['custom_links'] = array();
		$custom_links           = isset( $input['custom_links'] ) && is_array( $input['custom_links'] ) ? $input['custom_links'] : array();
		for ( $index = 0; $index < 2; ++$index ) {
			$link  = isset( $custom_links[ $index ] ) && is_array( $custom_links[ $index ] ) ? $custom_links[ $index ] : array();
			$label = isset( $link['label'] ) && is_scalar( $link['label'] ) ? sanitize_text_field( $link['label'] ) : '';
			$url   = $this->sanitize_optional_url( isset( $link['url'] ) ? $link['url'] : '', 'custom_link_' . $index );

			if ( ( $label && ! $url ) || ( $url && ! $label ) ) {
				add_settings_error(
					self::OPTION_NAME,
					'braicapo_incomplete_custom_link_' . $index,
					sprintf(
						/* translators: %d: custom link number. */
						__( 'Custom link %d needs both a label and a URL before it will appear.', 'brainstorm-cafe-podcast-player' ),
						$index + 1
					),
					'warning'
				);
			}

			$output['custom_links'][] = array(
				'label' => $label,
				'url'   => $url,
			);
		}

		if ( $old['rss_url'] !== $output['rss_url'] ) {
			Feed_Repository::clear_cache( $old['rss_url'] );
			Feed_Repository::clear_cache( $output['rss_url'] );
		}

		return $output;
	}

	/**
	 * Load settings-page styles and the front-end preview assets.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'braicapo-player' );
		wp_enqueue_script( 'braicapo-player' );
		wp_enqueue_style( 'braicapo-admin', BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'assets/css/admin.css', array(), BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION );
		wp_enqueue_script( 'braicapo-admin', BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'assets/js/admin.js', array(), BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION, true );
		wp_localize_script( 'braicapo-admin', 'braicapo_admin_l10n', array(
			'copied' => __( 'Copied', 'brainstorm-cafe-podcast-player' ),
			'copyFailed' => __( 'Copy failed. Select and copy the text manually.', 'brainstorm-cafe-podcast-player' ),
		) );
	}

	/**
	 * Render settings and documentation tabs.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $tab, array( 'settings', 'css', 'shortcode' ), true ) ) {
			$tab = 'settings';
		}
		?>
		<div class="wrap braicapo-admin-wrap">
			<div class="braicapo-admin-hero">
				<div>
					<p class="braicapo-eyebrow"><?php esc_html_e( 'Brainstorm Cafe', 'brainstorm-cafe-podcast-player' ); ?></p>
					<h1><?php esc_html_e( 'Brainstorm Cafe Podcast Player', 'brainstorm-cafe-podcast-player' ); ?></h1>
					<p><?php esc_html_e( 'Turn a public podcast RSS feed into a fast, flexible episode library.', 'brainstorm-cafe-podcast-player' ); ?></p>
				</div>
				<span class="braicapo-version"><?php echo esc_html( 'v' . BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION ); ?></span>
			</div>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Podcast Player settings', 'brainstorm-cafe-podcast-player' ); ?>">
				<a class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'Settings', 'brainstorm-cafe-podcast-player' ); ?></a>
				<a class="nav-tab" href="<?php echo esc_url( admin_url( 'admin.php?page=braicapo-player-builder' ) ); ?>"><?php esc_html_e( 'Player builder', 'brainstorm-cafe-podcast-player' ); ?></a>
				<a class="nav-tab <?php echo 'css' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=css' ) ); ?>"><?php esc_html_e( 'CSS guide', 'brainstorm-cafe-podcast-player' ); ?></a>
				<a class="nav-tab <?php echo 'shortcode' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=shortcode' ) ); ?>"><?php esc_html_e( 'Shortcode guide', 'brainstorm-cafe-podcast-player' ); ?></a>
			</nav>

			<?php
			if ( 'css' === $tab ) {
				$this->render_css_guide();
			} elseif ( 'shortcode' === $tab ) {
				$this->render_shortcode_guide();
			} else {
				$this->render_settings_form();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render the main form and saved-settings preview.
	 *
	 * @return void
	 */
	private function render_settings_form() {
		$settings = $this->get_all();
		settings_errors( self::OPTION_NAME );
		if ( ! empty( $_GET['braicapo_refreshed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The feed cache was cleared. Check Feed status below for the latest connection result.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
			<?php
		}
		?>
		<div class="braicapo-credit-note">
			<span class="dashicons dashicons-heart" aria-hidden="true"></span>
			<p><?php esc_html_e( 'This free plugin is brought to you by', 'brainstorm-cafe-podcast-player' ); ?> <a href="https://brainstormcafe.com/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Brainstorm Cafe', 'brainstorm-cafe-podcast-player' ); ?></a>. <?php esc_html_e( 'It is free forever, with no paywalls, subscriptions, license keys, or required accounts.', 'brainstorm-cafe-podcast-player' ); ?></p>
		</div>
		<div class="braicapo-admin-columns">
			<main>
				<form action="options.php" method="post">
					<?php settings_fields( 'braicapo_settings_group' ); ?>

					<section class="braicapo-settings-card">
						<div class="braicapo-section-heading">
							<span>1</span>
							<div><h2><?php esc_html_e( 'Podcast feed', 'brainstorm-cafe-podcast-player' ); ?></h2><p><?php esc_html_e( 'Enter the public RSS URL supplied by your podcast host.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
						</div>
						<label class="braicapo-field-label" for="braicapo-rss-url"><?php esc_html_e( 'RSS feed URL', 'brainstorm-cafe-podcast-player' ); ?></label>
						<input class="regular-text code braicapo-wide-input" type="url" id="braicapo-rss-url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[rss_url]" value="<?php echo esc_attr( $settings['rss_url'] ); ?>" placeholder="https://example.com/podcast/feed.xml">
					</section>

					<section class="braicapo-settings-card">
						<div class="braicapo-section-heading">
							<span>2</span>
							<div><h2><?php esc_html_e( 'Appearance', 'brainstorm-cafe-podcast-player' ); ?></h2><p><?php esc_html_e( 'Set the site-wide defaults. Blocks and shortcodes can override them.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
						</div>

						<fieldset class="braicapo-option-group">
							<legend><?php esc_html_e( 'Theme', 'brainstorm-cafe-podcast-player' ); ?></legend>
							<div class="braicapo-radio-cards braicapo-radio-cards--two">
								<?php $this->render_radio_card( 'theme', 'light', __( 'Light', 'brainstorm-cafe-podcast-player' ), __( 'Bright surfaces with dark type.', 'brainstorm-cafe-podcast-player' ), $settings['theme'] ); ?>
								<?php $this->render_radio_card( 'theme', 'dark', __( 'Dark', 'brainstorm-cafe-podcast-player' ), __( 'Deep surfaces with light type.', 'brainstorm-cafe-podcast-player' ), $settings['theme'] ); ?>
							</div>
						</fieldset>

						<fieldset class="braicapo-option-group">
							<legend><?php esc_html_e( 'Layout', 'brainstorm-cafe-podcast-player' ); ?></legend>
							<div class="braicapo-radio-cards">
								<?php $this->render_radio_card( 'layout', 'list', __( 'List', 'brainstorm-cafe-podcast-player' ), __( 'Comfortable stacked episode rows.', 'brainstorm-cafe-podcast-player' ), $settings['layout'] ); ?>
								<?php $this->render_radio_card( 'layout', 'cards', __( 'Cards', 'brainstorm-cafe-podcast-player' ), __( 'Responsive artwork-forward grid.', 'brainstorm-cafe-podcast-player' ), $settings['layout'] ); ?>
								<?php $this->render_radio_card( 'layout', 'compact', __( 'Compact', 'brainstorm-cafe-podcast-player' ), __( 'Dense, text-first episode index.', 'brainstorm-cafe-podcast-player' ), $settings['layout'] ); ?>
							</div>
						</fieldset>

						<?php $this->render_toggle( 'transparent_background', __( 'Transparent player background', 'brainstorm-cafe-podcast-player' ), __( 'Remove the outer panel background, border, and shadow while keeping the controls readable.', 'brainstorm-cafe-podcast-player' ), $settings['transparent_background'] ); ?>
						<?php $this->render_toggle( 'sticky_player', __( 'Sticky player after playback starts', 'brainstorm-cafe-podcast-player' ), __( 'Keep the shared controls at the bottom of the browser until dismissed.', 'brainstorm-cafe-podcast-player' ), $settings['sticky_player'] ); ?>
						<?php $this->render_toggle( 'show_sharing', __( 'Episode sharing', 'brainstorm-cafe-podcast-player' ), __( 'Let listeners copy links to episodes and playback times.', 'brainstorm-cafe-podcast-player' ), $settings['show_sharing'] ); ?>
						<?php $this->render_toggle( 'media_controls', __( 'Device media controls', 'brainstorm-cafe-podcast-player' ), __( 'Show episode information and playback controls on supported lock screens and headsets.', 'brainstorm-cafe-podcast-player' ), $settings['media_controls'] ); ?>
						<?php $this->render_toggle( 'remember_progress', __( 'Resume where listeners left off', 'brainstorm-cafe-podcast-player' ), __( 'Optional browser storage. Positions older than 30 days are ignored and removed on the next successful save or clear. No account or server storage.', 'brainstorm-cafe-podcast-player' ), $settings['remember_progress'] ); ?>
					</section>

					<section class="braicapo-settings-card">
						<div class="braicapo-section-heading">
							<span>3</span>
							<div><h2><?php esc_html_e( 'Episode browsing', 'brainstorm-cafe-podcast-player' ); ?></h2><p><?php esc_html_e( 'Control how much of the archive is available to visitors.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
						</div>
						<div class="braicapo-field-row">
							<label><span><?php esc_html_e( 'Episodes shown at once', 'brainstorm-cafe-podcast-player' ); ?></span><input type="number" min="1" max="50" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[episodes_per_page]" value="<?php echo esc_attr( $settings['episodes_per_page'] ); ?>"></label>
							<label><span><?php esc_html_e( 'Episodes available to browse', 'brainstorm-cafe-podcast-player' ); ?></span><input type="number" min="1" max="200" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_episodes]" value="<?php echo esc_attr( $settings['max_episodes'] ); ?>"></label>
						</div>
						<?php $this->render_toggle( 'show_search', __( 'Episode search', 'brainstorm-cafe-podcast-player' ), __( 'Searches episode titles, descriptions, and authors instantly, ignoring common accent differences.', 'brainstorm-cafe-podcast-player' ), $settings['show_search'] ); ?>
						<?php $this->render_toggle( 'show_season_filter', __( 'Season filter', 'brainstorm-cafe-podcast-player' ), __( 'Appears when the feed provides season numbers.', 'brainstorm-cafe-podcast-player' ), $settings['show_season_filter'] ); ?>
					</section>

					<section class="braicapo-settings-card">
						<div class="braicapo-section-heading">
							<span>4</span>
							<div><h2><?php esc_html_e( 'Visible feed details', 'brainstorm-cafe-podcast-player' ); ?></h2><p><?php esc_html_e( 'Episode notes remain collapsed until a visitor asks to read them.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
						</div>
						<div class="braicapo-toggle-grid">
							<?php $this->render_toggle( 'show_podcast_image', __( 'Podcast artwork', 'brainstorm-cafe-podcast-player' ), '', $settings['show_podcast_image'], true ); ?>
							<?php $this->render_toggle( 'show_podcast_description', __( 'Podcast description', 'brainstorm-cafe-podcast-player' ), '', $settings['show_podcast_description'], true ); ?>
							<?php $this->render_toggle( 'show_episode_images', __( 'Episode artwork', 'brainstorm-cafe-podcast-player' ), '', $settings['show_episode_images'], true ); ?>
							<?php $this->render_toggle( 'show_episode_descriptions', __( 'Expandable episode notes', 'brainstorm-cafe-podcast-player' ), '', $settings['show_episode_descriptions'], true ); ?>
							<?php $this->render_toggle( 'show_transcripts', __( 'Podcasting 2.0 transcripts', 'brainstorm-cafe-podcast-player' ), __( 'Shows transcript and caption links when supplied by the feed.', 'brainstorm-cafe-podcast-player' ), $settings['show_transcripts'], true ); ?>
							<?php $this->render_toggle( 'show_chapters', __( 'Podcasting 2.0 chapters', 'brainstorm-cafe-podcast-player' ), __( 'Lets listeners load chapter markers on demand when supplied by the feed.', 'brainstorm-cafe-podcast-player' ), $settings['show_chapters'], true ); ?>
							<?php $this->render_toggle( 'show_dates', __( 'Publication dates', 'brainstorm-cafe-podcast-player' ), '', $settings['show_dates'], true ); ?>
							<?php $this->render_toggle( 'show_duration', __( 'Durations', 'brainstorm-cafe-podcast-player' ), '', $settings['show_duration'], true ); ?>
							<?php $this->render_toggle( 'show_episode_numbers', __( 'Season and episode numbers', 'brainstorm-cafe-podcast-player' ), '', $settings['show_episode_numbers'], true ); ?>
							<?php $this->render_toggle( 'show_episode_links', __( 'Episode webpage links', 'brainstorm-cafe-podcast-player' ), '', $settings['show_episode_links'], true ); ?>
							<?php $this->render_toggle( 'show_author', __( 'Podcast and episode authors', 'brainstorm-cafe-podcast-player' ), '', $settings['show_author'], true ); ?>
							<?php $this->render_toggle( 'show_explicit', __( 'Explicit-content labels', 'brainstorm-cafe-podcast-player' ), '', $settings['show_explicit'], true ); ?>
						</div>
					</section>

					<section class="braicapo-settings-card">
						<div class="braicapo-section-heading">
							<span>5</span>
							<div><h2><?php esc_html_e( 'Listen and subscribe links', 'brainstorm-cafe-podcast-player' ); ?></h2><p><?php esc_html_e( 'Only links with a URL are displayed.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
						</div>
						<?php $this->render_toggle( 'show_subscribe_links', __( 'Show the link row', 'brainstorm-cafe-podcast-player' ), '', $settings['show_subscribe_links'] ); ?>
						<?php $this->render_toggle( 'show_rss_link', __( 'Include the RSS feed link', 'brainstorm-cafe-podcast-player' ), '', $settings['show_rss_link'] ); ?>
						<div class="braicapo-link-fields">
							<?php $this->render_url_field( 'apple_url', __( 'Apple Podcasts URL', 'brainstorm-cafe-podcast-player' ), $settings['apple_url'], 'https://podcasts.apple.com/…' ); ?>
							<?php $this->render_url_field( 'spotify_url', __( 'Spotify URL', 'brainstorm-cafe-podcast-player' ), $settings['spotify_url'], 'https://open.spotify.com/show/…' ); ?>
							<?php $this->render_url_field( 'youtube_url', __( 'YouTube URL', 'brainstorm-cafe-podcast-player' ), $settings['youtube_url'], 'https://youtube.com/@…' ); ?>
						</div>
						<h3><?php esc_html_e( 'Custom links', 'brainstorm-cafe-podcast-player' ); ?></h3>
						<?php foreach ( $settings['custom_links'] as $index => $link ) : ?>
							<div class="braicapo-custom-link-row">
								<label><span><?php echo esc_html( sprintf( /* translators: %d: custom link number. */ __( 'Link %d label', 'brainstorm-cafe-podcast-player' ), $index + 1 ) ); ?></span><input type="text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[custom_links][<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( isset( $link['label'] ) ? $link['label'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Patreon', 'brainstorm-cafe-podcast-player' ); ?>"></label>
								<label><span><?php esc_html_e( 'URL', 'brainstorm-cafe-podcast-player' ); ?></span><input type="url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[custom_links][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( isset( $link['url'] ) ? $link['url'] : '' ); ?>" placeholder="https://"></label>
							</div>
						<?php endforeach; ?>
					</section>

					<section class="braicapo-settings-card">
						<div class="braicapo-section-heading">
							<span>6</span>
							<div><h2><?php esc_html_e( 'Data cleanup', 'brainstorm-cafe-podcast-player' ); ?></h2><p><?php esc_html_e( 'Settings are preserved by default if the plugin is removed.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
						</div>
						<?php $this->render_toggle( 'cleanup_on_uninstall', __( 'Delete settings when the plugin is uninstalled', 'brainstorm-cafe-podcast-player' ), __( 'This cannot be undone after uninstalling.', 'brainstorm-cafe-podcast-player' ), $settings['cleanup_on_uninstall'] ); ?>
					</section>

					<?php submit_button( __( 'Save player settings', 'brainstorm-cafe-podcast-player' ) ); ?>
				</form>
			</main>

			<aside class="braicapo-admin-sidebar">
				<div class="braicapo-sidebar-card">
					<h2><?php esc_html_e( 'Add the player', 'brainstorm-cafe-podcast-player' ); ?></h2>
					<p><?php esc_html_e( 'Insert the “Brainstorm Cafe Podcast Player” block, or paste this shortcode into any page or post.', 'brainstorm-cafe-podcast-player' ); ?></p>
					<div class="braicapo-copy-row"><code id="braicapo-shortcode">[brainstorm_cafe_podcast_player]</code><button type="button" class="button" data-braicapo-copy="#braicapo-shortcode"><?php esc_html_e( 'Copy', 'brainstorm-cafe-podcast-player' ); ?></button></div>
					<p class="description"><?php esc_html_e( 'Theme, layout, transparency, feed, episode count, and browsing controls can be overridden per block or shortcode.', 'brainstorm-cafe-podcast-player' ); ?></p>
				</div>

				<?php $this->render_feed_status( $settings ); ?>

				<div class="braicapo-sidebar-card braicapo-preview-card">
					<h2><?php esc_html_e( 'Saved-settings preview', 'brainstorm-cafe-podcast-player' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Save changes to update this three-episode preview.', 'brainstorm-cafe-podcast-player' ); ?></p>
					<?php
					if ( $this->renderer ) {
						echo $this->renderer->render( array( 'per_page' => 3, 'max_episodes' => 3, 'search' => 'no', 'season_filter' => 'no' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</aside>
		</div>
		<?php
	}

	/**
	 * Show feed health and a cache-refresh action.
	 *
	 * @param array $settings Current settings.
	 * @return void
	 */
	private function render_feed_status( $settings ) {
		?>
		<div class="braicapo-sidebar-card">
			<h2><?php esc_html_e( 'Feed status', 'brainstorm-cafe-podcast-player' ); ?></h2>
			<?php if ( ! $settings['rss_url'] ) : ?>
				<p class="braicapo-status braicapo-status--neutral"><span></span><?php esc_html_e( 'Waiting for an RSS URL.', 'brainstorm-cafe-podcast-player' ); ?></p>
			<?php else : ?>
				<?php $feed = $this->feeds->get( $settings['rss_url'], min( 3, $settings['max_episodes'] ) ); ?>
				<?php if ( is_wp_error( $feed ) ) : ?>
					<p class="braicapo-status braicapo-status--error"><span></span><?php echo esc_html( $feed->get_error_message() ); ?></p>
				<?php else : ?>
					<p class="braicapo-status braicapo-status--success"><span></span><?php esc_html_e( 'Connected', 'brainstorm-cafe-podcast-player' ); ?></p>
					<p><strong><?php echo esc_html( $feed['title'] ); ?></strong><br><?php echo esc_html( sprintf( /* translators: %d: number of feed episodes found for status check. */ _n( '%d recent episode loaded', '%d recent episodes loaded', count( $feed['episodes'] ), 'brainstorm-cafe-podcast-player' ), count( $feed['episodes'] ) ) ); ?></p>
				<?php endif; ?>

				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="braicapo_refresh_feed">
					<?php wp_nonce_field( 'braicapo_refresh_feed' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Refresh feed now', 'brainstorm-cafe-podcast-player' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render CSS customization documentation.
	 *
	 * @return void
	 */
	private function render_css_guide() {
		?>
		<div class="braicapo-docs">
			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Customize without editing the plugin', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<p><?php esc_html_e( 'Add CSS in Appearance → Customize → Additional CSS, your child theme, or your site’s code editor. Plugin updates will then leave it untouched.', 'brainstorm-cafe-podcast-player' ); ?></p>
				<p><?php esc_html_e( 'Scope changes to .braicapo-player so they do not affect other audio players.', 'brainstorm-cafe-podcast-player' ); ?></p>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Change colors and shape', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<pre><code>.braicapo-player {
  --braicapo-accent: #c2410c;
  --braicapo-accent-contrast: #ffffff;
  --braicapo-radius: 8px;
  --braicapo-font: Georgia, serif;
}</code></pre>
				<button type="button" class="button" data-braicapo-copy-previous><?php esc_html_e( 'Copy CSS', 'brainstorm-cafe-podcast-player' ); ?></button>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Target one theme or layout', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<pre><code>/* Dark theme only */
.braicapo-player.braicapo-theme-dark { --braicapo-accent: #f59e0b; }

/* Card layout only */
.braicapo-player.braicapo-layout-cards .braicapo-episode { border-width: 2px; }

/* Hide artwork on small screens */
@media (max-width: 520px) {
  .braicapo-player .braicapo-episode-image { display: none; }
  .braicapo-player .braicapo-episode.braicapo-has-image { grid-template-columns: 1fr; }
}</code></pre>
				<button type="button" class="button" data-braicapo-copy-previous><?php esc_html_e( 'Copy CSS', 'brainstorm-cafe-podcast-player' ); ?></button>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Customize transparent players', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<p><?php esc_html_e( 'Transparent mode removes the outer panel while retaining subtle surfaces around controls. You can make those surfaces fully transparent too:', 'brainstorm-cafe-podcast-player' ); ?></p>
				<pre><code>.braicapo-player.braicapo-is-transparent {
  --braicapo-surface: transparent;
  --braicapo-surface-strong: transparent;
}</code></pre>
				<button type="button" class="button" data-braicapo-copy-previous><?php esc_html_e( 'Copy CSS', 'brainstorm-cafe-podcast-player' ); ?></button>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Useful selectors', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Selector', 'brainstorm-cafe-podcast-player' ); ?></th><th><?php esc_html_e( 'Controls', 'brainstorm-cafe-podcast-player' ); ?></th></tr></thead><tbody>
					<tr><td><code>.braicapo-player</code></td><td><?php esc_html_e( 'The complete player and its CSS variables', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-is-transparent</code></td><td><?php esc_html_e( 'Players using the transparent-background option', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-podcast-header</code></td><td><?php esc_html_e( 'Podcast title, cover, and description', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-shared-player</code></td><td><?php esc_html_e( 'Now-playing audio controls', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-main-play</code></td><td><?php esc_html_e( 'Main play and pause button', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-progress</code></td><td><?php esc_html_e( 'Full-width episode seek bar', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-episode</code></td><td><?php esc_html_e( 'Every episode row or card', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-episode-resources</code></td><td><?php esc_html_e( 'Transcript and chapter panels', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-chapter-button</code></td><td><?php esc_html_e( 'Chapter seek buttons', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-play-button</code></td><td><?php esc_html_e( 'Episode play and pause buttons', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>.braicapo-subscribe-links</code></td><td><?php esc_html_e( 'Podcast platform and custom links', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
				</tbody></table>
			</section>
		</div>
		<?php
	}

	/**
	 * Render shortcode customization documentation.
	 *
	 * @return void
	 */
	private function render_shortcode_guide() {
		?>
		<div class="braicapo-docs">
			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Add the player with a shortcode', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<p><?php esc_html_e( 'Paste the basic shortcode into a page, post, or shortcode-compatible widget. It inherits every saved dashboard setting.', 'brainstorm-cafe-podcast-player' ); ?></p>
				<pre><code>[brainstorm_cafe_podcast_player]</code></pre>
				<button type="button" class="button" data-braicapo-copy-previous><?php esc_html_e( 'Copy shortcode', 'brainstorm-cafe-podcast-player' ); ?></button>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Override settings for one player', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<p><?php esc_html_e( 'Add only the attributes you want to change. Use yes or no for switches; omitted attributes continue to inherit the global setting.', 'brainstorm-cafe-podcast-player' ); ?></p>
				<pre><code>[brainstorm_cafe_podcast_player theme="dark" layout="cards" transparent="yes"]

[brainstorm_cafe_podcast_player sticky="yes" per_page="12" max_episodes="60"]

[brainstorm_cafe_podcast_player display="latest" accent="#0077aa" background="#142135"]

[brainstorm_cafe_podcast_player feed="https://example.com/podcast/feed.xml"]</code></pre>
				<button type="button" class="button" data-braicapo-copy-previous><?php esc_html_e( 'Copy examples', 'brainstorm-cafe-podcast-player' ); ?></button>
				<p><?php esc_html_e( 'Use Player builder to preview colors and details, select a single episode, and copy its complete shortcode. Sharing selects an episode and optional timestamp without autoplay. Device controls work in supporting browsers.', 'brainstorm-cafe-podcast-player' ); ?></p>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Show or hide feed details', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<p><?php esc_html_e( 'Visibility attributes are useful when one embed needs less detail than the site-wide player.', 'brainstorm-cafe-podcast-player' ); ?></p>
				<pre><code>[brainstorm_cafe_podcast_player podcast_description="no" episode_images="no" author="no" chapters="no"]</code></pre>
				<button type="button" class="button" data-braicapo-copy-previous><?php esc_html_e( 'Copy shortcode', 'brainstorm-cafe-podcast-player' ); ?></button>
			</section>

			<section class="braicapo-settings-card">
				<h2><?php esc_html_e( 'Available attributes', 'brainstorm-cafe-podcast-player' ); ?></h2>
				<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Attribute', 'brainstorm-cafe-podcast-player' ); ?></th><th><?php esc_html_e( 'Accepted values', 'brainstorm-cafe-podcast-player' ); ?></th><th><?php esc_html_e( 'Purpose', 'brainstorm-cafe-podcast-player' ); ?></th></tr></thead><tbody>
					<tr><td><code>feed</code></td><td><?php esc_html_e( 'Public HTTP or HTTPS URL', 'brainstorm-cafe-podcast-player' ); ?></td><td><?php esc_html_e( 'Use another podcast feed for this embed', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>display</code></td><td><code>library</code>, <code>latest</code>, <code>single</code></td><td><?php esc_html_e( 'Full archive, latest playable episode, or a selected episode', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>episode</code></td><td><?php esc_html_e( '12-character episode ID from Player builder', 'brainstorm-cafe-podcast-player' ); ?></td><td><?php esc_html_e( 'Select an episode when display is single; searches up to 200 feed entries', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>accent</code>, <code>background</code></td><td><code>#0077aa</code>, <code>#142135</code></td><td><?php esc_html_e( 'Custom hex colors with automatic text contrast adjustment', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>sharing</code>, <code>media_controls</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Episode sharing and supported device media controls; enabled on new installs, opt-in when upgrading from 1.6.x', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>theme</code></td><td><code>light</code>, <code>dark</code></td><td><?php esc_html_e( 'Player color theme', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>layout</code></td><td><code>list</code>, <code>cards</code>, <code>compact</code></td><td><?php esc_html_e( 'Episode presentation', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>transparent</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Transparent outer player background', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>sticky</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Sticky shared player after playback starts', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>resume</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Remember listening positions on this browser; off by default', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>per_page</code></td><td><?php esc_html_e( '1–50', 'brainstorm-cafe-podcast-player' ); ?></td><td><?php esc_html_e( 'Episodes revealed at once', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>max_episodes</code></td><td><?php esc_html_e( '1–200', 'brainstorm-cafe-podcast-player' ); ?></td><td><?php esc_html_e( 'Episodes loaded from the feed', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>search</code>, <code>season_filter</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Episode browsing controls', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>podcast_image</code>, <code>podcast_description</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Podcast-level feed details', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>episode_images</code>, <code>episode_descriptions</code>, <code>transcripts</code>, <code>chapters</code>, <code>dates</code>, <code>duration</code>, <code>numbers</code>, <code>episode_links</code>, <code>author</code>, <code>explicit</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Episode-level feed details', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
					<tr><td><code>subscribe</code></td><td><code>yes</code>, <code>no</code></td><td><?php esc_html_e( 'Listen and subscribe link row', 'brainstorm-cafe-podcast-player' ); ?></td></tr>
				</tbody></table>
			</section>
		</div>
		<?php
	}

	/**
	 * Process the manual feed refresh action.
	 *
	 * @return void
	 */
	public function refresh_feed() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to refresh this podcast feed.', 'brainstorm-cafe-podcast-player' ) );
		}

		check_admin_referer( 'braicapo_refresh_feed' );
		$settings = $this->get_all();
		Feed_Repository::clear_cache( $settings['rss_url'] );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&braicapo_refreshed=1' ) );
		exit;
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_plugin_action_link( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) . '">' . esc_html__( 'Settings', 'brainstorm-cafe-podcast-player' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Render a visual radio choice.
	 *
	 * @param string $name    Setting key.
	 * @param string $value   Radio value.
	 * @param string $title   Display title.
	 * @param string $help    Supporting text.
	 * @param string $current Current value.
	 * @return void
	 */
	private function render_radio_card( $name, $value, $title, $help, $current ) {
		?>
		<label class="braicapo-radio-card">
			<input type="radio" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $name . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
			<span><strong><?php echo esc_html( $title ); ?></strong><small><?php echo esc_html( $help ); ?></small></span>
		</label>
		<?php
	}

	/**
	 * Render a toggle field.
	 *
	 * @param string $key     Setting key.
	 * @param string $label   Label.
	 * @param string $help    Supporting text.
	 * @param bool   $checked Current state.
	 * @param bool   $compact Use compact grid styling.
	 * @return void
	 */
	private function render_toggle( $key, $label, $help, $checked, $compact = false ) {
		?>
		<label class="braicapo-toggle <?php echo $compact ? 'braicapo-toggle--compact' : ''; ?>">
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="1" <?php checked( $checked ); ?>>
			<span class="braicapo-toggle-track" aria-hidden="true"></span>
			<span class="braicapo-toggle-copy"><strong><?php echo esc_html( $label ); ?></strong><?php if ( $help ) : ?><small><?php echo esc_html( $help ); ?></small><?php endif; ?></span>
		</label>
		<?php
	}

	/**
	 * Render a platform URL field.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Label.
	 * @param string $value       Current URL.
	 * @param string $placeholder Placeholder.
	 * @return void
	 */
	private function render_url_field( $key, $label, $value, $placeholder ) {
		?>
		<label><span><?php echo esc_html( $label ); ?></span><input type="url" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>"></label>
		<?php
	}

	/**
	 * Return one value when it is in an allowlist.
	 *
	 * @param mixed  $value    Candidate.
	 * @param array  $allowed  Allowlist.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private function allowed_value( $value, $allowed, $fallback ) {
		$value = sanitize_key( (string) $value );
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Clamp an integer.
	 *
	 * @param mixed $value    Candidate.
	 * @param int   $minimum  Minimum.
	 * @param int   $maximum  Maximum.
	 * @param int   $fallback Fallback when zero or empty.
	 * @return int
	 */
	private function bounded_int( $value, $minimum, $maximum, $fallback ) {
		$value = absint( $value );
		if ( ! $value ) {
			$value = $fallback;
		}
		return max( $minimum, min( $maximum, $value ) );
	}

	/**
	 * Sanitize an optional public URL and report invalid values.
	 *
	 * @param mixed  $value URL input.
	 * @param string $key   Error-key suffix.
	 * @return string
	 */
	private function sanitize_optional_url( $value, $key ) {
		$raw = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $raw ) {
			return '';
		}

		$url = esc_url_raw( $raw, array( 'http', 'https' ) );
		if ( ! $url || ! wp_http_validate_url( $url ) ) {
			add_settings_error(
				self::OPTION_NAME,
				'braicapo_invalid_' . sanitize_key( $key ),
				__( 'One of the subscription URLs was not saved because it is invalid.', 'brainstorm-cafe-podcast-player' ),
				'warning'
			);
			return '';
		}

		return $url;
	}
}
