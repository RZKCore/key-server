# Homologação do Key Server

Use esta lista em uma instalação de homologação com as mesmas versões de PHP, MySQL/MariaDB e configuração HTTPS do DirectAdmin de produção. A beta23 corrige o ZIP da beta22, que a instalação beta21 recusava por conter `PRODUCTION-CHECKLIST.md` na raiz do pacote. A homologação desta versão foi confirmada pelo usuário em 2026-12-07.

## Antes da atualização

- Faça cópia do banco e dos arquivos da instalação, incluindo `.env`, `install.lock`, `writable/` e `releases/`.
- Confirme que consegue restaurar a cópia em uma instalação separada. Não faça o primeiro ensaio de restauração no servidor principal.
- Registre a versão instalada e confirme espaço livre para o ZIP, a extração temporária e o backup feito pelo atualizador.

## Atualizar a instalação existente

1. Entre em `/admin/updates`, atualize a lista de Releases e instale **0.1.0-beta.23** pelo botão oficial. Se o download automático não funcionar, use o ZIP `key-server-v0.1.0-beta.23.zip` na opção de envio manual. Não instale a beta22 nem reinstale o sistema.
2. Confirme que o painel mostra `v0.1.0-beta.23`, sem erro de caminho não permitido, e que o histórico registra a atualização.
3. Confirme que as licenças, ativações, logs, `.env`, `install.lock`, `writable/` e os pacotes Dooplay continuam presentes.
4. Confirme que o backup da atualização aparece em `writable/updates/backups/`. Restaure esse backup em uma cópia separada de homologação e confira que o painel e os dados abrem.

## Segurança e painel

- Em `/admin/settings`, confira se todas as verificações automáticas estão como **Pronto**. Um item vermelho deve ser corrigido antes de continuar.
- Abra o domínio por HTTP e confirme que ele redireciona para HTTPS sem ciclo de redirecionamento.
- No navegador, confira que o cookie de sessão tem `Secure`, `HttpOnly` e `SameSite=Lax`.
- Entre com credenciais válidas, confira a rejeição de senha incorreta e valide o limite de tentativas de login somente em homologação.
- Confira que `.env` e arquivos de `writable/` não podem ser baixados pelo navegador e que o document root aponta para `public/`.

## Compatibilidade funcional

- Crie uma licença de teste, ative-a pelo Dooplay, valide-a, desative-a e confira o limite de ativações.
- Faça um teste de `get_version` e de download do pacote do tema usando uma licença válida; confirme que licença inválida não recebe o pacote.
- Teste as ações administrativas `create`, `renew`, `enable` e `disable` com o Bearer token e confira as respostas esperadas.
- Confira busca, filtros, paginação, CSV, renovação, bloqueios, remoção de ativação, idioma e permissões dos administradores.
- Revise os logs do PHP e do painel após os fluxos; não deve haver erro fatal nem segredo exposto nas respostas.

## Critério para versão estável

Publique `v0.1.0` somente depois de todos os passos acima passarem na hospedagem real, com cópia restaurada com sucesso, APIs do Dooplay funcionando e os checks do GitHub Actions verdes. Homologação confirmada pelo usuário em 2026-12-07; versão PHP e banco usados não foram informados.
