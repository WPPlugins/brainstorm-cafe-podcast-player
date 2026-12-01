<?php
/**
 * Administrative visual player builder.
 *
 * @package BrainstormCafePodcastPlayer
 */

namespace BrainstormCafe\SimplePodcastPlayer;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Creates per-embed previews without changing the site's saved defaults. */
final class Builder {

	/** @var Settings Settings service. */
	private $settings;
	/** @var Feed_Repository Feed service. */
	private $feeds;
	/** @var Renderer Renderer. */
	private $renderer;
	/** @var string Registered admin screen hook. */
	private $page_hook = '';

	/**
	 * Create the builder.
	 * @param Settings        $settings Settings service.
	 * @param Feed_Repository $feeds Feed service.
	 * @param Renderer        $renderer Renderer.
	 */
	public function __construct( Settings $settings, Feed_Repository $feeds, Renderer $renderer ) {
		$this->settings = $settings;
		$this->feeds = $feeds;
		$this->renderer = $renderer;
	}

	/** Register admin-only entry points. */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_braicapo_builder_preview', array( $this, 'preview' ) );
	}

	/** Register the builder beneath Podcast Player. */
	public function add_page() {
		$this->page_hook = add_submenu_page( Settings::PAGE_SLUG, __( 'Player builder', 'brainstorm-cafe-podcast-player' ), __( 'Player builder', 'brainstorm-cafe-podcast-player' ), 'manage_options', 'braicapo-player-builder', array( $this, 'render_page' ) );
	}

	/**
	 * Load assets only on the builder screen.
	 * @param string $hook Current screen hook.
	 */
	public function enqueue( $hook ) {
		if ( ! $this->page_hook || $hook !== $this->page_hook ) { return; }
		wp_enqueue_style( 'braicapo-admin', BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'assets/css/admin.css', array(), BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION );
		wp_enqueue_script( 'braicapo-builder', BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'assets/js/builder.js', array(), BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION, true );
		wp_localize_script( 'braicapo-builder', 'braicapo_builder_l10n', array(
			'url' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'braicapo_builder_preview' ),
			'loading' => __( 'Updating preview…', 'brainstorm-cafe-podcast-player' ),
			'ready' => __( 'Preview ready. Copy the shortcode into a Shortcode block.', 'brainstorm-cafe-podcast-player' ),
			'failed' => __( 'The preview could not be loaded. Check the feed and try again.', 'brainstorm-cafe-podcast-player' ),
			'invalid' => __( 'Check the highlighted fields before updating the preview.', 'brainstorm-cafe-podcast-player' ),
			'chooseEpisode' => __( 'Choose an episode', 'brainstorm-cafe-podcast-player' ),
			'copied' => __( 'Shortcode copied.', 'brainstorm-cafe-podcast-player' ),
			'copyFailed' => __( 'Select and copy the shortcode manually.', 'brainstorm-cafe-podcast-player' ),
		) );
	}

	/**
	 * Accept only documented, scalar shortcode fields.
	 * @param mixed $input Untrusted request fields.
	 * @return array
	 */
	public static function normalize( $input ) {
		$input = is_array( $input ) ? array_filter( $input, 'is_scalar' ) : array();
		$out = array();
		foreach ( array( 'display' => array( 'library', 'latest', 'single' ), 'theme' => array( 'light', 'dark' ), 'layout' => array( 'list', 'cards', 'compact' ) ) as $key => $values ) {
			if ( isset( $input[ $key ] ) && in_array( $input[ $key ], $values, true ) ) { $out[ $key ] = $input[ $key ]; }
		}
		if ( isset( $input['feed'] ) && '' !== trim( (string) $input['feed'] ) ) {
			$out['feed'] = esc_url_raw( trim( (string) $input['feed'] ), array( 'http', 'https' ) );
		}
		if ( isset( $input['episode'] ) && preg_match( '/^[a-f0-9]{12}$/D', (string) $input['episode'] ) ) { $out['episode'] = (string) $input['episode']; }
		foreach ( array( 'accent', 'background' ) as $key ) {
			if ( isset( $input[ $key ] ) && sanitize_hex_color( (string) $input[ $key ] ) ) { $out[ $key ] = sanitize_hex_color( (string) $input[ $key ] ); }
		}
		foreach ( array( 'per_page' => 50, 'max_episodes' => 200 ) as $key => $max ) {
			if ( isset( $input[ $key ] ) && is_numeric( $input[ $key ] ) && (float) $input[ $key ] > 0 ) { $out[ $key ] = (string) (int) min( $max, max( 1, (float) $input[ $key ] ) ); }
		}
		foreach ( array( 'transparent', 'sticky', 'resume', 'sharing', 'media_controls', 'search', 'season_filter', 'podcast_image', 'podcast_description', 'episode_images', 'episode_descriptions', 'transcripts', 'chapters', 'dates', 'duration', 'numbers', 'episode_links', 'author', 'explicit', 'subscribe' ) as $key ) {
			if ( isset( $input[ $key ] ) && in_array( $input[ $key ], array( 'yes', 'no' ), true ) ) { $out[ $key ] = $input[ $key ]; }
		}
		if ( ! isset( $out['display'] ) || 'single' !== $out['display'] ) { unset( $out['episode'] ); }
		return $out;
	}

	/**
	 * Build a shortcode without allowing embedded shortcode syntax.
	 * @param array $options Validated options.
	 * @return string
	 */
	public static function shortcode( $options ) {
		$text = '[brainstorm_cafe_podcast_player';
		foreach ( self::normalize( $options ) as $key => $value ) {
			$text .= ' ' . $key . '="' . str_replace( array( '"', '[', ']' ), array( '%22', '%5B', '%5D' ), (string) $value ) . '"';
		}
		return $text . ']';
	}

	/** Return a capability- and nonce-protected, isolated preview. */
	public function preview() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => __( 'You cannot manage podcast players.', 'brainstorm-cafe-podcast-player' ) ), 403 ); }
		check_ajax_referer( 'braicapo_builder_preview', 'nonce' );
		// Normalization validates each accepted scalar field; unknown/nested data is discarded.
		$options = self::normalize( isset( $_POST['options'] ) ? wp_unslash( $_POST['options'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Field-specific normalization follows immediately.
		$settings = $this->settings->get_all();
		$url = isset( $options['feed'] ) ? $options['feed'] : $settings['rss_url'];
		$feed = $this->feeds->get( $url, 200 );
		if ( is_wp_error( $feed ) ) { wp_send_json_error( array( 'message' => $feed->get_error_message() ), 400 ); }
		$episodes = array();
		foreach ( $feed['episodes'] as $episode ) { $episodes[] = array( 'id' => $episode['share_id'], 'title' => $episode['title'] ); }
		$html = $this->renderer->render( $options, true );
		wp_add_inline_style( 'braicapo-player', 'body{margin:0;padding:8px;font:16px/1.55 system-ui,sans-serif;background:#f0f0f1}.braicapo-player{margin:0 auto}' );
		ob_start();
		wp_print_styles( array( 'braicapo-player' ) );
		wp_print_scripts( array( 'braicapo-player' ) );
		$assets = (string) ob_get_clean();
		$document = '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html__( 'Player preview', 'brainstorm-cafe-podcast-player' ) . '</title>' . $assets . '</head><body>' . $html . '</body></html>';
		wp_send_json_success( array( 'document' => $document, 'episodes' => $episodes, 'shortcode' => self::shortcode( $options ) ) );
	}

	/** Display the builder without saving any settings. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		?>
		<div class="wrap braicapo-admin-wrap">
			<div class="braicapo-admin-hero"><div><p class="braicapo-eyebrow"><?php esc_html_e( 'Brainstorm Cafe', 'brainstorm-cafe-podcast-player' ); ?></p><h1><?php esc_html_e( 'Player builder', 'brainstorm-cafe-podcast-player' ); ?></h1><p><?php esc_html_e( 'Design a player, preview it and copy its shortcode. Your site-wide settings stay saved as they are.', 'brainstorm-cafe-podcast-player' ); ?></p></div><span class="braicapo-version">v<?php echo esc_html( BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION ); ?></span></div>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Settings::PAGE_SLUG ) ); ?>"><?php esc_html_e( 'Podcast Player settings', 'brainstorm-cafe-podcast-player' ); ?></a></p>
			<noscript><p><?php esc_html_e( 'Enable JavaScript to use the live builder, or use the Shortcode guide in Podcast Player settings.', 'brainstorm-cafe-podcast-player' ); ?></p></noscript>
			<div class="braicapo-builder-grid" data-braicapo-builder>
				<form class="braicapo-settings-card" data-braicapo-builder-form>
					<h2><?php esc_html_e( 'Source and display', 'brainstorm-cafe-podcast-player' ); ?></h2>
					<label for="braicapo-builder-feed"><?php esc_html_e( 'Feed URL override', 'brainstorm-cafe-podcast-player' ); ?></label><input id="braicapo-builder-feed" name="feed" type="url" placeholder="https://example.com/podcast/feed.xml"><p class="description"><?php esc_html_e( 'Leave empty to use your saved feed. Episode choices come from up to 200 feed entries.', 'brainstorm-cafe-podcast-player' ); ?></p>
					<?php $this->select( 'display', __( 'Display', 'brainstorm-cafe-podcast-player' ), array( 'library' => __( 'Episode library', 'brainstorm-cafe-podcast-player' ), 'latest' => __( 'Latest episode', 'brainstorm-cafe-podcast-player' ), 'single' => __( 'One selected episode', 'brainstorm-cafe-podcast-player' ) ) ); ?>
					<div data-braicapo-builder-episode hidden><?php $this->select( 'episode', __( 'Episode', 'brainstorm-cafe-podcast-player' ), array( '' => __( 'Choose an episode', 'brainstorm-cafe-podcast-player' ) ) ); ?></div>
					<h2><?php esc_html_e( 'Appearance', 'brainstorm-cafe-podcast-player' ); ?></h2>
					<?php $this->select( 'theme', __( 'Theme', 'brainstorm-cafe-podcast-player' ), array( '' => __( 'Use global setting', 'brainstorm-cafe-podcast-player' ), 'light' => __( 'Light', 'brainstorm-cafe-podcast-player' ), 'dark' => __( 'Dark', 'brainstorm-cafe-podcast-player' ) ) ); ?>
					<?php $this->select( 'layout', __( 'Layout', 'brainstorm-cafe-podcast-player' ), array( '' => __( 'Use global setting', 'brainstorm-cafe-podcast-player' ), 'list' => __( 'List', 'brainstorm-cafe-podcast-player' ), 'cards' => __( 'Cards', 'brainstorm-cafe-podcast-player' ), 'compact' => __( 'Compact', 'brainstorm-cafe-podcast-player' ) ) ); ?>
					<label><input type="checkbox" data-braicapo-custom-colors> <?php esc_html_e( 'Use custom colors', 'brainstorm-cafe-podcast-player' ); ?></label>
					<div class="braicapo-builder-colors" data-braicapo-builder-colors hidden><label><?php esc_html_e( 'Accent color', 'brainstorm-cafe-podcast-player' ); ?><input name="accent" type="color" value="#6d3df5" disabled></label><label><?php esc_html_e( 'Background color', 'brainstorm-cafe-podcast-player' ); ?><input name="background" type="color" value="#ffffff" disabled></label><p class="description"><?php esc_html_e( 'Text and accent shades adjust for contrast. Transparent mode uses your page background, so check it on your site.', 'brainstorm-cafe-podcast-player' ); ?></p></div>
					<details open><summary><?php esc_html_e( 'Playback and browsing', 'brainstorm-cafe-podcast-player' ); ?></summary>
					<?php foreach ( array( 'transparent' => __( 'Transparent background', 'brainstorm-cafe-podcast-player' ), 'sticky' => __( 'Sticky player', 'brainstorm-cafe-podcast-player' ), 'resume' => __( 'Remember progress in this browser', 'brainstorm-cafe-podcast-player' ), 'sharing' => __( 'Episode sharing', 'brainstorm-cafe-podcast-player' ), 'media_controls' => __( 'Device media controls', 'brainstorm-cafe-podcast-player' ), 'search' => __( 'Search', 'brainstorm-cafe-podcast-player' ), 'season_filter' => __( 'Season filter', 'brainstorm-cafe-podcast-player' ) ) as $key => $label ) { $this->toggle_select( $key, $label ); } ?>
					<label for="braicapo-builder-per-page"><?php esc_html_e( 'Episodes shown at once (0 inherits)', 'brainstorm-cafe-podcast-player' ); ?></label><input id="braicapo-builder-per-page" type="number" name="per_page" min="0" max="50" value="0">
					<label for="braicapo-builder-max"><?php esc_html_e( 'Episodes available (0 inherits)', 'brainstorm-cafe-podcast-player' ); ?></label><input id="braicapo-builder-max" type="number" name="max_episodes" min="0" max="200" value="0">
					</details><details><summary><?php esc_html_e( 'Visible details', 'brainstorm-cafe-podcast-player' ); ?></summary>
					<?php foreach ( array( 'podcast_image' => __( 'Podcast artwork', 'brainstorm-cafe-podcast-player' ), 'podcast_description' => __( 'Podcast description', 'brainstorm-cafe-podcast-player' ), 'episode_images' => __( 'Episode artwork', 'brainstorm-cafe-podcast-player' ), 'episode_descriptions' => __( 'Show notes', 'brainstorm-cafe-podcast-player' ), 'transcripts' => __( 'Transcript links', 'brainstorm-cafe-podcast-player' ), 'chapters' => __( 'Chapters', 'brainstorm-cafe-podcast-player' ), 'dates' => __( 'Dates', 'brainstorm-cafe-podcast-player' ), 'duration' => __( 'Duration', 'brainstorm-cafe-podcast-player' ), 'numbers' => __( 'Season and episode numbers', 'brainstorm-cafe-podcast-player' ), 'episode_links' => __( 'Episode page links', 'brainstorm-cafe-podcast-player' ), 'author' => __( 'Author', 'brainstorm-cafe-podcast-player' ), 'explicit' => __( 'Explicit labels', 'brainstorm-cafe-podcast-player' ), 'subscribe' => __( 'Subscribe links', 'brainstorm-cafe-podcast-player' ) ) as $key => $label ) { $this->toggle_select( $key, $label ); } ?>
					</details><p><button class="button" type="submit"><?php esc_html_e( 'Refresh preview', 'brainstorm-cafe-podcast-player' ); ?></button></p>
				</form>
				<section class="braicapo-builder-preview braicapo-settings-card">
					<h2><?php esc_html_e( 'Live preview', 'brainstorm-cafe-podcast-player' ); ?></h2><p class="description"><?php esc_html_e( 'Playback is available here. Sticky mode, saved progress, sharing and device controls apply on the published page.', 'brainstorm-cafe-podcast-player' ); ?></p>
					<p data-braicapo-builder-status role="status"></p><iframe data-braicapo-builder-frame sandbox="allow-scripts" title="<?php esc_attr_e( 'Player preview', 'brainstorm-cafe-podcast-player' ); ?>"></iframe>
					<label for="braicapo-builder-shortcode"><?php esc_html_e( 'Your shortcode', 'brainstorm-cafe-podcast-player' ); ?></label><textarea id="braicapo-builder-shortcode" data-braicapo-builder-shortcode readonly rows="4"></textarea><p><button type="button" class="button button-primary" data-braicapo-builder-copy disabled><?php esc_html_e( 'Copy shortcode', 'brainstorm-cafe-podcast-player' ); ?></button></p><p><?php esc_html_e( 'Paste this into a Shortcode block. You can also choose display mode, episode ID and colors directly in the Podcast Player block.', 'brainstorm-cafe-podcast-player' ); ?></p>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * Output a labeled select.
	 * @param string $key Field key.
	 * @param string $label Translated label.
	 * @param array  $options Translated choices.
	 */
	private function select( $key, $label, $options ) {
		$id = 'braicapo-builder-' . $key;
		?><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label><select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>"><?php foreach ( $options as $value => $text ) : ?><option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $text ); ?></option><?php endforeach; ?></select><?php
	}

	/**
	 * Output a three-way visibility/behavior override.
	 * @param string $key Field key.
	 * @param string $label Translated label.
	 */
	private function toggle_select( $key, $label ) {
		$this->select( $key, $label, array( '' => __( 'Use global setting', 'brainstorm-cafe-podcast-player' ), 'yes' => __( 'On', 'brainstorm-cafe-podcast-player' ), 'no' => __( 'Off', 'brainstorm-cafe-podcast-player' ) ) );
	}
}
