# Plano de construção — Devorandos

**Base:** `docs/FSD.md` v1.2, seção 25 ("Organização Sugerida da Implementação"), seção 26 (critérios de aceitação), seção 6 (módulos) e seção 12 (telas).
**Regra do plano:** as fases seguem a ordem das Etapas do FSD. Nada foi inventado fora da especificação.
**Ritmo:** uma fase por vez, cada uma terminando em algo verificável no navegador antes de a seguinte começar.

> Rastreabilidade: cada fase deste plano corresponde a uma Etapa da seção 25 do FSD. O estado de cada uma fica em `docs/STATUS.md`.

---

## Fase 0 — Insumos externos (Etapa 0 do FSD)

**Objetivo:** ter no projeto, em cópia local, tudo que o sistema carrega em execução. Nenhuma CDN.

**Checklist**
- [x] Bootstrap (CSS e JS minificados) em `assets/vendor/bootstrap/`.
- [x] Bootstrap Icons (CSS + fontes `.woff2`/`.woff`) em `assets/vendor/bootstrap-icons/`, com os caminhos do CSS apontando só para arquivos locais.
- [x] Plus Jakarta Sans e Work Sans em `.woff2` dentro de `assets/fonts/`.
- [x] Imagem placeholder de produto/banner sem foto em `assets/img/`.

**Critérios de pronto**
- Nenhum arquivo do projeto referencia `cdn.tailwindcss.com`, `fonts.googleapis.com`, `fonts.gstatic.com`, `lh3.googleusercontent.com` ou qualquer host externo.
- Com a internet desligada, fontes e ícones continuam carregando.

**Áreas alteradas:** `assets/vendor/`, `assets/fonts/`, `assets/img/`.

---

## Fase 1 — Estrutura base (Etapa 1 do FSD)

**Objetivo:** erguer o esqueleto do projeto e as proteções de acesso, sem nenhuma funcionalidade de negócio.

**Checklist**
- [x] Estrutura de pastas da seção 5.2 do FSD.
- [x] `index.php` definindo `APP_INICIADA`, carregando a configuração e chamando `date_default_timezone_set(APP_TIMEZONE)` antes de qualquer outra inicialização.
- [x] `config/config.exemplo.php` (versionado) e `config/config.php` (não versionado).
- [x] `.htaccess` da raiz com roteamento e cabeçalhos de segurança.
- [x] `.htaccess` de bloqueio em cada pasta interna.
- [x] Verificação de `APP_INICIADA` em todo arquivo PHP interno.
- [x] `.htaccess` de `uploads/` bloqueando execução de scripts.
- [x] `assets/css/tokens.css` com os tokens do cabeçalho YAML de `docs/DESIGN.md`.
- [x] `assets/css/app.css` com `@font-face` local e componentes base (raios 12/24/999px, chips de status).
- [x] `.gitignore` protegendo `config/config.php`, `storage/logs/`, `database/exportado/` e `uploads/`.

**Critérios de pronto**
- `config/`, `app/`, `database/`, `storage/` e `docs/` respondem 404 pelo navegador.
- `date('T')` na aplicação devolve o fuso configurado, não o do servidor.
- A página inicial abre sem erro e carrega Bootstrap, ícones e fontes locais.

**Áreas alteradas:** raiz, `config/`, `app/`, `database/`, `storage/`, `assets/`, `uploads/`.

---

## Fase 2 — Banco de dados e migrations (Etapa 2 do FSD)

**Objetivo:** criar toda a estrutura do banco por migrations, sem intervenção manual em phpMyAdmin.

