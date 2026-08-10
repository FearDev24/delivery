# STATUS — Devorandos

**Última atualização:** 09/08/2026
**Fase atual:** Fase 12 — Clientes e avaliações na administração (não iniciada)
**Próximo passo recomendado:** construir a listagem de clientes (A14), o detalhe com histórico e bloqueio (A15) e a tela de avaliações recebidas (A16), conforme a Fase 12 de `docs/PLANO.md`.

---

## Estado atual do projeto

A **área do cliente está fechada** e a **gestão do pedido está completa**. O cliente compra, acompanha pela linha do tempo, desiste enquanto dá tempo, avalia e cuida da própria conta e dos endereços. A loja opera: painel, comanda, status, cancelamento, pagamento e WhatsApp. Daqui em diante são os módulos internos da loja — estoque, financeiro, clientes, configurações e logs.

O que já funciona hoje:

- `index.php` carrega a configuração, aplica o fuso `America/Sao_Paulo`, emite os cabeçalhos de segurança, inicia a sessão e **roteia a requisição**.
- O ciclo rota → controller → model → view está completo, com autoload próprio e sem Composer.
- Cliente se cadastra e entra; administrador entra por tela própria; as duas sessões não se misturam.
- Recuperação de senha por link com token de uso único e validade de 2 horas.
- Bloqueio temporário por excesso de tentativas, por e-mail e por IP.
- Eventos de segurança gravados na tabela `logs_seguranca`.
- Cardápio: categorias, produtos e adicionais na administração; cardápio e detalhe do produto para o cliente.
- Carrinho em sessão, com recálculo de preço no servidor a cada exibição.
- Checkout com entrega ou retirada, endereço, taxa por bairro, valor mínimo e horário de funcionamento — tudo validado no servidor.
- Pedido gravado em transação única, com cópia histórica de nome, preço, adicionais, contato e endereço.
- Tela de confirmação com chave Pix, QR Code e botão que abre o WhatsApp com a mensagem pronta.
- Painel administrativo de pedidos com filtros, verificação periódica de novidades e impressão automática da comanda.
- Comanda em formato de cupom térmico, na largura configurada, sem cor e sem navegação.
- Avanço de status pela máquina de estados, com transições inválidas recusadas pelo servidor.
- Cancelamento pelo cliente (só em "Recebido") e pelo administrador (até "Saiu para entrega"), com motivo e log de segurança.
- Confirmação manual de pagamento, exclusiva do administrador, sem confirmar duas vezes nem pedido cancelado.
- Observação interna do pedido, que não aparece ao cliente nem na comanda.
- Botão de WhatsApp nas duas pontas: cliente fala com a loja, loja fala com o cliente.
- Banners com upload, ordem e ativação, exibidos em carrossel na home.
- Home completa: logo, situação de aberto ou fechado com o horário do dia e contato por WhatsApp.
- Meus pedidos com filtros, detalhe com linha do tempo e avaliação de pedido concluído.
- Minha conta: dados cadastrais e troca de senha exigindo a senha atual.
- Endereços completos: cadastrar, editar, excluir e trocar o principal.
- Estoque manual, com ajuste rápido de quantidade e sem nenhum vínculo com pedidos.
- Despesas por categoria, com filtros e total do período.
- Relatório de faturamento: vendas, despesas, resultado, ticket médio e situação do pagamento.
- Dashboard do dia, com o faturamento batendo exatamente com o relatório.
- Upload de imagem com validação do tipo real do arquivo, nome gerado pelo sistema e limite de 2 MB.
- As telas de erro 403, 404 e 500 existem e são genéricas; erro inesperado é gravado no arquivo de contingência com um código de referência.
- As 22 tabelas do banco `devorandos` estão criadas por migrations, com as 12 configurações padrão e o administrador inicial.
- O nome da loja vem da configuração `loja.nome`, nunca escrito de forma fixa no código.
- As pastas internas (`config/`, `app/`, `database/`, `storage/`, `docs/`) respondem **404** pelo navegador.
- Bootstrap, Bootstrap Icons, Plus Jakarta Sans e Work Sans carregam **de cópia local**, sem nenhuma requisição a host externo.
- Os tokens do `docs/DESIGN.md` estão em `assets/css/tokens.css`, e `assets/css/app.css` traz a tipografia, os raios 12/24/999px, os chips de status e o layout base.

---

## Controle de versão e backup — **concluído em 06/08/2026**

| Item | Situação |
|---|---|
| Repositório Git | **Inicializado** nesta etapa (o projeto ainda não tinha Git). Ramo principal: `main` |
| `.gitignore` | **Revisado e ampliado**: segredos, chaves, certificados, logs, dumps e backups de banco, temporários, caches, arquivos do sistema operacional e configurações de editor |
| `.gitattributes` | **Criado**: normaliza todo texto para LF no repositório (o servidor é Linux, a máquina de desenvolvimento é Windows) e marca fontes e imagens como binários |
| Conferência de segredos | **Feita antes do commit**, com `git add --dry-run` e `git check-ignore`. Nenhum arquivo sensível entrou |
| Commit desta etapa | `75be980` — "Estrutura inicial do projeto" (71 arquivos) |
| Repositório remoto | `https://github.com/FearDev24/delivery.git` — **privado** (confirmado: responde 404 sem autenticação) |
| Push | **Realizado.** `main` local acompanha `origin/main` |

**Fora do Git, de propósito:** `config/config.php` (credenciais reais), `storage/logs/`, `database/exportado/` e o conteúdo de `uploads/`. As pastas continuam no repositório por meio dos arquivos `.gitkeep` e `.htaccess`, porque a aplicação precisa que elas existam.

**Dentro do Git, de propósito:** `assets/vendor/` e `assets/fonts/`. O FSD 3.4 exige cópia local versionada — como não há Composer, npm nem build step, o que não estiver no Git não existe em produção.

> **Atenção ao publicar na Hostnet:** o `config/config.php` **não vem pelo Git**. Ele precisa ser criado à mão no servidor, a partir do `config/config.exemplo.php`, com as credenciais de produção (Fase 17).

**Rotina a cada fase concluída:** `git add .` → `git commit -m "descreva a alteração"` → `git push`.

---

## Reverificação completa das Fases 0 a 4 — 07/08/2026

Feita a pedido do usuário: **nada declarado funcionando por suposição.** Cada item abaixo foi exercitado de verdade — requisição HTTP real, consulta ao banco, comando de terminal ou leitura de estilo computado no navegador. O protocolo passou a constar no `CLAUDE.md` e vale para todas as fases seguintes.

**Resultado: 1 defeito real encontrado e corrigido, 3 falsos alarmes causados por erro nos próprios testes, 1 observação de ambiente.**

### Fase 0 — insumos

| Verificação | Resultado observado |
|---|---|
| Arquivos presentes e íntegros | Bootstrap 232 KB CSS + 80 KB JS; Bootstrap Icons 87 KB + `.woff2` 134 KB; duas fontes `.woff2` reconhecidas como "Web Open Font Format (Version 2)"; placeholder SVG |
| Referência a host externo em arquivo do sistema | **nenhuma** |
| Insumos servidos pelo Apache | os 4 testados devolveram **200** com o tamanho exato do arquivo em disco |
| Fontes carregadas pelo navegador | `Plus Jakarta Sans loaded`, `Work Sans loaded`, `bootstrap-icons loaded` |
| Recursos de host externo na carga da página | **0** de 9 recursos |

### Fase 1 — estrutura e proteções

| Verificação | Resultado observado |
|---|---|
| 16 caminhos internos pelo navegador | **todos 404** (`config/`, `app/`, `database/`, `storage/`, `docs/`, `.gitignore`, `.gitattributes`, arquivos `.php` internos) |
| Listagem de diretório em `assets/` e `uploads/` | **403**, sem listar conteúdo |
| **Script PHP dentro de `uploads/`** | criado `teste-seguranca.php` com `echo`; resposta **403** e **não executou**. Removido depois |
| **Arquivo `.jpg` com código PHP dentro** | servido como texto puro, **sem interpretar** |
| Guarda `APP_INICIADA` sem o `.htaccess` | 4 arquivos internos chamados direto pelo PHP CLI: **saída vazia** nos quatro |
| Cabeçalhos de segurança | os três presentes em 5 respostas diferentes, inclusive na 404 e em arquivo estático |
| Cookie de sessão | `HttpOnly; SameSite=Lax` |
| **Fuso horário** | `php.ini` está em **Europe/Berlin**; a aplicação devolve **America/Sao_Paulo (-03)**. Prova que o fuso não é herdado do servidor |

### Fase 2 — banco e migrations

| Verificação | Resultado observado |
|---|---|
| `situacao` | 21 migrations, **0 pendentes** |
| `aplicar` de novo | "Nenhuma migration pendente", 0 configurações criadas, administrador preservado |
| Colunas com `CURRENT_TIMESTAMP` | **0** |
| Índices críticos da seção 11.5 | 14 conferidos um a um, **todos presentes** |
| Unicidade global | `uq_usuarios_email (email)` e `uq_taxas_entrega_bairro (bairro, cidade, uf)` |
| **`exportar-sql` importado num banco vazio** | 58 comandos executados. Comparação com o banco de desenvolvimento: **0 diferenças** de coluna (237), **0** de índice (100), **0** de chave estrangeira (18) |
| Migrations e configurações no arquivo | 21 de 21 marcadas como aplicadas, 12 de 12 configurações |
| Segredos no arquivo exportado | **0 usuários**; os 33 `INSERT` são só `configuracoes` e `migrations`. A única ocorrência de "senha_hash" é a definição da coluna |

