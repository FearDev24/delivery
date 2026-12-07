# STATUS — Devorandos

**Última atualização:** 12/08/2026
**Fase atual:** todas as 17 fases concluídas, mais a Fase 18 (acréscimo posterior).
**Próximo passo:** conferências manuais que dependem de aparelho ou de hospedagem — instalação do app no celular, Firefox, e o envio de e-mail em hospedagem que permita `mail()`. Ver "Pendências".

> **Como retomar em um chat novo:** leia `docs/FSD.md` (a especificação manda), `docs/PLANO.md` (o que falta) e este arquivo (o que já existe e por quê). As decisões da seção "Decisões tomadas" explicam escolhas que **não** estão no FSD e que não devem ser refeitas por engano.

---

## Auditoria de portfólio — 07/12/2026

- Lint local com PHP 8.0.30: 180 arquivos PHP, 0 falhas.
- Banco local fictício: 22 migrations aplicadas e 0 pendentes.
- A suíte de regressão foi iniciada contra o servidor embutido do PHP, mas não foi aceita como evidência final: ele não aplica as regras de rewrite e proteção do Apache deste projeto. O resultado observado foi 247 aprovados e 342 falhas de rota/proteção, incluindo respostas 200 onde o teste espera 404.
- Uma tentativa de configuração Apache dedicada somente a 127.0.0.1 passou na validação sintática, mas o processo não permaneceu acessível neste ambiente restrito. Por isso, não marquei a suíte HTTP como aprovada.
- Nenhum dado real, pagamento, SMTP ou publicação foi usado nesta auditoria. A afirmação histórica de demonstração pública acima não foi revalidada nem alterada por este trabalho.

---

## Estado atual

**As 17 fases estão concluídas, mais a Fase 18 (acréscimo posterior).** O sistema roda de ponta a ponta e está **publicado numa demonstração pública**: o cliente compra, acompanha, cancela, avalia e cuida da conta; a loja opera pedidos, imprime comanda, controla estoque, vê o resultado financeiro, consulta clientes, bloqueia quem precisa, lê avaliações, parametriza taxas, horários e configurações, e consulta os logs.

| Fase | Entrega | Situação |
|---|---|---|
| 0 | Insumos locais: Bootstrap, Bootstrap Icons, fontes, placeholder | ✅ |
| 1 | Estrutura, `.htaccess`, `index.php`, tokens do design | ✅ |
| 2 | Banco: executor de migrations, 22 migrations, seeds | ✅ |
| 3 | MVC, roteador, views, telas de erro 403/404/500 | ✅ |
| 4 | Autenticação, sessão, bloqueio por tentativas, recuperação de senha | ✅ |
| 5 | Cardápio: categorias, produtos, adicionais, upload | ✅ |
| 6 | Carrinho, checkout, pedido transacional | ✅ |
| 7 | Painel de pedidos, comanda, impressão automática, status | ✅ |
| 8 | Cancelamento, confirmação de pagamento, WhatsApp | ✅ |
| 9 | Banners e carrossel na home | ✅ |
| 10 | Meus pedidos, avaliação, conta, endereços | ✅ |
| 11 | Estoque, despesas, faturamento, dashboard | ✅ |
| 12 | Clientes, bloqueio e avaliações na administração | ✅ |
| 13 | Taxas por bairro, horários, configurações (+ tamanho da fonte da comanda) | ✅ |
| 14 | Logs de erro em banco, contingência em arquivo e tela de consulta A20 | ✅ |
| 15 | Revisão de segurança — os dez itens da seção 24.9 exercitados | ✅ |
| 16 | Qualidade e compatibilidade | ✅ (Firefox pendente — ver Pendências) |
| 17 | Preparação para o deploy | ✅ preparada — **publicação depende de você**, ver `docs/DEPLOY.md` |
| 18 | Aplicativo instalável no celular — **acréscimo posterior**, ver FSD 28 | ✅ (instalação real pendente de conferência no celular) |

---

## Testes

Cada fase foi verificada de verdade — requisição HTTP real, consulta ao banco e conferência no navegador —, incluindo os caminhos de falha. **Estado atual: 794 verificações automatizadas, todas aprovadas.**

As suítes moram em `testes/`. Para rodar:

```bash
C:\xampp\php\php.exe testes\rodar.php
```

