<?php
/**
 * Podcast feed retrieval and normalization.
 *
 * @package BrainstormCafePodcastPlayer
 */

namespace BrainstormCafe\SimplePodcastPlayer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts RSS and Atom feeds into a stable array consumed by the renderer.
 */
final class Feed_Repository {
	/** Podcast namespace used by Apple-compatible feeds. */
	const ITUNES_NS = 'http://www.itunes.com/dtds/podcast-1.0.dtd';

	/** Media RSS namespace. */
	const MEDIA_NS = 'http://search.yahoo.com/mrss/';

	/** Canonical Podcasting 2.0 namespace. */
	const PODCAST_NS = 'https://podcastindex.org/namespace/1.0';

	/** Original Podcasting 2.0 namespace URI retained for early feeds. */
	const PODCAST_NS_LEGACY = 'https://github.com/Podcastindex-org/podcast-namespace/blob/main/docs/1.0.md';

	/** Normalized cache schema, bumped when episode fields change. */
	const CACHE_SCHEMA = 3;

	/** Parsed feed cache lifetime. */
	const CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Fetch and normalize a podcast feed.
	 *
	 * @param string $url   Feed URL.
	 * @param int    $limit Maximum episodes to return.
	 * @param bool   $force Skip the parsed feed cache.
	 * @return array|\WP_Error
	 */
	public function get( $url, $limit = 100, $force = false ) {
		$url   = esc_url_raw( $url, array( 'http', 'https' ) );
		$limit = max( 1, min( 200, absint( $limit ) ) );

		if ( ! $url || ! wp_http_validate_url( $url ) ) {
			return new \WP_Error(
				'braicapo_invalid_feed_url',
				__( 'The podcast feed URL is not valid.', 'brainstorm-cafe-podcast-player' )
			);
		}

		$cache_key = self::cache_key( $url, $limit );
		if ( ! $force ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				if ( isset( $cached['__braicapo_error'] ) ) {
					return new \WP_Error( 'braicapo_feed_unavailable', (string) $cached['__braicapo_error'] );
				}
				return $cached;
			}
		}

		require_once ABSPATH . WPINC . '/feed.php';

		$cache_lifetime = static function () {
			return HOUR_IN_SECONDS;
		};
		add_filter( 'wp_feed_cache_transient_lifetime', $cache_lifetime );
		$feed = fetch_feed( $url );
		remove_filter( 'wp_feed_cache_transient_lifetime', $cache_lifetime );
		if ( is_wp_error( $feed ) ) {
			$message = sprintf(
				/* translators: %s: feed parser error. */
				__( 'WordPress could not load this podcast feed: %s', 'brainstorm-cafe-podcast-player' ),
				$feed->get_error_message()
			);
			set_transient( $cache_key, array( '__braicapo_error' => $message ), 5 * MINUTE_IN_SECONDS );
			self::remember_cache_key( $url, $cache_key );

			return new \WP_Error(
				'braicapo_feed_unavailable',
				$message
			);
		}

		$podcast_image = $this->get_channel_image( $feed );
		$episodes      = array();
		$items         = $feed->get_items( 0, $limit );

		foreach ( $items as $item ) {
			$episode = $this->normalize_item( $item, $podcast_image );
			if ( $episode ) {
				$episodes[] = $episode;
			}
		}

		$title  = $this->plain_text( $feed->get_title() );
		$author = $this->channel_tag_value( $feed, self::ITUNES_NS, 'author' );
		if ( ! $author && method_exists( $feed, 'get_author' ) ) {
			$feed_author = $feed->get_author();
			if ( $feed_author && method_exists( $feed_author, 'get_name' ) ) {
				$author = $this->plain_text( $feed_author->get_name() );
			}
		}

		$data = array(
			'feed_url'    => $url,
			'title'       => $title ? $title : __( 'Podcast', 'brainstorm-cafe-podcast-player' ),
			'description' => $this->safe_html( $feed->get_description() ),
			'link'        => $this->safe_url( $feed->get_link() ),
			'image'       => $podcast_image,
			'author'      => $author,
			'episodes'    => $episodes,
			'fetched_at'  => time(),
		);

		set_transient( $cache_key, $data, self::CACHE_TTL );
		self::remember_cache_key( $url, $cache_key );

