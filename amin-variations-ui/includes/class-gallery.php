<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Amin_Variations_UI_Gallery {
    public function __construct() {
        add_action( 'woocommerce_before_single_product', [ $this, 'prepare_gallery_data' ] );
    }

    public function prepare_gallery_data(): void {
        if ( ! is_product() ) {
            return;
        }

        global $product;
        if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
            return;
        }

        $enabled_global = Amin_Variations_UI_Settings::get_option( 'enable_gallery', 'no' );
        $enabled_local  = get_post_meta( $product->get_id(), '_amin_color_galleries_enabled', true );
        $enabled        = ( 'yes' === $enabled_local ) || ( 'yes' === $enabled_global );

        if ( ! $enabled ) {
            return;
        }

        $galleries_raw = get_post_meta( $product->get_id(), '_amin_color_galleries', true );
        $galleries_raw = is_array( $galleries_raw ) ? $galleries_raw : [];
        $primary_raw   = get_post_meta( $product->get_id(), '_amin_color_galleries_primary', true );
        $primary_raw   = is_array( $primary_raw ) ? $primary_raw : [];

        $color_terms = wc_get_product_terms( $product->get_id(), 'pa_color', [ 'fields' => 'all' ] );
        $color_map   = [];
        foreach ( $color_terms as $term ) {
            $color_map[ $term->slug ] = $term->term_id;
        }

        $gallery_map = [];
        foreach ( $galleries_raw as $term_key => $ids ) {
            $gallery_map[ $term_key ] = $this->build_gallery_html( $ids );
        }

        $variation_map = $this->build_variation_image_map( $product, $color_map );

        $base_gallery_ids  = $product->get_gallery_image_ids();
        $base_gallery_html = $this->build_gallery_html( array_merge( [ $product->get_image_id() ], $base_gallery_ids ) );

        $fallback_order = get_post_meta( $product->get_id(), '_amin_gallery_fallback_order', true );
        if ( empty( $fallback_order ) ) {
            $fallback_order = Amin_Variations_UI_Settings::get_option( 'fallback_order', [ 'color_gallery', 'variation_gallery', 'variation_image', 'parent_gallery' ] );
        }

        $data = [
            'enabled'           => $enabled,
            'colorMap'          => $color_map,
            'galleries'         => $gallery_map,
            'variationImages'   => $variation_map,
            'baseGallery'       => $base_gallery_html,
            'fallbackOrder'     => array_values( $fallback_order ),
            'primaryOverrides'  => $primary_raw,
        ];

        wp_add_inline_script( 'amin-variations-ui-frontend', 'window.AminVariationsGallery = ' . wp_json_encode( $data ) . ';', 'before' );
    }

    private function build_gallery_html( array $image_ids ): string {
        $image_ids = array_filter( array_map( 'absint', $image_ids ) );
        if ( empty( $image_ids ) ) {
            return '';
        }

        $html = '';
        foreach ( $image_ids as $image_id ) {
            $image_full = wp_get_attachment_image_src( $image_id, 'full' );
            if ( ! $image_full ) {
                continue;
            }

            $html .= '<div class="woocommerce-product-gallery__image">';
            $html .= '<a href="' . esc_url( $image_full[0] ) . '">';
            $html .= wp_get_attachment_image( $image_id, 'woocommerce_single', false, [
                'data-large_image'        => esc_url( $image_full[0] ),
                'data-large_image_width'  => esc_attr( $image_full[1] ),
                'data-large_image_height' => esc_attr( $image_full[2] ),
            ] );
            $html .= '</a>';
            $html .= '</div>';
        }

        return $html;
    }

    private function build_variation_image_map( WC_Product $product, array $color_map ): array {
        $map        = [];
        $variations = $product->get_available_variations();
        foreach ( $variations as $variation ) {
            if ( empty( $variation['image_id'] ) ) {
                continue;
            }
            $attributes = $variation['attributes'] ?? [];
            if ( empty( $attributes['attribute_pa_color'] ) ) {
                continue;
            }
            $slug = $attributes['attribute_pa_color'];
            if ( ! isset( $color_map[ $slug ] ) ) {
                continue;
            }
            $term_id   = $color_map[ $slug ];
            $term_key  = 'term_id_' . $term_id;
            $image_id  = absint( $variation['image_id'] );
            $image_url = wp_get_attachment_image_src( $image_id, 'full' );

            if ( ! $image_url ) {
                continue;
            }

            $map[ $term_key ] = [
                'id'  => $image_id,
                'url' => $image_url[0],
                'html' => $this->build_gallery_html( [ $image_id ] ),
            ];
        }

        return $map;
    }
}