| Suíte | Verificações | Cobre |
|---|---|---|
| Fase 6 (falhas) | 21 | preço forjado, loja fechada, valor mínimo, bairro inativo, endereço alheio |
| Fase 7 | 64 | rota interna, comanda, impressão, máquina de estados, filtros |
| Fase 8 | 53 | cancelamento por perfil e status, pagamento, WhatsApp |
| Fase 9 | 50 | upload, carrossel, ordem, exclusão lógica |
| Fase 10 | 70 | isolamento entre clientes, avaliação, conta, endereços |
| Fase 11 | 60 | estoque, despesas, aritmética do faturamento, dashboard |
| Fase 12 | 56 | clientes, bloqueio, avaliações, somente leitura da A15 |
| Fase 13 | 117 | taxas por bairro, horários, configurações, comanda proporcional |
| Fase 14 | 80 | log de erros em banco, contingência em arquivo, tela A20, paginação |
| Fase 15 | 82 | os dez itens da revisão de segurança (FSD 24.9) |
| Fase 16 | 77 | estados de tela, ausência de CDN e depuração, estrutura e rótulos |
| Fase 18 | 64 | manifesto, ícones, trabalhador de serviço, convite e redirecionamento HTTPS |

**Garantias verificadas que não podem regredir:**

- Preço forjado no POST é ignorado — o servidor recalcula do banco.
- Registro de outro cliente responde **404** em toda ação (pedido, endereço, avaliação).
- Transação do pedido desfaz por inteiro: forçando erro no meio, nada parcial fica no banco.
- Alterar preço de produto **não** muda pedido já gravado.
- Pedido cancelado e pedido em andamento **não** entram no faturamento.
- Faturamento do dia no dashboard é idêntico ao do relatório filtrado pelo mesmo dia.
- Transição de status inválida é recusada pelo servidor, não só escondida na tela.
- Sem CSRF, toda ação que altera dados responde 403.
- Conteúdo do cliente sai escapado em todas as telas, inclusive na comanda.
- Cliente bloqueado perde a sessão na requisição seguinte e não consegue autenticar.
- A tela de cliente não tem **nenhum** campo editável: o administrador não altera dado cadastral.
- Com a loja fora do horário, o checkout avisa e **nenhum pedido é criado**.
- Configuração fora da faixa é recusada **no servidor**, e o valor anterior permanece.
- Chave de configuração inventada no formulário **não** é criada na tabela.
- Alterar o tamanho da fonte escala a comanda inteira e **não estoura** a largura do papel — verificado de 9 a 20 px em papel de 58, 80 e 120 mm.
- Erro real grava em `logs_erro` com todos os campos da seção 19.1; com a tabela fora do ar, cai no arquivo de contingência e o sistema continua respondendo.
- A senha usada no login **não** aparece na pilha gravada nem no arquivo de contingência.
- **404 e 403 não entram no log de erros** — são respostas previstas, não defeito.
- Acesso a registro de outro cliente vira evento `ACESSO_NEGADO`; identificador que simplesmente não existe **não** vira.
- **As 57 rotas POST declaradas recusam a requisição sem token CSRF** — a lista sai do próprio `app/rotas.php`, então rota nova entra no teste sozinha.
- PHP disfarçado de JPG é recusado pelo upload, e PHP dentro de `uploads/` **não executa**.
- Em `APP_ENV = producao`, a tela de erro 500 não mostra caminho, SQL, nome de tabela nem pilha — só a mensagem genérica e o código de referência.
- Os três cabeçalhos de segurança estão presentes inclusive no 404 e nos arquivos estáticos.
- Nenhuma requisição a host externo em 169 arquivos; Bootstrap, ícones e fontes respondem 200 do servidor local.
- Nenhuma chamada de depuração no código, e nenhuma tela renderiza aviso do PHP.
- Todo campo de formulário tem rótulo associado, toda imagem tem `alt`, e cada tela tem um único `<h1>`.
- A ordem das folhas de estilo é a exigida em toda resposta HTML.

> As suítes ficam em **`testes/`**, versionada no Git. É pasta interna: responde 404 no navegador e cada arquivo recusa execução fora da linha de comando. **Não vai para produção** — ver `testes/LEIA-ME.md`.
>
> Isso convive com o FSD 25, que diz que o projeto não tem suíte automatizada: a validação de cada fase continua sendo manual, pelos critérios de pronto do `docs/PLANO.md`. O que está em `testes/` é o registro executável do que já foi verificado à mão, para não repetir a regressão no braço a cada fase.

### Verificações da Fase 17

- **Sistema rodando de outra subpasta.** O projeto foi copiado para `LojaTeste-Deploy`, com `APP_URL` apontando para lá, e exercitado inteiro. **292 links e assets em 12 telas, todos apontando para a subpasta nova**, e nenhum vestígio do nome da pasta original em resposta alguma. A bateria completa rodou contra a cópia: 722 de 730 — as 8 diferenças são das suítes lendo o disco do projeto original enquanto o sistema roda da cópia, nenhuma do sistema.
- **SQL do `exportar-sql` importado num banco vazio.** As 22 tabelas recriadas, estrutura comparada uma a uma com `SHOW CREATE TABLE` — idênticas. 22 migrations registradas como aplicadas, 13 configurações, 1 administrador, e **zero** dado de operação.
- **Conferidor de ambiente** (`database/verificar-ambiente.php`) rodando: aponta corretamente os quatro pontos que mudam na produção (`APP_ENV`, `APP_DEBUG`, `APP_URL` e o e-mail fictício do administrador).

