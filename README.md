# Avisos de Prova Social

Plugin WordPress/WooCommerce que mostra avisos discretos no canto da tela com **informações reais da loja**: compras recentes, interesse no produto, nota, urgência verdadeira e avisos escritos por você. Um aviso por vez, em ordem aleatória, depois de um tempo na página.

Nada é inventado: cada aviso vem de pedidos, contadores, avaliações, datas de promoção, estoque ou frete configurados na loja.

## Tipos de aviso

| Tipo | Exemplo | De onde vem |
| --- | --- | --- |
| Compras | "Maria, de Curitiba/PR · comprou Boné Trucker · há 2 horas" | Pedidos processando ou concluídos dos últimos X dias. Só o primeiro nome; cidade opcional. |
| Interesse | "12 pessoas viram este produto hoje" / "3 pessoas colocaram no carrinho nos últimos 7 dias" | Contadores do próprio plugin, com mínimo configurável. |
| Nota | "Nota 4,8 de 5 · 15 avaliações de clientes da loja" / "Nota 4,9 na Shopee · 12,3 mil avaliações deste modelo" | Avaliações da loja e, se o Importador Rápido de Produtos estiver ativo, a nota da origem, identificada. |
| Urgência | "Promoção termina em 2 dias" / "Só restam 3 unidades" / "Frete grátis em compras acima de R$ 199" | Data de fim da promoção, estoque controlado e o método "Frete grátis" das zonas de entrega. |
| Seus avisos | "Lançamento · coleção Trucker acabou de chegar" | Cadastrados na tela do plugin. |

## Configuração

**WooCommerce > Prova social**:

- tipos ligados e páginas (produto, loja/categorias, home);
- tempo até o primeiro aviso, intervalo, duração na tela e máximo por página;
- posição (canto esquerdo ou direito), cores e se fechar um aviso desliga os próximos na visita;
- regras de cada tipo;
- avisos escritos por você (título, texto, link, onde);
- prévia do que entraria agora na página de um produto.

## Como funciona

- O navegador pede os avisos em `GET /wp-json/spn/v1/notices?context=product&id=123`, então tudo continua atual mesmo com cache de página.
- Visualizações: `POST /wp-json/spn/v1/view`, uma por navegador e por IP (com hash) por produto por dia. Quem edita o site não conta.
- "Adicionar ao carrinho" é contado pelo hook `woocommerce_add_to_cart`.
- Contadores ficam em post meta (`_spn_views`, `_spn_carts`) com os últimos 8 dias.
- Compatível com HPOS (tabelas de pedidos do WooCommerce).

## Visual

A fonte vem do tema. As cores (fundo, texto, fundo do ícone e ícone) são escolhidas na tela do plugin; o padrão é fundo preto, texto branco e ícone sobre dourado. Para outros ajustes, o tema pode sobrescrever as variáveis:

```css
.spn { --spn-radius: 8px; --spn-shadow: 0 10px 30px rgba(0, 0, 0, .3); }
```

## Estrutura

```
social-proof-notices.php          bootstrap
includes/class-spn-settings.php   configurações e sanitização
includes/class-spn-notices.php    montagem dos avisos
includes/class-spn-tracker.php    contadores de visualização e carrinho
includes/class-spn-rest.php       rotas REST
includes/class-spn-front.php      carrega o front nas páginas escolhidas
includes/class-spn-admin.php      tela de configuração e prévia
assets/front.js / front.css       avisos na tela
assets/admin.js                   linhas de avisos no admin
uninstall.php                     remove opções e contadores
```

Requisitos: WordPress 6.4+, WooCommerce, PHP 8.0+.
