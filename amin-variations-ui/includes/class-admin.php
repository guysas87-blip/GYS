<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Amin_Variations_UI_Admin {
    public function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    public function enqueue_assets( string $hook ): void {
        if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || 'product' !== $screen->post_type ) {
            return;
        }

        wp_enqueue_media();

        wp_enqueue_style(
            'amin-variations-ui-admin',
            AMIN_VARIATIONS_UI_URL . 'assets/css/admin.css',
            [],
            AMIN_VARIATIONS_UI_VERSION
        );

        wp_enqueue_script(
            'amin-variations-ui-admin',
            AMIN_VARIATIONS_UI_URL . 'assets/js/admin.js',
            [ 'jquery', 'jquery-ui-sortable' ],
            AMIN_VARIATIONS_UI_VERSION,
            true
        );
    }
}