### Conferência no navegador (Fase 16)

Além das suítes, a Fase 16 mediu no navegador **261 combinações** de tela e largura — 29 rotas em 320, 375, 414, 600, 768, 900, 992, 1280 e 1440 px. **Nenhum estouro horizontal em nenhuma delas.** Dois defeitos reais foram encontrados e corrigidos aí (menu público a 768px e card de produto a 320px).

Medido também, e conferindo com o `DESIGN.md`: `--cor-primary` = `#bb001b`, fundo `rgb(251,249,248)`, Plus Jakarta Sans nos títulos e Work Sans no texto, ambas carregadas dos `.woff2` locais, raio 12px em botão e campo, 24px em cartão grande, 999px em chip e barra de busca.

### O que ainda não foi possível testar

- **Envio real de e-mail por `mail()`** — o XAMPP não tem servidor de e-mail. Só na hospedagem (Fase 17).
- **Impressão silenciosa da comanda** — exige Chrome com `--kiosk-printing`. Num navegador comum o diálogo trava o painel (é o esperado; ver decisão 34).
- **Log de segurança:** faltam apenas `CONFIGURACAO_ALTERADA` (Fase 13) e `REGISTRO_RESTAURADO` (não há restauração na v1). Os demais 13 eventos já são gravados e foram verificados.

---

## Ambiente local

O projeto roda **inteiramente local, para teste**. Não há publicação prevista.

| Item | Situação |
|---|---|
| Apache / MySQL | XAMPP, portas 80 e 3306 |
| PHP | 8.0.30 — `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` presentes; **GD ausente** (não é exigida pelo FSD) |
| Banco `devorandos` | 22 tabelas, 12 configurações e o administrador inicial |

**Subir:** XAMPP Control Panel → iniciar Apache e MySQL. Sem eles, `http://localhost/SistemaDelivery/` não responde.

**PHP não está no PATH.** Os comandos de migration precisam do caminho completo:

```
C:\xampp\php\php.exe database\migrar.php aplicar
```

### Credenciais de teste (somente local)

| Perfil | Acesso |
|---|---|
| Administrador | `teste.admin@exemplo.com.br` / `SenhaTeste123` |
| Cliente | `maria.teste@exemplo.com.br` / `SenhaTeste123` |
| Administrador do seed | `admin@devorandos.local` — senha provisória gerada na instalação, exibida uma única vez |

### Dados de teste que ficaram no banco

Pedidos, endereços, avaliações, despesas, estoque e banners foram **apagados** ao fim de cada fase. Continuam, de propósito, dois cadastros sem tela até a Fase 13:

| Dado | Motivo | Tela futura |
|---|---|---|
| 3 bairros em `taxas_entrega` (Centro R$ 8,00; Cidade Baixa R$ 12,50; um inativo) | sem bairro não dá para testar entrega | A17 |
| 7 intervalos em `horarios_funcionamento` (todos os dias, 00:00–23:59) | sem horário ativo a loja fica **sempre fechada** | A18 |

Para removê-los quando a Fase 13 existir: `DELETE FROM taxas_entrega; DELETE FROM horarios_funcionamento;`

Há também 3 produtos, 3 categorias e 3 adicionais de teste no cardápio.

---

## Controle de versão

| Item | Situação |
|---|---|
| Repositório | `main`, remoto privado em `https://github.com/FearDev24/delivery.git` |
| Fora do Git | `config/config.php`, `storage/logs/`, `database/exportado/`, conteúdo de `uploads/` |
| Dentro do Git | `assets/vendor/` e `assets/fonts/` — o FSD 3.4 exige cópia local versionada |

**Rotina a cada fase:** `git add .` → `git commit` → `git push`.
Mensagem com mais de uma linha **ou com aspas duplas** vai por arquivo: `git commit -F arquivo.txt` (ver `docs/ERROS.md`).

> **Ao publicar na Hostnet:** `config/config.php` não vem pelo Git. Precisa ser criado à mão a partir de `config/config.exemplo.php` (Fase 17).

---

## Pendências

