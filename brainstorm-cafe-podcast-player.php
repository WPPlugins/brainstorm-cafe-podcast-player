<?php
/**
 * Plugin Name:       Brainstorm Cafe Podcast Player
 * Plugin URI:        https://brainstormcafe.com/podcast-plugin/
 * Description:       A customizable RSS podcast player—free forever, with no paywalls, subscriptions, license keys, or required accounts.
 * Version:           1.7.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Brainstorm Cafe — Matt Lawhead
 * Author URI:        https://brainstormcafe.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       brainstorm-cafe-podcast-player
 * Domain Path:       /languages
 *
 * @author  Matt Lawhead <matt@brainstormcafe.com>
 * @package BrainstormCafePodcastPlayer
 */

/*
 * Brainstorm Cafe Podcast Player is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 *
 * Brainstorm Cafe Podcast Player is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Brainstorm Cafe Podcast Player. If not, see https://www.gnu.org/licenses/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BRAINSTORM_CAFE_PODCAST_PLAYER_VERSION', '1.7.1' );
define( 'BRAINSTORM_CAFE_PODCAST_PLAYER_FILE', __FILE__ );
define( 'BRAINSTORM_CAFE_PODCAST_PLAYER_PATH', plugin_dir_path( __FILE__ ) );
define( 'BRAINSTORM_CAFE_PODCAST_PLAYER_URL', plugin_dir_url( __FILE__ ) );

require_once BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'includes/class-braicapo-feed-repository.php';
require_once BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'includes/class-braicapo-settings.php';
require_once BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'includes/class-braicapo-renderer.php';
require_once BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'includes/class-braicapo-builder.php';
require_once BRAINSTORM_CAFE_PODCAST_PLAYER_PATH . 'includes/class-braicapo-plugin.php';

\BrainstormCafe\SimplePodcastPlayer\Plugin::instance();

register_activation_hook(
	__FILE__,
	array( '\BrainstormCafe\SimplePodcastPlayer\Plugin', 'activate' )
);