### Fase 3 — MVC, roteamento e telas de erro

| Verificação | Resultado observado |
|---|---|
| Rotas declaradas | `/`, `/cardapio`, `/index.php?rota=cardapio`, `/cardapio/` e `///cardapio//` → **200** |
| Rotas e variações inválidas | `/CARDAPIO`, `/cardapio/xyz`, `/rota-inexistente`, `/../config/config.php` → **404** |
| Método errado | `POST /cardapio` → **404** |
| Separação MVC medida no código | 0 views com SQL, 0 views abrindo banco, 0 controllers com HTML, 0 controllers com SQL |
| **Tela 500 com o banco derrubado** | 500 renderizou com código de referência; o mesmo código apareceu no arquivo de contingência com os 10 campos da seção 19.1 |
| **Tela 500 em `APP_ENV = 'producao'`** | mensagem genérica; **0 ocorrências** de caminho, `SQLSTATE`, `PDO` ou pilha na resposta |
| Estados de tela | cardápio vazio, 403, 404 e 500 renderizando |
| Ordem das folhas de estilo nos 3 layouts | **4 de 4** em cada, na ordem do FSD 3.4 |

### Fase 4 — autenticação

| Verificação | Resultado observado |
|---|---|
| CSRF ausente, falso e válido | 403, 403 e 200 |
| `GET /sair` e `GET /admin/sair` | **404** (alteração de estado só por POST) |
| Validação do cadastro | 7 campos inválidos → **7 mensagens**, inclusive CPF com dígito verificador errado e data futura |
| Gravação do cadastro | telefone e CPF só com dígitos; senha em hash `$2y$` de 60 caracteres; `password_verify` confere; `criado_por` = próprio id |
| E-mail duplicado | "Este e-mail já está cadastrado." |
| **Formulário reexibido após erro** | **DEFEITO ENCONTRADO** — voltava vazio. Corrigido (ver `docs/ERROS.md`). Agora volta preenchido e escapado: `"` vira `&quot;` e `<b>` vira `&lt;b&gt;`, sem quebrar o atributo |
| Senha errada × e-mail inexistente | **mensagem idêntica** nos dois casos |
| Identificador de sessão | **muda** no login |
| Logout | sessão encerrada |
| **Bloqueio por tentativas** | 5ª tentativa ainda genérica, **6ª vira bloqueio**; a senha **correta** também passa a ser recusada |
| Cliente na tela administrativa | recusado com a mensagem genérica |
| Cliente logado acessando `/admin` | redirecionado ao login administrativo |
| **Senha provisória** | login → troca; `/admin` bloqueado até trocar; senha fraca recusada; após a troca `/admin` abre e `/trocar-senha` vira 404 |
| Recuperação: conta existente × inexistente | **mesmo HTTP, mesmo redirecionamento, mesma mensagem**; só a existente gerou link |
| Token | 64 caracteres (32 bytes); **não está em claro no banco**, é o SHA-256; validade gravada de **exatamente 2,0 horas**; `usado_em` marcado |
| Link usado duas vezes / token inventado | ambos recusados |
| Senha nova × antiga após redefinição | nova funciona, antiga não |
| **Troca de senha com 2 sessões abertas** | **as duas** caíram |
| **Cliente bloqueado** | sessão cai na requisição seguinte; novo login recusado com o aviso de bloqueio |
| **Inatividade (limite em 1 min)** | sem requisições: caiu aos 75 s. Com navegação aos 40 s: **continuava ativa** aos 80 s — a atividade renova o prazo, como o FSD 15.6 exige |
| **XSS com sessão autenticada** | nome `<img src=x onerror=...><script>alert(2)</script>` sai como `&lt;img...`; 0 tags abertas, 0 atributos `onerror` reais |
| Log de segurança | 7 eventos distintos gravados: `LOGIN_INVALIDO` (15), `LOGIN_SUCESSO` (22), `LOGIN_BLOQUEIO_TENTATIVAS` (8), `LOGIN_USUARIO_BLOQUEADO` (2), `ACESSO_NEGADO` (10), `SENHA_RECUPERACAO_SOLICITADA` (4), `SENHA_REDEFINIDA` (2) |

### Aderência ao design, medida no navegador

Valores de estilo **computados** na tela de login, não lidos do arquivo CSS:

| Token | Valor aplicado |
|---|---|
| `--cor-primary` | `#bb001b` → botão em `rgb(187, 0, 27)` — o valor do YAML, não o `#EA1D2C` do texto |
| `--cor-surface` | `#fbf9f8` → fundo em `rgb(251, 249, 248)` |
| Raio do botão | **12px** |
| Raio do cartão grande | **24px** |
| Fonte dos títulos | `Plus Jakarta Sans` |
| Fonte do texto | `Work Sans` |

### O que NÃO foi testado, e por quê

- **`Permissao::exigirPropriedade()`** — o método existe, mas nenhuma rota atual recebe identificador de registro do cliente. Só poderá ser exercitado nas Fases 6 e 10 (pedido, endereço, avaliação).
- **8 eventos do log de segurança** — `CLIENTE_BLOQUEADO`, `CLIENTE_DESBLOQUEADO`, `PEDIDO_CANCELADO`, `PAGAMENTO_CONFIRMADO`, `PRECO_ALTERADO`, `CONFIGURACAO_ALTERADA`, `REGISTRO_EXCLUIDO` e `REGISTRO_RESTAURADO` dependem de telas das Fases 8 a 13.
- **Envio real de e-mail por `mail()`** — o XAMPP não tem servidor de e-mail. Em desenvolvimento o link vai para o arquivo, que foi testado. O envio de verdade só poderá ser verificado na hospedagem (Fase 17).
- **`migrar.php reverter`** — não foi reexecutado nesta rodada para não derrubar as tabelas com dados de teste. Foi testado na Fase 2.

### Observação de ambiente para a Fase 15

O Apache do XAMPP anuncia a própria versão no cabeçalho `Server` e no rodapé das páginas de erro dele: `Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.0.30`. Não é configuração do sistema, e sim do servidor (`ServerTokens` e `ServerSignature`). Fica anotado para a revisão de segurança e para o deploy.

---

## Fases

### ✅ Fase 0 — Insumos externos (Etapa 0 do FSD) — **concluída**

- [x] Bootstrap 5.3.8 (CSS + JS bundle minificados) em `assets/vendor/bootstrap/`
- [x] Bootstrap Icons 1.13.1 (CSS + `.woff2`/`.woff`) em `assets/vendor/bootstrap-icons/`, com os caminhos apontando só para arquivos locais
- [x] Plus Jakarta Sans e Work Sans (`.woff2` variáveis, subconjuntos latin e latin-ext) em `assets/fonts/`
- [x] Imagem placeholder em `assets/img/placeholder.svg`, nas cores do design
- [x] Verificado: nenhuma referência a host externo em tempo de execução

### ✅ Fase 1 — Estrutura base (Etapa 1 do FSD) — **concluída**

- [x] Estrutura de pastas da seção 5.2 do FSD
- [x] `index.php` com `APP_INICIADA`, configuração, fuso horário, cabeçalhos de segurança e sessão
- [x] `config/config.exemplo.php` versionado e `config/config.php` real (não versionado)
- [x] `.htaccess` da raiz com roteamento, `Options -Indexes` e cabeçalhos de segurança
- [x] `.htaccess` de bloqueio (resposta 404) em `config/`, `app/`, `database/`, `database/migrations/`, `database/exportado/`, `storage/`, `storage/logs/` e `docs/`
- [x] `.htaccess` de `uploads/` bloqueando execução de scripts e servindo apenas imagens
- [x] Verificação de `APP_INICIADA` em todo arquivo PHP interno criado
- [x] `app/Helpers/url.php` com URL base dinâmica, compatível com qualquer subpasta
- [x] `assets/css/tokens.css` e `assets/css/app.css`
- [x] `.gitignore` protegendo `config/config.php`, `storage/logs/`, `database/exportado/` e `uploads/`

**Verificações executadas em 06/08/2026:**

| Verificação | Resultado |
|---|---|
| `http://localhost/SistemaDelivery/` | 200, página de verificação com os 8 itens em OK |
| `config/config.php`, `app/`, `database/`, `storage/logs/`, `docs/`, `docs/FSD.md` | 404 |
| `assets/` e fontes locais | 200 |
| Fuso horário da aplicação | `-03` (America/Sao_Paulo), independente do servidor |
| Requisições a host externo | nenhuma |

**Reverificação em 07/08/2026 (ambiente local):**