| # | Pendência | Quando resolve |
|---|---|---|
| 1 | ~~Hostnet tem SSH ou PHP em linha de comando?~~ **Você confirmou que sim** (11/08/2026). As migrations rodam por `php database/migrar.php aplicar` na hospedagem. O `exportar-sql` continua existindo como alternativa, mas deixa de ser o caminho principal. **A confirmar na prática no primeiro acesso ao servidor.** | Fase 17 |
| 2 | ~~Impressão silenciosa exige Chrome com `--kiosk-printing`.~~ **Você confirmou que vai configurar** o computador da loja com o Chrome nesse modo e a impressora térmica como padrão do sistema. | Ao instalar o computador da loja |
| 3 | ~~As suítes de teste estão em pasta temporária.~~ **Resolvida:** viraram a pasta `testes/`, versionada. Falta só excluí-la do envio para a hospedagem. | Exclusão do deploy: Fase 17 |
| 4 | `ADMIN_EMAIL_INICIAL` está como `admin@devorandos.local`. Trocar por um endereço real — **falta você informar qual**. O conferidor de ambiente recusa endereço terminado em `.local`. | Ao criar o `config.php` no servidor |
| 5 | ~~O Apache do XAMPP anuncia a própria versão no cabeçalho `Server`.~~ **Ciente e aceito.** É configuração do servidor (`ServerTokens`), não do sistema — nada a fazer no código. | Fase 15 / deploy |
| 6 | A senha fictícia `SenhaTeste123` está em claro em `testes/preparar.php`. **Você está ciente e aceitou.** É fixture de ambiente local; a pasta não vai para produção. | — |
| 7 | **O Firefox não foi testado.** A Fase 16 cobriu 261 combinações em navegador Chromium, mas não há Firefox neste ambiente. Como o projeto não usa nada além de CSS e JS padrão, o risco é baixo — mas baixo não é nenhum. | Abrir as telas principais no Firefox antes de publicar |
| 8 | **A instalação do app no celular não foi verificada.** O manifesto, os ícones, o `sw.js` e a lógica do convite estão testados por HTTP (64 verificações), mas o registro do trabalhador de serviço e a caixa de instalação do navegador **não são alcançáveis por requisição** — e o navegador do ambiente de desenvolvimento bloqueia trabalhador de serviço. | Abrir a demonstração no Chrome do Android |

---

## Decisões tomadas

Escolhas que **não** estão no FSD, ou que interpretam um ponto ambíguo dele. Estão aqui para não serem refeitas por engano.

### Banco e infraestrutura

1. **Migrations declaram SQL, não executam PHP.** Cada arquivo devolve `descricao`, `up` e `down` como listas de instruções em texto. É o que torna o `exportar-sql` confiável: o arquivo gerado é exatamente o SQL que o `aplicar` executa.
2. **DDL não é transacionável no MySQL.** `CREATE TABLE` provoca commit implícito. Seguindo o FSD 11.4, a execução para no primeiro erro e o que já foi aplicado fica registrado.
3. **Chaves estrangeiras só onde o FSD escreve "FK → ...".** As colunas de auditoria são referências lógicas, sem constraint: criá-las geraria ~30 índices que o FSD 11.5 proíbe. Total: **18 FKs**.
4. **Três índices a mais em `pedidos`** (`endereco_id`, `pagamento_confirmado_por`, `cancelado_por`) — o MySQL cria índice automaticamente para coluna com FK. Consequência, não escolha.
5. **Seeds idempotentes.** Reexecutar `aplicar` não sobrescreve configuração ajustada nem recria o administrador.
6. **A senha provisória aparece uma única vez**, gerada com `random_int` sobre alfabeto sem caracteres ambíguos. Não vai para log, arquivo nem SQL exportado. Perdida, recria-se o administrador.
7. **`exportar-sql` não cria o administrador** (exigência do FSD 11.4) e não contém credenciais.
8. **O executor cria o banco** (`CREATE DATABASE IF NOT EXISTS`): o FSD 11.4 diz que nada deve ser feito à mão no phpMyAdmin.
9. **`maiorId()`, não `ultimoId()`.** O `Modelo` base já tem `ultimoId()` (last insert id), do qual o `criar()` depende. Um método novo com esse nome quebraria a criação de pedidos em silêncio.

### Arquitetura