		return $data;
	}

	/**
	 * Delete both plugin and WordPress feed caches for a URL.
	 *
	 * @param string $url Feed URL.
	 * @return void
	 */
	public static function clear_cache( $url ) {
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( ! $url ) {
			return;
		}

		$registry_key = self::registry_key( $url );
		$cache_keys   = get_transient( $registry_key );
		if ( is_array( $cache_keys ) ) {
			foreach ( $cache_keys as $cache_key ) {
				delete_transient( $cache_key );
			}
		}
		delete_transient( $registry_key );

		$wordpress_key = md5( $url );
		delete_transient( 'feed_' . $wordpress_key );
		delete_transient( 'feed_mod_' . $wordpress_key );
	}

	/**
	 * Build a cache key.
	 *
	 * @param string $url   Feed URL.
	 * @param int    $limit Episode limit.
	 * @return string
	 */
	private static function cache_key( $url, $limit ) {
		return 'braicapo_feed_' . md5( self::CACHE_SCHEMA . '|' . $url . '|' . absint( $limit ) );
	}

	/**
	 * Build the transient key that tracks parsed caches for one URL.
	 *
	 * @param string $url Feed URL.
	 * @return string
	 */
	private static function registry_key( $url ) {
		return 'braicapo_feed_keys_' . md5( $url );
	}

	/**
	 * Remember a parsed cache key so refresh and uninstall remain inexpensive.
	 *
	 * @param string $url       Feed URL.
	 * @param string $cache_key Parsed cache key.
	 * @return void
	 */
	private static function remember_cache_key( $url, $cache_key ) {
		$registry_key = self::registry_key( $url );
		$cache_keys   = get_transient( $registry_key );
		$cache_keys   = is_array( $cache_keys ) ? $cache_keys : array();
		$cache_keys[] = $cache_key;
		$cache_keys   = array_values( array_unique( $cache_keys ) );

		set_transient( $registry_key, $cache_keys, 2 * DAY_IN_SECONDS );
	}

	/**
	 * Normalize one SimplePie item.
	 *
	 * @param \SimplePie_Item $item          Feed item.
	 * @param string          $podcast_image Channel artwork fallback.
	 * @return array
	 */
	private function normalize_item( $item, $podcast_image ) {
		$title       = $this->plain_text( $item->get_title() );
		$description = $item->get_description();
		if ( ! $description ) {
			$description = $item->get_content();
		}

		$audio    = $this->get_audio_enclosure( $item );
		$duration = $this->item_tag_value( $item, self::ITUNES_NS, 'duration' );
		if ( ! $duration && ! empty( $audio['duration'] ) ) {
			$duration = $audio['duration'];
		}

		$author = '';
		if ( method_exists( $item, 'get_author' ) ) {
			$item_author = $item->get_author();
			if ( $item_author && method_exists( $item_author, 'get_name' ) ) {
				$author = $item_author->get_name();
			}
		}
		if ( ! $author ) {
			$author = $this->item_tag_value( $item, self::ITUNES_NS, 'author' );
		}

		$timestamp = $item->get_date( 'U' );
		$timestamp = $timestamp ? absint( $timestamp ) : 0;

		return array(
			'id'          => substr( md5( $item->get_id() . '|' . $title . '|' . $audio['url'] ), 0, 12 ),
			'title'       => $title ? $title : __( 'Untitled episode', 'brainstorm-cafe-podcast-player' ),
			'description' => $this->safe_html( $description ),
			'link'        => $this->safe_url( $item->get_link() ),
			'image'       => $this->get_item_image( $item, $podcast_image ),
			'audio_url'   => $audio['url'],
			'audio_type'  => $audio['type'],
			'duration'    => $this->format_duration( $duration ),
			'timestamp'   => $timestamp,
			'season'      => $this->plain_text( $this->item_tag_value( $item, self::ITUNES_NS, 'season' ) ),
			'episode'     => $this->plain_text( $this->item_tag_value( $item, self::ITUNES_NS, 'episode' ) ),
			'episode_type'=> $this->plain_text( $this->item_tag_value( $item, self::ITUNES_NS, 'episodeType' ) ),
			'author'      => $this->plain_text( $author ),
			'explicit'    => $this->is_explicit( $this->item_tag_value( $item, self::ITUNES_NS, 'explicit' ) ),
			'transcripts' => $this->get_transcripts( $item ),
			'chapters'    => $this->get_chapters( $item ),
		);
	}

	/**
	 * Read Podcasting 2.0 transcript resources from an episode.
	 *
	 * @param \SimplePie_Item $item Feed item.
	 * @return array
	 */
	private function get_transcripts( $item ) {
		$transcripts = array();
		$seen        = array();

		foreach ( $this->podcast_item_tags( $item, 'transcript' ) as $tag ) {
			$attributes = $this->tag_attributes( $tag );
			$url        = $this->safe_podcast_resource_url( isset( $attributes['url'] ) ? $attributes['url'] : '' );
			$type       = $this->plain_text( isset( $attributes['type'] ) ? $attributes['type'] : '' );

			if ( ! $url || ! $type ) {
				continue;
			}

			$language = $this->plain_text( isset( $attributes['language'] ) ? $attributes['language'] : '' );
			$rel      = $this->plain_text( isset( $attributes['rel'] ) ? $attributes['rel'] : '' );
			$key      = $url . '|' . strtolower( $type . '|' . $language . '|' . $rel );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$transcripts[] = array(
				'url'      => $url,
				'type'     => $type,
				'language' => $language,
				'rel'      => $rel,
			);

			if ( 8 <= count( $transcripts ) ) {
				break;
			}
		}

		return $transcripts;
	}

	/**
	 * Read the Podcasting 2.0 JSON chapters resource from an episode.
	 *
	 * @param \SimplePie_Item $item Feed item.
	 * @return array
	 */
	private function get_chapters( $item ) {
		foreach ( $this->podcast_item_tags( $item, 'chapters' ) as $tag ) {
			$attributes = $this->tag_attributes( $tag );
			$url        = $this->safe_podcast_resource_url( isset( $attributes['url'] ) ? $attributes['url'] : '' );
			$type       = $this->plain_text( isset( $attributes['type'] ) ? $attributes['type'] : '' );

			if ( $url && $type && false !== strpos( strtolower( $type ), 'json' ) ) {
				return array(
					'url'  => $url,
					'type' => $type,
				);
			}
		}

		return array();
	}

	/**
	 * Find the first audio enclosure on an episode.
	 *
	 * @param \SimplePie_Item $item Feed item.
	 * @return array
	 */
	private function get_audio_enclosure( $item ) {
		$result = array(
			'url'      => '',
			'type'     => '',
			'duration' => '',
		);

		$enclosures = $item->get_enclosures();
		if ( ! is_array( $enclosures ) ) {
			return $result;
		}

		foreach ( $enclosures as $enclosure ) {
			$url  = $this->safe_url( $enclosure->get_link() );
			$type = $this->plain_text( $enclosure->get_type() );
			if ( ! $url ) {
				continue;
			}

			$is_audio = 0 === strpos( strtolower( $type ), 'audio/' );
			if ( ! $is_audio ) {
				$path      = (string) wp_parse_url( $url, PHP_URL_PATH );
				$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
				$is_audio  = in_array( $extension, array( 'mp3', 'm4a', 'aac', 'ogg', 'oga', 'wav', 'flac', 'opus' ), true );
			}

			$is_unknown_type = '' === $type || in_array( strtolower( $type ), array( 'application/octet-stream', 'binary/octet-stream' ), true );
			if ( $is_audio || ( $is_unknown_type && ! $result['url'] ) ) {
				$result = array(
					'url'      => $url,
					'type'     => $type,
					'duration' => method_exists( $enclosure, 'get_duration' ) ? $enclosure->get_duration() : '',
				);
			}

			if ( $is_audio ) {
				break;
			}
		}

		return $result;
	}

	/**
	 * Get channel artwork from standard or iTunes feed elements.
	 *
	 * @param \SimplePie $feed Parsed feed.
	 * @return string
	 */
	private function get_channel_image( $feed ) {
		$image = $this->safe_url( $feed->get_image_url() );
		if ( $image ) {
			return $image;
		}

		$tags = $feed->get_channel_tags( self::ITUNES_NS, 'image' );
		return $this->image_from_tags( $tags );
	}

	/**
	 * Get item artwork with channel art as a fallback.
	 *
	 * @param \SimplePie_Item $item          Feed item.
	 * @param string          $podcast_image Channel image.
	 * @return string
	 */
	private function get_item_image( $item, $podcast_image ) {
		$image = $this->image_from_tags( $item->get_item_tags( self::ITUNES_NS, 'image' ) );
		if ( $image ) {
			return $image;
		}

		$image = $this->image_from_tags( $item->get_item_tags( self::MEDIA_NS, 'thumbnail' ) );
		if ( $image ) {
			return $image;
		}

		return $podcast_image;
	}

	/**
	 * Extract an image URL from SimplePie tag data.
	 *
	 * @param array $tags SimplePie tag array.
	 * @return string
	 */
	private function image_from_tags( $tags ) {
		if ( empty( $tags[0] ) || ! is_array( $tags[0] ) ) {
			return '';
		}

		if ( ! empty( $tags[0]['attribs']['']['href'] ) ) {
			return $this->safe_url( $tags[0]['attribs']['']['href'] );
		}

		if ( ! empty( $tags[0]['attribs']['']['url'] ) ) {
			return $this->safe_url( $tags[0]['attribs']['']['url'] );
		}

		if ( ! empty( $tags[0]['data'] ) ) {
			return $this->safe_url( $tags[0]['data'] );
		}

		return '';
	}

	/**
	 * Read a channel tag.
	 *
	 * @param \SimplePie $feed      Parsed feed.
	 * @param string     $namespace XML namespace.
	 * @param string     $tag       Tag name.
	 * @return string
	 */
	private function channel_tag_value( $feed, $namespace, $tag ) {
		$tags = $feed->get_channel_tags( $namespace, $tag );
		return ! empty( $tags[0]['data'] ) ? $this->plain_text( $tags[0]['data'] ) : '';
	}

	/**
	 * Read an item tag.
	 *
	 * @param \SimplePie_Item $item      Feed item.
	 * @param string          $namespace XML namespace.
	 * @param string          $tag       Tag name.
	 * @return string
	 */
	private function item_tag_value( $item, $namespace, $tag ) {
		$tags = $item->get_item_tags( $namespace, $tag );
		return isset( $tags[0]['data'] ) && is_scalar( $tags[0]['data'] ) ? (string) $tags[0]['data'] : '';
	}

	/**
	 * Return a Podcasting 2.0 item tag from canonical and early namespace URIs.
	 *
	 * @param \SimplePie_Item $item Feed item.
	 * @param string          $tag  Tag name.
	 * @return array
	 */
	private function podcast_item_tags( $item, $tag ) {
		$tags = array();
		foreach ( array( self::PODCAST_NS, self::PODCAST_NS_LEGACY ) as $namespace ) {
			$namespace_tags = $item->get_item_tags( $namespace, $tag );
			if ( is_array( $namespace_tags ) ) {
				$tags = array_merge( $tags, $namespace_tags );
			}
		}

		return $tags;
	}

	/**
	 * Extract no-namespace attributes from a SimplePie tag structure.
	 *
	 * @param mixed $tag SimplePie tag array.
	 * @return array
	 */
	private function tag_attributes( $tag ) {
		if ( ! is_array( $tag ) || empty( $tag['attribs'][''] ) || ! is_array( $tag['attribs'][''] ) ) {
			return array();
		}

		return $tag['attribs'][''];
	}

	/**
	 * Sanitize a Podcasting 2.0 web resource URL.
	 *
	 * The namespace requires HTTPS for hypertext resources.
	 *
	 * @param mixed $url URL-like value.
	 * @return string
	 */
	private function safe_podcast_resource_url( $url ) {
		$url = $this->safe_url( $url );
		if ( ! $url || 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * Format an RSS duration value as H:MM:SS or M:SS.
	 *
	 * @param mixed $duration Duration in seconds or colon notation.
	 * @return string
	 */
	private function format_duration( $duration ) {
		if ( ! is_scalar( $duration ) ) {
			return '';
		}
		$value = trim( (string) $duration );
		if ( preg_match( '/^\d+(?:\.\d+)?$/D', $value ) ) {
			$seconds = (float) $value;
		} elseif ( preg_match( '/^(?:\d+:)?\d{1,2}:[0-5]\d$/D', $value ) ) {
			$parts = array_map( 'intval', explode( ':', $value ) );
			if ( 3 === count( $parts ) && $parts[1] > 59 ) {
				return '';
			}
			$seconds = 0;
			foreach ( $parts as $part ) {
				$seconds = $seconds * 60 + $part;
			}
		} else {
			return '';
		}
		if ( ! is_finite( (float) $seconds ) || $seconds > PHP_INT_MAX ) {
			return '';
		}
		$seconds = (int) $seconds;
		if ( $seconds >= HOUR_IN_SECONDS ) {
			return sprintf( '%d:%02d:%02d', floor( $seconds / HOUR_IN_SECONDS ), floor( ( $seconds % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ), $seconds % MINUTE_IN_SECONDS );
		}
		return sprintf( '%d:%02d', floor( $seconds / MINUTE_IN_SECONDS ), $seconds % MINUTE_IN_SECONDS );
	}

	/**
	 * Normalize an explicit-content value.
	 *
	 * @param string $value Feed value.
	 * @return bool
	 */
	private function is_explicit( $value ) {
		return in_array( strtolower( trim( (string) $value ) ), array( 'yes', 'true', 'explicit', '1' ), true );
	}

	/**
	 * Sanitize a remote URL.
	 *
	 * @param mixed $url URL-like value.
	 * @return string
	 */
	private function safe_url( $url ) {
		return esc_url_raw( (string) $url, array( 'http', 'https' ) );
	}

	/**
	 * Normalize plain text from a feed.
	 *
	 * @param mixed $text Text-like value.
	 * @return string
	 */
	private function plain_text( $text ) {
		return trim( wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, get_bloginfo( 'charset' ) ) ) );
	}

	/**
	 * Keep safe formatting in feed descriptions.
	 *
	 * @param mixed $html Feed HTML.
	 * @return string
	 */
	private function safe_html( $html ) {
		return wp_kses_post( (string) $html );
	}
}
