# Varanda Brechó — implementação WordPress (fase 01)
 
O protótipo aprovado permanece intacto na main. Esta branch prepara a homologação local do produto real. O Docker Compose é uma opção para desenvolvimento; não é uma configuração de produção.

## Instalação local (macOS/Linux/WSL)

1. Instale e inicie Docker Desktop (ou Docker Engine com Compose).
2. Na raiz do repositório, copie `.env.example` para `.env` e substitua as três senhas de exemplo por senhas únicas.
3. Execute `sh wordpress/local/bootstrap.sh`.
4. Abra http://127.0.0.1:8080/ e http://127.0.0.1:8080/wp-admin/. Use WP_ADMIN_USER e WP_ADMIN_PASSWORD do .env. Se escolher outra porta, use-a nos dois endereços.
5. Execute `docker compose exec -T --user www-data wordpress wp eval-file /opt/varanda-local/smoke.php` para verificar a instalação.

O script instala WooCommerce, ativa o tema e o plugin de atendimento, cria páginas nativas e popula seis produtos fictícios. Repetir a inicialização não duplica os SKUs nem restaura estoque de produtos existentes. O banco persiste nos volumes; `docker compose down` para os serviços, sem remover dados. Não execute down -v em ambiente com dados que deseja manter.

## O que validar em homologação
- Paridade visual da topbar, paleta, logo laranja, home, catálogo e mobile com o protótipo.
- Produtos simples, um SKU por peça, estoque 1, vendido individualmente, sem encomendas, fotos próprias, medidas e conservação.
- Busca, categoria, tamanho, ordenação, sacola, conta, descrição e perguntas moderadas.
- Formulário de contato: registros privados; o ambiente local intercepta os e-mails, não testa entregabilidade. Checkout comercial, frete e pagamentos estão bloqueados.
- Testar cancelamento, devolução, reembolso, concorrência de estoque e pedidos de teste quando os gateways sandbox forem configurados.

## Próximas etapas e critérios de produção
- Paridade funcional e visual com o MVP aprovado, inclusive favoritos.
- Hospedagem PHP/MySQL ou MariaDB com HTTPS, domínio, backups testados e atualizações.
- Dados cadastrais, endereço e canais oficiais, políticas de privacidade, devolução, arrependimento e atendimento, emissão fiscal com orientação contábil.
- Configurar pagamentos e fretes somente com as contas da cliente; nunca versionar credenciais.
- Testar integração de e-mail, pedidos, frete, estoque e segurança antes de liberar vendas.
- Instalar tema/plugin em uma instalação limpa de produção; não migrar produtos fictícios nem o mu-plugin local.

Os testes automatizados de sintaxe e smoke test constam do workflow WordPress - homologação. A execução precisa ser confirmada antes de considerar a instalação validada.

## Windows (PowerShell + Docker Desktop)

Clone a branch, copie `.env.example` para `.env`, substitua as senhas de exemplo e execute `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\wordpress\local\bootstrap.ps1` na raiz. O bypass vale somente para o processo iniciado. Alternativamente execute `docker compose up -d --build` e `docker compose exec -T --user www-data wordpress sh /opt/varanda-local/install.sh`. O instalador verifica explicitamente o tema ativo após criar os dados. Não apague volumes ao investigar falhas.

## Tema 0.5.0 — banners e campanhas na home

- Acesse **Aparência → Banners e campanhas** como administrador. Cadastre até seis banners com título, imagem principal da Biblioteca de mídia, imagem alternativa para celular (opcional), descrição, texto alternativo e chamada/link opcional. O link aceita URL http(s) ou caminho interno como `/loja/`.
- Marque **Exibir este banner**, organize com Subir/Descer e marque **Ativar carrossel da página inicial**. Clique em Salvar campanhas. Desativar o carrossel preserva os banners; sem campanhas válidas, a abertura original é exibida. O carrossel é manual (setas, indicadores e teclado), sem rotação automática.
- O cadastro fica no banco de dados (`varanda_campaigns`), não nos arquivos do tema. Atualize apenas o tema; mantenha WooCommerce, Varanda Atendimento, produtos, pedidos e integrações existentes. Não execute o bootstrap local em produção.
- Na homologação, valide a opção desligada, um banner ativo, múltiplos banners, ordem, imagens no desktop/mobile, links, foco/teclado e atualização do conteúdo. Confirme que catálogo, sacola e checkout permanecem funcionando.
