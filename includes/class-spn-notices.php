<?php
/**
 * Monta os avisos. Tudo vem de dados reais da loja ou de mensagens cadastradas.
 *
 * Formato de cada aviso:
 *   { type, icon, title, text, meta, image, url }
 * icon: cart | eye | star | clock | box | truck | bell (usado quando não há imagem).
 */

defined( 'ABSPATH' ) || exit;

class SPN_Notices {

	const SALES_CACHE = 'spn_sales';

	public static function init(): void {
		// Pedido novo ou mudança de status: a lista de compras recentes é refeita.
		foreach ( [ 'woocommerce_new_order', 'woocommerce_order_status_changed', 'woocommerce_delete_order', 'woocommerce_trash_order' ] as $hook ) {
			add_action( $hook, [ __CLASS__, 'flush' ] );
		}
		add_action( 'update_option_' . SPN_Settings::OPTION, [ __CLASS__, 'flush' ] );
	}

	public static function flush(): void {
		delete_transient( self::SALES_CACHE );
	}

	/**
	 * @param string $context product | shop | home
	 */
	public static function for_context( string $context, int $product_id = 0 ): array {
		$s       = SPN_Settings::get();
		$t       = $s['types'];
		$product = ( $context === 'product' && $product_id ) ? wc_get_product( $product_id ) : null;
		if ( $product && $product->get_status() !== 'publish' ) {
			$product = null;
		}
		$out = [];

		if ( $t['sales'] ) {
			$out = array_merge( $out, self::sales( $s ) );
		}
		if ( $product ) {
			if ( $t['interest'] ) {
				$out = array_merge( $out, self::interest( $product, $s ) );
			}
			if ( $t['rating'] ) {
				$out = array_merge( $out, self::rating( $product ) );
			}
			if ( $t['urgency'] ) {
				$out = array_merge( $out, self::product_urgency( $product, $s ) );
			}
		}
		if ( $t['urgency'] && $s['free_shipping'] ) {
			$out = array_merge( $out, self::free_shipping() );
		}
		if ( $t['custom'] ) {
			$out = array_merge( $out, self::custom( $s, $context ) );
		}

		return array_values( array_map( [ __CLASS__, 'normalize' ], $out ) );
	}

	/* ---------- Compras reais ---------- */

	private static function sales( array $s ): array {
		$rows = get_transient( self::SALES_CACHE );
		if ( ! is_array( $rows ) ) {
			$rows   = [];
			$orders = wc_get_orders( [
				'type'         => 'shop_order',
				'status'       => [ 'wc-processing', 'wc-completed' ],
				'date_created' => '>' . ( time() - $s['sales_days'] * DAY_IN_SECONDS ),
				'orderby'      => 'date',
				'order'        => 'DESC',
				'limit'        => 20,
			] );
			foreach ( $orders as $order ) {
				$item = current( $order->get_items() );
				if ( ! $item || ! $order->get_date_created() ) {
					continue;
				}
				$rows[] = [
					'name'    => self::first_name( $order->get_billing_first_name() ),
					'city'    => trim( $order->get_billing_city() ),
					'state'   => trim( $order->get_billing_state() ),
					'product' => (int) $item->get_product_id(),
					'time'    => $order->get_date_created()->getTimestamp(),
				];
			}
			set_transient( self::SALES_CACHE, $rows, 10 * MINUTE_IN_SECONDS );
		}

		$out = [];
		foreach ( $rows as $r ) {
			$product = wc_get_product( $r['product'] );
			if ( ! $product || $product->get_status() !== 'publish' ) {
				continue;
			}
			$who = $r['name'];
			if ( $s['sales_city'] && $r['city'] !== '' ) {
				$who .= ', de ' . $r['city'] . ( $r['state'] !== '' ? '/' . $r['state'] : '' );
			}
			$out[] = [
				'type'  => 'sales',
				'icon'  => 'cart',
				'title' => $who,
				'text'  => 'comprou ' . $product->get_name(),
				'meta'  => 'há ' . human_time_diff( $r['time'], time() ),
				'image' => self::image( $product ),
				'url'   => $product->get_permalink(),
			];
		}
		return $out;
	}

	/** Só o primeiro nome, para não expor o cliente. */
	private static function first_name( string $name ): string {
		$first = strtok( trim( $name ), ' ' );
		return $first ? mb_convert_case( mb_strtolower( $first ), MB_CASE_TITLE ) : 'Alguém';
	}

	/* ---------- Interesse ---------- */

	private static function interest( WC_Product $product, array $s ): array {
		$out   = [];
		$views = SPN_Tracker::count( $product->get_id(), 'views', 1 );
		$carts = SPN_Tracker::count( $product->get_id(), 'carts', 7 );

		if ( $views >= $s['min_views'] ) {
			$out[] = [
				'type'  => 'interest',
				'icon'  => 'eye',
				'title' => sprintf( '%d pessoas', $views ),
				'text'  => 'viram este produto hoje',
			];
		}
		if ( $carts >= $s['min_carts'] ) {
			$out[] = [
				'type'  => 'interest',
				'icon'  => 'cart',
				'title' => sprintf( '%d pessoas', $carts ),
				'text'  => 'colocaram este produto no carrinho nos últimos 7 dias',
			];
		}
		return $out;
	}

	/* ---------- Nota ---------- */