10. **Rotas declaradas, nunca deduzidas da URL.** O roteador só responde o que está em `app/rotas.php`; o resto é 404. Fecha a porta para alcançar classe interna inventando endereço.
11. **A tabela de rotas ficou em `app/rotas.php`**, arquivo não previsto na estrutura "sugerida" do FSD 5.2. A alternativa era inchar o `index.php` a cada fase.
12. **O Model recusa parâmetro posicional.** `Modelo::executar()` exige chave começando com `:`. O FSD 24.3 deixa de depender de memória e passa a ser cobrado pelo código.
13. **Handler de erros antecipado na Fase 3**, com log só em arquivo. A tela 500 não existiria sem alguém para capturar o erro. O log em banco e a tela A20 continuam na Fase 14.
14. **`Registrador` antecipado na Fase 4**, só com o log de segurança, que os fluxos de autenticação exigem.
15. **`Validador::dataValida()` é compartilhado.** Existia copiado em três controllers; duplicar validação é proibido pelo FSD 5.4.
16. **`ExigeCliente` apenas delega ao `Permissao`** e acrescenta o telefone, que a sessão não guarda e o pedido precisa como cópia histórica.

### Segurança e sessão

17. **Sessões antigas caem quando a senha muda.** A sessão guarda um **resumo derivado** do hash (não o hash). A cada requisição compara com o banco; senha nova deixa de bater e a sessão cai. Trocar a senha reabre a sessão do próprio usuário, para ele não se desconectar.
18. **IP lido só de `REMOTE_ADDR`.** `X-Forwarded-For` é enviado pelo cliente e permitiria burlar o bloqueio por tentativas.
19. **Cada tela de login aceita um perfil só**, e a recusa usa a **mesma** mensagem da credencial inválida, para não confirmar que a conta existe.
20. **Sair é POST com CSRF.** Como GET, uma imagem apontando para `/sair` desconectaria o usuário.
21. **`session.use_strict_mode` é definido pela aplicação** (FSD 15.6), não herdado do `php.ini`. Sem ele o PHP aceita identificador de sessão inventado pelo navegador.
22. **Unicidade de e-mail e de bairro é global**, inclusive sobre excluídos, por índice `UNIQUE`. Sem índice parcial.
23. **E-mail e perfil enviados no POST são ignorados** na tela de conta: o e-mail identifica a conta e é a chave da recuperação de senha.

### Pedido, carrinho e operação

24. **O carrinho nunca guarda preço** — só identificador, quantidade e observação. Tudo é recalculado pela `CalculadoraPedido` lendo o banco.
25. **Itens idênticos somam em vez de duplicar.** A identidade da linha é um resumo de produto + adicionais + observação, que também serve de identificador nos formulários — nenhum índice de array é exposto.
26. **Adicional que perdeu validade não é cobrado**; produto indisponível **bloqueia** a finalização (FSD 14.7).
27. **Cada adicional entra no máximo uma vez por item**, reforçado por índice único em `pedido_item_adicionais`.
28. **Cancelamento tem rota própria**, separada do avanço de status: exige motivo, grava autoria e perfil e vai para o log de segurança.
29. **Cancelar zera `concluido_em`** — é essa data que sustenta o faturamento, então cancelado nunca entra nas vendas.
30. **"Não confirmar pagamento duas vezes" está no `WHERE` da gravação**, não só num `if`: duas abas simultâneas não sobrescrevem a data e o autor da primeira.
31. **Endereço mínimo entrou na Fase 6**, por dependência real do checkout. A gestão completa veio na Fase 10.
32. **Excluir o endereço principal transfere o papel** ao mais antigo dos que sobram, em vez de recusar a exclusão.
33. **A linha do tempo mostra o caminho previsto, não histórico real.** O modelo de dados não tem tabela de transições — só `criado_em`, `concluido_em` e `cancelado_em`.
34. **A comanda dispara a própria impressão** ao carregar em quadro oculto, e a impressão silenciosa é pré-requisito do computador da loja, não do código (FSD F06).
35. **A resposta da verificação periódica é mínima** — só `quantidade` e `ids`. É a consulta que roda o expediente inteiro em hospedagem compartilhada.
36. **Fila de impressão, um por vez.** Na abertura, até cinco pendentes imprimem sozinhos; acima disso aparece um botão, para não disparar uma rajada.
37. **O DDI é acrescentado ao telefone do cliente** (10–11 dígitos, sem país) para o link `wa.me`. O número da loja já vem com DDI.
38. **O cliente não vê a própria avaliação depois de enviar** (FSD 8.2). O model `Avaliacao` não tem método que devolva o conteúdo ao cliente — só "já avaliado?".

### Clientes e avaliações

