<?php
/**
 * Plugin Name: Amin Variations UI
 * Description: Enhanced variation selection UI and color-based galleries for WooCommerce.
 * Version: 0.1.0
 * Author: Amin
 * Text Domain: amin-variations-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Amin_Variations_UI' ) ) {
    final class Amin_Variations_UI {
        public const VERSION = '0.1.0';

        public function __construct() {
            $this->define_constants();
            $this->includes();
            $this->init();
        }

        private function define_constants(): void {
            if ( ! defined( 'AMIN_VARIATIONS_UI_PATH' ) ) {
                define( 'AMIN_VARIATIONS_UI_PATH', plugin_dir_path( __FILE__ ) );
            }
            if ( ! defined( 'AMIN_VARIATIONS_UI_URL' ) ) {
                define( 'AMIN_VARIATIONS_UI_URL', plugin_dir_url( __FILE__ ) );
            }
            if ( ! defined( 'AMIN_VARIATIONS_UI_VERSION' ) ) {
                define( 'AMIN_VARIATIONS_UI_VERSION', self::VERSION );
            }
        }

        private function includes(): void {
            require_once AMIN_VARIATIONS_UI_PATH . 'includes/class-settings.php';
            require_once AMIN_VARIATIONS_UI_PATH . 'includes/class-product-meta.php';
            require_once AMIN_VARIATIONS_UI_PATH . 'includes/class-gallery.php';
            require_once AMIN_VARIATIONS_UI_PATH . 'includes/class-admin.php';
            require_once AMIN_VARIATIONS_UI_PATH . 'includes/class-frontend.php';
        }

        private function init(): void {
            add_action( 'plugins_loaded', [ $this, 'load_textdomain' ] );

            new Amin_Variations_UI_Settings();
            new Amin_Variations_UI_Product_Meta();
            new Amin_Variations_UI_Gallery();

            if ( is_admin() ) {
                new Amin_Variations_UI_Admin();
            } else {
                new Amin_Variations_UI_Frontend();
            }
        }

        public function load_textdomain(): void {
            load_plugin_textdomain( 'amin-variations-ui', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        }
    }
}

new Amin_Variations_UI();