| Verificação | Resultado |
|---|---|
| `http://localhost/SistemaDelivery/` | **200**, os 8 itens da Etapa 1 em OK |
| Requisições externas na carga da página | **nenhuma** — 9 recursos, todos locais |
| `config/config.php`, `app/Helpers/url.php`, `database/migrations/`, `storage/logs/`, `docs/`, `docs/FSD.md`, `.gitignore` | **404** |
| `uploads/` (listagem de diretório) | **403** |
| `assets/css/app.css` | **200** |
| Cabeçalhos de segurança na resposta | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` presentes |
| Cookie de sessão | `PHPSESSID` com `HttpOnly` |
| Fuso da aplicação | `07/08/2026 (-03)` |
| Chips de status renderizando com os tokens do design | OK (6 status) |

**Correção aplicada em 07/08/2026:** `index.php` não definia `session.use_strict_mode`, exigido pelo FSD 15.6 ("as configurações de sessão devem ser definidas pelo código da aplicação, não dependendo do `php.ini` da hospedagem"). Sem ele, o PHP aceita identificador de sessão inventado pelo navegador, abrindo caminho para fixação de sessão. Agora é definido junto com `cookie_httponly` e `cookie_secure`.

### ✅ Fase 2 — Banco de dados e migrations (Etapa 2 do FSD) — **concluída em 07/08/2026**

- [x] `database/migrar.php` com recusa de execução por web (`PHP_SAPI !== 'cli'` antes de tudo)
- [x] Comandos `aplicar`, `situacao`, `reverter`, `exportar-sql`
- [x] Tabela de controle `migrations`, criada pelo próprio executor
- [x] 21 migrations na ordem da seção 11.4, todas com `up` e `down`
- [x] Campos de auditoria e soft delete nas entidades das seções 17.1 e 18.1
- [x] Índices da seção 11.5
- [x] Seeds: administrador inicial com senha provisória e as 12 configurações padrão

**Verificações executadas em 07/08/2026:**

| Verificação | Resultado |
|---|---|
| `situacao` antes de aplicar | 21 pendentes |
| `aplicar` | 22 tabelas criadas (21 + `migrations`) |
| 2ª e 3ª execução de `aplicar` | "Nenhuma migration pendente", 0 configurações criadas, administrador preservado |
| Colunas com `CURRENT_TIMESTAMP` | **0** — todas as datas vêm do PHP (FSD 20.3) |
| Engine e collation | 100% InnoDB / `utf8mb4_unicode_ci` |
| Colunas monetárias | todas `DECIMAL`; a única exceção é `configuracoes.valor`, que é TEXT por definição do FSD |
| Índices da seção 11.5 | todos presentes |
| Chaves estrangeiras | 18, com `ON UPDATE CASCADE` e `RESTRICT`/`CASCADE` conforme o FSD |
| `reverter` | derrubou as 21 tabelas na ordem inversa, sobrando só `migrations` |
| `aplicar` depois do `reverter` | recriou tudo, 22 tabelas de volta |
| `exportar-sql` | arquivo gerado sem tocar no banco |
| **Importação do SQL exportado em banco vazio** | **0 diferenças** de coluna, de índice e de chave estrangeira contra o banco de desenvolvimento; 21 migrations já marcadas como aplicadas; 12 configurações; **0 usuários** |
| Segredos no arquivo exportado | nenhum: sem credenciais e sem `INSERT` em `usuarios` |
| `database/migrar.php`, `migrations/`, `seeds/`, `exportado/` pelo navegador | **404** |
| Arquivo `.sql` gerado no Git | ignorado por `*.sql` |

### ✅ Fase 3 — Infraestrutura MVC e roteamento (Etapa 3 do FSD) — **concluída em 07/08/2026**

- [x] `app/Core/`: `Autoload.php`, `Banco.php` (PDO), `Modelo.php`, `Visao.php`, `Controlador.php`, `Roteador.php`, `ErroHttp.php` e `TratadorErros.php`
- [x] Autoload próprio, sem Composer: o namespace `App\` espelha a pasta `app/`
- [x] Tabela de rotas em `app/rotas.php` — rota não declarada responde 404
- [x] Layout base (`app/Views/layouts/publico.php`) e layout enxuto para erros (`minimo.php`), com as 4 folhas de estilo na ordem obrigatória do FSD 3.4
- [x] Parciais: cabeçalho, rodapé e corpo compartilhado das telas de erro
- [x] Telas de erro 403, 404 e 500 (tela A21), genéricas
- [x] Rotas públicas: home (T01, versão da fase) e cardápio no estado vazio (T02)
- [x] `app/Models/Configuracao.php` — leitura de `configuracoes` com valor padrão de fallback (FSD 9.7). É o que faz o nome da loja vir de `loja.nome` e nunca ficar fixo no código
- [x] `index.php` passou a rotear; a página temporária de verificação da Fase 1 foi removida
- [x] CSS do layout base acrescentado a `assets/css/app.css`, com os tokens do design

**Verificações executadas em 07/08/2026:**

| Verificação | Resultado |
|---|---|
| Sintaxe de todos os arquivos PHP | sem erros |
| `/` e `/cardapio` | **200**, layout base aplicado, nome da loja vindo de `loja.nome` |
| `/index.php?rota=cardapio` (sem `mod_rewrite`) | **200** — mesma tela |
| `/cardapio/` e `///cardapio//` | **200** — rota normalizada |
| `/rota-que-nao-existe` | **404** com a tela do sistema |
| `/app/Core/Roteador.php` | **404** |
| Erro forçado numa rota de teste | **500** com a tela do sistema e código de referência |
| Arquivo de contingência `storage/logs/erros-2026-08.log` | criado, com os 10 campos da seção 19.1 e o mesmo código de referência da tela |
| 403 e 404 gravam no log de erros? | **não** — são respostas previstas, não defeito (o log de segurança entra na Fase 14) |
| Tela 500 com `APP_ENV = 'producao'` | mensagem genérica, **0 ocorrências** de caminho, pilha ou mensagem de exceção |
| Banco derrubado de propósito | tela 500 renderizou normalmente, com o nome da loja vindo do valor padrão; nada de `SQLSTATE` ou `PDO` na resposta |
| SQL em views / HTML em controllers / banco em views | **nenhuma ocorrência** |
| Guarda `APP_INICIADA` nos arquivos internos | presente em todos |
| Parâmetro posicional no Model | **recusado** com exceção (FSD 24.3) |
| Cabeçalhos de segurança | os três presentes |
| Console do navegador / requisições externas | sem erros; apenas recursos locais |
| Responsividade em 375px | cabeçalho, cartões e rodapé sem quebra |

### ✅ Fase 4 — Autenticação (Etapa 4 do FSD) — **concluída em 07/08/2026**

- [x] `app/Core/`: `Csrf.php`, `Validador.php`, `Autenticacao.php`, `Permissao.php` e `Registrador.php`
- [x] `app/Models/`: `Usuario.php`, `TentativaLogin.php` e `TokenRecuperacaoSenha.php`
- [x] Telas T05 (cadastro), T06 (login), T07 (solicitar recuperação), T08 (redefinir senha) e A01 (login administrativo)
- [x] Tela de troca obrigatória da senha provisória
- [x] Senha com `password_hash`; validações da seção 14.1, inclusive dígito verificador do CPF
- [x] Sessões de cliente e de administrador em espaços separados (FSD 15.9)
- [x] Identificador de sessão regenerado no login e `session.use_strict_mode` ligado
- [x] Bloqueio por tentativas, contando por e-mail **e** por IP, com os parâmetros de `configuracoes`
- [x] Token de recuperação: 32 bytes aleatórios, guardado só como hash SHA-256, validade de 2 horas, uso único
- [x] Encerramento por inatividade, com o tempo vindo das configurações
- [x] Cliente bloqueado perde a sessão na requisição seguinte; troca de senha derruba as sessões antigas
- [x] CSRF em todos os formulários que alteram dados; ações de alteração só por POST
- [x] Log de segurança gravando em `logs_seguranca`

**Verificações executadas em 07/08/2026:**

| Verificação | Resultado |
|---|---|
| Validação do cadastro (7 campos inválidos de uma vez) | 7 mensagens corretas, inclusive CPF com dígito verificador errado e data futura |
| Cadastro válido | usuário criado, telefone e CPF gravados só com dígitos, senha em `bcrypt` (60 caracteres), `criado_por` apontando para o próprio usuário |
| E-mail já cadastrado | "Este e-mail já está cadastrado." |
| Login com senha errada × e-mail inexistente | **mensagem idêntica** nos dois casos |
| Identificador de sessão antes/depois do login | **trocado** |
| Cookie de sessão | `HttpOnly` e `SameSite=Lax` |
| Bloqueio por tentativas | disparou ao atingir 5 falhas na janela; a senha **correta** também passou a ser recusada |
| Login de cliente na tela administrativa | recusado com a mensagem genérica, registrado como `ACESSO_NEGADO` |
| Admin com senha provisória | login redireciona para a troca; `/admin` também redireciona até a senha ser trocada |
| Depois da troca | `/admin` abre normalmente |
| Recuperação: e-mail inexistente × existente | **mesma mensagem, mesmo redirecionamento** |
| Link gravado no arquivo de desenvolvimento | `storage/logs/recuperacao-senha-2026-08.log`, com o link completo |
| Token inválido / usado duas vezes | ambos caem no mesmo estado: "Este link não é mais válido" |
| Login com a senha nova × senha antiga | nova funciona; antiga é recusada |
| Duas sessões abertas + troca de senha por fora | **as duas** foram encerradas |
| Cliente bloqueado com sessão ativa | sessão encerrada na requisição seguinte; novo login recusado com a mensagem de bloqueio |
| Sessão de cliente acessando `/admin` | redirecionada para o login administrativo |
| Sessão de administrador na área pública | continua deslogada como cliente (espaços separados) |
| Inatividade (limite ajustado para 1 minuto) | sessão encerrada após 70 segundos |
| POST sem token CSRF | **403** e registro no log de segurança |
| GET numa rota que só aceita POST | **404** |
| Nome de usuário com `<script>` | escapado; **0** ocorrências executáveis na página |
| `logs_seguranca` | `LOGIN_INVALIDO`, `LOGIN_SUCESSO`, `LOGIN_BLOQUEIO_TENTATIVAS`, `LOGIN_USUARIO_BLOQUEADO`, `ACESSO_NEGADO`, `SENHA_RECUPERACAO_SOLICITADA` e `SENHA_REDEFINIDA` gravados |

