# Plano de evolução do painel Key Server

## Objetivo

Transformar o painel em uma área administrativa profissional, com uma página dedicada para cada função. O plano preserva as instalações atuais, o banco de licenças, os endpoints usados pelo tema Dooplay e o atualizador que já foi validado no servidor.

## Estrutura de navegação desejada

- Visão geral — `/admin`
- Licenças — `/admin/licenses`
- Detalhe da licença — `/admin/licenses/{id}`
- Ativações — `/admin/activations`
- Registros — `/admin/logs`
- Bloqueios — `/admin/blocked-targets`
- Versões do Dooplay — `/admin/theme`
- API e integrações — `/admin/integrations`
- Atualizações do Key Server — `/admin/updates`
- Configurações e segurança — `/admin/settings`

## Suporte multilíngue (transversal às dez fases)

- Idiomas iniciais do painel: português do Brasil (`pt-BR`) e inglês (`en`). A estrutura deve permitir adicionar espanhol (`es`) depois sem reescrever as páginas.
- Português do Brasil é o idioma padrão. O administrador pode trocar o idioma no menu da conta; a preferência fica salva para a próxima sessão.
- Textos de interface, estados, mensagens de validação, confirmações, botões, navegação e estados vazios usam arquivos de tradução do CodeIgniter, sem frases fixas espalhadas pelas views e controllers.
- Cada página nova da Fase 2 em diante entrega as traduções em `pt-BR` e `en` junto com a própria funcionalidade.
- Datas, números e rótulos de validade são apresentados conforme o idioma escolhido; chaves, domínios, e-mails e conteúdo do changelog mantêm o valor original.
- O seletor indica o idioma ativo. Se faltar uma tradução, o sistema usa `pt-BR` como fallback e registra a chave ausente para correção.
- Os contratos da API do Dooplay permanecem estáveis e independentes do idioma da interface; códigos e campos consumidos pelo tema não serão traduzidos.

**Critério multilíngue:** todas as páginas administrativas publicadas ficam completas em `pt-BR` e `en`, sem misturar idiomas na mesma tela, e a escolha continua após sair e entrar novamente.

## Fases

### Fase 1 — Visão geral e estrutura comum

**Página:** `/admin`

- Manter os indicadores de licenças, licenças válidas e ativações.
- Mostrar atividade recente, últimas licenças e situação da versão instalada.
- Criar navegação lateral comum, cabeçalho, mensagens de sucesso/erro, estados vazios e layout responsivo.
- Estabelecer a estrutura de tradução e concluir a interface compartilhada e a visão geral em `pt-BR` e `en`.
- Adicionar seletor de idioma à conta e persistir a preferência do administrador.
- Remover formulários de gestão detalhada desta página; deixar atalhos para as páginas próprias.

**Concluída quando:** a visão geral resume o sistema e todas as seções têm uma entrada clara na navegação.

### Fase 2 — Lista e gestão de licenças

**Página:** `/admin/licenses`

- Listar licenças com busca por chave, cliente, e-mail e pagamento.
- Filtrar por estado, validade e limite; ordenar e paginar no servidor.
- Criar licença com validação visível e confirmação do resultado.
- Ativar, desativar e renovar com confirmação e mensagem clara.
- Exportar CSV respeitando os filtros aplicados.

**Concluída quando:** é possível localizar e administrar uma licença sem percorrer a lista completa nem usar a página inicial.

### Fase 3 — Ficha individual da licença

**Página:** `/admin/licenses/{id}`

- Mostrar cliente, chave, estado, validade, limite, referência de pagamento e datas.
- Mostrar os sites ativados e o histórico recente de chamadas daquela chave.
- Permitir editar dados do cliente, renovar, ativar/desativar e copiar a chave.
- Pedir confirmação antes de ações que alterem o acesso.

**Concluída quando:** todas as informações e ações de uma licença ficam reunidas na sua ficha.

### Fase 4 — Ativações e sites

**Página:** `/admin/activations`

- Listar sites ligados às licenças, com busca por domínio e chave.
- Mostrar cliente, data da ativação e uso do limite, por exemplo `2 de 5`.
- Permitir remover uma ativação manualmente com confirmação.
- Atualizar os indicadores após a remoção.

**Concluída quando:** o suporte consegue identificar e liberar uma ativação sem editar o banco manualmente.

### Fase 5 — Registros e auditoria

**Página:** `/admin/logs`

- Consultar `license_logs` por período, chave, domínio, ação e resultado.
- Exibir paginação e detalhes de cada chamada sem carregar o histórico inteiro de uma vez.
- Exportar resultados filtrados para CSV.
- Distinguir falhas, bloqueios, ativações, validações e downloads.

**Concluída quando:** uma ocorrência reportada pelo cliente pode ser rastreada pela interface.

