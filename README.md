# Key Server

Servidor de licenças e atualizações para vários temas WordPress, refeito em CodeIgniter 4.7.7. A instalação inicial é feita pelo navegador. O pacote de hospedagem precisa incluir a pasta vendor/; o código-fonte do GitHub, sozinho, não contém as dependências.

## Requisitos

- PHP 8.2 ou superior.
- MySQL 5.7+ ou MariaDB compatível, com banco vazio e usuário dedicado.
- Extensões PHP `mysqli`, `intl`, `mbstring` e `zip` habilitadas. `curl` habilitada para consultar e baixar Releases do GitHub pelo painel; o envio manual continua disponível sem ela.
- HTTPS é obrigatório em produção; o instalador detecta a URL HTTPS e configura redirecionamento e cookies seguros. Use HTTP apenas em desenvolvimento local.

## Instalação no DirectAdmin

1. No DirectAdmin, crie um banco MySQL e um usuário e conceda ao usuário acesso ao banco.
2. Baixe o pacote de instalação anexado à versão desejada na seção **Releases** do GitHub. Ele inclui `vendor/`; não use os botões **Source code** do GitHub para instalar.
3. Envie o ZIP para `domains/SEU_DOMINIO/public_html/` e extraia o conteúdo ali. A estrutura deve conter `app/`, `public/`, `vendor/` e `writable/` lado a lado.
4. Configure o document root do domínio para `domains/SEU_DOMINIO/public_html/public`.
5. Acesse `https://SEU_DOMINIO/install`. O instalador detecta o endereço atual, incluindo protocolo, porta e subpasta. Informe os dados do banco e crie o usuário e a senha do painel (mínimo de 12 caracteres).
6. Guarde o token da API administrativa que aparece ao concluir. Entre em `/admin/licenses` para cadastrar e administrar licenças; `/admin` mostra os indicadores do servidor.

O instalador cria as tabelas e grava `.env` e `install.lock` na raiz privada da aplicação. O PHP precisa poder gravar nessa raiz e em `writable/` durante a instalação. Depois de instalar, retire a permissão de escrita da raiz se não for mais necessária; mantenha `writable/` gravável pelo PHP.

As configurações de hospedagem, como URL e banco, ficam em `.env`. Atualizações pelo painel também atualizam `app/Config/App.php` e `app/Config/Database.php`; mantenha ajustes locais dessas configurações em `.env`, não em cópias editadas dos arquivos do projeto.

Para publicar atualizações do tema diretamente de Releases privadas, crie um token fine-grained do GitHub com acesso somente de leitura ao conteúdo do repositório privado `RZKCore/dooplay_by_rzkcore`. No `.env` da raiz privada, defina `KEYSERVER_THEME_GITHUB_TOKEN=SEU_TOKEN`. Não envie o token ao WordPress nem o coloque em arquivos públicos. Em `/admin/theme`, confira a versão encontrada e use **Importar e publicar Release**; o servidor valida o ZIP, confere a versão interna e o SHA-256 informado pelo GitHub, e passa a entregá-lo após validar a licença. Esse recurso está incluído a partir da versão `0.1.1`.

## Instalar o Companion pelo WordPress

A partir de `0.1.2-beta.1`, a API pode consultar e entregar o ZIP oficial do `RZK Dooplay Companion` após validar uma licença ativa no domínio solicitado. A chave do GitHub permanece somente no `.env` do Key Server; o WordPress recebe metadados do pacote e o arquivo autorizado. O tema `2.5.11-beta.4` adiciona a aba **Plugins → Adicionar plugin → RZK Dooplay** com instalação pelo instalador nativo.

Não é necessário executar Composer na hospedagem. Se a extração pelo Gerenciador de Arquivos do DirectAdmin falhar, use SSH na pasta `public_html`:

```sh
if [ -d vendor ]; then chmod -R u+rwX,go+rX vendor; fi
unzip -o key-server-release.zip
test -f vendor/codeigniter4/framework/system/Boot.php && echo "Dependências extraídas"
```

Se o painel indicar permissão negada nos arquivos de erro da aplicação, corrija as permissões da pasta `app/` para que a conta possa ler os arquivos:

```sh
chmod -R u+rwX,go+rX app
```

Não use `777`. Se `chmod` retornar `Operation not permitted`, peça à hospedagem para corrigir a propriedade dos arquivos para sua conta DirectAdmin.

## Teste e solução de problemas

- Acesse `/install` e confirme que a URL detectada corresponde ao domínio e protocolo usados no navegador.
- Se o site disser que `vendor/codeigniter4/framework/system/Boot.php` não foi encontrado, verifique se esse arquivo existe dentro de `public_html/vendor/`.
- No SSH, `php spark routes` mostra as rotas reconhecidas pelo CodeIgniter.
- Para o painel, acesse `/admin`; o token da API é mostrado após a instalação e no painel autenticado.
- Para pesquisar, filtrar, paginar, criar ou ativar/desativar licenças, acesse `/admin/licenses`.

