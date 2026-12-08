# Plano RZKStore: loja e servidor comercial de licenças

## Objetivo

Evoluir o Key Server para operar a RZKStore como loja de produtos digitais da RZKCore: temas, plugins e futuramente outros produtos licenciáveis. O plano preserva as instalações existentes, as chaves já emitidas, os endpoints WordPress e o atualizador do servidor.

**Princípios:** não reinstalar para atualizar; migrações versionadas; privilégios mínimos; não emitir licença por retorno do navegador; downloads protegidos; cada área com página/rota própria; interface `pt-BR` e `en`; publicar o código no GitHub em cada fase revisável.

## Fase 0 — decisões e especificação

- Confirmar gateway(s), métodos de pagamento, moeda(s), pagamento único/assinatura e ambiente de teste.
- Definir se comprador cria conta antes do pagamento ou recebe link seguro por e-mail.
- Definir produtos, preço, limite de sites, validade, atualizações incluídas e política de reembolso/chargeback.
- Definir política de privacidade, termos, retenção de dados, dados fiscais e emissão de recibo/nota com orientação contábil local.
- Mapear instalação, domínio e URLs públicas; preservar o contrato EDD-like atual da API.

**Aceite:** documento aprovado; credenciais de teste guardadas apenas no ambiente; matriz de direitos por produto definida. Sem essa fase, checkout não é iniciado.

## Fase 1 — arquitetura e proteção da API

**Progresso:** contrato registrado em [API-COMPATIBILITY.md](API-COMPATIBILITY.md); `GET /` sem ação agora abre a home pública, ações `edd_action` seguem na API, ações desconhecidas retornam JSON `400`, `OPTIONS` preserva CORS e a API envia `no-store`. O workflow CI executa os testes em push/PR com MySQL 8.4. Testes de integração com SQLite temporário cobrem home, ação desconhecida, preflight, versão Dooplay por padrão, versão do ZetaFlix por slug, isolamento de produto em licença, desativação e ativação repetida respeitando o limite; a suíte local completa passou com 14 testes e 47 verificações. A ativação agora compõe a tabela com o prefixo configurado e usa bloqueio de linha MySQL. Ainda faltam confirmar o job MySQL, testar download de ZIP e Companion e fazer regressão nos temas instalados.

- Separar conceitualmente loja, licenciamento, distribuição de arquivos e painel administrativo.
- Fazer a raiz servir a loja para navegação normal e encaminhar ações `edd_action` para o handler compatível.
- Registrar formatos/respostas atuais do Dooplay e Companion como contrato versionado.
- Definir política comum para ativação/domínio nos endpoints de versão e download.

**Aceite:** testes de contrato passam para integrações antigas; navegação pública não interfere com API; decisão documentada para download com chave válida sem ativação.

## Fase 2 — modelo de catálogo e direitos

- Criar catálogo comercial separado de `theme_products`, com tipo, slug, título, descrição, estado, imagem e dados de apresentação.
- Relacionar produto comercial ao identificador de licenciamento e ao canal de pacote existente.
- Criar tabelas de preços/ofertas e concessões de direito (entitlement), sem sobrescrever preço antigo em pedidos existentes.
- Migrações aditivas, índices, chaves únicas e estratégia de rollback/backup.

**Aceite:** Dooplay e os produtos licenciados atuais continuam resolvendo suas versões e chaves após a migração em cópia do banco.

## Fase 3 — loja pública e páginas de produto

- Home da loja, catálogo, busca/categorias e página individual de produto.
- Preços e moeda exibidos de forma inequívoca; compatibilidade, versão, changelog e suporte visíveis.
- Layout responsivo, acessibilidade, metadados e páginas legais aprovadas.

**Aceite:** visitante consegue encontrar e entender um produto sem entrar no painel administrativo.

## Fase 4 — carrinho e criação do pedido

- Carrinho e checkout com validação no servidor, proteção CSRF e limites contra abuso.
- Congelar descrição, quantidade, preço, moeda, tributos aplicáveis e versão da oferta no item do pedido.
- Estados explícitos do pedido: pendente, pago, falhou, cancelado, reembolsado e em disputa.
- Não confiar em valores, status ou produto enviados pelo browser.

**Aceite:** pedido de teste é persistido uma única vez e conserva os dados comerciais originais.

## Fase 5 — gateway e confirmação segura

- Integrar o gateway selecionado com credenciais em `.env` e ambiente sandbox.
- Validar assinatura/autenticidade do webhook; deduplicar eventos e tratar entrega fora de ordem.
- Registrar tentativas e respostas sem armazenar dados de cartão nem tokens secretos.
- Implementar conciliação de status e fluxo de reembolso/chargeback.

