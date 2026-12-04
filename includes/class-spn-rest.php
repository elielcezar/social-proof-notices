<?php
/**
 * REST: GET /spn/v1/notices (avisos da página) e POST /spn/v1/view (conta visualização).
 * Os avisos são pedidos pelo navegador para continuarem atuais com cache de página.
 */

defined( 'ABSPATH' ) || exit;

class SPN_Rest {

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
	}

	public static function routes(): void {
		register_rest_route( 'spn/v1', '/notices', [
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => [
				'context' => [ 'type' => 'string', 'enum' => array_keys( SPN_Settings::PAGES ), 'default' => 'product' ],
				'id'      => [ 'type' => 'integer', 'default' => 0, 'minimum' => 0 ],
			],
			'callback'            => function ( WP_REST_Request $req ) {
				$res = rest_ensure_response( [
					'notices' => SPN_Notices::for_context( $req['context'], (int) $req['id'] ),
				] );
				$res->header( 'Cache-Control', 'no-store' );
				return $res;
			},
		] );

		register_rest_route( 'spn/v1', '/view', [
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'args'                => [
				'id' => [ 'type' => 'integer', 'required' => true, 'minimum' => 1 ],
			],
			'callback'            => [ __CLASS__, 'view' ],
		] );
	}

	/**
	 * Uma visualização por pessoa (IP, com hash) por produto por dia; o navegador
	 * também evita repetir. Robôs que não rodam JS não chegam aqui.
	 */
	public static function view( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( get_post_type( $id ) !== 'product' || get_post_status( $id ) !== 'publish' ) {
			return new WP_Error( 'spn_invalid', 'Produto inválido.', [ 'status' => 400 ] );
		}
		$ip  = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore
		$key = 'spn_v_' . md5( wp_salt() . $ip . '|' . $id . '|' . wp_date( 'Y-m-d' ) );
		if ( ! get_transient( $key ) ) {
			set_transient( $key, 1, DAY_IN_SECONDS );
			SPN_Tracker::hit( $id, 'views' );
		}
		return rest_ensure_response( [ 'ok' => true ] );
	}
}
