<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Amin_Variations_UI_Product_Meta {
    public function __construct() {
        add_filter( 'woocommerce_product_data_tabs', [ $this, 'register_tabs' ] );
        add_action( 'woocommerce_product_data_panels', [ $this, 'render_panel' ] );
        add_action( 'woocommerce_process_product_meta', [ $this, 'save_meta' ] );
    }

    public function register_tabs( array $tabs ): array {
        $tabs['amin_variations'] = [
            'label'    => __( 'Amin Variations', 'amin-variations-ui' ),
            'target'   => 'amin_variations_data',
            'class'    => [ 'show_if_variable' ],
            'priority' => 70,
        ];

        return $tabs;
    }

    public function render_panel(): void {
        global $post;

        if ( ! $post ) {
            return;
        }

        $product     = wc_get_product( $post->ID );
        $attributes  = $product ? $product->get_attributes() : [];
        $overrides   = get_post_meta( $post->ID, '_amin_variations_ui_overrides', true );
        $overrides   = is_array( $overrides ) ? $overrides : [];
        $gallery_on  = get_post_meta( $post->ID, '_amin_color_galleries_enabled', true );
        $fallback    = get_post_meta( $post->ID, '_amin_gallery_fallback_order', true );
        $fallback    = is_array( $fallback ) ? $fallback : [];

        echo '<div id="amin_variations_data" class="panel woocommerce_options_panel">';

        echo '<div class="options_group">';
        woocommerce_wp_checkbox(
            [
                'id'          => '_amin_force_color_variation_image',
                'label'       => __( 'Force pa_color as variation image swatch', 'amin-variations-ui' ),
                'description' => __( 'Use the variation image for pa_color swatches.', 'amin-variations-ui' ),
                'value'       => get_post_meta( $post->ID, '_amin_force_color_variation_image', true ),
            ]
        );
        echo '</div>';

        echo '<div class="options_group">';
        echo '<p class="form-field"><label>' . esc_html__( 'Attribute display overrides', 'amin-variations-ui' ) . '</label></p>';

        foreach ( $attributes as $attribute ) {
            if ( ! $attribute->is_variation() ) {
                continue;
            }

            $name        = $attribute->get_name();
            $label       = wc_attribute_label( $name );
            $current     = $overrides[ $name ] ?? '';
            $options     = Amin_Variations_UI_Settings::get_display_modes();

            if ( 'pa_color' === $name ) {
                $options = Amin_Variations_UI_Settings::get_color_display_modes();
            }

            echo '<p class="form-field">';
            echo '<label for="amin_attribute_display_' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
            echo '<select name="amin_attribute_display[' . esc_attr( $name ) . ']" id="amin_attribute_display_' . esc_attr( $name ) . '">';
            echo '<option value="">' . esc_html__( 'Use global default', 'amin-variations-ui' ) . '</option>';
            foreach ( $options as $key => $option_label ) {
                echo '<option value="' . esc_attr( $key ) . '" ' . selected( $current, $key, false ) . '>' . esc_html( $option_label ) . '</option>';
            }
            echo '</select>';
            echo '</p>';
        }
        echo '</div>';

        echo '<div class="options_group">';
        woocommerce_wp_checkbox(
            [
                'id'          => '_amin_color_galleries_enabled',
                'label'       => __( 'Enable color galleries for this product', 'amin-variations-ui' ),
                'description' => __( 'Switch the gallery when pa_color changes.', 'amin-variations-ui' ),
                'value'       => $gallery_on,
            ]
        );

        $fallback_modes = Amin_Variations_UI_Settings::get_fallback_modes();
        echo '<p class="form-field">';
        echo '<label for="amin_gallery_fallback_order">' . esc_html__( 'Fallback order', 'amin-variations-ui' ) . '</label>';
        echo '<select multiple name="amin_gallery_fallback_order[]" id="amin_gallery_fallback_order" class="wc-enhanced-select">';
        foreach ( $fallback_modes as $key => $label ) {
            $selected = in_array( $key, $fallback, true ) ? 'selected' : '';
            echo '<option value="' . esc_attr( $key ) . '" ' . esc_attr( $selected ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
        echo '</p>';
        echo '</div>';

        echo '<div class="options_group">';
        echo '<p class="form-field"><strong>' . esc_html__( 'Color galleries', 'amin-variations-ui' ) . '</strong></p>';

        $color_terms = [];
        if ( $product && $product->is_type( 'variable' ) ) {
            $color_terms = wc_get_product_terms( $product->get_id(), 'pa_color', [ 'fields' => 'all' ] );
        }

        if ( empty( $color_terms ) ) {
            echo '<p class="form-field">' . esc_html__( 'No pa_color terms found for this product.', 'amin-variations-ui' ) . '</p>';
        } else {
            $galleries_raw = get_post_meta( $post->ID, '_amin_color_galleries', true );
            $galleries_raw = is_array( $galleries_raw ) ? $galleries_raw : [];
            $primary_raw   = get_post_meta( $post->ID, '_amin_color_galleries_primary', true );
            $primary_raw   = is_array( $primary_raw ) ? $primary_raw : [];

            echo '<div class="amin-color-gallery-list">';
            foreach ( $color_terms as $term ) {
                $term_id    = $term->term_id;
                $term_key   = 'term_id_' . $term_id;
                $ids        = $galleries_raw[ $term_key ] ?? [];
                $ids        = array_filter( array_map( 'absint', (array) $ids ) );
                $primary_on = $primary_raw[ $term_key ] ?? 'no';

                echo '<div class="amin-color-gallery-item" data-term-id="' . esc_attr( $term_id ) . '">';
                echo '<div class="amin-color-gallery-item__header">';
                echo '<strong>' . esc_html( $term->name ) . '</strong>';
                echo '</div>';
                echo '<input type="hidden" name="amin_color_galleries[' . esc_attr( $term_id ) . ']" value="' . esc_attr( implode( ',', $ids ) ) . '" class="amin-color-gallery-input" />';
                echo '<div class="amin-color-gallery-item__actions">';
                echo '<button type="button" class="button amin-color-gallery-select">' . esc_html__( 'Choose images', 'amin-variations-ui' ) . '</button>';
                echo '<button type="button" class="button amin-color-gallery-clear">' . esc_html__( 'Clear', 'amin-variations-ui' ) . '</button>';
                echo '</div>';
                echo '<div class="amin-color-gallery-item__thumbs"></div>';
                echo '<label class="amin-color-gallery-primary">';
                echo '<input type="checkbox" name="amin_color_galleries_primary[' . esc_attr( $term_id ) . ']" value="yes" ' . checked( $primary_on, 'yes', false ) . ' />';
                echo esc_html__( 'Use variation image as primary', 'amin-variations-ui' );
                echo '</label>';
                echo '</div>';
            }
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';
    }

    public function save_meta( int $post_id ): void {
        $overrides = isset( $_POST['amin_attribute_display'] ) ? (array) wp_unslash( $_POST['amin_attribute_display'] ) : [];
        $clean     = [];
        foreach ( $overrides as $key => $value ) {
            $key = wc_sanitize_taxonomy_name( $key );
            if ( '' === $value ) {
                continue;
            }
            $clean[ $key ] = sanitize_text_field( $value );
        }
        update_post_meta( $post_id, '_amin_variations_ui_overrides', $clean );

        $force_variation_image = isset( $_POST['_amin_force_color_variation_image'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_amin_force_color_variation_image', $force_variation_image );

        $enable_gallery = isset( $_POST['_amin_color_galleries_enabled'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_amin_color_galleries_enabled', $enable_gallery );

        $fallback = isset( $_POST['amin_gallery_fallback_order'] ) ? (array) wp_unslash( $_POST['amin_gallery_fallback_order'] ) : [];
        $fallback = array_map( 'sanitize_text_field', $fallback );
        update_post_meta( $post_id, '_amin_gallery_fallback_order', $fallback );

        $galleries_input = isset( $_POST['amin_color_galleries'] ) ? (array) wp_unslash( $_POST['amin_color_galleries'] ) : [];
        $galleries       = [];
        foreach ( $galleries_input as $term_id => $ids_csv ) {
            $term_id = absint( $term_id );
            if ( ! $term_id ) {
                continue;
            }
            $ids = array_filter( array_map( 'absint', explode( ',', (string) $ids_csv ) ) );
            $galleries[ 'term_id_' . $term_id ] = $ids;
        }
        update_post_meta( $post_id, '_amin_color_galleries', $galleries );

        $primary_input = isset( $_POST['amin_color_galleries_primary'] ) ? (array) wp_unslash( $_POST['amin_color_galleries_primary'] ) : [];
        $primary_map   = [];
        foreach ( $primary_input as $term_id => $value ) {
            $term_id = absint( $term_id );
            if ( ! $term_id ) {
                continue;
            }
            $primary_map[ 'term_id_' . $term_id ] = 'yes';
        }
        update_post_meta( $post_id, '_amin_color_galleries_primary', $primary_map );
    }
}
