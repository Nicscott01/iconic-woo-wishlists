<?php
/**
 * Plugin Name: Wishlists for WooCommerce by Iconic
 * Plugin URI: https://iconicwp.com/products/wishlists-for-woocommerce/
 * Description: Enable wishlists for your customers.
 * Version: 1.8.1-textdomainfix
 * Author: Iconic
 * Author URI: https://iconicwp.com
 * Text Domain: iconic-ww
 * WC requires at least: 3.4.2
 * WC tested up to: 9.8.2
 * Requires PHP: 7.4
 *
 * @package iconic-woo-wishlists
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use Iconic_WW_NS\StellarWP\ContainerContract\ContainerInterface;

/**
 * Iconic_Woo_Wishlists class
 */
class Iconic_Woo_Wishlists {
	/**
	 * Plugin name.
	 *
	 * @var string
	 */
	public static $name = 'WooCommerce Wishlists';

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	public static $version = '1.8.1';

	/**
	 * The singleton instance of the plugin.
	 *
	 * @var Iconic_Woo_Wishlists
	 */
	private static $instance;

	/**
	 * The DI container.
	 *
	 * @var ContainerInterface
	 */
	private $container;

	/**
	 * Construct the plugin
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		$this->define_constants();
		$this->load_classes();

		$this->container = new Iconic_WW_Core_Container();

		if ( ! Iconic_WW_Core_Helpers::is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			return;
		}

		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
	}

	/**
	 * Load plugin textdomain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'iconic-ww', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
	}

	/**
	 * Run on activation.
	 */
	public static function activate() {
		if ( ! get_option( 'iconic_ww_flush_rewrite_rules_flag' ) ) {
			add_option( 'iconic_ww_flush_rewrite_rules_flag', true );
		}
	}

	/**
	 * Define Constants.
	 */
	private function define_constants() {
		$this->define( 'ICONIC_WW_FILE', __FILE__ );
		$this->define( 'ICONIC_WW_PATH', plugin_dir_path( ICONIC_WW_FILE ) );
		$this->define( 'ICONIC_WW_URL', plugin_dir_url( ICONIC_WW_FILE ) );
		$this->define( 'ICONIC_WW_INC_PATH', ICONIC_WW_PATH . 'inc/' );
		$this->define( 'ICONIC_WW_VENDOR_PATH', ICONIC_WW_INC_PATH . 'vendor/' );
		$this->define( 'ICONIC_WW_TPL_PATH', ICONIC_WW_PATH . 'templates/' );
		$this->define( 'ICONIC_WW_BASENAME', plugin_basename( ICONIC_WW_FILE ) );
		$this->define( 'ICONIC_WW_VERSION', self::$version );
		$this->define( 'ICONIC_WW_PLUGIN_PATH_FILE', str_replace( trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) ), '', wp_normalize_path( ICONIC_WW_FILE ) ) );
	}

	/**
	 * Define constant if not already set.
	 *
	 * @param string      $name The name.
	 * @param string|bool $value The value.
	 */
	private function define( $name, $value ) {
		if ( ! defined( $name ) ) {
			define( $name, $value );
		}
	}

	/**
	 * Load classes
	 */
	private function load_classes() {
		require_once ICONIC_WW_PATH . 'vendor-prefixed/autoload.php';
		require_once ICONIC_WW_INC_PATH . 'class-core-autoloader.php';

		Iconic_WW_Core_Autoloader::run(
			array(
				'prefix'   => 'Iconic_WW_',
				'inc_path' => ICONIC_WW_INC_PATH,
			)
		);

		$this->init_license();
		$this->init_telemetry();

		Iconic_WW_Core_Settings::run(
			array(
				'parent_slug'   => 'edit.php?post_type=iconic_ww_wishlist',
				'vendor_path'   => ICONIC_WW_VENDOR_PATH,
				'title'         => 'Wishlists for WooCommerce',
				'version'       => self::$version,
				'menu_title'    => 'Settings',
				'menu_title_textdomain' => 'iconic-ww',
				'settings_path' => ICONIC_WW_INC_PATH . 'admin/settings.php',
				'option_group'  => 'iconic_ww',
				'docs'          => array(
					'collection'      => 'wishlists-for-woocommerce/',
					'troubleshooting' => 'wishlists-for-woocommerce/ww-troubleshooting/',
					'getting-started' => 'wishlists-for-woocommerce/ww-getting-started/',
				),
				'cross_sells'   => array(
					'iconic-woo-show-single-variations',
					'iconic-woothumbs',
				),
			)
		);

		Iconic_WW_Settings::run();
		Iconic_WW_Assets::run();
		Iconic_WW_Wishlists::run();
		Iconic_WW_Ajax::run();
		Iconic_WW_Shortcodes::run();
		Iconic_WW_Blocks::run();

		add_action( 'plugins_loaded', array( 'Iconic_WW_Core_Onboard', 'run' ), 10 );
	}

	/**
	 * Init licence class.
	 */
	public function init_license() {
		// Allows us to transfer Freemius license.
		if ( file_exists( ICONIC_WW_PATH . 'class-core-freemius-sdk.php' ) ) {
			require_once ICONIC_WW_PATH . 'class-core-freemius-sdk.php';

			new Iconic_WW_Core_Freemius_SDK(
				array(
					'plugin_path'          => ICONIC_WW_PATH,
					'plugin_file'          => ICONIC_WW_FILE,
					'uplink_plugin_slug'   => 'iconic-ww',
					'freemius'             => array(
						'id'         => '2613',
						'slug'       => 'iconic-woo-wishlists',
						'public_key' => 'pk_84900df3ce64c108be4f69db1df91',
					),
				)
			);
		}

		Iconic_WW_Core_License_Uplink::run( array(
			'basename'        => ICONIC_WW_BASENAME,
			'plugin_slug'     => 'iconic-ww',
			'plugin_name'     => self::$name,
			'plugin_version'  => self::$version,
			'plugin_path'     => ICONIC_WW_PLUGIN_PATH_FILE,
			'plugin_class'    => self::class,
			'option_group'    => 'iconic_ww',
			'urls'            => array(
				'product' => 'https://iconicwp.com/products/wishlists-for-woocommerce/',
			),
			'container_class' => self::class,
			'license_class' => Iconic_WW_Core_Uplink_Helper::class,
		) );
	}

	/**
	 * Init telemetry class.
	 *
	 * @return void
	 */
	public function init_telemetry() {
		Iconic_WW_Core_Telemetry::run(
			array(
				'file'                  => __FILE__,
				'plugin_slug'           => 'iconic-ww',
				'option_group'          => 'iconic_ww',
				'plugin_name'           => self::$name,
				'plugin_url'            => ICONIC_WW_URL,
				'opt_out_settings_path' => 'sections/license/fields',
				'container_class'       => self::class,
			)
		);
	}

	/**
	 * Declare HPOS compatiblity.
	 *
	 * @since 1.4.4
	 */
	public function declare_hpos_compatibility() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}

	/**
	 * Instantiate a single instance of our plugin.
	 *
	 * @return Iconic_Woo_Wishlists
	 */
	public static function instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Get the DI container.
	 *
	 * @return ContainerInterface
	 */
	public function container() {
		return $this->container;
	}
}

$iconic_ww = Iconic_Woo_Wishlists::instance();

register_activation_hook( __FILE__, array( $iconic_ww, 'activate' ) );
