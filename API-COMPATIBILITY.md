# Contrato atual da API de licenças

Este documento registra o comportamento observado no snapshot `a717ac8` para orientar a coexistência da futura loja com os temas instalados. Ele descreve o comportamento existente; não representa uma API nova.

## Endereços

- API de temas: `GET`, `POST` e `OPTIONS /`.
- API administrativa: `POST /api_admin.php`, autenticação `Authorization: Bearer <token>`.
- Ações WordPress recebem `edd_action`, `license`, `url` e, para separar produtos, `product`.
- Quando `product` é omitido, o servidor usa `dooplay` para preservar as instalações existentes.

## Ações do tema

| `edd_action` | Resultado observado |
| --- | --- |
| `activate_license` | Registra o domínio normalizado se a licença do produto estiver válida e houver vaga; responde `license`, `expires`, `site_count` e `license_limit`. |
| `check_license` | Consulta a situação, expiração, ativações e dados de contato/pagamento da licença. |
| `deactivate_license` | Remove a ativação correspondente ao domínio e devolve o total restante. |
| `get_version` | Devolve `new_version`, `url`, `package`, `sha256`, `changelog` e `sections`. Com chave válida do produto, informa endpoint de download. |
| `download_package` | Entrega o ZIP do produto ou redireciona para a URL externa configurada, após conferir existência, validade e produto da licença. |
| `get_companion_version` | Para Dooplay, exige licença válida já ativada no domínio e devolve metadados do Companion. |
| `download_companion_package` | Para Dooplay, exige licença válida já ativada no domínio e entrega o pacote do Companion. |

Os erros incluem produto inválido (`400`), produto não publicado (`404`), licença/download não autorizado (`403`) e Companion indisponível (`503`). A resposta completa deve continuar sendo coberta por testes de contrato ao mudar a implementação.

## Detalhes que não podem mudar acidentalmente

1. Chamadas antigas sem `product` continuam resolvendo para `dooplay`.
2. Chamadas de API na raiz com `edd_action` nunca podem receber HTML da loja, redirect de login ou cache de página.
3. `OPTIONS /` mantém resposta CORS de preflight sem corpo (`204`) enquanto a política de origens não for revisada com os clientes.
4. `get_version` continua com as chaves e tipos esperados pelo atualizador WordPress; download e versão continuam usando o mesmo `product`.
5. `/api_admin.php` permanece separado e exige Bearer válido; a chave nunca deve ser enviada ao código público da loja.
6. A API atual recebe domínio em `url`. A entrega genérica de pacote verifica chave válida e produto, mas não exige ativação daquele domínio; Companion já exige. Antes de unificar a regra, decidir explicitamente o impacto em clientes já instalados.

## Despacho planejado da home da loja

Quando a página pública for implementada, o despacho deve ser inequívoco:

- `/` sem `edd_action` e `GET`: página inicial pública da RZKStore;
- `/` com `edd_action` suportado e método permitido: mesmo handler/API de hoje;
- `/` com ação desconhecida: resposta JSON de erro, sem renderizar a loja;
- `/` com método não suportado: `405`;
- `OPTIONS /`: preflight da API, sem conteúdo HTML;
- rotas `/admin/*`, `/install` e `/api_admin.php`: comportamento independente e preservado.

## Matriz mínima de regressão antes de publicar o despacho

- Dooplay ativa, consulta, desativa e verifica versão omitindo `product`.
- Produto não padrão repete esses fluxos com seu slug.
- Chave inválida, produto cruzado, licença expirada/desativada, domínio bloqueado, limite cheio e pacote ausente mantêm erros seguros.
- Companion continua negando domínio sem ativação.
- `OPTIONS`, parâmetros por GET/POST e chamadas no WordPress continuam compatíveis.
- Home pública, `/admin/login`, instalador e API administrativa não capturam as rotas umas das outras.
- Respostas com chaves e valores JSON são conferidas sem gravar chave completa nos logs.

## Referências de implementação

- Rotas: `app/Config/Routes.php`
- Handler: `app/Controllers/LicenseApi.php`
- Filtros globais: `app/Config/Filters.php`
- Cenários/estado do projeto: [Auditoria RZKStore](RZKSTORE-AUDIT.md) e [Plano RZKStore](RZKSTORE-ROADMAP.md)
