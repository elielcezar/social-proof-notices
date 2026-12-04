<?php
/**
 * Tela "WooCommerce > Prova social": tipos, onde e quando exibir, avisos
 * escritos à mão e uma prévia do que seria mostrado num produto.
 */

defined( 'ABSPATH' ) || exit;

class SPN_Admin {

	const SLUG = 'spn-settings';

	public static function init(): void {
		add_action( 'admin_menu', function () {
			add_submenu_page( 'woocommerce', 'Prova social', 'Prova social', 'manage_woocommerce', self::SLUG, [ __CLASS__, 'render' ] );
		}, 60 );
		add_action( 'admin_post_spn_save', [ __CLASS__, 'save' ] );
		add_action( 'admin_enqueue_scripts', function () {
			if ( ( $_GET['page'] ?? '' ) === self::SLUG ) { // phpcs:ignore
				wp_enqueue_script( 'spn-admin', SPN_URL . 'assets/admin.js', [], filemtime( SPN_DIR . 'assets/admin.js' ), true );
			}
		} );
		add_filter( 'plugin_action_links_' . plugin_basename( SPN_FILE ), function ( $links ) {
			array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Configurar</a>' );
			return $links;
		} );
	}

	public static function url( array $args = [] ): string {
		return add_query_arg( array_merge( [ 'page' => self::SLUG ], $args ), admin_url( 'admin.php' ) );
	}