### Fase 6 — Lista de bloqueios

**Página:** `/admin/blocked-targets`

- Consultar e pesquisar os domínios e endereços bloqueados em `blocked_targets`.
- Adicionar e remover bloqueios, incluindo o motivo e a data.
- Validar o formato do domínio ou endereço antes de salvar.
- Mostrar claramente o efeito do bloqueio sobre as chamadas da API.

**Concluída quando:** bloqueios podem ser geridos com segurança pela interface e aparecem nos registros relevantes.

### Fase 7 — Versões e pacotes do Dooplay

**Página:** `/admin/theme`

- Administrar a versão do tema, changelog, URL informativa e pacote de download.
- Enviar pacote para `releases/`, validar tamanho e extensão, calcular SHA-256 e guardar somente o nome seguro do arquivo.
- Mostrar qual versão e pacote são servidos pela API `get_version` e `download_package`.
- Preservar a validação de licença antes de liberar downloads.

**Concluída quando:** a publicação de uma versão do Dooplay não depende de editar diretamente `app_settings` ou arquivos por SSH.

### Fase 8 — API e integrações

**Página:** `/admin/integrations`

- Mostrar endpoint, ações suportadas e exemplos de uso para o tema e integrações administrativas.
- Permitir revelar, copiar e rotacionar o token Bearer.
- Ao rotacionar, mostrar aviso para atualizar as integrações que usam o token antigo.
- Apresentar respostas recentes da API a partir dos registros existentes.

**Concluída quando:** o administrador consegue configurar uma integração sem procurar instruções no código-fonte.

### Fase 9 — Atualizações do próprio Key Server

**Página:** `/admin/updates`

- Transferir para esta página o envio do ZIP que hoje aparece no painel principal.
- Mostrar versão instalada, arquivo selecionado, limite de upload, migrações, backups e histórico.
- Consultar as Releases oficiais do GitHub no servidor, mostrar a versão mais nova e instalar o pacote oficial com conferência da tag e do SHA-256 quando disponível.
- Manter envio manual como alternativa quando a hospedagem não permitir conexões de saída.
- Confirmar a versão do pacote antes de aplicar e bloquear envios duplicados durante o processo.
- Manter `.env`, `install.lock`, banco, `writable/` e pacotes do tema intactos.
- Mostrar instruções de recuperação quando permissões da hospedagem impedirem a atualização.

**Concluída quando:** atualizar o Key Server é uma tarefa isolada, rastreável e não exige reinstalação.

### Fase 10 — Configurações e segurança

**Página:** `/admin/settings`

- Gerir usuários do painel, com criação, redefinição de senha e desativação segura.
- Manter senhas com hash e proteger todas as rotas administrativas por sessão e CSRF.
- Mostrar informações não secretas do ambiente, versão do PHP/CodeIgniter e permissões necessárias.
- Permitir ajustar preferências seguras do sistema sem expor credenciais do banco.
- Registrar ações administrativas importantes para auditoria.

**Concluída quando:** o painel suporta mais de um administrador e oferece visibilidade operacional sem revelar segredos.

## Regras de implementação

1. Cada item principal da navegação abre sua própria rota e página; a página inicial não vira uma tela com todos os formulários.
2. Novas alterações de banco entram como migrações versionadas e compatíveis com instalações existentes.
3. Nenhuma atualização do painel apaga licenças, ativações, logs, configurações ou arquivos de release do tema.
4. Rotas de escrita exigem sessão administrativa e proteção CSRF; API continua protegida por Bearer token.
5. Listas usam paginação no servidor e escapam todo conteúdo vindo do banco.
6. Cada fase é publicada como uma Release instalável e inclui instruções de atualização e recuperação.

## Estado atual

