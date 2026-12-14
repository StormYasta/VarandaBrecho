# Varanda Brechó — MVP v0.3.4

Vitrine demonstrativa mobile-first e tema clássico WordPress preparado para WooCommerce. Identidade extraída da imagem fornecida; textos, preços e peças são fictícios e devem ser aprovados. As imagens dos produtos são ilustrações locais, não fotografias do estoque.

## Teste local / GitHub Pages

- Vitrine: `index.html`, `assets/`. Sem dependências externas e sem build.
- Execute `python -m http.server 8000` na raiz e abra `http://localhost:8000`.
- Envie o conteúdo da raiz ao repositório, branch `main`. Em Settings → Pages → Build and deployment → Source, selecione GitHub Actions. Execute o workflow se necessário.
- O workflow publica apenas os arquivos HTML da raiz e `assets/`. PHP e WordPress não executam no GitHub Pages.
- Funcionalidades: categorias, favoritos, busca, tamanho, preço, detalhes, sacola persistente localmente, máximo de 1 por peça, checkout simulado sem dados pessoais. A sacola não reserva estoque. Sem pagamentos ou pedidos reais.

## WordPress / WooCommerce

1. Em hospedagem de homologação com PHP e banco de dados, instale WordPress e WooCommerce.
2. Compacte a pasta `wordpress/varanda-brecho` (ou utilize o ZIP do tema entregue separadamente), instale em Aparência → Temas → Adicionar novo → Enviar tema e ative.
3. Conclua a configuração do WooCommerce, incluindo páginas Loja, Carrinho, Finalizar compra e Minha conta; defina BRL e idioma português do Brasil.
4. Cadastre produtos simples, habilite gerenciamento de estoque, quantidade 1, venda individual e desative encomendas. Habilite ocultar produtos sem estoque se preferir. Use atributos globais Tamanho e Estado de conservação; cadastre medidas, marcas, defeitos e fotos reais. Configure categorias. A página inicial usa o catálogo nativo por shortcode.
5. Configure gateway de pagamento em conta da lojista, integração de frete, retirada e notificações. Teste em sandbox/homologação e depois configure credenciais de produção com HTTPS.
6. Defina textos legais, política de privacidade, troca/devolução, atendimento, dados da empresa e emissão fiscal. Confirme o processo com a lojista.
7. Faça testes de responsividade, pedido, pagamento, cancelamento, reembolso, estoque concorrente, frete e segurança antes de liberar.

## Limites desta versão

- O tema reaproveita identidade e CSS; catálogo, carrinho e checkout de produção são nativos do WooCommerce. Não é uma conversão automática de toda a lógica JavaScript. Filtros avançados e favoritos do tema real requerem configuração/plugin ou implementação adicional.
- Sem credenciais, banco, hospedagem, catálogo verdadeiro ou contratos de pagamentos/frete. O tema ainda precisa ser testado em instalação real com WooCommerce e blocos de checkout.
- A logo está recortada da captura recebida; solicite o original em PNG/SVG antes da publicação final.

## Menu lateral (v0.2.0)

- Desktop: navegação fixa à esquerda. Celular/tablet: menu lateral acionado pelo botão no cabeçalho, com fechamento por Escape, botão ou clique externo.
- Na vitrine demonstrativa, categorias, tamanhos e favoritos usam o catálogo local. No WordPress, as categorias são obtidas da taxonomia `product_cat`, e tamanhos aparecem quando o atributo global `pa_tamanho` possui termos com produtos. Cadastre o atributo com slug `tamanho`. O grupo A Varanda usa o menu principal configurado em Aparência → Menus. A conta e o checkout continuam nativos do WooCommerce.
- Favoritos reais continuam pendentes. O tema deve ser validado em WordPress/WooCommerce antes da produção.

## Páginas e atendimento (v0.3.0)

- A vitrine agora possui loja, seis páginas de produto, sobre e atendimento com navegação real por URLs HTML. A sacola continua em painel e localStorage. Formulários demonstrativos não enviam nem armazenam mensagens.
- Instale também o plugin `wordpress/varanda-atendimento` como ZIP em Plugins → Adicionar novo. Ele cria páginas Sobre e Contato se não existirem; para páginas existentes, inclua os shortcodes `[varanda_sobre]` e `[varanda_contato]` manualmente. Configure Ajustes → Varanda Atendimento com dados reais e e-mail. Atendimentos ficam em registros privados e perguntas em fila de moderação; publique somente após escrever a resposta, sem dados pessoais. O WooCommerce mantém sua página individual nativa, com descrição e informações adicionais; o plugin acrescenta perguntas abaixo dela.
- Teste o recebimento de e-mails via SMTP, o fluxo de atendimento, proteção antispam, moderação e permissões de acesso em homologação. Confirme identificação, políticas e demais exigências do CDC/Decreto 7.962/2013 antes de operar. O formulário por si só não comprova conformidade legal.

## Identidade visual (v0.3.1)

Paleta 01 — Leve e Natural: creme `#F9F6EF`, sálvia clara `#D9E2D1`, verde folha `#8DA37C`, laranja `#E07A5F` e pêssego `#F4C6B2`. Os textos mantêm neutros mais escuros para legibilidade; o laranja é o destaque dos botões. Logo e ilustrações originais preservadas. A vitrine e o tema WordPress usam a mesma direção de cores.

## Navegação superior (v0.3.2)

A topbar substitui a sidebar em todas as páginas. No desktop, categorias, tamanhos e opções institucionais são dropdowns; no celular, o botão de menu abre a navegação abaixo do cabeçalho. O catálogo, a sacola e as páginas continuam independentes. As categorias e tamanhos do WooCommerce mantêm sua origem dinâmica; favoritos reais seguem pendentes. A seção histórica do menu lateral refere-se à v0.2.0, não à interface atual.

## Texto institucional (v0.3.3)

A página Sobre nós e o shortcode `[varanda_sobre]` foram atualizados com o texto integral fornecido pelo responsável pelo projeto, preservando sua redação. Páginas WordPress com conteúdo personalizado em vez do shortcode devem ser atualizadas manualmente.

## Logo laranja (v0.3.4)

A versão com detalhes florais laranja substitui a imagem inicial nas páginas da vitrine e no fallback do tema WordPress. O arquivo `assets/logo-laranja.avif` (384 × 384 px) é a versão otimizada para web. Se o WordPress possuir uma logo personalizada anterior, substitua-a em Aparência → Personalizar → Identidade do site. A imagem original permanece no histórico Git.

## Fase 01 — implementação WordPress

A branch `feature/wordpress-implementation` contém ambiente local Docker e WordPress/WooCommerce, catálogo fictício com estoque unitário, campos de segunda mão e filtros nativos de catálogo. Consulte [instruções de implementação](wordpress/IMPLEMENTACAO.md). O GitHub Pages continua sendo somente a demonstração aprovada.
