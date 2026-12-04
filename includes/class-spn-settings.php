<?php
/**
 * Configurações (option spn_settings).
 */

defined( 'ABSPATH' ) || exit;

class SPN_Settings {

	const OPTION = 'spn_settings';

	/** Tipos de aviso: chave => rótulo no admin. */
	const TYPES = [
		'sales'    => 'Compras reais da loja',
		'interest' => 'Interesse no produto (visualizações e carrinho)',
		'rating'   => 'Nota do produto (loja e loja de origem)',
		'urgency'  => 'Urgência real (fim da promoção, estoque baixo, frete grátis)',
		'custom'   => 'Avisos escritos por você',
	];

	/** Onde exibir: chave => rótulo no admin. */
	const PAGES = [
		'product' => 'Página do produto',
		'shop'    => 'Loja e categorias',
		'home'    => 'Página inicial',
	];

	public static function defaults(): array {
		return [
			'types'         => array_fill_keys( array_keys( self::TYPES ), 1 ),
			'pages'         => [ 'product' => 1, 'shop' => 0, 'home' => 0 ],
			'delay'         => 4,   // s até o primeiro aviso
			'interval'      => 25,  // s entre um aviso e o próximo
			'duration'      => 6,   // s que cada aviso fica na tela
			'max'           => 3,   // avisos por página
			'position'      => 'left',
			'close_session' => 1,   // fechar um aviso desliga os próximos na visita
			'sales_days'    => 14,
			'sales_city'    => 1,
			'min_views'     => 5,
			'min_carts'     => 2,
			'low_stock'     => 5,
			'sale_days'     => 7,   // avisa o fim da promoção quando faltar até X dias
			'free_shipping' => 1,
			'messages'      => [],  // [{title, text, url, where: all|product}]
			'colors'        => self::COLORS_DEFAULT,
		];
	}

	/** Cores do aviso: chave => [rótulo, padrão]. */
	const COLORS = [
		'bg'         => 'Fundo',
		'text'       => 'Texto',
		'icon_bg'    => 'Fundo do ícone',
		'icon_color' => 'Ícone',
	];
	const COLORS_DEFAULT = [
		'bg'         => '#141414',
		'text'       => '#ffffff',
		'icon_bg'    => '#e6a817',
		'icon_color' => '#141414',
	];

	public static function get(): array {
		$d = self::defaults();
		$s = get_option( self::OPTION, [] );
		$s = is_array( $s ) ? $s : [];
		$out          = array_merge( $d, $s );
		$out['types'] = array_merge( $d['types'], (array) ( $s['types'] ?? [] ) );
		$out['pages'] = array_merge( $d['pages'], (array) ( $s['pages'] ?? [] ) );
		$out['colors'] = array_merge( $d['colors'], (array) ( $s['colors'] ?? [] ) );
		return $out;
	}

	public static function sanitize( array $in ): array {
		$d   = self::defaults();
		$int = static fn( $key, $min, $max ) => max( $min, min( $max, (int) ( $in[ $key ] ?? $d[ $key ] ) ) );

		$out = [
			'types'         => [],
			'pages'         => [],
			'delay'         => $int( 'delay', 0, 300 ),
			'interval'      => $int( 'interval', 5, 600 ),
			'duration'      => $int( 'duration', 3, 60 ),
			'max'           => $int( 'max', 1, 20 ),
			'position'      => ( $in['position'] ?? '' ) === 'right' ? 'right' : 'left',
			'close_session' => empty( $in['close_session'] ) ? 0 : 1,
			'sales_days'    => $int( 'sales_days', 1, 90 ),
			'sales_city'    => empty( $in['sales_city'] ) ? 0 : 1,
			'min_views'     => $int( 'min_views', 1, 10000 ),
			'min_carts'     => $int( 'min_carts', 1, 10000 ),
			'low_stock'     => $int( 'low_stock', 0, 1000 ),
			'sale_days'     => $int( 'sale_days', 1, 60 ),
			'free_shipping' => empty( $in['free_shipping'] ) ? 0 : 1,
			'messages'      => [],
		];
		foreach ( array_keys( self::TYPES ) as $k ) {
			$out['types'][ $k ] = empty( $in['types'][ $k ] ) ? 0 : 1;
		}
		foreach ( array_keys( self::PAGES ) as $k ) {
			$out['pages'][ $k ] = empty( $in['pages'][ $k ] ) ? 0 : 1;
		}
		foreach ( self::COLORS_DEFAULT as $k => $default ) {
			$out['colors'][ $k ] = sanitize_hex_color( $in['colors'][ $k ] ?? '' ) ?: $default;
		}
		foreach ( (array) ( $in['messages'] ?? [] ) as $m ) {
			$title = sanitize_text_field( $m['title'] ?? '' );
			$text  = sanitize_text_field( $m['text'] ?? '' );
			if ( $title === '' && $text === '' ) {
				continue;
			}
			$out['messages'][] = [
				'title' => $title,
				'text'  => $text,
				'url'   => esc_url_raw( $m['url'] ?? '' ),
				'where' => ( $m['where'] ?? '' ) === 'product' ? 'product' : 'all',
			];
		}
		return $out;
	}
}