**Contas de teste no banco local** (criadas para verificar a fase — apagar antes de qualquer publicação):

| Perfil | E-mail | Senha |
|---|---|---|
| Cliente | `maria.teste@exemplo.com.br` | `cliente1234` |
| Administrador | `teste.admin@exemplo.com.br` | `admin12345` |

> O administrador original (`admin@devorandos.local`, id 1) continua com a senha provisória gerada na Fase 2. Se ela tiver sido perdida, defina uma nova pela linha de comando — o sistema exige a troca no primeiro acesso de qualquer forma.

### ✅ Fase 5 — Cardápio e produtos (Etapa 5 do FSD) — **concluída em 07/08/2026**

- [x] `app/Core/Upload.php` — tipo real por `finfo_file`, nome gerado pelo sistema, 2 MB, só JPG/PNG/WebP
- [x] `app/Core/Auditoria.php` — autor sempre da sessão, nunca do formulário
- [x] `app/Models/`: `CategoriaProduto.php`, `Produto.php`, `Adicional.php`
- [x] Telas A06 (categorias), A07 (produtos, com filtros) e A08 (adicionais), cada uma com listagem, formulário, ativar/desativar e exclusão lógica
- [x] Telas T02 (cardápio com chips, busca e agrupamento por categoria) e T03 (detalhe do produto)
- [x] Vínculo produto ↔ adicionais, regravado em transação
- [x] `app/Helpers/formato.php` — `moeda()` e `data_br()`, ponto único de formatação
- [x] Menu administrativo com Categorias, Produtos e Adicionais

**Verificações executadas em 07/08/2026** (50 checagens, todas com requisição HTTP real):

| Verificação | Resultado observado |
|---|---|
| 12 rotas novas sem sessão administrativa | **todas** redirecionam ao login administrativo, inclusive os POST |
| `/produto` sem id e com id inexistente | **404** |
| **Upload: arquivo PHP com extensão `.jpg`** | **recusado** — "Envie uma imagem em JPG, PNG ou WebP". Produto não criado, **nada gravado no disco** |
| **Upload: arquivo de texto com extensão `.jpg` e `Content-Type: image/jpeg`** | **recusado** pelo mesmo caminho — a extensão e o cabeçalho do navegador não são consultados |
| **Upload: PNG válido de 3 MB** | **recusado** — "A imagem precisa ter no máximo 2 MB" |
| Upload: PNG e JPG válidos | aceitos, gravados com nome de 32 caracteres hexadecimais gerado pelo sistema |
| `finfo` testado direto na classe | `text/x-php` e `text/plain` recusados; `image/png` e `image/jpeg` aceitos |
| **Substituição de imagem** | arquivo anterior **apagado do disco**; ficou 1 arquivo, servido por HTTP com **200** |
| Preço promocional maior, igual ao preço, e preço zero | os três **recusados** com a mensagem correta |
| Categoria inexistente no formulário de produto | recusada — "Escolha uma categoria ativa" |
| Preço com vírgula (`4,50`) e preço zero em adicional | gravados como `4.50` e `0.00` |
| Nome de categoria duplicado | recusado |
| **Categoria com produtos disponíveis** | exclusão **bloqueada** com aviso; categoria vazia é excluída normalmente |
| Exclusão lógica de produto | some do cardápio, detalhe responde **404**, registro **permanece** no banco |
| Adicional desativado | deixa de ser oferecido no detalhe do produto |
| Cardápio público | 3 produtos em 2 grupos, chips de categoria, preço original riscado e promocional em destaque |
| Produto indisponível | continua no cardápio, com o texto "Indisponível no momento" |
| Produto sem foto | recebe o placeholder do sistema |
| Filtros e busca | categoria, texto, e `%` na busca **não** traz o cardápio inteiro (curinga escapado) |
| Categoria inexistente na URL | ignorada, mostra o cardápio completo |
| Acentuação de ponta a ponta | "Pão, hambúrguer… Ação" gravado e exibido íntegro; `&` e `<b>` escapados |
| **XSS no nome do produto** em 3 telas (cardápio, detalhe e admin) | **0** scripts executáveis e **0** atributos `onerror` ativos nas três |
| `PRECO_ALTERADO` no log de segurança | registrado: "preço 32,00 -> 35,00; promocional 27,90 -> nenhum" |
| `REGISTRO_EXCLUIDO` no log de segurança | registrado para produto e para categoria |
| Auditoria | `criado_por` = id do administrador da sessão; datas no fuso da aplicação |
| Estilo medido no navegador | chip com raio **9999px**, preço original com `line-through`, promocional em `rgb(187, 0, 27)` |
| Imagem enviada, carregada pelo navegador | `naturalWidth > 0` — a foto renderiza de verdade |
| Console e rede do navegador | **sem erros**; 12 recursos, **todos locais** |

**Cardápio de demonstração deixado no banco** (apagar antes de publicar):

| Categoria | Produto | Preço | Observação |
|---|---|---|---|
| Lanches | X-Salada Especial | R$ 35,00 → **R$ 29,90** | com foto e 2 adicionais |
| Lanches | X-Bacon | R$ 29,00 | 1 adicional |
| Bebidas | Refrigerante lata | R$ 6,00 | indisponível, sem foto |

Adicionais: Bacon (R$ 4,50), Queijo extra (R$ 3,00) e Molho da casa (R$ 0,00).

**O que não foi testado nesta fase, e por quê:**

- **Captura de tela do navegador** — o painel de visualização não estava sendo exibido nesta rodada. A conferência visual foi feita lendo o DOM e os **estilos computados**, que é uma medida mais objetiva, mas não substitui olhar a tela. Vale conferir a olho.
- **Upload de WebP** — o formato está na lista aceita e o caminho de validação é o mesmo do JPG e do PNG, mas não havia um arquivo WebP à mão para exercitar.
- **Restauração de registro excluído** — o FSD 18.5 prevê, mas a tela ainda não existe. Os dois registros excluídos nos testes foram restaurados direto no banco.

### ✅ Fase 6 — Carrinho, checkout e pedido (Etapa 6 do FSD) — **concluída em 09/08/2026**

- [x] Carrinho em sessão, guardando **identificador e quantidade, nunca preço**
- [x] `app/Core/CalculadoraPedido.php` — serviço único que transforma carrinho em valores
- [x] `app/Core/HorarioFuncionamento.php` — loja aberta agora, tratando intervalo que cruza a meia-noite
- [x] `app/Core/StatusPedido.php` — máquina de estados da seção 14.7
- [x] `app/Core/Carrinho.php` — itens na sessão, com agrupamento de itens idênticos
- [x] Models `Pedido`, `Endereco`, `TaxaEntrega` e `HorarioFuncionamento`
- [x] Checkout com as 8 validações do fluxo F05, na ordem, todas no servidor
- [x] Gravação transacional com cópia histórica
- [x] Telas T04 (carrinho), T11 (endereço), T12 (checkout) e T13 (confirmação)

**Verificações executadas em 09/08/2026 — 43 no total, todas aprovadas:**

*Caminho feliz (22 verificações):* pedido com 2 produtos, 2 adicionais e observações; subtotal 103,80 + taxa 8,00 = 111,80; preço promocional aplicado (29,90 em vez de 35,00); status inicial `recebido`; pagamento `pendente`; `impresso = 0`; `concluido_em` nulo; contato e endereço copiados; autoria do cliente; carrinho esvaziado só depois da transação; **alterar o preço do produto depois não mudou o pedido gravado**.

*Caminhos de falha (20 verificações):*

| Cenário testado | Resultado |
|---|---|
| POST sem token CSRF | 403 |
| Token CSRF adulterado | 403 |
| GET em rota POST | 404 |
| Visitante no checkout | mandado ao login, nenhum pedido criado |
| **Preço forjado no POST** (`subtotal=0.01`) | **ignorado — gravou 29,90** |
| Adicional não vinculado ao produto | não cobrado |
| Produto indisponível | recusado |
| Abaixo do valor mínimo | recusado, com quanto falta |
| Loja fechada | recusado, com o horário de hoje |
| Bairro desativado | recusado |
| Endereço de outro cliente | recusado |
| Forma de pagamento fora da lista | recusada |
| Tipo de entrega fora da lista | recusado |
| Confirmação de pedido alheio | 404 |
| Carrinho vazio | nenhum pedido |

*Atomicidade (1 verificação):* a tabela `pedido_item_adicionais` foi renomeada para forçar erro no meio da gravação. Resultado: **nenhuma linha parcial ficou em `pedidos` nem em `pedido_itens`** — a transação desfez tudo.

*Interface:* XSS em observação de item escapado (`<script>` exibido como texto, zero scripts injetados); zero requisições a host externo nas 6 telas; tokens do design aplicados (total em `#bb001b`, Plus Jakarta Sans, chip em pílula 9999px, cartão 12px); sem rolagem horizontal em 375px e em 1265px.

