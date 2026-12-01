<?php
/**
 * Main plugin coordinator.
 *
 * @package BrainstormCafePodcastPlayer
 */

namespace BrainstormCafe\SimplePodcastPlayer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the public and administrative plugin features.
 */
final class Plugin {
	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Feed repository.
	 *
	 * @var Feed_Repository
	 */
	private $feeds;

	/**
	 * Front-end renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Get the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Create services and register hooks.
	 */
	private function __construct() {
		$this->feeds    = new Feed_Repository();
		$this->settings = new Settings( $this->feeds );
		$this->renderer = new Renderer( $this->settings, $this->feeds );

		$this->settings->set_renderer( $this->renderer );
		$this->settings->register_hooks();
		$builder = new Builder( $this->settings, $this->feeds, $this->renderer );
		$builder->register_hooks();

		add_action( 'init', array( $this, 'register_public_features' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_player_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
	}

	/**
	 * Add defaults when the plugin is first activated.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( Settings::OPTION_NAME, false ) ) {
			add_option( Settings::OPTION_NAME, Settings::defaults() );
		}
	}

	/**
	 * Register scripts, styles, shortcodes, and the dynamic block.
	 *
	 * @return void
	 */
	public function register_public_features() {
		wp_register_style(
			'braicapo-player',
			BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'assets/css/player.css',
			array(),
			BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION
		);

		wp_register_script(
			'braicapo-player',
			BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'assets/js/player.js',
			array(),
			BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION,
			true
		);

		wp_localize_script(
			'braicapo-player',
			'braicapo_player_l10n',
			array(
				'play'            => __( 'Play episode', 'brainstorm-cafe-podcast-player' ),
				'pause'           => __( 'Pause episode', 'brainstorm-cafe-podcast-player' ),
				'showNotes'       => __( 'Show notes', 'brainstorm-cafe-podcast-player' ),
				'hideNotes'       => __( 'Hide notes', 'brainstorm-cafe-podcast-player' ),
				'showMore'        => __( 'Show more episodes', 'brainstorm-cafe-podcast-player' ),
				'noResults'       => __( 'No episodes match your search.', 'brainstorm-cafe-podcast-player' ),
				'nowPlaying'      => __( 'Now playing:', 'brainstorm-cafe-podcast-player' ),
				'playCurrent'     => __( 'Play current episode', 'brainstorm-cafe-podcast-player' ),
				'pauseCurrent'    => __( 'Pause current episode', 'brainstorm-cafe-podcast-player' ),
				'mute'            => __( 'Mute audio', 'brainstorm-cafe-podcast-player' ),
				'unmute'          => __( 'Unmute audio', 'brainstorm-cafe-podcast-player' ),
				'chaptersLoading' => __( 'Loading chapters…', 'brainstorm-cafe-podcast-player' ),
				'chaptersReady'   => __( 'Chapters ready.', 'brainstorm-cafe-podcast-player' ),
				'chaptersError'   => __( 'Chapters could not be loaded. You can still open the chapter file.', 'brainstorm-cafe-podcast-player' ),
				'chapterUntitled' => __( 'Untitled chapter', 'brainstorm-cafe-podcast-player' ),
				'scrollableTable' => __( 'Scrollable show notes table', 'brainstorm-cafe-podcast-player' ),
				'shareCopied'     => __( 'Link copied.', 'brainstorm-cafe-podcast-player' ),
				'shareFailed'     => __( 'Copy failed. Select and copy the link below.', 'brainstorm-cafe-podcast-player' ),
				'linkReady'       => __( 'Shared episode selected. Press Play to listen.', 'brainstorm-cafe-podcast-player' ),
				'linkMissing'     => __( 'This shared episode is no longer included in this player.', 'brainstorm-cafe-podcast-player' ),
				'ready'           => __( 'Ready to play', 'brainstorm-cafe-podcast-player' ),
				'paused'          => __( 'Paused', 'brainstorm-cafe-podcast-player' ),
				'finished'        => __( 'Finished', 'brainstorm-cafe-podcast-player' ),
				'loading'         => __( 'Loading audio…', 'brainstorm-cafe-podcast-player' ),
				'playbackError'   => __( 'Audio could not be played. Try again or open the audio file.', 'brainstorm-cafe-podcast-player' ),
				'resumeCleared'   => __( 'Saved progress for this podcast was cleared.', 'brainstorm-cafe-podcast-player' ),
				'resumeClearFailed' => __( 'Saved progress could not be cleared. Clear this website’s browser data instead.', 'brainstorm-cafe-podcast-player' ),
				/* translators: %1$d: number of visible episodes, %2$d: number of matching episodes. */
				'results'         => __( 'Showing %1$d of %2$d episodes', 'brainstorm-cafe-podcast-player' ),
			)
		);

		wp_register_script(
			'braicapo-block-editor',
			BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'blocks/player/index.js',
			array(
				'wp-blocks',
				'wp-block-editor',
				'wp-components',
				'wp-element',
				'wp-i18n',
				'wp-server-side-render',
			),
			BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION,
			true
		);
		wp_set_script_translations( 'braicapo-block-editor', 'brainstorm-cafe-podcast-player', BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'languages' );

		wp_register_style(
			'braicapo-block-editor',
			BRAINSTORM_CAFE_PODCAST_PLAYER_URL . 'blocks/player/editor.css',
			array( 'wp-edit-blocks' ),
			BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION
		);

		register_block_type(
			BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'blocks/player',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);

		add_shortcode( 'brainstorm_cafe_podcast_player', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Make the player styles available inside the block editor preview.
	 *
	 * @return void
	 */
	public function enqueue_block_editor_assets() {
		wp_enqueue_style( 'braicapo-player' );
	}

	/**
	 * Enqueue early when the current post contains a player shortcode or block.
	 * The renderer also enqueues as a fallback for widgets and template output.
	 *
	 * @return void
	 */
	public function maybe_enqueue_player_assets() {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post || ! isset( $post->post_content ) ) {
			return;
		}

		$content = $post->post_content;
		if (
			has_block( 'brainstorm-cafe/simple-podcast-player', $content ) ||
			has_shortcode( $content, 'brainstorm_cafe_podcast_player' )
		) {
			wp_enqueue_style( 'braicapo-player' );
			wp_enqueue_script( 'braicapo-player' );
		}
	}

	/**
	 * Render a shortcode player.
	 *
	 * @param array|string $attributes Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $attributes = array() ) {
		$defaults = array(
			'feed'                 => '',
			'display'              => '',
			'episode'              => '',
			'accent'               => '',
			'background'           => '',
			'sharing'              => '',
			'media_controls'       => '',
			'theme'                => '',
			'layout'               => '',
			'transparent'          => '',
			'sticky'               => '',
			'resume'               => '',
			'per_page'             => '',
			'max_episodes'         => '',
			'search'               => '',
			'season_filter'        => '',
			'podcast_image'        => '',
			'podcast_description'  => '',
			'episode_images'       => '',
			'episode_descriptions' => '',
			'transcripts'          => '',
			'chapters'             => '',
			'dates'                => '',
			'duration'             => '',
			'numbers'              => '',
			'episode_links'        => '',
			'author'               => '',
			'explicit'             => '',
			'subscribe'            => '',
		);

		$attributes = shortcode_atts(
			$defaults,
			is_array( $attributes ) ? $attributes : array(),
			'brainstorm_cafe_podcast_player'
		);

		return $this->renderer->render( $attributes );
	}

	/**
	 * Render the dynamic block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$map = array(
			'display'       => isset( $attributes['display'] ) ? $attributes['display'] : '',
			'episode'       => isset( $attributes['episode'] ) ? $attributes['episode'] : '',
			'accent'        => isset( $attributes['accent'] ) ? $attributes['accent'] : '',
			'background'    => isset( $attributes['background'] ) ? $attributes['background'] : '',
			'sharing'       => isset( $attributes['sharing'] ) ? $attributes['sharing'] : '',
			'media_controls' => isset( $attributes['mediaControls'] ) ? $attributes['mediaControls'] : '',
			'feed'          => isset( $attributes['feed'] ) ? $attributes['feed'] : '',
			'theme'         => isset( $attributes['theme'] ) ? $attributes['theme'] : '',
			'layout'        => isset( $attributes['layout'] ) ? $attributes['layout'] : '',
			'transparent'   => isset( $attributes['transparent'] ) ? $attributes['transparent'] : '',
			'sticky'        => isset( $attributes['sticky'] ) ? $attributes['sticky'] : '',
			'resume'        => isset( $attributes['resume'] ) ? $attributes['resume'] : '',
			'per_page'      => isset( $attributes['perPage'] ) ? $attributes['perPage'] : '',
			'max_episodes'  => isset( $attributes['maxEpisodes'] ) ? $attributes['maxEpisodes'] : '',
			'search'        => isset( $attributes['search'] ) ? $attributes['search'] : '',
			'season_filter' => isset( $attributes['seasonFilter'] ) ? $attributes['seasonFilter'] : '',
			'transcripts'   => isset( $attributes['transcripts'] ) ? $attributes['transcripts'] : '',
			'chapters'      => isset( $attributes['chapters'] ) ? $attributes['chapters'] : '',
		);

		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'braicapo-block-wrapper' ) ) . '>' . $this->renderer->render( $map ) . '</div>';
	}
}