## Checklist de produção

- Confirme que a raiz pública do domínio aponta para `public/`, que HTTPS funciona e que HTTP redireciona para HTTPS.
- Confirme que `.env` e `writable/` não podem ser baixados pelo navegador.
- Configure backups automáticos do banco e dos arquivos e faça um ensaio de restauração antes de atualizar o servidor principal.
- Mantenha uma instalação de homologação com as mesmas versões de PHP e banco para validar atualizações e chamadas do Dooplay.
- Mantenha `writable/` disponível para sessões, limitação de tentativas de login, registros e backups de atualização.
- Siga o [roteiro de homologação](https://github.com/RZKCore/key-server/blob/main/PRODUCTION-CHECKLIST.md) antes de promover uma versão beta para estável.

## Endpoints

- API de licenças do tema: `/?edd_action=activate_license`. Também aceita `check_license`, `deactivate_license`, `get_version` e `download_package`, mantendo os parâmetros `license` e `url` do tema.
- API administrativa: `POST /api_admin.php`, com `Authorization: Bearer <token>` e JSON. Ações: `create`, `renew`, `enable` e `disable`.

## Atualizações

Em `/admin/updates`, o painel consulta as Releases oficiais de `RZKCore/key-server` e permite baixar e instalar a mais nova diretamente do GitHub. O pacote é conferido contra a tag da Release e, quando o GitHub fornece digest, também contra SHA-256. O atualizador limita o pacote a 100 MB, faz backup dos arquivos que serão substituídos e aplica migrações pendentes. Os backups ficam em `writable/updates/backups/`.

Se a hospedagem bloquear conexões HTTPS de saída ou não tiver a extensão PHP `curl`, use **Enviar ZIP manualmente** na mesma página. Baixe o pacote anexado à Release em **Assets**; não use **Source code**.

Na primeira versão que introduz o atualizador, instalações anteriores precisam receber uma única atualização de arquivos por SSH/DirectAdmin. Envie o ZIP para `public_html` e execute o comando abaixo nessa pasta. Ele atualiza o código e as dependências, mantendo `.env`, `install.lock` e `writable/` intactos. Depois dessa atualização inicial, as próximas podem ser feitas pelo painel.

```sh
  unzip -o key-server-v0.1.0-beta.25.zip app public vendor composer.json composer.lock env LICENSE preload.php README.md spark VERSION
```

O banco, `.env`, `install.lock`, `writable/` e `releases/` são preservados durante a atualização. As atualizações não executam o instalador novamente. Mantenha espaço livre em disco para o pacote temporário e o backup. O PHP precisa poder gravar nos arquivos da aplicação e em `writable/`; se a hospedagem bloquear isso, envie a atualização por SSH ou peça ao suporte para ajustar o proprietário/permissões.

O registro de histórico e as migrações são mantidos em tabelas próprias. Instalações novas já as criam; instalações anteriores recebem as tabelas na primeira atualização.

Ao publicar uma tag `vMAJOR.MINOR.PATCH`, o GitHub Actions monta o ZIP completo de instalação do Key Server e anexa o arquivo à Release correspondente. O tema Dooplay privado também cria um ZIP `dooplay-VERSAO.zip` em cada Release; o Key Server pode importar esse pacote sem upload manual.

## Vários temas e produtos

O suporte atual cobre licenças e distribuição técnica de versões por produto. A evolução para catálogo comercial, pedidos, checkout e pagamentos está detalhada em [RZKSTORE-ROADMAP.md](RZKSTORE-ROADMAP.md), com as evidências e riscos do estado atual em [RZKSTORE-AUDIT.md](RZKSTORE-AUDIT.md). Esses documentos não significam que pagamentos ou loja pública já estejam implementados.

O contrato atual da API para orientar a preservação de compatibilidade está em [API-COMPATIBILITY.md](API-COMPATIBILITY.md).

A raiz pública apresenta o catálogo técnico e o estado de preparação da RZKStore; pedidos, checkout e pagamentos ainda não estão ativos.

A migração 202612080001_add_theme_products copia a publicação atual para o produto Dooplay e mantém todas as licenças existentes vinculadas a ele. As novas licenças são separadas por produto. Acesse /admin/products para adicionar um tema, definir slug permanente, nome, versão, changelog e pacote. O ZIP pode ser enviado manualmente ou importado de um Release privado do GitHub, configurando owner, repositório e prefixo do arquivo. Configure um token fine-grained com leitura de conteúdo no ambiente privado do servidor usando KEYSERVER_THEME_GITHUB_TOKEN. Nunca coloque esse token no WordPress.

Nas chamadas de licença e atualização, envie product com o slug em todos os pedidos: activate_license, check_license, deactivate_license, get_version e download_package. Exemplo: /?edd_action=get_version&product=zetaflix. Quando product for omitido, o servidor usa dooplay para preservar compatibilidade com o tema e as chaves existentes. Não renomeie o slug depois de criar chaves ou integrar um tema.