**Checklist**
- [x] `database/migrar.php` com recusa de execução por requisição web (`php_sapi_name() === 'cli'`).
- [x] Comandos `aplicar`, `situacao`, `reverter` e `exportar-sql` (FSD 11.4).
- [x] Tabela de controle `migrations` criada pelo próprio executor.
- [x] As 21 migrations restantes, na ordem da seção 11.4 do FSD, com `up` e `down`.
- [x] Campos de auditoria e de soft delete conforme seções 17 e 18.
- [x] Índices da seção 11.5 — e nenhum além deles.
- [x] Unicidade global de e-mail e de bairro + cidade + UF por índice `UNIQUE`.
- [x] Seeds: administrador inicial com senha aleatória e provisória; configurações padrão da seção 20.1.
- [x] Nenhuma coluna com `DEFAULT CURRENT_TIMESTAMP` ou `ON UPDATE CURRENT_TIMESTAMP` (FSD 20.3).

**Critérios de pronto**
- Todas as tabelas criadas sem erro; segunda execução não repete nada.
- `exportar-sql` gera arquivo que, importado num banco vazio, produz a mesma estrutura e já marca as migrations como aplicadas.
- `database/` inacessível pelo navegador.

**Áreas alteradas:** `database/migrations/`, `database/seeds/`, `database/migrar.php`.
**Dependências:** Fase 1.

---

## Fase 3 — Infraestrutura MVC e roteamento (Etapa 3 do FSD)

**Objetivo:** ter o núcleo da aplicação funcionando: rota → controller → model → view.

**Checklist**
- [x] `app/Core/Roteador.php`, `Controlador.php`, `Modelo.php`, `Banco.php` (PDO), `Visao.php`.
- [x] Autoload das classes, sem Composer.
- [x] Função única de geração de URL, funcionando em subpasta e sem `mod_rewrite` (FSD 5.5) — já iniciada em `app/Helpers/url.php`.
- [x] Layout base e parciais em `app/Views/layouts/` e `app/Views/parciais/`.
- [x] Telas de erro 403, 404 e 500 (tela A21), sem detalhe técnico.
- [x] Rotas públicas básicas: home e cardápio vazio.

**Critérios de pronto**
- A home abre sem erros e usa o layout base.
- Rota inexistente cai na tela 404 do sistema.
- Nenhum SQL em view, nenhum HTML em controller.

**Áreas alteradas:** `app/Core/`, `app/Controllers/Publico/`, `app/Views/`, `index.php`.
**Dependências:** Fases 1 e 2.

---

## Fase 4 — Autenticação (Etapa 4 do FSD)

**Objetivo:** cadastro, login, sessão e proteção de rotas para os dois perfis.

**Checklist**
- [x] Telas T05 (cadastro), T06 (login), T07 (solicitar recuperação), T08 (redefinir senha) e A01 (login administrativo).
- [x] `Autenticacao.php`, `Permissao.php`, `Csrf.php` e `Validador.php` em `app/Core/`.
- [x] Hash de senha, sessões separadas por área (FSD 15.9), regeneração do identificador de sessão.
- [x] Bloqueio por tentativas (`tentativas_login`) com os parâmetros da seção 20.1.
- [x] Recuperação de senha por token com expiração e uso único, enviado pela função nativa `mail()` (FSD 23).
- [x] Senha provisória do administrador forçando troca no primeiro acesso.
- [x] Proteção de rotas por perfil e verificação de propriedade de registro.

**Critérios de pronto**
- Cadastro e login funcionando; rotas protegidas redirecionando; mensagens genéricas sem revelar existência de conta.
- E-mail de recuperação saindo com acentuação correta e link válido.

**Áreas alteradas:** `app/Core/`, `app/Controllers/Publico/`, `app/Controllers/Cliente/`, `app/Controllers/Admin/`, `app/Views/`, `app/Models/Usuario.php`.
**Dependências:** Fase 3.

---

## Fase 5 — Cardápio e produtos (Etapa 5 do FSD)

**Objetivo:** cadastrar o cardápio na administração e exibi-lo ao visitante.

**Checklist**
- [x] Telas A06 (categorias), A07 (produtos) e A08 (adicionais).
- [x] `Upload.php` com validação de tipo real por `finfo_file`, nome gerado pelo sistema e limite de 2 MB (FSD 21).
- [x] Telas T02 (cardápio) e T03 (detalhe do produto) com preço promocional e placeholder de imagem.
- [x] Vínculo produto ↔ adicionais.
- [x] Soft delete e ativação/desativação nas três entidades.