- **Preparação para produção — Endurecida em `0.1.0-beta.21`; diagnóstico e roteiro adicionados em `0.1.0-beta.22`; compatibilidade de pacotes corrigida em `0.1.0-beta.23`.** O ZIP de atualização não inclui mais o documento novo na raiz, evitando que instalações beta21 o rejeitem como caminho desconhecido. `/admin/settings` mostra verificações seguras de ambiente, HTTPS, cookies, debug do banco, cabeçalhos, permissões e bloqueio do instalador. `PRODUCTION-CHECKLIST.md` registra a homologação de backup/restauração, APIs Dooplay, login, permissões e atualização. CSP permanece desligada até remover scripts e estilos embutidos. Falta executar o roteiro na hospedagem real e restaurar uma cópia antes de publicar `v0.1.0`.
- **Fase 1 — Implementada em `0.1.0-beta.17` e aprimorada em `0.1.0-beta.19`.** `/admin` resume indicadores, licenças recentes, versão instalada e as oito chamadas mais recentes da API; destaca licenças que vencem nos próximos 30 dias e oferece acesso direto a atualizações e integrações. O layout responsivo organiza os indicadores e tabelas para desktop e celular. A navegação lateral é compartilhada, mostra a página ativa e está traduzida em `pt-BR` e `en`.
- **Fase 2 — Implementada em `0.1.0-beta.8` e aprimorada em `0.1.0-beta.20`.** `/admin/licenses` oferece busca, filtros por estado/validade/limite, ordenação, paginação e exportação CSV com os filtros atuais. A tela agora apresenta datas e números conforme o idioma, permite limpar filtros ativos em um clique e confirma visualmente quando uma chave é copiada. Criação, ativação/desativação e renovação continuam disponíveis; ações de alteração de acesso pedem confirmação. Falta validar esta tela no servidor.
- **Fase 3 — Publicada em `0.1.0-beta.7`; instalação no servidor pendente.** `/admin/licenses/{id}` reúne dados da licença, sites vinculados, chamadas recentes, edição do cliente e limite, renovação, ativação/desativação e cópia da chave. Ações que alteram acesso pedem confirmação.
- **Fase 4 — Publicada em `0.1.0-beta.9`; instalação no servidor pendente.** `/admin/activations` lista sites, cliente, chave, data de ativação e consumo do limite, com busca e paginação. A remoção manual pede confirmação, libera o limite e escreve no histórico da licença.
- **Fase 5 — Implementada em `0.1.0-beta.10`; publicação pendente.** `/admin/logs` filtra chamadas por período, chave/domínio, ação e resultado, pagina no servidor e exporta CSV respeitando os filtros. Inclui os eventos gravados pela API e a liberação manual de sites. Falta publicar e validar no servidor.
- **Fase 6 — Implementada em `0.1.0-beta.11`; publicação pendente.** `/admin/blocked-targets` pesquisa, adiciona e remove bloqueios de domínios e IPs, valida e normaliza URLs HTTP/HTTPS e registra o motivo. A API recusa os alvos bloqueados com HTTP 403; remoções pedem confirmação. Falta publicar e validar no servidor.
- **Fase 7 — Implementada em `0.1.0-beta.12`; publicação pendente.** `/admin/theme` configura a versão, URL informativa, changelog e origem do pacote; valida ZIP de até 100 MB, gera nome seguro e calcula SHA-256. Pacotes internos e externos continuam protegidos por validação da licença. Arquivos antigos em `releases/` são preservados. Falta publicar e validar no servidor.
- **Fase 9 — Implementada em versão anterior; mensagens multilíngues refinadas em `0.1.0-beta.18`.** `/admin/updates` consulta Releases oficiais do GitHub, verifica tag/versão e o digest SHA-256 quando fornecido, e usa o mesmo backup/migrador do envio manual. Os erros de pacote, hospedagem, GitHub e migrações agora respeitam o idioma do administrador. O envio manual continua como alternativa. Confirmar a publicação e validar a atualização real no servidor.
- **Fase 8 — Implementada em `0.1.0-beta.13`; publicação pendente.** `/admin/integrations` mostra endpoint, ações e exemplos, permite revelar/copiar o token somente após solicitação autenticada e protegida por CSRF, e rotacioná-lo com aviso. Também exibe chamadas recentes da API. A visão geral deixou de incluir o segredo e todas as páginas administrativas apontam para a seção dedicada. Falta publicar e validar no servidor.
- **Multilíngue — Implementado em `0.1.0-beta.15` e refinado em `0.1.0-beta.18`; publicação pendente.** Português do Brasil é o padrão, inglês está habilitado na configuração, e a preferência individual é salva em `admin_users.locale`. Os catálogos `pt-BR` e `en` cobrem navegação, login, visão geral, configurações, licenças, detalhes da licença, ativações, registros, bloqueios, versões do Dooplay, atualizações e integrações. Mensagens do painel e do atualizador, navegação acessível, datas de renovação, exportações CSV e ações JavaScript também respeitam o idioma escolhido. Falta publicar e validar as duas opções no servidor, incluindo persistência após novo login.
- **Fase 10 — Implementada nesta entrega (`0.1.0-beta.14`); publicação pendente.** `/admin/settings` permite criar administradores, redefinir senhas e desativar/reativar contas. A migração adiciona o estado ativo sem alterar contas existentes, e sessões de contas desativadas são encerradas no próximo acesso. A página mostra PHP, CodeIgniter, banco, HTTPS e permissão de escrita sem expor credenciais. Falta publicar e validar no servidor.
- **Próximos passos:** publicar e validar as Fases 1 e 5–10 e os idiomas no servidor; revisar a consistência visual entre telas e ampliar os idiomas se necessário.