52. **A tela do cliente não tem formulário de dados.** O FSD 8.1 diz que o administrador não edita cadastro de cliente; em vez de só omitir os campos, o controller **não tem** método de salvar e a tela diz que é somente leitura. Testado: zero campos editáveis e nenhuma rota de salvar.
53. **`clientePorId` filtra pelo perfil.** O identificador de um administrador não abre a tela de cliente — responde 404. Sem isso, um administrador poderia ser bloqueado pela rota de bloqueio de cliente.
54. **O bloqueio já derrubava sessão desde a Fase 4.** `Autenticacao` reconfere a situação no banco a cada requisição, então a Fase 12 só precisou da tela: o efeito de "sessão cai na requisição seguinte" veio de graça e foi verificado agora.
55. **O nome na tela de avaliações vem de `pedidos.cliente_nome`**, a cópia histórica gravada na compra — não do cadastro atual. Se o cliente mudar de nome depois, a avaliação continua mostrando quem era na época.
56. **A avaliação também aparece no detalhe do pedido** (A04), que o FSD pedia e faltava completar desde a Fase 7.
57. **As estrelas são decorativas.** A informação de verdade é o número ao lado, e há rótulo para leitor de tela — a cor e o símbolo nunca carregam sozinhos o significado.

### Financeiro e estoque

39. **Dashboard e relatório usam a mesma base de data.** Faturamento e concluídos por `concluido_em`; filas por `criado_em`. Se um dia divergirem, o culpado é uma dessas consultas ter trocado de coluna.
40. **Dois `SELECT` agregados, nunca varredura.** Os sete indicadores do dia saem de duas consultas restritas ao dia, apoiadas nos índices da seção 11.5.
41. **No estoque, zero é quantidade válida** — o item pode estar em falta, e é isso que se quer registrar. Só negativo é recusado.
42. **Categoria de despesa com lançamentos não pode ser excluída**, só desativada: excluir deixaria a despesa sem classificação e estragaria relatórios passados.
43. **A data da despesa é a da despesa, não a do lançamento**, e pode ser retroativa.

### Interface

44. **Tokens vêm do cabeçalho YAML do `docs/DESIGN.md`**, não do texto descritivo. Raios: 12px, 24px e 999px. Medido no navegador: `--cor-primary` aplica `rgb(187,0,27)`, fundo `rgb(251,249,248)`, Plus Jakarta Sans nos títulos e Work Sans no texto.
45. **A cor nunca é a única informação.** Todo chip de status leva o texto junto; a comanda impressa não usa cor alguma.
46. **O carrossel usa o componente do Bootstrap**, já presente na cópia local — sem biblioteca nova.
47. **Bootstrap Icons em cópia local** foi a biblioteca de ícones adotada; o FSD não definia nenhuma e os mockups usavam CDN, que é proibida.
48. **Menu cresce conforme as telas nascem.** Link para rota inexistente daria 404 e confundiria quem testa.

### Escopo avaliado e recusado

49. **Personalização da comanda** (ordem dos blocos, negrito, alinhamento, ocultar) — **fora da v1**. Entra só o **tamanho da fonte**, na Fase 13 (`comanda.tamanho_fonte_px`, 9 a 20, padrão 12). Posicionamento livre não existe em cupom térmico: é fluxo de texto vertical. Ocultar blocos conflitaria com o conteúdo obrigatório da seção 5.3 do FSD. Registrado no FSD, seção 27, item 12.
50. **Programa de fidelidade** — fora da v1 no PRD, no DECISOES e no FSD seção 7. As insígnias em `docs/referencias/insignias/` ficam como insumo futuro; os níveis delas (Bronze/Prata/Ouro/Diamante) nem batem com os do mockup (Iron/Bronze/Silver/Gold).
51. **Link de recuperação gravado em arquivo, só em desenvolvimento** (confirmado com você). Em produção o envio é `mail()`, como o FSD 23 define.

### Fase 14 — logs

68. **A referência que o usuário vê é o identificador do registro.** `E42` é o registro 42 da tabela — o administrador acha na tela A20 sem procurar. Quando o banco está fora do ar não há identificador, então a referência começa com `A` e é gravada junto no arquivo de contingência, para os dois poderem ser cruzados.
69. **O tratador de erros fala com o PDO direto**, sem passar por `Modelo` nem por model nenhum. Se o erro que está sendo registrado for uma falha da camada de dados, usar essa mesma camada para registrá-lo geraria um segundo erro em cima do primeiro. Tudo ali é embrulhado em `try/catch` pela mesma razão.
70. **`registrarFalha` passou a ir para o banco com nível "aviso".** Antes só ia para o arquivo, e o administrador não tinha como ver na tela — falha de envio de e-mail, por exemplo, ficava invisível.
71. **404 e 403 não geram registro de erro.** São respostas previstas do sistema, não defeito. O acesso negado vai para o log de segurança, que é onde ele significa alguma coisa.
72. **`ACESSO_NEGADO` só é gravado quando existe registro alheio de verdade.** Identificador que não existe é link velho ou digitação errada; registrar isso encheria o log de ruído e esconderia a tentativa real. Para distinguir os dois casos entrou `existe()` em `Pedido` e `Endereco` — consultado **só** no caminho de falha.
73. **`Permissao::exigirPropriedade` era código morto** e foi substituído por `negarAcessoARegistro`. A propriedade continua sendo conferida dentro da consulta de cada model (`WHERE ... AND usuario_id = :x`), que é a proteção mais forte; o método novo cuida só do log e do 404.
74. **O log de erros gravava sempre "usuário nenhum".** Lia `$_SESSION['usuario_id']`, que nunca existiu — a sessão guarda em `sess_admin` e `sess_cliente`. Entrou `Autenticacao::usuarioIdNaSessao()`, que lê a sessão **sem** consultar o banco, justamente porque quem a chama pode estar tratando uma falha de banco.
75. **A tela A20 é somente leitura.** Não existe rota POST para log, e é de propósito: o log é o registro do que aconteceu, e apagá-lo tiraria o valor de tê-lo (FSD 19.2, retenção).
76. **Listagem paginada em 50 por página.** Log cresce sem limite; sem paginação a tela pararia de abrir depois de alguns meses de operação. Página inventada cai na primeira ou na última, em vez de dar erro.