**Critérios de pronto**
- Administrador cadastra produto com imagem e adicionais; o cardápio reflete imediatamente.
- Produto indisponível aparece marcado e não pode ser adicionado ao carrinho.

**Áreas alteradas:** `app/Controllers/Admin/`, `app/Controllers/Publico/`, `app/Models/`, `app/Views/admin/`, `app/Views/publico/`, `uploads/produtos/`.
**Dependências:** Fase 4.

---

## Fase 6 — Carrinho, checkout e pedido (Etapa 6 do FSD)

**Objetivo:** fechar o ciclo de compra do cliente com todas as validações no servidor.

**Checklist**
- [x] Carrinho em sessão; recálculo de preços no servidor a cada exibição (telas T04 e T12).
- [x] Serviços compartilhados em `app/Core/`: `CalculadoraPedido` (total), `HorarioFuncionamento`, `StatusPedido` (transições) e a resolução da taxa por bairro no checkout. **Sem duplicação entre as áreas.**
- [x] Validação no checkout: horário, valor mínimo, taxa, disponibilidade, preço atual.
- [x] Gravação transacional do pedido, com cópia histórica de nome, preço, adicionais e endereço.
- [x] Cada adicional entrando no máximo uma vez por item.
- [x] Tela T13 (confirmação) com chave Pix, QR Code e botão de WhatsApp.
- [x] Cadastro mínimo de endereço (tela T11), do qual o checkout depende. A gestão completa (T10: editar, excluir, trocar o principal) continua na Fase 10.

**Critérios de pronto**
- Pedido finalizado com sucesso; bloqueado fora do horário; valor mínimo verificado; taxa correta; nenhum preço vindo do navegador.

**Áreas alteradas:** `app/Controllers/Cliente/`, `app/Models/Pedido*.php`, `app/Views/cliente/`, `app/Core/`.
**Dependências:** Fase 5.

---

## Fase 7 — Painel administrativo de pedidos (Etapa 7 do FSD)

**Objetivo:** operar a fila de pedidos e imprimir a comanda automaticamente.

**Checklist**
- [x] Tela A03 (painel) com filtros por status, período e cliente.
- [x] Rota interna autenticada de verificação de novos pedidos (não é API pública — FSD 9.10).
- [x] Verificação periódica no navegador, com o intervalo da configuração `painel.intervalo_verificacao_seg`.
- [x] Tela A05 (comanda) com CSS de impressão térmica, na largura configurada, sem cor.
- [x] Impressão automática ao detectar pedido novo e reimpressão manual.
- [x] Tela A04 (detalhe) com avanço de status pela máquina de estados da seção 14.7.
- [x] Ajuste do tempo estimado (parte da tela A04).

**Critérios de pronto**
- Novo pedido detectado; comanda impressa; transições inválidas rejeitadas com "Transição de status não permitida."

**Áreas alteradas:** `app/Controllers/Admin/`, `app/Views/admin/`, `app/Views/comanda/`, `assets/js/`.
**Dependências:** Fase 6.

---

## Fase 8 — Cancelamento, pagamento e WhatsApp (Etapa 8 do FSD)

**Objetivo:** completar a gestão do pedido.

**Checklist**
- [x] Cancelamento pelo cliente apenas em "Recebido"; pelo administrador em qualquer status ativo, com motivo opcional.
- [x] Confirmação manual de pagamento, exclusiva do administrador.
- [x] Ajuste do tempo estimado de entrega. *(Entregue na Fase 7, junto da tela A04.)*
- [x] Link `https://wa.me/{numero}?text=...` com mensagem pré-preenchida, sem envio automático.
- [x] Observação interna do pedido (ação da tela A04 que faltava completar).
- [x] Eventos `PEDIDO_CANCELADO` e `PAGAMENTO_CONFIRMADO` no log de segurança.

