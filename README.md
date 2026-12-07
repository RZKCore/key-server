# Dooplay Key Server

Servidor PHP/MySQL para validar licenças do tema, administrar ativações por domínio e publicar pacotes de atualização.

## Requisitos

- PHP 8.0 ou superior, com PDO MySQL e ZipArchive habilitados.
- MySQL 5.7+ ou MariaDB equivalente.
- HTTPS habilitado para o painel e os endpoints de administração.
- Apache com `mod_rewrite` e `AllowOverride All`, ou regras equivalentes no Nginx.

## Instalação

1. Crie um banco e um usuário MySQL dedicado; não use `root` em produção.
2. Envie os arquivos do servidor para uma pasta própria no site.
3. Abra `install.php`, preencha os dados do banco e crie uma senha forte para o painel.
4. Após a instalação, remova `install.php` do servidor. Preserve `config.php` e `install.lock` fora do Git.
5. Acesse `admin.php`, confira a aba **Segurança & API** e configure a URL/versão do tema.
6. Publique os pacotes somente na pasta `releases/`; o servidor bloqueia acesso HTTP direto a essa pasta.

O instalador não cria mais uma licença de teste ativa automaticamente. Cadastre licenças reais pelo painel ou pela API administrativa.

## Proteções do servidor web

O arquivo `.htaccess` protege configuração, schema, trava de instalação, diretório `.git` e pacotes em `releases/`. Em Nginx, aplique regras equivalentes no bloco `server`:

```nginx
location ~* ^/([.]git|releases)(/|$) { deny all; }
location ~* ^/(config[.]php|install[.]lock|schema[.]sql|[.]user[.]ini|[.]gitignore)$ { deny all; }
autoindex off;
```

Não publique uma cópia de produção do `config.php` no repositório. O arquivo está listado no `.gitignore`; `config.example.php` contém apenas valores demonstrativos e não deve ser usado como configuração ativa.

Por padrão, os logs usam `REMOTE_ADDR`. Se o servidor estiver atrás de um proxy confiável, liste os IPs ou CIDRs desse proxy em `trusted_proxies` no `config.php`; só então o endereço `CF-Connecting-IP` será aceito.

## APIs

O endpoint de licença continua aceitando `edd_action`, `license` e `url` para manter compatibilidade com o tema. O domínio é normalizado antes de vincular a ativação; instalações antigas que não enviam `url` continuam usando o identificador legado `default`.

A API administrativa aceita apenas `POST` para `/api_admin.php`, com `Authorization: Bearer <api_token>` e JSON ou formulário de até 16 KB. As ações são `create`, `renew`, `enable` e `disable`. Erros de parâmetro, licença duplicada ou licença inexistente retornam códigos HTTP específicos.

## Atualização

Antes de atualizar, faça backup do banco, da configuração e da pasta `releases/`. O painel preserva esses dados durante a atualização do Key Server. Confira o changelog e valide o fluxo de licença e download em ambiente de teste antes de atualizar a instalação de produção.