### ✅ Fase 7 — Painel administrativo de pedidos (Etapa 7 do FSD) — **concluída em 09/08/2026**

- [x] Tela A03 (painel) com filtros por status, período e cliente
- [x] Rota interna de verificação de novos pedidos, autenticada e restrita ao administrador
- [x] Verificação periódica no navegador, no intervalo de `painel.intervalo_verificacao_seg`
- [x] Tela A05 (comanda) em cupom térmico, na largura configurada, sem cor
- [x] Impressão automática ao detectar pedido novo, com contingência de abertura
- [x] Reimpressão manual sempre disponível
- [x] Tela A04 (detalhe) com avanço de status pela máquina de estados
- [x] Ajuste do tempo estimado

**Verificações executadas em 09/08/2026 — 64 automatizadas, todas aprovadas, mais 6 no navegador.**

*Proteção de rota (5):* painel sem sessão redireciona ao login; cliente logado não entra; rota interna sem sessão responde **401 em JSON**; cliente não acessa a rota interna.

*Verificação periódica (4):* sem novidade devolve `quantidade: 0`; com dois pedidos devolve `2`; a resposta traz **somente `quantidade` e `ids`**; nenhum dado do cliente vaza na resposta.

*Comanda (13):* número, nome, telefone, endereço, adicional, observação do item, observação geral e total presentes; largura de 80 mm aplicada; **não carrega o CSS do site**; **não tem menu**; retirada indica "RETIRADA NO LOCAL" e omite a taxa; pedido inexistente responde 404.

*Impressão (8):* nasce não impresso; marcar sem CSRF é recusado (403); com CSRF funciona; grava `impresso`, `impresso_em` e contador; **reimpressão incrementa o contador sem mudar a data da primeira impressão**.

*Máquina de estados (13):*

| Transição testada | Resultado |
|---|---|
| `recebido` → `em_preparo` | permitida, "Status atualizado." |
| `em_preparo` → `entregue` (pulando etapa) | **recusada**, "Transição de status não permitida." |
| `em_preparo` → `retirado` num pedido de **entrega** | recusada |
| `em_preparo` → `saiu_entrega` → `entregue` | permitida; `concluido_em` preenchido |
| Estado terminal → qualquer coisa | recusado |
| Retirada: `em_preparo` → `retirado` | permitida |
| Qualquer → `cancelado` | **recusado nesta fase** (é da Fase 8) |
| Status inventado (`voando`) | recusado |
| Avanço sem CSRF | 403 |

*Filtros (6):* por status, por cliente, por período; status e data inválidos são descartados sem quebrar; filtro sem resultado mostra o estado vazio.

*Escape (2):* `<script>` em observação sai escapado na comanda e no detalhe.

*Navegador (6):* comanda renderizada em cupom monoespaçado monocromático; painel e detalhe com os tokens do design; **verificação periódica disparando exatamente a cada 10 s** (mínimo do FSD); **queda de sessão faz aparecer o aviso e a fila carregada continua na tela**; sem rolagem horizontal em 375 px no painel e no detalhe.

### ✅ Fase 8 — Cancelamento, pagamento e WhatsApp (Etapa 8 do FSD) — **concluída em 09/08/2026**

- [x] Cancelamento pelo cliente, só em "Recebido", com motivo opcional
- [x] Cancelamento pelo administrador, até "Saiu para entrega", com motivo opcional
- [x] Confirmação manual de pagamento, exclusiva do administrador
- [x] Observação interna do pedido
- [x] Link do WhatsApp nas duas pontas (F11), em `app/Helpers/whatsapp.php`
- [x] Eventos `PEDIDO_CANCELADO` e `PAGAMENTO_CONFIRMADO` no log de segurança

**Verificações executadas em 09/08/2026 — 53 nesta fase, todas aprovadas, mais 84 de regressão das Fases 6 e 7.**

*Cancelamento pelo cliente (14):* botão aparece em "Recebido" e some depois; sem CSRF é 403; grava data, autor, **perfil do autor** e motivo; `concluido_em` continua nulo; log de segurança gravado com entidade e registro; cancelar duas vezes é recusado.

*Regras por perfil e status (8):*

| Situação | Cliente | Administrador |
|---|---|---|
| `recebido` | ✅ cancela | ✅ cancela |
| `em_preparo` | ❌ recusado | ✅ cancela |
| `saiu_entrega` | ❌ recusado | ✅ cancela |
| `entregue` / `retirado` | ❌ recusado | ❌ recusado |
| Pedido de outro cliente | ❌ **404** | — |

*Confirmação de pagamento (12):* sem CSRF é 403; grava situação, data e autor; log gravado; **confirmar duas vezes é recusado e a data da primeira não muda**; pedido cancelado não aceita confirmação e nem oferece o botão; cliente não consegue confirmar.

*Observação interna (3):* gravada; **não vai para a comanda**; **não aparece ao cliente**.

*WhatsApp (6):* link para o cliente com **DDI 55 acrescentado** ao telefone de 11 dígitos; link para a loja usando o número configurado; `rel="noopener noreferrer"`; mensagem acompanha a situação do pedido; sem número configurado, o botão some.

*Faturamento (3):* nenhum pedido cancelado tem `concluido_em`, então cancelado nunca entra nas vendas.

*Navegador:* detalhe do pedido com os seis cartões de ação; cancelamento pela tela do cliente funcionando de ponta a ponta; sem rolagem horizontal.
### ✅ Fase 9 — Promoções e banners (Etapa 9 do FSD) — **concluída em 09/08/2026**

- [x] Tela A09 (banners) com upload, ordem, ativar/desativar e exclusão lógica
- [x] Carrossel na home com os banners ativos, na ordem definida, sem expiração automática
- [x] Preço promocional no cardápio, com o valor original riscado (reverificado)
- [x] Home completa: logo, aberto/fechado com o horário do dia e contato por WhatsApp

**Verificações executadas em 09/08/2026 — 50 nesta fase, todas aprovadas, mais 137 de regressão das Fases 6, 7 e 8.**

*Proteção (4):* sem sessão redireciona ao login; cliente logado não entra; administrador entra; estado vazio explica para que serve o carrossel.

*Upload (11):* imagem gravada com **nome gerado pelo sistema**, nunca o nome enviado; arquivo existe no disco; auditoria preenchida; cadastro sem imagem é recusado; título curto é recusado; **arquivo que não é imagem de verdade é recusado mesmo com extensão `.png`**; sem CSRF é 403.

*Carrossel (8):* não aparece quando não há banner ativo; aparece com banner ativo; **título vira o texto alternativo da imagem**; um só banner não mostra setas nem indicadores; dois banners mostram os dois; **a ordem do administrador é respeitada**.

*Ativar, editar e excluir (13):* desativar tira do carrossel e manter na listagem; reativar devolve; editar sem enviar imagem **mantém a atual**; **trocar a imagem apaga a antiga do disco** (FSD 21.5); exclusão lógica marca `excluido_em` e autor, some da listagem e do carrossel, grava `REGISTRO_EXCLUIDO` no log, e **NÃO apaga a imagem do disco**, para permitir restauração; editar banner excluído responde 404.

*Preço promocional (4):* cardápio e detalhe do produto mostram o valor original riscado e o promocional.

*Escape (2):* título com `<script>` sai escapado na home e na listagem.

*Navegador:* carrossel com raio de 24px do design, imagens carregando, ordem correta; no celular a proporção muda de 3/1 para 16/9 e não há rolagem horizontal; a home mostra "Aberto agora" com o horário do dia.

### ✅ Fase 10 — Meus pedidos, avaliação e perfil (Etapa 10 do FSD) — **concluída em 10/08/2026**

- [x] T14 (meus pedidos) com filtros por status e período
- [x] T15 (detalhe) com linha do tempo, aviso de que não atualiza sozinha e botão de atualizar
- [x] T16 (avaliação) com nota de 1 a 5 e comentário opcional
- [x] T09 (minha conta) com dados cadastrais e troca de senha exigindo a senha atual
- [x] T10 e T11 (endereços) completos: editar, excluir e trocar o principal
- [x] Menu do cliente conforme a seção 16.2

**Verificações executadas em 10/08/2026 — 70 nesta fase, todas aprovadas, mais 187 de regressão das Fases 6 a 9.**

*Endereços (13):* o primeiro vira principal sozinho; o segundo não; trocar o principal deixa **exatamente um**; editar funciona; **excluir o principal transfere o papel** para o que sobrou; com um endereço só, o botão de excluir não aparece.

*Isolamento entre clientes (8):*

| Tentativa com registro de outro cliente | Resultado |
|---|---|
| Editar endereço alheio | **404** |
| Excluir endereço alheio | nada acontece |
| Tornar principal endereço alheio | nada acontece, e o próprio principal não muda |
| Ver pedido alheio | **404** |
| Avaliar pedido alheio | **404** |
| Pedido alheio na listagem | não aparece |

*Meus pedidos (8):* estado vazio; listagem; filtros por status e período; filtros inválidos descartados sem quebrar.

*Detalhe (8):* linha do tempo com **3 etapas na retirada e 4 na entrega**; aviso de que a tela não se atualiza sozinha; botão de atualizar; cancelar só em "Recebido"; avaliar só quando concluído.

