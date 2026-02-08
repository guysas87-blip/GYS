<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Amin_Variations_UI_Frontend {
    public function __construct() {
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_filter( 'woocommerce_dropdown_variation_attribute_options_html', [ $this, 'replace_variation_dropdown' ], 10, 2 );
    }

    public function enqueue_assets(): void {
        if ( ! is_product() ) {
            return;
        }

        wp_enqueue_style(
            'amin-variations-ui-frontend',
            AMIN_VARIATIONS_UI_URL . 'assets/css/frontend.css',
            [],
            AMIN_VARIATIONS_UI_VERSION
        );

        wp_enqueue_script(
            'amin-variations-ui-frontend',
            AMIN_VARIATIONS_UI_URL . 'assets/js/frontend.js',
            [ 'jquery', 'wc-add-to-cart-variation' ],
            AMIN_VARIATIONS_UI_VERSION,
            true
        );
    }

    public function replace_variation_dropdown( string $html, array $args ): string {
        if ( empty( $args['options'] ) || empty( $args['attribute'] ) ) {
            return $html;
        }

        $product = $args['product'];
        if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
            return $html;
        }

        $attribute_name = $args['attribute'];
        $display        = $this->get_display_mode( $product->get_id(), $attribute_name );

        if ( 'select' === $display ) {
            return $html;
        }

        $options       = $args['options'];
        $selected      = $args['selected'] ?? '';
        $attribute_key = sanitize_title( $attribute_name );
        $attribute_id  = 'amin-' . esc_attr( $attribute_key );
        $term_labels   = $this->get_term_labels( $attribute_name, $options );
        $image_map     = [];

        if ( in_array( $display, [ 'images', 'variation_image' ], true ) ) {
            $image_map = $this->get_term_images( $product, $attribute_name, $options, 'variation_image' === $display );
        }

        $custom = '<div class="amin-variations" data-attribute-name="' . esc_attr( $attribute_name ) . '" data-display="' . esc_attr( $display ) . '" role="radiogroup">';
        foreach ( $options as $option ) {
            $label       = $term_labels[ $option ] ?? $option;
            $is_selected = $selected === $option;
            $content     = '';
            if ( ! empty( $image_map[ $option ] ) ) {
                $content = wp_get_attachment_image(
                    $image_map[ $option ],
                    'woocommerce_thumbnail',
                    false,
                    [
                        'class' => 'amin-variations__image',
                        'alt'   => $label,
                    ]
                );
            }
            if ( '' === $content ) {
                $content = '<span class="amin-variations__label">' . esc_html( $label ) . '</span>';
            }

            if ( 'radio' === $display ) {
                $custom .= '<label class="amin-variations__option' . ( $is_selected ? ' is-selected' : '' ) . '" data-value="' . esc_attr( $option ) . '">';
                $custom .= '<input type="radio" class="amin-variations__radio" name="amin-radio-' . esc_attr( $attribute_key ) . '" value="' . esc_attr( $option ) . '" ' . checked( $is_selected, true, false ) . ' />';
                $custom .= $content;
                $custom .= '</label>';
            } else {
                $custom .= '<button type="button" class="amin-variations__option' . ( $is_selected ? ' is-selected' : '' ) . '" data-value="' . esc_attr( $option ) . '" aria-pressed="' . ( $is_selected ? 'true' : 'false' ) . '">';
                $custom .= $content;
                $custom .= '</button>';
            }
        }
        $custom .= '</div>';

        $html = '<div class="amin-variations-wrapper" id="' . esc_attr( $attribute_id ) . '">' . $html . $custom . '</div>';
        return $html;
    }

    private function get_display_mode( int $product_id, string $attribute_name ): string {
        $overrides = get_post_meta( $product_id, '_amin_variations_ui_overrides', true );
        $overrides = is_array( $overrides ) ? $overrides : [];

        if ( isset( $overrides[ $attribute_name ] ) ) {
            return $overrides[ $attribute_name ];
        }

        if ( 'pa_color' === $attribute_name ) {
            return (string) Amin_Variations_UI_Settings::get_option( 'default_color_display', 'variation_image' );
        }

        return (string) Amin_Variations_UI_Settings::get_option( 'default_display', 'select' );
    }

    private function get_term_labels( string $attribute_name, array $options ): array {
        if ( taxonomy_exists( $attribute_name ) ) {
            $terms = get_terms([
                'taxonomy'   => $attribute_name,
                'hide_empty' => false,
            ]);
            $map = [];
            foreach ( $terms as $term ) {
                $map[ $term->slug ] = $term->name;
            }
            return $map;
        }

        $labels = [];
        foreach ( $options as $option ) {
            $labels[ $option ] = $option;
        }
        return $labels;
    }

    private function get_term_images( WC_Product $product, string $attribute_name, array $options, bool $use_variation_images ): array {
        $map = [];
        if ( taxonomy_exists( $attribute_name ) ) {
            $terms = get_terms([
                'taxonomy'   => $attribute_name,
                'hide_empty' => false,
            ]);
            foreach ( $terms as $term ) {
                $image_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
                if ( $image_id ) {
                    $map[ $term->slug ] = $image_id;
                }
            }
        }

        if ( $use_variation_images ) {
            foreach ( $product->get_available_variations() as $variation ) {
                $attributes = $variation['attributes'] ?? [];
                $slug       = $attributes[ 'attribute_' . $attribute_name ] ?? null;
                if ( ! $slug || empty( $variation['image_id'] ) ) {
                    continue;
                }
                $map[ $slug ] = (int) $variation['image_id'];
            }
        }

        return array_intersect_key( $map, array_flip( $options ) );
    }
}
