<?php
/**
 * Remove plugin data only when the administrator opted into cleanup.
 *
 * @package BrainstormCafePodcastPlayer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove settings and feed caches for the current site when requested.
 *
 * @return void
 */
function brainstorm_cafe_podcast_player_uninstall_current_site() {
	$settings = get_option( 'braicapo_settings', array() );
	if ( ! is_array( $settings ) || ! isset( $settings['cleanup_on_uninstall'] ) || ! in_array( $settings['cleanup_on_uninstall'], array( true, 1, '1', 'yes', 'on', 'true' ), true ) ) {
		return;
	}

	$feed_url = isset( $settings['rss_url'] ) && is_scalar( $settings['rss_url'] ) ? esc_url_raw( (string) $settings['rss_url'], array( 'http', 'https' ) ) : '';
	if ( $feed_url ) {
		$registry_key = 'braicapo_feed_keys_' . md5( $feed_url );
		$cache_keys   = get_transient( $registry_key );
		if ( is_array( $cache_keys ) ) {
			foreach ( $cache_keys as $cache_key ) {
				if ( is_string( $cache_key ) && preg_match( '/^braicapo_feed_[a-f0-9]{32}$/D', $cache_key ) ) {
					delete_transient( $cache_key );
				}
			}
		}
		delete_transient( $registry_key );
		$wordpress_key = md5( $feed_url );
		delete_site_transient( 'feed_' . $wordpress_key );
		delete_site_transient( 'feed_mod_' . $wordpress_key );
		delete_transient( 'feed_' . $wordpress_key );
		delete_transient( 'feed_mod_' . $wordpress_key );
	}

	delete_option( 'braicapo_settings' );
}

if ( is_multisite() ) {
	$brainstorm_cafe_podcast_player_offset = 0;
	do {
		$brainstorm_cafe_podcast_player_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $brainstorm_cafe_podcast_player_offset, 'orderby' => 'id', 'order' => 'ASC' ) );
		foreach ( $brainstorm_cafe_podcast_player_site_ids as $brainstorm_cafe_podcast_player_site_id ) {
			switch_to_blog( $brainstorm_cafe_podcast_player_site_id );
			try {
				brainstorm_cafe_podcast_player_uninstall_current_site();
			} finally {
				restore_current_blog();
			}
		}
		$brainstorm_cafe_podcast_player_offset += 100;
	} while ( 100 === count( $brainstorm_cafe_podcast_player_site_ids ) );
} else {
	brainstorm_cafe_podcast_player_uninstall_current_site();
}
