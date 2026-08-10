<?php
/**
 * Settings page — admin menu, mount point, script enqueue, REST route.
 *
 * The page renders a mount div; the React app (built from src/settings/index.js)
 * fetches examples + toggle state from /wp-json/html-api-examples/v1/settings
 * and renders a DataViews list with a ToggleField control per row.
 *
 * @package HtmlApiExamples
 */

namespace HtmlApiExamples;

defined( 'ABSPATH' ) || exit;

class Settings {

	const REST_NAMESPACE = 'html-api-examples/v1';
	const PAGE_SLUG      = 'html-api-examples';
	const CAPABILITY     = 'manage_options';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_menu() {
		add_management_page(
			__( 'HTML API Examples', 'html-api-examples' ),
			__( 'HTML API Examples', 'html-api-examples' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page() {
		echo '<div class="wrap"><h1>' . esc_html__( 'HTML API Examples', 'html-api-examples' ) . '</h1>';
		echo '<div id="html-api-examples-settings-root"></div></div>';
	}

	public static function enqueue( $hook ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		$asset_file = HTML_API_EXAMPLES_DIR . 'build/settings.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'The settings UI has not been built. Run `npm install && npm run build` in the plugin directory.', 'html-api-examples' ) .
				'</p></div>';
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script(
			'html-api-examples-settings',
			HTML_API_EXAMPLES_URL . 'build/settings.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'html-api-examples-settings',
			HTML_API_EXAMPLES_URL . 'build/settings.css',
			array( 'wp-components' ),
			$asset['version']
		);

		wp_enqueue_style( 'wp-components' );
	}

	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_get' ),
					'permission_callback' => array( __CLASS__, 'rest_can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_post' ),
					'permission_callback' => array( __CLASS__, 'rest_can_manage' ),
					'args'                => array(
						'enabled' => array(
							'type'     => 'object',
							'required' => true,
						),
						'cdn_url' => array(
							'type'     => 'string',
							'required' => false,
						),
					),
				),
			)
		);
	}

	public static function rest_can_manage() {
		return current_user_can( self::CAPABILITY );
	}

	public static function rest_get() {
		$examples = array_map(
			static function ( $ex ) {
				return array(
					'slug'        => $ex['slug'],
					'label'       => $ex['label'],
					'description' => $ex['description'],
					'chapter'     => $ex['chapter'],
					'file'        => $ex['file'],
				);
			},
			Plugin::examples()
		);

		return rest_ensure_response(
			array(
				'examples' => $examples,
				'enabled'  => Plugin::enabled_map(),
				'cdn_url'  => (string) get_option( 'html_api_examples_cdn_url', '' ),
			)
		);
	}

	public static function rest_post( $request ) {
		$enabled_raw = (array) $request->get_param( 'enabled' );
		$slugs       = wp_list_pluck( Plugin::examples(), 'slug' );

		$sanitized = array();
		foreach ( $slugs as $slug ) {
			$sanitized[ $slug ] = ! empty( $enabled_raw[ $slug ] );
		}

		update_option( HTML_API_EXAMPLES_OPTION, $sanitized );

		$cdn_url = $request->get_param( 'cdn_url' );
		if ( null !== $cdn_url ) {
			update_option( 'html_api_examples_cdn_url', esc_url_raw( (string) $cdn_url ) );
		}

		return self::rest_get();
	}
}
