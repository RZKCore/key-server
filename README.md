# Key Server

Servidor de licenças e atualizações do tema Dooplay, refeito em CodeIgniter 4.7.7. A instalação inicial é feita pelo navegador. O pacote de hospedagem precisa incluir a pasta `vendor/`; o código-fonte do GitHub, sozinho, não contém as dependências.

## Requisitos

- PHP 8.2 ou superior.
- MySQL 5.7+ ou MariaDB compatível, com banco vazio e usuário dedicado.
- Extensões PHP `mysqli`, `intl`, `mbstring` e `zip` habilitadas.
- HTTPS recomendado para painel e APIs.

## Instalação no DirectAdmin

1. No DirectAdmin, crie um banco MySQL e um usuário e conceda ao usuário acesso ao banco.
2. Baixe o pacote de instalação anexado à versão desejada na seção **Releases** do GitHub. Ele inclui `vendor/`; não use os botões **Source code** do GitHub para instalar.
3. Envie o ZIP para `domains/SEU_DOMINIO/public_html/` e extraia o conteúdo ali. A estrutura deve conter `app/`, `public/`, `vendor/` e `writable/` lado a lado.
4. Configure o document root do domínio para `domains/SEU_DOMINIO/public_html/public`.
5. Acesse `https://SEU_DOMINIO/install`. O instalador detecta o endereço atual, incluindo protocolo, porta e subpasta. Informe os dados do banco e crie o usuário e a senha do painel (mínimo de 12 caracteres).
6. Guarde o token da API administrativa que aparece ao concluir. Depois entre em `/admin` e cadastre uma licença de teste.

O instalador cria as tabelas e grava `.env` e `install.lock` na raiz privada da aplicação. O PHP precisa poder gravar nessa raiz e em `writable/` durante a instalação. Depois de instalar, retire a permissão de escrita da raiz se não for mais necessária; mantenha `writable/` gravável pelo PHP.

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

## Endpoints

- API de licenças do tema: `/?edd_action=activate_license`. Também aceita `check_license`, `deactivate_license`, `get_version` e `download_package`, mantendo os parâmetros `license` e `url` do tema.
- API administrativa: `POST /api_admin.php`, com `Authorization: Bearer <token>` e JSON. Ações: `create`, `renew`, `enable` e `disable`.

## Atualizações

A atualização automática do próprio Key Server pelo painel ainda não está disponível. As licenças e configurações da instalação ficam no banco e em `.env`; não execute o instalador novamente em uma instalação existente. Antes de substituir arquivos em uma hospedagem de teste, faça backup do banco, de `.env`, `install.lock` e de `releases/`.

Ao publicar uma tag `vMAJOR.MINOR.PATCH`, o GitHub Actions monta o ZIP completo de instalação e anexa o arquivo à Release correspondente.
