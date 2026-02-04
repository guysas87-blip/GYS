<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Amin_Variations_UI_Settings {
    public const OPTION_KEY = 'amin_variations_ui_settings';

    public function __construct() {
        add_filter( 'woocommerce_get_settings_pages', [ $this, 'register_settings_page' ] );
    }

    public function register_settings_page( array $settings ): array {
        $settings[] = new Amin_Variations_UI_Settings_Page();
        return $settings;
    }

    public static function get_option( string $key, $default = null ) {
        $settings = get_option( self::OPTION_KEY, [] );
        if ( isset( $settings[ $key ] ) ) {
            return $settings[ $key ];
        }
        return $default;
    }

    public static function get_display_modes(): array {
        return [
            'select' => __( 'Select', 'amin-variations-ui' ),
            'buttons' => __( 'Buttons', 'amin-variations-ui' ),
            'radio' => __( 'Radio', 'amin-variations-ui' ),
            'images' => __( 'Image swatches', 'amin-variations-ui' ),
        ];
    }

    public static function get_color_display_modes(): array {
        return [
            'variation_image' => __( 'Variation image swatch', 'amin-variations-ui' ),
            'images' => __( 'Image swatches', 'amin-variations-ui' ),
            'buttons' => __( 'Buttons', 'amin-variations-ui' ),
            'select' => __( 'Select', 'amin-variations-ui' ),
        ];
    }

    public static function get_fallback_modes(): array {
        return [
            'color_gallery' => __( 'Color gallery', 'amin-variations-ui' ),
            'variation_gallery' => __( 'Variation gallery', 'amin-variations-ui' ),
            'variation_image' => __( 'Variation image', 'amin-variations-ui' ),
            'parent_gallery' => __( 'Parent product gallery', 'amin-variations-ui' ),
        ];
    }
}

if ( class_exists( 'WC_Settings_Page' ) && ! class_exists( 'Amin_Variations_UI_Settings_Page' ) ) {
    class Amin_Variations_UI_Settings_Page extends WC_Settings_Page {
        public function __construct() {
            $this->id    = 'amin_variations';
            $this->label = __( 'Amin Variations', 'amin-variations-ui' );
            parent::__construct();
        }

        public function get_settings(): array {
            $display_modes       = Amin_Variations_UI_Settings::get_display_modes();
            $color_display_modes = Amin_Variations_UI_Settings::get_color_display_modes();
            $fallback_modes      = Amin_Variations_UI_Settings::get_fallback_modes();

            return [
                [
                    'title' => __( 'Variation UI Defaults', 'amin-variations-ui' ),
                    'type'  => 'title',
                    'desc'  => __( 'Configure default UI types for variation attributes.', 'amin-variations-ui' ),
                    'id'    => 'amin_variations_ui_defaults',
                ],
                [
                    'title'    => __( 'Default attribute display', 'amin-variations-ui' ),
                    'id'       => Amin_Variations_UI_Settings::OPTION_KEY . '[default_display]',
                    'type'     => 'select',
                    'options'  => $display_modes,
                    'default'  => 'select',
                    'desc_tip' => true,
                ],
                [
                    'title'    => __( 'Default pa_color display', 'amin-variations-ui' ),
                    'id'       => Amin_Variations_UI_Settings::OPTION_KEY . '[default_color_display]',
                    'type'     => 'select',
                    'options'  => $color_display_modes,
                    'default'  => 'variation_image',
                    'desc_tip' => true,
                ],
                [
                    'type' => 'sectionend',
                    'id'   => 'amin_variations_ui_defaults',
                ],
                [
                    'title' => __( 'Gallery Switching', 'amin-variations-ui' ),
                    'type'  => 'title',
                    'desc'  => __( 'Control how color-based galleries replace the product gallery.', 'amin-variations-ui' ),
                    'id'    => 'amin_variations_gallery',
                ],
                [
                    'title'   => __( 'Enable gallery switching', 'amin-variations-ui' ),
                    'id'      => Amin_Variations_UI_Settings::OPTION_KEY . '[enable_gallery]',
                    'type'    => 'checkbox',
                    'default' => 'no',
                ],
                [
                    'title'    => __( 'Fallback order', 'amin-variations-ui' ),
                    'id'       => Amin_Variations_UI_Settings::OPTION_KEY . '[fallback_order]',
                    'type'     => 'multiselect',
                    'options'  => $fallback_modes,
                    'default'  => [ 'color_gallery', 'variation_gallery', 'variation_image', 'parent_gallery' ],
                    'desc_tip' => true,
                ],
                [
                    'title'   => __( 'Prefetch color galleries', 'amin-variations-ui' ),
                    'id'      => Amin_Variations_UI_Settings::OPTION_KEY . '[prefetch_galleries]',
                    'type'    => 'checkbox',
                    'default' => 'no',
                    'desc'    => __( 'Load color gallery data upfront instead of on demand.', 'amin-variations-ui' ),
                ],
                [
                    'type' => 'sectionend',
                    'id'   => 'amin_variations_gallery',
                ],
            ];
        }

        public function output(): void {
            $settings = $this->get_settings();
            WC_Admin_Settings::output_fields( $settings );
        }

        public function save(): void {
            $settings = $this->get_settings();
            WC_Admin_Settings::save_fields( $settings );
        }
    }
}