**Aceite:** só uma confirmação autenticada do gateway transita o pedido para pago; repetir o mesmo evento não duplica licença nem cobrança.

## Fase 6 — emissão e ciclo da licença

- Ao confirmar pagamento, gerar/associar licença do produto correto em transação atômica.
- Aplicar limite, validade e entitlement definidos para a oferta; manter suporte às licenças já existentes.
- Determinar regras para reembolso, chargeback, upgrade, renovação e reativação.
- Exibir/enviar chave com exposição mínima; não colocar chave em logs, URL pública ou analítica.

**Aceite:** cenários de sucesso, repetição de webhook, falha parcial e reversão não criam licenças órfãs ou duplicadas.

## Fase 7 — conta e portal do comprador

- Criar autenticação de clientes separada da autenticação de administradores.
- Mostrar pedidos, licenças, domínios ativados, downloads elegíveis e instruções de atualização.
- Recuperação de acesso com token de uso único, expiração e limitação de tentativas.
- Permitir transferir/desativar ativação somente pelas regras do produto.

**Aceite:** cliente vê apenas seus pedidos e licenças; checagens de autorização cobrem acesso direto por ID.

## Fase 8 — distribuição segura de produtos

- Associar asset/versionamento aos produtos e publicar pacotes aprovados pelo processo GitHub atual.
- Garantir entrega autorizada e validar produto, status da licença e regra de ativação.
- Verificar hash, tamanho, filename seguro e origem; manter pacotes fora do document root ou servir via controlador.
- Definir janelas/canais de atualização e trilha de versões instaladas.

**Aceite:** download autorizado funciona e URL direta sem entitlement não expõe o pacote.

## Fase 9 — painel comercial

Criar páginas dedicadas para catálogo/ofertas, pedidos, pagamentos/eventos, clientes, licenças e relatórios.

- Busca, filtros, paginação e CSV com permissões.
- Ações sensíveis exigem confirmação e justificativa quando aplicável.
- Trilha imutável de operador, ação, alvo, horário e resultado; mascarar chaves e dados pessoais.
- Separar permissão de suporte, operação financeira e administração técnica quando houver equipe.

**Aceite:** ações financeiras e de entitlement são rastreáveis e não dependem de editar o banco manualmente.

## Fase 10 — notificações e suporte

- E-mails transacionais para pedido, pagamento, licença, renovação, reembolso e recuperação de acesso.
- Modelos multilíngues e reenvio seguro, sem duplicação ou exposição desnecessária de chaves.
- Histórico de comunicação e referência ao pedido/licença no painel de suporte.

**Aceite:** falha de e-mail não perde pedido nem licença; reenvio é auditado e limitado.

## Fase 11 — segurança, privacidade e prontidão operacional

- Revisão independente das rotas públicas, sessões, CSRF, autorização, webhooks, upload/download, logs e segredos.
- Política de minimização/retention de dados e fluxo de solicitação de titular compatível com obrigações legais aplicáveis.
- Backups automáticos cifrados, teste de restauração, plano de incidente e monitoramento de disponibilidade.
- Ensaiar atualização e rollback em homologação com cópia sanitizada da base.

**Aceite:** nenhum P0 aberto; restore e rollback executados; checklist assinado antes da publicação.

## Fase 12 — homologação e lançamento progressivo

- Sandbox completo; testes de aceitação ponta a ponta por método de pagamento, duplicação, falha, reembolso e chargeback.
- Piloto interno, depois grupo limitado, com monitoramento e suporte preparado.
- Publicar versão estável do Key Server e releases dos produtos, atualizar documentação e plano de reversão.
- Expandir métodos de pagamento somente após métricas e conciliação do primeiro método estarem estáveis.

**Aceite:** reconciliação diária fecha, alarmes funcionam, suporte consegue localizar pedido sem credenciais e rollback é praticável.

## Itens fora do lançamento inicial

Assinaturas/renovação automática, cupons, afiliados, bundles e múltiplas moedas ficam fora do primeiro checkout até pagamento único, licenciamento e reembolso estarem estáveis. Cada um ganha requisitos, migrações e critérios de aceite próprios.

## Estado inicial auditado

- O servidor já tem licenças por `product_slug`, catálogo técnico de versões, integração GitHub e API WordPress compatível.
- Não há catálogo público, pedidos, checkout, gateway/webhook, contas de clientes, portal, entitlement ligado a pagamento ou auditoria comercial.
- A rota `/` pertence à API existente e precisa de despacho compatível.
- O plano detalhado de riscos e evidências está em [RZKSTORE-AUDIT.md](RZKSTORE-AUDIT.md).
- Próxima etapa: concluir Fase 0 com as escolhas do gateway e das regras comerciais; em paralelo, iniciar desenho técnico e testes do contrato API da Fase 1.