*Avaliação (17):* pedido não concluído é recusado **na tela e no servidor**; nota fora de 1 a 5 recusada; sem CSRF é 403; grava nota, comentário e vínculo com o cliente; **segunda avaliação recusada**; e o **cliente não volta a ver o próprio comentário** depois de enviar (FSD 8.2).

*Minha conta (9):* nome e telefone atualizados com autoria do próprio cliente; nome curto e telefone curto recusados; **e-mail e perfil forjados no POST são ignorados**.

*Troca de senha (7):* senha atual errada impede; confirmação divergente impede; troca funciona; **a sessão do próprio cliente continua válida** depois da troca; log `SENHA_REDEFINIDA` gravado.

*Navegador:* três pedidos em estados diferentes na lista; linha do tempo marcando as etapas cumpridas em `#bb001b` e a pendente em cinza; notas da avaliação como rádios de verdade, acessíveis por teclado; e-mail desabilitado na conta; sem rolagem horizontal em 375px nas seis telas.

### ✅ Fase 11 — Estoque, financeiro e faturamento (Etapa 11 do FSD) — **concluída em 10/08/2026**

- [x] A10 (estoque manual) com ajuste rápido de quantidade na própria listagem
- [x] A11 (categorias de despesa) e A12 (despesas) com filtros e total do período
- [x] A13 (faturamento) com vendas, despesas, resultado, ticket médio e divisão do pagamento
- [x] A02 (dashboard) com sete indicadores do dia em duas consultas agregadas
- [x] `Validador::dataValida()` compartilhado, no lugar de três cópias

**Verificações executadas em 10/08/2026 — 60 nesta fase, todas aprovadas, mais 257 de regressão das Fases 6 a 10.**

*Proteção (6):* as cinco rotas novas recusam visitante; cliente autenticado não entra no faturamento.

*Estoque (14):* a tela **avisa que o controle é manual**; quantidade com vírgula aceita (12,750); **zero é válido** (item em falta); negativo recusado; ajuste rápido funciona e exige CSRF; busca por nome; exclusão lógica some da listagem.

*Categorias de despesa (4):* nome duplicado recusado com mensagem clara; categoria inativa some do formulário de despesa.

*Despesas (11):* valor com vírgula convertido; **data retroativa aceita** (é a data da despesa, não a do lançamento); valor zero, categoria inexistente e data inexistente (31/02) recusados; total do período filtrado bate com as linhas; **categoria com despesas não pode ser excluída**, e a mensagem sugere desativar.

*Faturamento (14) — conferência aritmética completa:*

| Item | Esperado | Resultado |
|---|---|---|
| Vendas (2 pedidos hoje + 1 ontem) | R$ 350,00 | ✅ |
| Despesas do período | R$ 1.650,00 | ✅ |
| Resultado | −R$ 1.300,00, rotulado "Prejuízo" | ✅ |
| Confirmado / pendente | R$ 300,00 / R$ 50,00 | ✅ |
| Ticket médio | R$ 116,67 | ✅ |
| **Pedido cancelado no período** | **não entra** | ✅ |
| **Pedido em andamento no período** | **não entra** | ✅ |
| Pedido concluído fora do período | não entra | ✅ |
| Período invertido | corrigido sozinho | ✅ |
| Botão de exportação | **não existe** | ✅ |

*Dashboard (8):* abre com a situação da loja; **o faturamento do dia é idêntico ao do relatório filtrado pelo mesmo dia** — o critério de pronto da fase; as filas conferem com a contagem direta no banco; os indicadores levam ao painel já filtrado.

*Escape (2):* nome de item e descrição de despesa saem escapados.

*Navegador:* dashboard com sete cartões, o de comandas não impressas destacado; faturamento com os números batendo; estoque com o aviso do controle manual e o ajuste rápido na linha; sem rolagem horizontal em 375px.

### ⬜ Fase 12 — Clientes e avaliações (administração) — não iniciada
### ⬜ Fase 12 — Clientes e avaliações (administração) — não iniciada
### ⬜ Fase 13 — Taxas, horários e configurações — não iniciada
### ⬜ Fase 14 — Logs — não iniciada
### ⬜ Fase 15 — Revisão de segurança — não iniciada
### ⬜ Fase 16 — Qualidade e compatibilidade — não iniciada
### ⬜ Fase 17 — Preparação para o deploy — não iniciada

O detalhamento de cada fase (objetivo, checklist completo, critérios de pronto e áreas alteradas) está em `docs/PLANO.md`.

---

## Decisões e pendências desta etapa

1. **Credenciais locais.** `config/config.php` usa o padrão do XAMPP: `localhost`, usuário `root`, senha vazia, banco `devorandos`. ~~O banco ainda não existe.~~ **Criado em 07/08/2026** pelo próprio executor de migrations, que roda `CREATE DATABASE IF NOT EXISTS` antes de aplicar — assim o FSD 11.4 é cumprido por inteiro e nada precisa ser feito à mão no phpMyAdmin.
2. **`ADMIN_EMAIL_INICIAL`.** **Resolvido em 07/08/2026:** ficou `admin@devorandos.local`. O valor anterior, `admin@localhost`, é recusado pela validação de e-mail (ver `docs/ERROS.md`). Como tudo roda local para teste, um domínio `.local` basta; a troca por um endereço real é tarefa da Fase 17.
3. **Placeholder em SVG.** A imagem padrão foi criada como `assets/img/placeholder.svg`, com as cores do design. SVG é um asset do projeto, servido localmente; a restrição de JPG/PNG/WebP do FSD 21.2 vale para os **uploads** do administrador, não para os assets internos.
4. **Fontes variáveis.** O Google Fonts serve Plus Jakarta Sans e Work Sans como fontes variáveis: um `.woff2` por subconjunto cobre toda a faixa de pesos. Foram baixados 4 arquivos em vez de 6, cobrindo os pesos exigidos pelo design (Jakarta 600/700/800, Work Sans 400/500/600).
5. **Bloqueio das pastas internas responde 404.** Com `mod_rewrite` presente (caso do XAMPP e da Hostnet), o `.htaccess` interno devolve 404, como pede a verificação da Etapa 1 do FSD. Sem `mod_rewrite`, cai na negação clássica (403), compatível com Apache 2.2 e 2.4.
6. **`index.php` ainda não roteia.** Ele renderiza a página de verificação da Etapa 1. O Roteador entra na Fase 3 e substitui essa chamada.

### Decisões da Fase 11 (10/08/2026)

**A. O dashboard e o relatório usam a mesma base de data.** Faturamento e concluídos contam por `concluido_em`; as filas em andamento, por `criado_em`. Era o critério de pronto da fase, e está testado: o número do dia no dashboard é idêntico ao do relatório A13 filtrado pelo mesmo dia. Se um dia divergirem, o culpado é uma dessas duas consultas ter trocado de coluna.

**B. Dois `SELECT` agregados, nunca varredura.** Os sete indicadores do dia saem de duas consultas com `COUNT`/`SUM` restritas ao dia, apoiadas nos índices `pedidos (criado_em)` e `pedidos (concluido_em)` (FSD 11.5). Nenhuma delas traz linha de pedido para o PHP.

**C. No estoque, zero é quantidade válida.** Diferente do preço, que precisa ser maior que zero, um item pode estar em falta — e é justamente isso que o administrador quer registrar. Só o negativo é recusado.

**D. Ajuste rápido direto na listagem.** A operação do dia a dia é contar a prateleira e corrigir o número. Abrir o formulário inteiro para isso seria atrito desnecessário, então cada linha tem seu próprio campo e botão.

**E. Categoria de despesa com lançamentos não pode ser excluída.** Mesmo princípio da categoria de produto (FSD 18.7): excluir deixaria a despesa sem classificação e estragaria o relatório de períodos passados. A mensagem sugere desativar, que resolve o caso real — parar de oferecer a categoria em novos lançamentos.

**F. A data da despesa é a da DESPESA, não a do lançamento.** Uma conta de julho paga em agosto pertence a julho. Por isso a data é retroativa e o campo vem preenchido com hoje apenas por conveniência.

**G. `dataValida` deixou de estar repetida em três lugares.** O método virou `Validador::dataValida()`, e os controllers de pedido (as duas áreas) e de despesa passaram a chamá-lo. Duplicar validação é proibido pelo FSD 5.4 — e três cópias já eram duas a mais.

### Decisões da Fase 10 (10/08/2026)

**A. A linha do tempo mostra o caminho previsto, não um histórico real.** O modelo de dados da seção 11.2 não tem tabela de transições de status: o pedido guarda apenas `criado_em`, `concluido_em` e `cancelado_em`. Então a linha desenha as etapas que aquele tipo de entrega percorre e marca até onde já chegou, com data só no começo e no fim. Registrar cada transição exigiria uma tabela nova, que o FSD não prevê.

**B. O cliente não vê a própria avaliação depois de enviar.** É o que o FSD 8.2 determina — a avaliação é exclusiva do administrador. Por isso o model `Avaliacao` não tem nenhum método que devolva o conteúdo ao cliente: só `pedidoJaAvaliado`, que responde sim ou não. O que a tela precisa saber é apenas se ainda cabe avaliar.

**C. Dados e senha em formulários separados.** Mudar o telefone não deveria exigir digitar a senha, e trocar a senha exige a senha atual. Um formulário só faria uma coisa depender da outra sem necessidade.