### Fase 15 — revisão de segurança

77. **A lista de rotas POST do teste de CSRF sai do `app/rotas.php`**, não de uma lista escrita à mão. Rota nova entra no teste sozinha; lista à mão envelhece no dia em que alguém esquece de atualizá-la. Hoje são 57 rotas, todas recusando sem token.
78. **O item "nenhuma mensagem com detalhe técnico" é verificado com `APP_ENV = producao` de verdade.** A suíte altera o `config/config.php`, mede o que o usuário final veria e devolve o arquivo original, com rede de segurança em `register_shutdown_function`. Em desenvolvimento o detalhe aparece por decisão do FSD 20.2 — testar só nesse modo não provaria nada sobre produção.
79. **O bloqueio por tentativas é provado recusando a senha CERTA.** Contar mensagens de erro não prova nada: o que prova é que, durante o bloqueio, nem quem sabe a senha entra.
80. **A proteção das pastas internas é conferida nas duas camadas**: 404 pela web em 18 caminhos, e varredura de todo arquivo PHP interno confirmando a guarda de acesso direto — porque o FSD 24.7 diz que a aplicação não pode depender só do `.htaccess`.

### Fase 16 — qualidade

81. **O estado "carregando" faltava e foi construído.** O painel fica aberto o expediente inteiro: sem ele não havia como distinguir "está verificando" de "travou calado", e a loja só descobriria o problema quando um pedido não imprimisse. Agora mostra "Verificando novos pedidos…" durante o ciclo e "Última verificação às HH:MM" depois, com `aria-live` para leitor de tela. A prévia da comanda ganhou o equivalente.
82. **A animação nunca é a única informação.** O ícone gira, mas o texto ao lado diz o mesmo — e quem configurou menos movimento no sistema não vê o giro (`prefers-reduced-motion`).
83. **O teste de "nenhuma referência externa" procura REQUISIÇÃO, não a palavra "http".** Os arquivos do Bootstrap trazem o site do projeto no cabeçalho de licença; isso não busca nada. O que o teste procura é `src`, `href`, `action`, `url()`, `@import` e `fetch` apontando para fora.
84. **Raio 999px no botão "Buscar" é correto, não desvio.** Ele faz parte da barra de busca, e o `DESIGN.md` dá 999px a chips **e barras de busca**. Foi conferido subindo a árvore do elemento antes de concluir.

### Fase 17 — publicação

85. **O SQL exportado passou a incluir o administrador** (decisão sua, 12/08/2026). Sem ele, quem importasse o arquivo ficaria sem nenhuma forma de entrar: o administrador não tem cadastro público e não existe tela para criá-lo. Vai no arquivo **apenas o hash**; a senha é exibida uma vez no terminal e nasce como provisória, com troca obrigatória no primeiro login. A promessa do código mudou de "nem o hash vai" para "a senha não vai" — está registrado no seed.
86. **O bloco de configurações do SQL exportado usa `INSERT IGNORE`.** A migration 022 cria `comanda.tamanho_fonte_px` para bancos anteriores a ela, e o seed cria a mesma chave: num banco vazio as duas rodavam e a segunda abortava a importação inteira no índice único. Só uma importação de verdade revelaria isso.
87. **`database/verificar-ambiente.php` é da mesma família do executor de migrations**: só linha de comando, 404 pela web, guarda de `PHP_SAPI` antes de carregar configuração. Ele não altera nada — só reporta e devolve código de saída 1 quando há impedimento.
88. **A publicação em si não foi feita, e isso é dito em todo lugar.** O que dependia de acesso à Hostnet ficou preparado e documentado em `docs/DEPLOY.md`, com a lista de conferência pós-publicação. Marcar a fase inteira como concluída seria mentir sobre o que existe.