**Critérios de pronto**
- Regras de cancelamento por perfil e status respeitadas; pagamento confirmado; link do WhatsApp abrindo com a mensagem correta.

**Áreas alteradas:** `app/Controllers/Cliente/`, `app/Controllers/Admin/`, `app/Models/Pedido.php`, `app/Helpers/`.
**Dependências:** Fase 7.

---

## Fase 9 — Promoções e banners (Etapa 9 do FSD)

**Objetivo:** comunicar promoções na vitrine.

**Checklist**
- [x] Tela A09 (banners) com upload, ordem, ativar/desativar e exclusão lógica.
- [x] Carrossel de banners ativos na home (T01), na ordem definida, sem expiração automática.
- [x] Preço promocional no cardápio, com o valor original riscado. *(Entregue na Fase 5; reverificado nesta fase.)*
- [x] Home completa (T01): logo, situação de aberto/fechado com o horário do dia e contato por WhatsApp.

**Critérios de pronto**
- Banner ativo exibido na home; produto em promoção mostrando os dois valores.

**Áreas alteradas:** `app/Controllers/Admin/`, `app/Controllers/Publico/`, `app/Views/`, `uploads/banners/`.
**Dependências:** Fase 5.

---

## Fase 10 — Meus pedidos, avaliação e perfil (Etapa 10 do FSD)

**Objetivo:** fechar a área do cliente.

**Checklist**
- [x] Telas T14 (meus pedidos), T15 (detalhe com linha do tempo e botão de atualizar) e T16 (avaliação).
- [x] Telas T09 (meus dados) e T10/T11 (endereços, com exatamente um principal).
- [x] Uma avaliação por pedido concluído, visível apenas ao administrador.
- [x] Verificação de propriedade em todas as ações do cliente.
- [x] Troca de senha exigindo a senha atual, sem derrubar a própria sessão.
- [x] Menu do cliente completo, conforme a seção 16.2 do FSD.

**Critérios de pronto**
- Cliente vê apenas os próprios registros; troca de identificador na URL é negada e registrada no log de segurança.

**Áreas alteradas:** `app/Controllers/Cliente/`, `app/Models/`, `app/Views/cliente/`.
**Dependências:** Fases 6 e 8.

---

## Fase 11 — Estoque, financeiro e faturamento (Etapa 11 do FSD)

**Objetivo:** dar visibilidade do resultado e do estoque manual.

**Checklist**
- [x] Tela A10 (estoque manual, sem qualquer vínculo com produtos ou pedidos).
- [x] Telas A11 (categorias de despesa) e A12 (despesas) com filtros por período e categoria.
- [x] Tela A13 (faturamento), com vendas por `concluido_em`, despesas, resultado, ticket médio e divisão entre pagamento confirmado e pendente. **Sem exportação.**
- [x] Tela A02 (dashboard) com as bases de data da tabela da seção 12.2, em consultas agregadas do dia.
- [x] `Validador::dataValida()` compartilhado, no lugar das cópias que existiam em três controllers.

**Critérios de pronto**
- Faturamento do dia no dashboard idêntico ao do relatório filtrado pelo mesmo dia.
- Nenhuma varredura da tabela inteira de pedidos.

**Áreas alteradas:** `app/Controllers/Admin/`, `app/Models/`, `app/Views/admin/`.
**Dependências:** Fase 7.

---

## Fase 12 — Clientes e avaliações na administração (Etapa 12 do FSD)

**Objetivo:** consultar clientes e conter casos problemáticos.

**Checklist**
- [x] Telas A14 (clientes) e A15 (detalhe somente leitura com histórico).
- [x] Bloqueio e desbloqueio, com registro no log de segurança.
- [x] Tela A16 (avaliações) com filtros por período e nota.
- [x] Avaliação exibida no detalhe do pedido (tela A04), que faltava completar.

**Critérios de pronto**
- Cliente bloqueado impedido de autenticar; sessão encerrada na requisição seguinte.
- Administrador não consegue editar dados cadastrais do cliente em lugar nenhum.

