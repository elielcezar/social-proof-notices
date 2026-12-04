<?php
/**
 * Plugin Name:       Avisos de Prova Social
 * Description:       Notificações discretas no canto da tela com informações reais da loja: compras recentes, interesse no produto, nota (da loja e da origem), urgência verdadeira (fim de promoção, estoque baixo, frete grátis) e avisos escritos por você.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * Author:            Eliel Cezar
 * Text Domain:       social-proof-notices
 *
 * Fluxo:
 *  1. A página (assets/front.js) pede os avisos em /wp-json/spn/v1/notices,
 *     o que mantém tudo atual mesmo com cache de página.
 *  2. SPN_Notices monta os avisos a partir de dados reais (pedidos, contadores,
 *     avaliações, promoção, estoque, frete) e das mensagens cadastradas.
 *  3. O front mostra um de cada vez, em ordem aleatória, depois de um tempo na tela.
 *  4. SPN_Tracker conta visualizações e "adicionar ao carrinho" por produto/dia.
 */

defined( 'ABSPATH' ) || exit;

define( 'SPN_VERSION', '0.1.0' );
define( 'SPN_FILE', __FILE__ );
define( 'SPN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPN_URL', plugin_dir_url( __FILE__ ) );

require_once SPN_DIR . 'includes/class-spn-settings.php';
require_once SPN_DIR . 'includes/class-spn-tracker.php';
require_once SPN_DIR . 'includes/class-spn-notices.php';
require_once SPN_DIR . 'includes/class-spn-rest.php';
require_once SPN_DIR . 'includes/class-spn-front.php';
require_once SPN_DIR . 'includes/class-spn-admin.php';

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SPN_FILE, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	SPN_Tracker::init();
	SPN_Notices::init();
	SPN_Rest::init();
	SPN_Front::init();
	SPN_Admin::init();
} );