**D. Trocar a senha não derruba a própria sessão.** A sessão guarda uma impressão da senha, usada para invalidar sessões antigas quando a senha muda (FSD 15.4). Depois de trocar, a sessão é reaberta com a impressão nova — as outras continuam caindo, esta não. O mesmo cuidado que a troca de senha provisória já tinha.

**E. Excluir o endereço principal transfere o papel.** A regra é "exatamente um principal" (FSD 14.2). Em vez de recusar a exclusão do principal, o mais antigo dos que sobram assume. Se não sobrar nenhum, o cliente fica sem endereço — e o botão de excluir nem aparece quando há só um.

**F. O e-mail não é editável.** Ele identifica a conta e é a chave da recuperação de senha. O campo aparece desabilitado, e o servidor ignora qualquer `email` que venha no POST — assim como ignora `perfil`.

### Decisões da Fase 9 (09/08/2026)

**A. O carrossel usa o componente do Bootstrap.** Ele já vem na cópia local do projeto, então não entrou biblioteca nova nem JavaScript próprio para isso (FSD 3.2).

**B. A home ganhou aberto/fechado e WhatsApp junto do carrossel.** São itens da tela T01 no FSD que nenhuma fase posterior reivindicava. Os serviços de que dependem já existiam — `HorarioFuncionamento` desde a Fase 6 e `whatsapp_link()` desde a Fase 8 —, então completá-los aqui não custou infraestrutura nova. A T01 não ficou pela metade.

**C. Loja fechada não bloqueia a navegação na home.** O aviso aparece, mas o cliente continua vendo o cardápio e montando o carrinho. Quem recusa o pedido é o servidor, no checkout (FSD 12.1, T01).

**D. Imagem é obrigatória no cadastro, opcional na edição.** Banner sem imagem não teria o que exibir no carrossel. Na edição, campo vazio mantém a imagem atual — evita ter que reenviar o arquivo só para corrigir um título.

**E. O título é o texto alternativo da imagem.** Por isso ele nunca é opcional: é o que descreve o banner para quem usa leitor de tela (FSD 14.6).

**F. Não existe expiração automática.** Nenhuma coluna de validade e nenhum filtro por data no model. O administrador desativa quando a promoção acaba — decisão registrada no FSD 14.6 e reforçada no texto da própria tela.

### Decisões da Fase 8 (09/08/2026)

**A. Cancelamento tem rota própria, separada do avanço de status.** Ele exige motivo, grava autoria e perfil, e vai para o log de segurança. Se fosse só mais um destino do `avancarStatus`, essas exigências ficariam escondidas atrás de um `if`.

**B. A condição de "não confirmar duas vezes" está no `WHERE` da gravação.** O controller também verifica antes, para dar mensagem clara — mas quem garante é o banco. Duas abas confirmando ao mesmo tempo não sobrescrevem a data e o autor da primeira confirmação.

**C. `concluido_em` é zerado ao cancelar.** Mesmo que o pedido já tivesse sido concluído por engano, cancelar limpa a data de conclusão. É ela que sustenta o faturamento (FSD F15), então pedido cancelado nunca entra nas vendas.

**D. O DDI é acrescentado ao telefone do cliente.** O cadastro guarda 10 ou 11 dígitos (DDD + número), sem código do país, conforme a validação da seção 14.1. O link `wa.me` exige DDI, então o helper acrescenta `55` nesses dois casos. O número da loja, cadastrado nas configurações, já vem com DDI e passa sem alteração.

**E. A mensagem do WhatsApp acompanha a situação.** Um pedido cancelado não chega ao cliente com "está a caminho", e a tela de confirmação não oferece "enviar comprovante" de um pedido cancelado.

**F. Observação interna entrou nesta fase.** Ela é ação da tela A04 no FSD, mas não estava no checklist da Fase 8 do plano e nenhuma fase posterior a reivindicava. Como o objetivo da fase é "completar a gestão do pedido", ela entrou aqui para A04 não ficar pela metade.

### Pedido de escopo avaliado em 09/08/2026 — personalização da comanda

Foi levantada a ideia de o administrador editar a comanda: tamanho, ordem dos blocos, negrito e posição.

**Decidido:** entra **apenas o tamanho da fonte**, como campo da tela de Configurações (A19), **na Fase 13**. O restante fica fora da primeira versão.

| Item | Situação |
|---|---|
| Tamanho da fonte | **Aprovado** — nova configuração `comanda.tamanho_fonte_px` (9 a 20, padrão 12) |
| Ordem dos blocos, negrito, alinhamento, ocultar blocos | **Fora de escopo** — registrado no FSD, seção 27, item 12 |
| Posição livre (arrastar, coordenadas, colunas) | **Não é possível** em cupom térmico: é fluxo de texto vertical, não um canvas |

Nada foi codificado agora. A Fase 13 já nasce com esses itens no checklist de `docs/PLANO.md`, incluindo a conversão dos tamanhos do layout da comanda para unidade relativa, para que um número só escale a comanda inteira.

**Motivo de não ter ido além:** ocultar blocos conflita com a seção 5.3 do FSD, que define o conteúdo obrigatório da comanda. Permitir isso deixaria o sistema produzir comanda fora da própria especificação — mudança que exigiria alterar o FSD junto, não só acrescentar uma tela.

### Decisões da Fase 7 (09/08/2026)

**A. A impressão silenciosa é pré-requisito do computador da loja, não do código.** O FSD (fluxo F06) já exige "navegador configurado para impressão silenciosa". Num navegador comum, cada comanda abre o diálogo de impressão e **trava o painel** — foi exatamente o que aconteceu no teste. Para a loja operar de verdade, o Chrome precisa ser iniciado com `--kiosk-printing` e a impressora térmica definida como padrão do sistema. Sem isso, o painel funciona, mas cada pedido novo para na caixa de diálogo.

**B. Cancelamento fica de fora, mesmo sendo transição válida.** `StatusPedido` conhece as transições para `cancelado`, mas o painel e o detalhe filtram esse destino, e o servidor recusa se ele for enviado à força. O motivo: cancelar exige motivo e registro no log de segurança, que são da Fase 8. Assim a fase não entrega meia funcionalidade.

**C. A resposta da verificação periódica é mínima de propósito.** Devolve só `quantidade` e `ids`. Nem nome, nem valor, nem status — nada que não seja necessário para decidir se há o que imprimir. É a consulta que roda o expediente inteiro em hospedagem compartilhada (FSD 11.5).

**D. A comanda dispara a própria impressão.** O painel abre a comanda em quadro oculto com `?imprimir=1`, e é a comanda que chama `window.print()` ao terminar de carregar. Assim o painel não precisa adivinhar quando o conteúdo ficou pronto.

**E. Fila de impressão, um por vez.** Vários pedidos novos no mesmo ciclo entram numa fila e imprimem em sequência, não simultaneamente. Na abertura do painel, até cinco pendentes imprimem sozinhos; acima disso aparece um botão, para não disparar uma rajada inesperada (FSD F06).

**F. `maiorId()`, não `ultimoId()`.** O `Modelo` base já tem `ultimoId()`, que devolve o identificador da última inserção e é do que o `criar()` depende. Um método novo com esse nome teria quebrado a criação de pedidos silenciosamente. Registrado aqui porque é uma armadilha fácil de repetir.

**G. Limpeza de duplicação da Fase 6.** O traço `ExigeCliente` estava reimplementando a verificação de sessão que o `Permissao::exigirCliente()` já faz. Agora ele apenas delega e acrescenta o telefone, que a sessão não guarda e o pedido precisa como cópia histórica. Duplicar regra é proibido pelo FSD 5.4.

### Decisões da Fase 6 (09/08/2026)

**A. Endereço mínimo entrou nesta fase, por dependência real.** O checkout do FSD (fluxo F05) exige escolher um endereço próprio quando o tipo é entrega, mas a tela de endereços (T10/T11) estava planejada para a Fase 10. Sem endereço não há como testar taxa de entrega, e o critério de pronto da Fase 6 pede "taxa correta". Por isso esta fase construiu **apenas listar e cadastrar** endereço. **Editar, excluir e trocar o endereço principal continuam na Fase 10**, e o checklist da Fase 10 em `docs/PLANO.md` segue valendo por inteiro.

**B. O carrinho nunca guarda preço.** Ele guarda identificador de produto, identificadores de adicionais, quantidade e observação. Todo valor é recalculado pela `CalculadoraPedido` a cada exibição, lendo o banco. Foi testado enviando `subtotal=0.01` no POST de confirmação: o valor foi ignorado e o pedido gravou 29,90.

**C. Itens idênticos somam em vez de duplicar.** Adicionar o mesmo produto, com os mesmos adicionais e a mesma observação, aumenta a quantidade da linha existente. A identidade da linha é um resumo (hash) desses três dados, que também serve de identificador nos formulários de alterar e remover — assim nenhum índice de array é exposto na tela.

**D. Adicional que perdeu a validade simplesmente não é cobrado.** Se um adicional escolhido foi desativado, excluído ou desvinculado do produto entre a montagem do carrinho e a confirmação, ele some do cálculo em vez de derrubar o pedido. Produto indisponível, ao contrário, **bloqueia** a finalização, como manda o FSD 14.7.

**E. `StatusPedido` nasceu antes das telas que mais o usam.** A máquina de estados é da Fase 7 e 8, mas o serviço foi criado agora porque o `docs/PLANO.md` pede os serviços compartilhados nesta fase e a criação do pedido já depende do status inicial. As telas de avanço de status entram na Fase 7.