**Áreas alteradas:** `app/Controllers/Admin/`, `app/Models/Usuario.php`, `app/Views/admin/`.
**Dependências:** Fases 4 e 10.

---

## Fase 13 — Taxas, horários e configurações (Etapa 13 do FSD)

**Objetivo:** deixar a operação parametrizável pelo administrador.

**Checklist**
- [x] Tela A17 (taxas por bairro), com aviso ao desativar bairro com endereços vinculados.
- [x] Tela A18 (horário de funcionamento) por dia da semana, com dia fechado.
- [x] Tela A19 (configurações) com os blocos e campos da seção 20.1, incluindo upload de logo e QR Code.
- [x] Leitura das configurações com valor padrão de fallback em toda a aplicação.
- [x] **Bloco "comanda" da tela A19:** largura do papel e **tamanho da fonte** (`comanda.tamanho_fonte_px`, inteiro de 9 a 20, padrão 12), com pré-visualização de um pedido de exemplo e botão de restaurar padrão.
- [x] Acrescentar `comanda.tamanho_fonte_px` ao seed (`database/seeds/configuracoes_padrao.php`) e aos padrões de `App\Models\Configuracao`.
- [x] Converter os tamanhos fixos do layout da comanda (`app/Views/layouts/comanda.php`) para unidade relativa, de modo que alterar o tamanho base escale a comanda inteira de forma proporcional.

**Critérios de pronto**
- Configurações salvas e lidas de forma consistente; horário bloqueando pedidos fora do intervalo.
- Alterar o tamanho da fonte muda a comanda inteira proporcionalmente, sem estourar a largura do papel configurada.

**Áreas alteradas:** `app/Controllers/Admin/`, `app/Models/`, `app/Views/admin/`, `app/Views/layouts/comanda.php`, `database/seeds/`, `uploads/loja/`.
**Dependências:** Fase 6.

---

## Fase 14 — Logs (Etapa 14 do FSD)

**Objetivo:** diagnóstico e rastreamento de segurança.

**Checklist**
- [x] `Registrador.php` e `Auditoria.php` em `app/Core/`.
- [x] Handler global de erros gravando em `logs_erro`, com contingência em `storage/logs/`.
- [x] Log de segurança com a lista fechada de eventos da seção 19.2.
- [x] Tela A20 (consulta de logs), exclusiva do administrador.

**Critérios de pronto**
- Erro forçado registrado no banco; com o banco indisponível, registrado no arquivo; eventos de segurança aparecendo.

**Áreas alteradas:** `app/Core/`, `app/Controllers/Admin/`, `app/Views/admin/`, `storage/logs/`.
**Dependências:** Fase 3 (usada por todas as fases anteriores conforme forem construídas).

---

## Fase 15 — Revisão de segurança (Etapa 15 do FSD)

**Objetivo:** percorrer item a item a lista da seção 24.9 do FSD.

**Checklist**
- [x] Proteção de todas as pastas internas.
- [x] Bloqueio por tentativas de login.
- [x] CSRF em todos os formulários de alteração.
- [x] Escape de conteúdo em observações e avaliações.
- [x] Validação do tipo real de arquivo no upload.
- [x] Verificação de propriedade de registro (troca de identificador na URL).
- [x] Bloqueio de cliente encerrando a sessão na requisição seguinte.
- [x] Nenhuma mensagem de erro com detalhe técnico.
- [x] `config/config.php` não versionado e inacessível.
- [x] Cabeçalhos HTTP de segurança presentes.

**Critérios de pronto:** todos os dez itens verificados na prática, não apenas no código.
**Dependências:** Fases 1 a 14.

---

## Fase 16 — Qualidade e compatibilidade (Etapa 16 do FSD)

**Objetivo:** o sistema funcionando bem de verdade, nos dois navegadores e nos dois tamanhos de tela.

