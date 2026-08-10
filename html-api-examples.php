<?php
/**
 * Plugin Name:       HTML API Examples
 * Description:       Eight self-contained examples that use the WordPress HTML API. Companion to the "Eight ways to use the HTML API in WordPress" tutorial. For educational purposes only — not intended for production use.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            bph
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       html-api-examples
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

define( 'HTML_API_EXAMPLES_VERSION', '1.0.0' );
define( 'HTML_API_EXAMPLES_FILE', __FILE__ );
define( 'HTML_API_EXAMPLES_DIR', plugin_dir_path( __FILE__ ) );
define( 'HTML_API_EXAMPLES_URL', plugin_dir_url( __FILE__ ) );
define( 'HTML_API_EXAMPLES_OPTION', 'html_api_examples_enabled' );

require_once HTML_API_EXAMPLES_DIR . 'inc/class-plugin.php';
require_once HTML_API_EXAMPLES_DIR . 'inc/class-settings.php';

add_action( 'plugins_loaded', array( \HtmlApiExamples\Plugin::class, 'boot' ) );