**F. Rolagem horizontal no celular — corrigida.** O link "Carrinho" no cabeçalho estourou a largura em 375px, e o subtotal do item também. Corrigido com quebra de linha no cabeçalho e no item do carrinho, dentro da media query de 720px. Sem efeito no desktop.

### Dados de teste no banco de desenvolvimento (09/08/2026)

Os pedidos e endereços criados durante os testes **foram apagados**. Ficaram no banco, de propósito, dois cadastros que **você vai precisar para testar** e que ainda não têm tela própria:

| Dado | Motivo de continuar | Tela que vai gerenciá-lo |
|---|---|---|
| 3 bairros em `taxas_entrega` (Centro R$ 8,00; Cidade Baixa R$ 12,50; "Bairro Desativado" inativo) | Sem bairro, não dá para testar entrega | A17, na Fase 13 |
| 7 intervalos em `horarios_funcionamento` (todos os dias, 00:00 às 23:59) | Sem horário ativo, a loja fica **sempre fechada** e nenhum pedido passa | A18, na Fase 13 |

Para remover esses dados de teste quando as telas da Fase 13 existirem:

```sql
DELETE FROM taxas_entrega;
DELETE FROM horarios_funcionamento;
```

**Cliente de teste:** `maria.teste@exemplo.com.br` / `SenhaTeste123` — senha definida durante os testes desta fase, apenas no ambiente local.

### Decisões da Fase 2 (07/08/2026)

7. **Migrations declaram SQL, não executam PHP.** Cada arquivo devolve um array com `descricao`, `up` e `down`, todos como listas de instruções SQL em texto. Foi a escolha que torna o `exportar-sql` confiável: o arquivo gerado é exatamente o mesmo SQL que o `aplicar` executa, sem risco de os dois caminhos divergirem.
8. **DDL não é transacionável no MySQL.** `CREATE TABLE` provoca commit implícito, então não adianta envolver uma migration em transação. Seguindo o FSD 11.4, a execução para no primeiro erro e o que já foi aplicado permanece registrado na tabela `migrations`.
9. **Chaves estrangeiras só onde o FSD marca explicitamente.** As colunas de auditoria (`criado_por`, `atualizado_por`, `excluido_por`) são referências lógicas a `usuarios.id`, sem constraint. Criar FK nas três colunas de todas as tabelas auditadas geraria cerca de 30 índices que o FSD 11.5 proíbe ("nenhum índice sem necessidade demonstrada"). O total ficou em **18 FKs**, todas vindas de linhas em que o FSD escreve "FK → ...".
10. **Três índices a mais em `pedidos`.** `endereco_id`, `pagamento_confirmado_por` e `cancelado_por` ganharam índice porque o **MySQL cria automaticamente** um índice para toda coluna com chave estrangeira. Não são escolha do projeto; são consequência das FKs que o próprio FSD exige.
11. **Seeds idempotentes.** Rodar `aplicar` de novo não sobrescreve configuração que o administrador já ajustou, e não recria o administrador. O seed do administrador só age quando **não existe nenhum** usuário com perfil `administrador`.
12. **A senha provisória aparece uma única vez.** Ela é gerada com `random_int` sobre um alfabeto sem caracteres ambíguos (`0/O`, `1/l/I`), porque é anotada à mão a partir do terminal. Não vai para log, nem para arquivo, nem para o SQL exportado. Se for perdida, o caminho é recriar o administrador.

13. **`exportar-sql` não cria o administrador.** É exigência do FSD 11.4. O arquivo leva estrutura e configurações; o administrador de produção nasce por linha de comando ou é inserido à mão pelo responsável técnico.

### Decisões da Fase 3 (07/08/2026)

14. **Rotas declaradas, nunca deduzidas da URL.** O roteador não converte pedaço de endereço em nome de classe. Só responde o que está escrito em `app/rotas.php`; qualquer outra coisa é 404. Isso fecha a porta para alguém alcançar uma classe interna inventando um endereço.
15. **A tabela de rotas ficou em `app/rotas.php`.** A estrutura da seção 5.2 do FSD é "sugerida" e não previa esse arquivo. A alternativa era declarar as rotas dentro do `index.php`, que cresceria a cada uma das 14 fases restantes. O arquivo é interno, bloqueado por `.htaccess` e com a guarda `APP_INICIADA`.
16. **Handler de erros antecipado, com log só em arquivo.** A tela 500 da Fase 3 não teria como existir sem alguém para capturar o erro. O handler grava no arquivo de contingência previsto no FSD 19.1. **O `Registrador.php`, a gravação na tabela `logs_erro`, o log de segurança e a tela A20 continuam na Fase 14** — nada disso foi antecipado.
17. **O Model recusa parâmetro posicional.** `Modelo::executar()` verifica que toda chave começa com `:` e lança exceção se não começar. O FSD 24.3 exige parâmetros nomeados; assim a exigência deixa de depender de memória e passa a ser cobrada pelo código.
18. **Menu público reduzido de propósito.** A seção 16.2 do FSD lista Início, Cardápio, Entrar/Cadastrar-se e Carrinho. Os dois últimos só aparecem quando as telas existirem (Fases 4 e 6) — link para rota inexistente daria 404 e confundiria quem estiver testando.
19. **A página `base-instalada.php` foi removida.** Era a verificação temporária da Fase 1 e o próprio arquivo dizia que seria substituída pela home na Etapa 3. O que ela conferia está registrado neste arquivo, e ela continua no histórico do Git.
### Decisões da Fase 4 (07/08/2026)

20. **Link de recuperação gravado em arquivo, em desenvolvimento.** Decisão confirmada com o usuário. No XAMPP a função `mail()` não entrega mensagem, então em `APP_ENV = 'desenvolvimento'` o link vai para `storage/logs/recuperacao-senha-AAAA-MM.log` — pasta interna, bloqueada por `.htaccess` e fora do Git. **Em produção o envio é só `mail()`**, exatamente como o FSD 23 define. O arquivo nunca aparece em tela: a resposta ao usuário continua sendo a mensagem única.
21. **`Registrador` antecipado, só com o log de segurança.** O FSD manda registrar tentativa inválida, bloqueio e recuperação de senha no log de segurança (15.2, 15.5 e F03) — sem isso a fase não fecha. Foi criada apenas a gravação em `logs_seguranca`. **O log de erros em banco (`logs_erro`) e a tela de consulta A20 continuam na Fase 14.**
22. **Sessões antigas caem quando a senha muda.** O FSD 15.4 exige encerrar todas as sessões ativas depois da redefinição. Como o PHP não permite alcançar as sessões de outros navegadores, a sessão guarda um **resumo derivado** do hash da senha (não o hash). A cada requisição esse resumo é comparado com o do banco: quando a senha muda, deixa de bater e a sessão cai sozinha.
23. **IP lido só de `REMOTE_ADDR`.** Cabeçalhos como `X-Forwarded-For` são enviados pelo cliente e podem ser inventados. Usá-los permitiria burlar o bloqueio por tentativas trocando um cabeçalho a cada requisição.
24. **Cada tela de login aceita um perfil só.** Cliente não entra pela tela administrativa e administrador não entra pela tela do cliente. A recusa usa a **mesma** mensagem da credencial inválida, para não confirmar que a conta existe.
25. **Sair é POST, com token CSRF.** Logout altera o estado da sessão. Como GET, bastaria uma imagem apontando para `/sair` numa página qualquer para desconectar o usuário.
26. **Tela administrativa provisória em `/admin`.** O dashboard de verdade é a tela A02 e vem na Fase 11. Sem um destino protegido, não haveria como verificar que a proteção de rota administrativa funciona.

---

---

## Ambiente local de teste — conferido em 07/08/2026

O projeto roda **inteiramente local**, para teste. Não há publicação prevista nesta etapa.

| Item | Situação |
|---|---|
| Apache | Ativo na porta 80 |
| MySQL | Ativo na porta 3306 |
| PHP | 8.0.30 (CLI e módulo do Apache) |
| Extensões | `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` — todas presentes |
| Banco `devorandos` | **Criado em 07/08/2026**, com as 22 tabelas, as 12 configurações e o administrador inicial |

**Subir o ambiente:** abrir o XAMPP Control Panel e iniciar **Apache** e **MySQL**. Sem eles, `http://localhost/SistemaDelivery/` não responde.

**PHP não está no PATH do Windows.** Os comandos de migration da Fase 2 precisam do caminho completo do executável do XAMPP:

```
C:\xampp\php\php.exe database\migrar.php aplicar
```

Alternativa: acrescentar a pasta do PHP do XAMPP ao PATH do sistema, e aí os comandos do FSD funcionam como escritos (`php database/migrar.php aplicar`).

**Atenção para a Fase 4 (recuperação de senha).** O FSD envia o e-mail pela função nativa `mail()` do PHP. **No XAMPP, `mail()` não entrega mensagem** sem um servidor de e-mail configurado — isso é limitação do ambiente local, não do código. Como o projeto é só para teste local, a proposta para a Fase 4 é gravar o link de recuperação no log de contingência (`storage/logs/`) quando `APP_ENV = 'desenvolvimento'`, permitindo testar o fluxo inteiro sem depender de entrega real. Em produção, o envio continua sendo `mail()`, exatamente como o FSD define. **Essa decisão precisa ser confirmada antes da Fase 4.**
