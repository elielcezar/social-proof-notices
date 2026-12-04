<?php
/**
 * Contadores por produto e por dia: visualizações e "adicionar ao carrinho".
 * Ficam em post meta ({ 'Y-m-d': n }) com os últimos 8 dias.
 * Quem edita o site (admin, gerente) não conta.
 */

defined( 'ABSPATH' ) || exit;

class SPN_Tracker {

	const META = [
		'views' => '_spn_views',
		'carts' => '_spn_carts',
	];
	const KEEP_DAYS = 8;

	public static function init(): void {
		add_action( 'woocommerce_add_to_cart', function ( $cart_key, $product_id ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				self::hit( (int) $product_id, 'carts' );
			}
		}, 10, 2 );
	}

	public static function hit( int $product_id, string $kind ): void {
		if ( ! $product_id || ! isset( self::META[ $kind ] ) ) {
			return;
		}
		$data  = self::data( $product_id, $kind );
		$today = wp_date( 'Y-m-d' );
		$data[ $today ] = ( $data[ $today ] ?? 0 ) + 1;
		krsort( $data );
		update_post_meta( $product_id, self::META[ $kind ], array_slice( $data, 0, self::KEEP_DAYS, true ) );
	}

	/** Soma dos últimos $days dias, hoje incluído. */
	public static function count( int $product_id, string $kind, int $days = 1 ): int {
		$from  = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$total = 0;
		foreach ( self::data( $product_id, $kind ) as $day => $n ) {
			if ( $day >= $from ) {
				$total += (int) $n;
			}
		}
		return $total;
	}

	private static function data( int $product_id, string $kind ): array {
		$data = get_post_meta( $product_id, self::META[ $kind ], true );
		return is_array( $data ) ? $data : [];
	}
}
