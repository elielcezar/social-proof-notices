<?php
/**
 * Carrega o script e o estilo nas páginas escolhidas.
 */

defined( 'ABSPATH' ) || exit;

class SPN_Front {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
	}

	/** product | shop | home | '' (página sem avisos). */
	public static function context(): string {
		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			return 'shop';
		}
		if ( is_front_page() ) {
			return 'home';
		}
		return '';
	}

	public static function enqueue(): void {
		$s       = SPN_Settings::get();
		$context = self::context();
		if ( ! $context || empty( $s['pages'][ $context ] ) || ! array_filter( $s['types'] ) ) {
			return;
		}
		$id = $context === 'product' ? (int) get_queried_object_id() : 0;

		wp_enqueue_style( 'spn-front', SPN_URL . 'assets/front.css', [], filemtime( SPN_DIR . 'assets/front.css' ) );
		$c = $s['colors'];
		wp_add_inline_style( 'spn-front', sprintf(
			'.spn{--spn-bg:%s;--spn-color:%s;--spn-soft:%s;--spn-accent:%s}',
			$c['bg'], $c['text'], $c['icon_bg'], $c['icon_color']
		) );
		wp_enqueue_script( 'spn-front', SPN_URL . 'assets/front.js', [], filemtime( SPN_DIR . 'assets/front.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
		wp_localize_script( 'spn-front', 'SPN', [
			'rest'         => esc_url_raw( rest_url( 'spn/v1/' ) ),
			'context'      => $context,
			'id'           => $id,
			'delay'        => (int) $s['delay'],
			'interval'     => (int) $s['interval'],
			'duration'     => (int) $s['duration'],
			'max'          => (int) $s['max'],
			'position'     => $s['position'],
			'closeSession' => (bool) $s['close_session'],
			// Visualizações só contam se o tipo "interesse" estiver ligado e não for alguém da equipe.
			'track'        => $context === 'product' && ! empty( $s['types']['interest'] ) && ! current_user_can( 'edit_posts' ),
		] );
	}
}
