<?php
/**
 * Remoção do plugin: apaga configurações, contadores e caches.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'spn_settings' );
delete_transient( 'spn_sales' );
delete_transient( 'spn_free_shipping' );
delete_post_meta_by_key( '_spn_views' );
delete_post_meta_by_key( '_spn_carts' );