**Checklist**
- [~] Teste completo no Firefox e no Chrome, desktop e celular. — **Chromium coberto em 9 larguras (320 a 1440px); Firefox NÃO foi testado**, por não estar disponível no ambiente. Fica como verificação manual antes de publicar.
- [x] Responsividade do painel e da área do cliente.
- [x] Aderência a `docs/DESIGN.md`: tokens do YAML, tipografia local, espaçamentos, raios 12/24/999px, componentes.
- [x] Estados de tela: carregando, vazio, sucesso, erro de validação, erro inesperado, sem permissão e "loja fechada".
- [x] Revisão das mensagens ao usuário e remoção de código de depuração.

**Critérios de pronto:** nenhum erro visível nos cenários testados; checklist da seção 26 do FSD marcado.
**Dependências:** Fase 15.

---

## Fase 17 — Preparação para o deploy (Etapa 17 do FSD)

**Objetivo:** deixar o sistema publicável na Hostnet.

**Checklist**
- [~] `config/config.php` de produção. **Preparado, não executado:** o modelo está completo em `config/config.exemplo.php` e o roteiro em `docs/DEPLOY.md` diz o valor de cada constante. O arquivo real só pode ser criado no servidor, com as credenciais da Hostnet.
- [x] Confirmar que o arquivo não está versionado. — Conferido por `git check-ignore`; o SQL exportado também é ignorado.
- [x] Estrutura do banco em produção. — Os **dois** caminhos verificados: `aplicar` no banco local e o SQL do `exportar-sql` **importado num banco vazio**, comparado tabela a tabela com o de desenvolvimento.
- [~] Verificar limites de upload e tempo de execução da hospedagem. **Ferramenta pronta, servidor não conferido:** `php database/verificar-ambiente.php` reporta versão, extensões, limites, permissões e fuso. Precisa rodar na Hostnet.
- [x] **Provar que o sistema funciona em qualquer subpasta** (FSD 4.1 e 5.5) — não estava no checklist e faz parte do critério de pronto.

**Critérios de pronto:** sistema funcionando em produção, em subpasta, com todas as proteções ativas.

**Situação:** a parte **em subpasta** e **com todas as proteções ativas** está provada. A parte **em produção** depende de acesso à Hostnet e do e-mail real do administrador — ver `docs/DEPLOY.md` e as pendências do `docs/STATUS.md`.

**Dependências:** Fase 16.


---

## Fase 18 — Aplicativo instalavel (ACRESCIMO POSTERIOR)

> **Fora da numeracao original.** Nao constava do plano das 17 fases: entrou em
> 12/08/2026, a pedido do usuario, com as Fases 1 a 17 ja concluidas e o
> sistema publicado. Ver `docs/FSD.md`, secao 28.

**Objetivo:** o cliente poder instalar a loja na tela inicial do celular.

**Checklist**
- [x] Manifesto por rota, com enderecos dinamicos (funciona em subpasta).
- [x] Icones de 192 e 512 pixels, incluindo o recortavel do Android.
- [x] Trabalhador de servico na raiz, sem guardar pagina em cache.
- [x] Convite de instalacao no celular, que aparece mesmo quando o navegador
      nao oferece a instalacao automatica.
- [x] Caminho manual explicado para iPhone e para Android.
- [x] Redirecionamento de HTTP para HTTPS, sem laco e sem afetar o localhost.

**Criterios de pronto**
- Manifesto valido, icones servidos, trabalhador de servico com tratador de
  fetch — **verificados** por `testes/fase18_aplicativo.php`.
- Instalacao de verdade no celular — **NAO verificada automaticamente**. Nem o
  registro do trabalhador de servico nem a caixa de instalacao do navegador
  sao alcancaveis por requisicao HTTP. Fica como conferencia manual, registrada
  em `docs/STATUS.md`.

**Areas alteradas:** `sw.js`, `app/Controllers/Publico/`, `app/rotas.php`,
`app/Views/layouts/publico.php`, `assets/js/`, `assets/css/`, `assets/img/`,
`.htaccess`.
**Dependencias:** Fase 17 (o aplicativo so e instalavel em HTTPS).