# Auditoria do Key Server para RZKStore

**Data:** 8 de dezembro de 2026  
**Escopo:** verificar a base atual antes de iniciar uma loja comercial de temas, plugins e outros produtos digitais.  
**Snapshot local:** branch `main`, commit `f480feb` (`Scope generated license keys to products`), `VERSION` `0.1.3-beta.2`.  
**GitHub consultado:** Release estável mais recente `v0.1.1`; a execução mais recente do workflow de Release para o commit `f480feb` terminou com sucesso. A versão local beta ainda não equivale a uma Release estável publicada.

**Atualização da Fase 1 (`5d217db`):** a raiz agora serve a home pública em GET sem ação; `edd_action` permanece no handler legado, ação desconhecida responde JSON `400`, POST sem ação responde `405` e respostas da API/preflight recebem `Cache-Control: no-store`. A loja segue em apresentação, sem checkout. O risco de download genérico sem validação da ativação do domínio continua aberto.

**Cobertura automatizada da Fase 1:** testes com SQLite temporário verificam o catálogo da home, a preservação do despacho da API, o default legado `dooplay`, seleção de versão por slug do ZetaFlix, isolamento de licenças entre produtos, desativação e limite/idempotência de ativação. O workflow foi ampliado para MySQL 8.4 para conferir o bloqueio transacional com prefixo de tabela. Entrega real de ZIP, chamadas do Companion e regressão em WordPress de homologação ainda precisam validação específica.

## Resumo executivo

O projeto já é uma base funcional de **servidor de licenças e distribuição de atualizações**. Ele suporta produtos identificados por `product_slug`, licenças vinculadas a produtos, administração de versões/pacotes e integração com Releases privadas do GitHub. A compatibilidade do Dooplay usa a API existente na raiz.

O repositório **ainda não implementa uma loja**: não há páginas públicas de catálogo/produto, carrinho, pedidos, pagamento, confirmação de pagamento, conta do comprador ou emissão automática de licença após a compra. `theme_products` é uma tabela de distribuição de versões, não um catálogo comercial.

**Conclusão:** iniciar a loja como nova área do mesmo produto CodeIgniter é viável, desde que a rota `/` preserve integralmente a API atual e as novas tabelas sejam adicionadas por migrações compatíveis. Não se deve anunciar, cobrar ou emitir licença automaticamente até concluir e homologar o fluxo de pagamento e concessão de acesso.

## Evidências verificadas

| Área | Evidência no snapshot | Resultado |
| --- | --- | --- |
| Produtos e licenças | `app/Database/Migrations/202612080001_add_theme_products.php`; `licenses.product_slug` | Já existe separação de licenças por produto e cadastro técnico de temas/produtos. |
| Cadastro de produto | `theme_products` contém slug, nome, versão, URL informativa, changelog, localização do pacote e origem GitHub | Adequado para distribuir versões; não contém preço, moeda, modalidade de venda, visibilidade comercial ou estoque/entitlement. |
| API compatível | `app/Config/Routes.php` direciona GET/POST/OPTIONS `/` para `LicenseApi::index`; sem `edd_action`, a ação redireciona ao login | A raiz está ocupada pelo contrato da API. Uma home da loja precisa despachar as chamadas antigas antes de servir a página pública. |
| Atualização e downloads | `app/Controllers/LicenseApi.php`, ações `get_version`, `download_package`, `get_companion_version` e `download_companion_package` | Entrega autenticada existente; download de Companion exige licença ativada no site. A entrega genérica valida chave, estado e produto, mas não confirma que o domínio informado é uma ativação daquela licença. Rever essa política antes de ligar downloads a compras. |
| Pagamentos | `licenses.payment_id` e campo manual no painel | Há referência textual a um pagamento; não há integração verificada com gateway, pedido, webhook assinado, idempotência, reembolso ou conciliação. |
| Identidade do comprador | Nome e e-mail opcionais gravados na licença | Não há conta/portal autenticado do comprador nem recuperação de acesso. Esses campos não comprovam a identidade do comprador. |
| Auditoria | `license_logs` registra chamadas da API e `keyserver_updates` registra atualizações do servidor | Não há livro de eventos de comércio cobrindo pedido, cobrança, webhook, reembolso, concessão/revogação ou ações administrativas de venda. |
| Administração | Rotas `/admin/*`, sessão, senha com hash, limitador de login e CSRF global com exceções para APIs | Há painel protegido. A nova área comercial precisa de autorização explícita, CSRF nas ações web e trilha de auditoria; o token administrativo Bearer deve permanecer fora do navegador. |
| Migrações | Instalador cria o esquema inicial; migrações versionadas suportam alterações posteriores | Caminho adequado para expandir o banco sem reinstalar. Cada migração nova precisa ser aditiva, repetível com segurança e testada em cópia de banco. |
| Testes automatizados | `tests/` contém testes de exemplo do CodeIgniter; workflow executa Composer audit, sintaxe PHP e registro das rotas | CI protege dependências/sintaxe/rotas, mas ainda não comprova regras de negócio de licenças, produtos, pedidos e pagamento. |
| Publicação | `.github/workflows/release.yml` cria ZIP instalável em tag; instalação inclui `vendor/` | Processo de Release existe. O estado beta local deve passar homologação e receber uma Release explícita antes de produção. |