### Ferramentas de desenvolvimento

52. **As suítes de regressão viraram a pasta `testes/`, versionada.** O FSD não prevê essa pasta e é bom saber o porquê: manter 374 verificações fora do repositório significava perdê-las na primeira limpeza de pasta temporária, e voltar a repetir no braço a regressão de sete fases a cada fase nova. A pasta é ferramenta de desenvolvimento e **não vai para produção**; o FSD 25 continua valendo, porque a validação de cada fase segue manual pelos critérios de pronto.
53. **`testes/` é pasta interna, com as duas barreiras de sempre** (FSD 24.7): `.htaccess` respondendo 404 e checagem de `PHP_SAPI` em `testes/apoio.php` — carregado por todo arquivo da pasta — antes de ler configuração ou abrir conexão. Verificado: 404 no navegador e nenhuma saída sob SAPI CGI.
54. **Nenhum caminho de máquina nas suítes.** A raiz vem de `__DIR__` e a URL de `APP_URL`. As versões antigas fixavam `C:/xampp/htdocs/SistemaDelivery`, o que contrariava a regra de funcionar em qualquer subpasta (FSD 4.1 e 5.5).
55. **`testes/preparar.php` zera as tentativas de login das contas de teste.** As suítes erram a senha de propósito; duas execuções seguidas estouravam o limite do FSD 15.5 e a terceira reprovava 246 verificações por redirecionamento. Não era defeito, era a proteção funcionando — mas escondia defeito de verdade. Descoberto ao rodar a bateria três vezes seguidas.
56. **O executor repõe os dados de apoio antes de cada suíte.** Uma suíte limpa o que criou e podia levar junto algo que a seguinte esperava encontrar. Assim nenhuma depende da ordem.

### Fase 13 — parametrização

59. **Bairro com endereços vinculados não é excluído, só desativado.** Excluir deixaria endereços de clientes apontando para um registro que a aplicação não lista mais. Desativar resolve o caso real — parar de entregar ali — sem esse efeito. O aviso ao desativar diz **quantos** endereços perdem a entrega, porque o número é a informação que decide.
60. **Alterar a taxa vale só para pedidos futuros.** O pedido gravado guarda a própria cópia (FSD 18.4), então histórico e faturamento não mudam. A tela diz isso em vez de deixar o administrador descobrir depois.
61. **"Fechar o dia" desativa os intervalos, não os apaga.** Dia sem intervalo ativo já significa fechado (FSD 14.13); apagar obrigaria a redigitar o horário toda vez que a loja voltasse a abrir naquele dia.
62. **Fim menor que o início é intervalo que cruza a meia-noite**, não erro de digitação — é como a loja que fecha de madrugada cadastra 18:00 às 02:00. O que é recusado é início **igual** ao fim, que seria 24 horas disfarçadas de engano.
63. **A lista de chaves de configuração é fechada.** A gravação ignora chave que não esteja na seção 20.1, então o formulário não cria configuração nova nem alcança registro fora da lista.
64. **Toda faixa é validada no servidor.** O `min`/`max` do campo é conforto: intervalo de verificação em 1 segundo derrubaria a hospedagem compartilhada e fonte de comanda em 200 px estouraria o papel. As faixas com número no FSD são o intervalo (10 a 300) e a fonte (9 a 20); as demais têm limites escolhidos aqui só para impedir valor absurdo.
65. **O log de configuração guarda os NOMES das chaves alteradas, nunca os valores.** Um valor pode ser a chave Pix, que não vai para log (FSD 24.10).
66. **A prévia da comanda é a comanda de verdade**, mesmo layout e mesma view, com dados inventados. Uma prévia desenhada à parte poderia ficar bonita e mentir sobre o papel. Ela vive num quadro e recarrega ao mudar o campo.
67. **Um único tamanho em pixel na folha da comanda**: o do corpo. Todo o resto é múltiplo dele em `em`, e é isso que faz a comanda inteira escalar em proporção em vez de desalinhar título, item e total.

### Publicação

57. **Migrations em produção rodam por linha de comando.** Você confirmou que a Hostnet oferece SSH com PHP em linha de comando, então a Fase 17 usa `php database/migrar.php aplicar` no servidor. O `exportar-sql` permanece como plano B, para o caso de o acesso não sair como esperado — vale confirmar na prática no primeiro acesso, antes de contar com ele.
58. **`testes/` não é enviada para a hospedagem.** Junto com `docs/`, é a pasta que existe só em desenvolvimento. A lista de exclusão do envio entra na Fase 17.