	public static function save(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'spn_save' );
		$in = wp_unslash( $_POST['spn'] ?? [] ); // phpcs:ignore -- sanitizado em SPN_Settings::sanitize
		update_option( SPN_Settings::OPTION, SPN_Settings::sanitize( is_array( $in ) ? $in : [] ), false );
		delete_transient( 'spn_free_shipping' );
		wp_safe_redirect( self::url( [ 'saved' => 1 ] ) );
		exit;
	}

	public static function render(): void {
		$s        = SPN_Settings::get();
		$preview  = absint( $_GET['preview'] ?? 0 ); // phpcs:ignore
		$products = wc_get_products( [ 'status' => 'publish', 'limit' => 200, 'orderby' => 'date', 'order' => 'DESC' ] );
		if ( ! $preview && $products ) {
			$preview = $products[0]->get_id();
		}
		$num = static function ( string $key, string $suffix = '', int $min = 0 ) use ( $s ): void {
			printf( '<input type="number" class="small-text" name="spn[%1$s]" value="%2$d" min="%3$d"> %4$s', esc_attr( $key ), (int) $s[ $key ], $min, esc_html( $suffix ) );
		};
		$check = static function ( string $name, bool $on, string $label ): void {
			printf( '<label><input type="checkbox" name="%s" value="1"%s> %s</label>', esc_attr( $name ), checked( $on, true, false ), esc_html( $label ) );
		};
		?>
		<div class="wrap">
			<h1>Prova social</h1>
			<p>Avisos discretos no canto da tela com <strong>informações reais da loja</strong>. Aparecem um por vez, em ordem aleatória, depois de um tempo na página.</p>

			<?php if ( ! empty( $_GET['saved'] ) ) : // phpcs:ignore ?>
				<div class="notice notice-success is-dismissible"><p>Configurações salvas.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="spn_save">
				<?php wp_nonce_field( 'spn_save' ); ?>

				<h2 class="title">O que mostrar</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Tipos de aviso</th>
						<td><fieldset>
							<?php foreach ( SPN_Settings::TYPES as $key => $label ) : ?>
								<?php $check( "spn[types][{$key}]", (bool) $s['types'][ $key ], $label ); ?><br>
							<?php endforeach; ?>
						</fieldset></td>
					</tr>
					<tr>
						<th scope="row">Onde</th>
						<td><fieldset>
							<?php foreach ( SPN_Settings::PAGES as $key => $label ) : ?>
								<?php $check( "spn[pages][{$key}]", (bool) $s['pages'][ $key ], $label ); ?><br>
							<?php endforeach; ?>
							<p class="description">Interesse, nota, fim da promoção e estoque baixo só existem na página do produto. Nas outras páginas entram compras, frete grátis e os avisos marcados como "Todas as páginas".</p>
						</fieldset></td>
					</tr>
				</table>

				<h2 class="title">Quando</h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Primeiro aviso</th><td><?php $num( 'delay', 'segundos depois de abrir a página' ); ?></td></tr>
					<tr><th scope="row">Intervalo</th><td><?php $num( 'interval', 'segundos entre um aviso e o próximo', 5 ); ?></td></tr>
					<tr><th scope="row">Duração</th><td><?php $num( 'duration', 'segundos na tela (pausa com o mouse em cima)', 3 ); ?></td></tr>
					<tr><th scope="row">Máximo</th><td><?php $num( 'max', 'avisos por página', 1 ); ?></td></tr>
					<tr>
						<th scope="row">Posição</th>
						<td>
							<select name="spn[position]">
								<option value="left"<?php selected( $s['position'], 'left' ); ?>>Canto inferior esquerdo</option>
								<option value="right"<?php selected( $s['position'], 'right' ); ?>>Canto inferior direito</option>
							</select>
							<p class="description">O botão do WhatsApp fica à direita; à esquerda os dois não se encontram.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Cores</th>
						<td><fieldset class="spn-colors">
							<?php foreach ( SPN_Settings::COLORS as $key => $label ) : ?>
								<label style="display:inline-flex;align-items:center;gap:6px;margin-right:18px">
									<input type="color" name="spn[colors][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s['colors'][ $key ] ); ?>">
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
							<p class="description">O fundo do ícone aparece nos avisos sem foto de produto (nota, interesse, urgência, seus avisos).</p>
						</fieldset></td>
					</tr>
					<tr><th scope="row">Fechar</th><td><?php $check( 'spn[close_session]', (bool) $s['close_session'], 'Quem fecha um aviso não vê mais nenhum até o fim da visita' ); ?></td></tr>
				</table>

				<h2 class="title">Regras</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Compras</th>
						<td>
							<?php $num( 'sales_days', 'últimos dias (pedidos processando ou concluídos)', 1 ); ?><br>
							<?php $check( 'spn[sales_city]', (bool) $s['sales_city'], 'Mostrar a cidade do comprador' ); ?>
							<p class="description">Só o primeiro nome do cliente aparece. Vale citar esses avisos na sua política de privacidade.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Interesse</th>
						<td>
							Mostrar a partir de <?php $num( 'min_views', 'visualizações no dia', 1 ); ?><br>
							Mostrar a partir de <?php $num( 'min_carts', 'adições ao carrinho em 7 dias', 1 ); ?>
							<p class="description">Uma visualização por pessoa por dia. Visitas da equipe (quem edita o site) não contam.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Urgência</th>
						<td>
							Estoque baixo: até <?php $num( 'low_stock', 'unidades (0 desliga; só produtos com estoque controlado)' ); ?><br>
							Fim da promoção: quando faltar até <?php $num( 'sale_days', 'dias (promoções com data de término)', 1 ); ?><br>
							<?php $check( 'spn[free_shipping]', (bool) $s['free_shipping'], 'Frete grátis (lido de WooCommerce > Configurações > Entrega)' ); ?>
						</td>
					</tr>
				</table>

				<h2 class="title">Avisos escritos por você</h2>
				<p>Use para informações verdadeiras da loja: lançamentos, frete, trocas, cupom vigente.</p>
				<table class="widefat striped" id="spn-messages" style="max-width:1100px">
					<thead><tr><th>Título</th><th>Texto</th><th>Link (opcional)</th><th>Onde</th><th></th></tr></thead>
					<tbody>
						<?php
						$rows = $s['messages'] ?: [ [ 'title' => '', 'text' => '', 'url' => '', 'where' => 'all' ] ];
						foreach ( $rows as $i => $m ) {
							self::message_row( (string) $i, $m );
						}
						?>
					</tbody>
				</table>
				<template id="spn-message-tpl"><?php self::message_row( '__i__', [ 'title' => '', 'text' => '', 'url' => '', 'where' => 'all' ] ); ?></template>
				<p><button type="button" class="button" id="spn-add">Adicionar aviso</button></p>

				<?php submit_button( 'Salvar' ); ?>
			</form>

			<hr>
			<h2 class="title">Prévia</h2>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
				<label for="spn-preview">Avisos que entrariam agora na página de:</label>
				<select name="preview" id="spn-preview">
					<?php foreach ( $products as $p ) : ?>
						<option value="<?php echo esc_attr( $p->get_id() ); ?>"<?php selected( $preview, $p->get_id() ); ?>><?php echo esc_html( $p->get_name() ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button">Ver</button>
			</form>
			<?php self::preview( $preview, $s ); ?>
		</div>
		<?php
	}

	private static function message_row( string $i, array $m ): void {
		$name = static fn( $f ) => esc_attr( "spn[messages][{$i}][{$f}]" );
		?>
		<tr>
			<td><input type="text" class="widefat" name="<?php echo $name( 'title' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $m['title'] ); ?>" placeholder="Frete grátis"></td>
			<td><input type="text" class="widefat" name="<?php echo $name( 'text' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $m['text'] ); ?>" placeholder="em compras acima de R$ 199"></td>
			<td><input type="url" class="widefat" name="<?php echo $name( 'url' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $m['url'] ); ?>" placeholder="https://"></td>
			<td>
				<select name="<?php echo $name( 'where' ); // phpcs:ignore ?>">
					<option value="all"<?php selected( $m['where'], 'all' ); ?>>Todas as páginas</option>
					<option value="product"<?php selected( $m['where'], 'product' ); ?>>Só produto</option>
				</select>
			</td>
			<td><button type="button" class="button-link spn-remove" aria-label="Remover aviso">Remover</button></td>
		</tr>
		<?php
	}

	private static function preview( int $product_id, array $s ): void {
		if ( ! $product_id ) {
			echo '<p>Nenhum produto publicado.</p>';
			return;
		}
		$notices = SPN_Notices::for_context( 'product', $product_id );
		if ( ! $notices ) {
			echo '<p>Nenhum aviso para este produto agora. Isso é normal no começo: os avisos de compra e interesse aparecem conforme houver vendas e visitas.</p>';
			return;
		}
		$labels = [ 'sales' => 'Compra', 'interest' => 'Interesse', 'rating' => 'Nota', 'urgency' => 'Urgência', 'custom' => 'Seu aviso' ];
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Tipo</th><th>Aviso</th></tr></thead><tbody>';
		foreach ( $notices as $n ) {
			printf(
				'<tr><td>%s</td><td><strong>%s</strong> %s%s</td></tr>',
				esc_html( $labels[ $n['type'] ] ?? $n['type'] ),
				esc_html( $n['title'] ),
				esc_html( $n['text'] ),
				$n['meta'] ? ' <span style="opacity:.6">· ' . esc_html( $n['meta'] ) . '</span>' : ''
			);
		}
		echo '</tbody></table>';
		printf( '<p class="description">%d aviso(s) disponíveis; até %d entram por página, sorteados.</p>', count( $notices ), (int) $s['max'] );
	}
}