	private static function rating( WC_Product $product ): array {
		$out = [];

		// Avaliações feitas na loja (o importador já tira as importadas dessa conta).
		$count = (int) $product->get_review_count();
		$avg   = (float) $product->get_average_rating();
		if ( $count > 0 && $avg > 0 ) {
			$out[] = [
				'type'  => 'rating',
				'icon'  => 'star',
				'title' => sprintf( 'Nota %s de 5', number_format_i18n( $avg, 1 ) ),
				'text'  => sprintf( _n( '%s avaliação de cliente da loja', '%s avaliações de clientes da loja', $count, 'social-proof-notices' ), number_format_i18n( $count ) ),
			];
		}

		// Nota do anúncio na loja de origem (Importador Rápido de Produtos), identificada.
		if ( function_exists( 'qpi_get_source_rating' ) ) {
			$src = qpi_get_source_rating( $product->get_id() );
			if ( $src && $src['count'] > 0 ) {
				$source = $src['source'] ?: 'loja de origem';
				$out[]  = [
					'type'  => 'rating',
					'icon'  => 'star',
					'title' => sprintf( 'Nota %s na loja', number_format_i18n( (float) $src['average'], 1 ), $source ),
					'text'  => sprintf( '%s avaliações deste modelo', self::short_number( (int) $src['count'] ) ),
					'meta'  => sprintf( 'Avaliações feitas na loja', $source ),
				];
			}
		}
		return $out;
	}

	/** 12345 => "12,3 mil". */
	private static function short_number( int $n ): string {
		if ( $n < 1000 ) {
			return number_format_i18n( $n );
		}
		$k = round( $n / 1000, 1 );
		return ( floor( $k ) == $k ? number_format_i18n( $k ) : number_format_i18n( $k, 1 ) ) . ' mil';
	}

	/* ---------- Urgência ---------- */

	private static function product_urgency( WC_Product $product, array $s ): array {
		$out = [];

		// Fim da promoção agendada (a data mais próxima entre o produto e as variações).
		$ends = [];
		$candidates = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : [ $product ];
		foreach ( $candidates as $p ) {
			$to = $p->get_date_on_sale_to();
			if ( $to && $p->is_on_sale() && $to->getTimestamp() > time() ) {
				$ends[] = $to->getTimestamp();
			}
		}
		if ( $ends ) {
			$end = min( $ends );
			if ( $end - time() <= $s['sale_days'] * DAY_IN_SECONDS ) {
				$out[] = [
					'type'  => 'urgency',
					'icon'  => 'clock',
					'title' => 'Promoção termina em ' . human_time_diff( time(), $end ),
					'text'  => $product->get_name(),
					'meta'  => 'Até ' . wp_date( 'd/m \à\s H\hi', $end ),
				];
			}
		}

		// Estoque baixo, só quando o estoque é controlado.
		if ( $s['low_stock'] > 0 && $product->managing_stock() ) {
			$qty = (int) $product->get_stock_quantity();
			if ( $qty > 0 && $qty <= $s['low_stock'] ) {
				$out[] = [
					'type'  => 'urgency',
					'icon'  => 'box',
					'title' => sprintf( _n( 'Só resta %d unidade', 'Só restam %d unidades', $qty, 'social-proof-notices' ), $qty ),
					'text'  => $product->get_name(),
				];
			}
		}
		return $out;
	}

	/** Frete grátis com valor mínimo, lido das zonas de entrega do WooCommerce. */
	private static function free_shipping(): array {
		$min = get_transient( 'spn_free_shipping' );
		if ( $min === false ) {
			$min   = '';
			$zones = WC_Shipping_Zones::get_zones();
			$zones[] = [ 'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods() ];
			foreach ( $zones as $zone ) {
				foreach ( $zone['shipping_methods'] as $method ) {
					if ( $method->id !== 'free_shipping' || $method->enabled !== 'yes' ) {
						continue;
					}
					if ( in_array( $method->requires, [ 'min_amount', 'either' ], true ) && (float) $method->min_amount > 0 ) {
						$value = (float) $method->min_amount;
						$min   = ( $min === '' ) ? $value : min( $min, $value );
					}
				}
			}
			set_transient( 'spn_free_shipping', $min, 10 * MINUTE_IN_SECONDS );
		}
		if ( $min === '' ) {
			return [];
		}
		return [ [
			'type'  => 'urgency',
			'icon'  => 'truck',
			'title' => 'Frete grátis',
			'text'  => 'em compras acima de ' . html_entity_decode( wp_strip_all_tags( wc_price( (float) $min ) ) ),
			'meta'  => 'Confira as condições no carrinho',
		] ];
	}

	/* ---------- Avisos escritos no admin ---------- */

	private static function custom( array $s, string $context ): array {
		$out = [];
		foreach ( $s['messages'] as $m ) {
			if ( $m['where'] === 'product' && $context !== 'product' ) {
				continue;
			}
			$out[] = [
				'type'  => 'custom',
				'icon'  => 'bell',
				'title' => $m['title'],
				'text'  => $m['text'],
				'url'   => $m['url'],
			];
		}
		return $out;
	}

	/* ---------- Util ---------- */

	private static function image( WC_Product $product ): string {
		$id = $product->get_image_id();
		return $id ? (string) wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' ) : '';
	}

	private static function normalize( array $n ): array {
		return [
			'type'  => $n['type'],
			'icon'  => $n['icon'] ?? 'bell',
			'title' => wp_strip_all_tags( (string) ( $n['title'] ?? '' ) ),
			'text'  => wp_strip_all_tags( (string) ( $n['text'] ?? '' ) ),
			'meta'  => wp_strip_all_tags( (string) ( $n['meta'] ?? '' ) ),
			'image' => esc_url_raw( (string) ( $n['image'] ?? '' ) ),
			'url'   => esc_url_raw( (string) ( $n['url'] ?? '' ) ),
		];
	}
}
