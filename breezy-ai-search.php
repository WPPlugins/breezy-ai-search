<?php
/**
 * Plugin Name:       Breezy AI Search
 * Plugin URI:        https://www.breezyplugins.com/ai-search/
 * Description:       AI answers and smart site search for WordPress, powered by your own content.
 * Version:           1.1.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            WhooshPro
 * Author URI:        https://www.whooshpro.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       breezy-ai-search
 *
 * @package BreezyAISearch
 */

defined( 'ABSPATH' ) || exit;

define( 'BREEZY_AI_SEARCH_VERSION', '1.1.1' );
define( 'BREEZY_AI_SEARCH_FILE', __FILE__ );
define( 'BREEZY_AI_SEARCH_DIR', plugin_dir_path( __FILE__ ) );
define( 'BREEZY_AI_SEARCH_URL', plugin_dir_url( __FILE__ ) );

require_once BREEZY_AI_SEARCH_DIR . 'includes/settings.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/snippet.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/verify.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/connect.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/frontend.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/family-menu.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/admin-page.php';
require_once BREEZY_AI_SEARCH_DIR . 'includes/admin-actions.php';