## Riscos e prioridade

### P0 — resolver antes de receber pedidos reais

1. **Contrato da rota raiz:** loja e API legada precisam coexistir sem mudar os parâmetros/formatos que os temas já usam. Cobrir `edd_action` conhecido, métodos permitidos e resposta para ações desconhecidas.
2. **Pagamento confiável:** só marcar pedido como pago após confirmação do servidor pelo gateway, com assinatura validada, idempotência, proteção contra repetição e registro do evento bruto sem segredos.
3. **Concessão de direitos:** definir e implementar transação atômica pedido-pago → licença do produto/limites/validade; reembolso e chargeback devem suspender ou revogar conforme regra explícita.
4. **Escopo do download:** decidir se uma chave vazada pode baixar fora do domínio ativado. A API genérica atual não aplica a mesma checagem de ativação usada no Companion.
5. **Backup, recuperação e homologação:** ensaiar migração, checkout de teste, entrega, falha do gateway, reembolso e restauração num ambiente separado antes de produção.

### P1 — necessário para uma operação comercial administrável

- Catálogo comercial distinto dos metadados técnicos de distribuição.
- Pedidos e itens com preço/moeda imutáveis no momento da compra.
- Portal do comprador, consulta de pedidos e recuperação segura de acesso.
- Ferramentas administrativas para pedidos, reembolsos, licenças e eventos com registro de quem fez a alteração.
- E-mails de confirmação e suporte sem revelar chaves completas.
- Paginação, busca e exportação de pedidos; métricas de falhas e reconciliação.

### P2 — escala e acabamento

- Cupons, bundles, renovação/assinatura, afiliados e múltiplas moedas, cada recurso como fase separada.
- Automação de reconciliação, alertas operacionais, limites de requisição e monitoramento externo.
- Experimentos de conversão, avaliações, documentação pública e programa de atualização de produtos.

## Limites desta auditoria

- A análise cobre o código no commit local indicado e metadados públicos do GitHub; não acessou DirectAdmin, banco de produção, `.env`, hospedagem nem dados de clientes.
- O sucesso do workflow comprova apenas as etapas que ele executa. Não comprova instalação em hospedagem, pagamento real, proteção efetiva de arquivos no servidor ou recuperação de backup.
- A compatibilidade com a instalação atual precisa ser validada em uma cópia da base e dos arquivos. Não executar a primeira migração comercial diretamente no servidor principal.

## Critério para avançar

Antes da implementação do checkout, registrar as decisões comerciais pendentes na Fase 0 do [plano RZKStore](RZKSTORE-ROADMAP.md). Em particular, escolher gateway e métodos de pagamento, moeda, modelo de compra (pagamento único ou assinatura), regras de validade/renovação, política de reembolso e se a loja exige conta antes de pagar.
