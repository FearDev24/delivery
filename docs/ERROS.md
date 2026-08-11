# ERROS — Devorandos

Registro dos erros encontrados durante a construção e das soluções aplicadas.

**Como usar:** sempre que um erro custar tempo para ser entendido — de ambiente, de configuração, de banco, de servidor ou de regra mal interpretada —, registre-o aqui usando o modelo abaixo. Os registros ficam em ordem cronológica, o mais recente no topo. Erros triviais, resolvidos na hora e sem chance de repetição, não precisam entrar.

**Modelo de registro:**

```text
## <data> - <título curto do erro>

- Sintoma:
- Causa:
- Solução aplicada:
- Como evitar no futuro:
```

---

## 07/08/2026 - Formulário de cadastro voltava vazio quando a validação falhava

- **Sintoma:** ao errar um campo no cadastro, as mensagens de erro apareciam corretamente, mas **todos os campos voltavam em branco** — o cliente tinha de digitar tudo de novo. Descoberto na rodada de verificação completa; o teste da Fase 4 tinha dado o comportamento como certo sem exercitá-lo.
- **Causa:** colisão de nome de variável dentro da `Visao`. O método `capturar(string $arquivo, array $dados)` fazia `extract($dados, EXTR_SKIP)`, e `EXTR_SKIP` **não sobrescreve variável que já existe**. Como o parâmetro do método já se chamava `$dados`, a chave `dados` enviada pelo controller era descartada, e a view enxergava o array inteiro da renderização no lugar dos dados do formulário. `$dados['nome']` não existia, e o campo saía vazio.
- **Solução aplicada:** os parâmetros de `Visao::capturar()` passaram a ter o prefixo `__` (`$__arquivo`, `$__dados`, `$__erro`), o que torna a colisão praticamente impossível. O motivo ficou comentado no próprio método.
- **Como evitar no futuro:** em qualquer função que use `extract()`, os parâmetros e variáveis locais precisam de nomes que nenhuma view vá usar. Vale lembrar que `$arquivo` e `$erro` tinham o mesmo problema em potencial — `$erro` só escapou porque só existe dentro do `catch`, depois do `extract`.
- **Lição de teste:** este defeito estava atrás de um caminho de FALHA (formulário inválido reexibido). Testar só o caminho de sucesso não o teria encontrado nunca.

---

## 07/08/2026 - Três falsos alarmes durante a verificação (erros nos testes, não no sistema)

Registrados para que ninguém "corrija" um comportamento que está certo:

- **`expira_em` do token parecia estar no passado.** O script de conferência consultava o banco sem chamar `date_default_timezone_set(APP_TIMEZONE)`, então comparava a hora de São Paulo gravada com a hora de Berlim do `php.ini`. **Todo script que conferir data no banco precisa aplicar o fuso da aplicação primeiro.**
- **Sessão "não expirava" por inatividade.** O teste fazia uma requisição no meio da espera, e cada requisição legítima renova a marca de atividade — que é exatamente o que o FSD 15.6 manda ("verifica a atividade mais recente"). Para medir inatividade, não pode haver nenhuma requisição durante a espera.
- **Login administrativo "não respondia".** O bloqueio por excesso de tentativas estava ativo para o IP `::1`, acumulado pelos testes anteriores da mesma sessão. Como a contagem é por IP, **todos os testes locais somam no mesmo balde**: zerar `tentativas_login` antes de cada bloco de teste de login.

---

## 07/08/2026 - Cadastro de cliente falhava com "Invalid parameter number"

- **Sintoma:** o cadastro com dados válidos respondia com a tela 500. O arquivo de contingência registrou `SQLSTATE[HY093]: Invalid parameter number` na instrução `UPDATE usuarios SET criado_por = :id WHERE id = :id`.
- **Causa:** a conexão PDO usa `ATTR_EMULATE_PREPARES => false`, ou seja, quem prepara a consulta é o próprio MySQL, e não o PHP. Nesse modo **o mesmo parâmetro nomeado não pode aparecer duas vezes** na instrução: o MySQL espera um valor para cada marcador. Com a emulação ligada (o padrão do PDO) o erro não apareceria — o PHP substituiria os dois.
- **Solução aplicada:** dois nomes diferentes para o mesmo valor: `UPDATE usuarios SET criado_por = :autor WHERE id = :id`, passando `[':autor' => $id, ':id' => $id]`.
- **Como evitar no futuro:** neste projeto, cada marcador da consulta precisa de um nome próprio, mesmo quando o valor se repete. Vale a pena lembrar que a emulação está desligada de propósito: é ela que garante consulta preparada de verdade no servidor, conforme o FSD 24.3.

---

## 07/08/2026 - Login redirecionava de volta para a própria tela de login

- **Sintoma:** depois de entrar com e-mail e senha corretos, o sistema redirecionava para `/entrar` em vez de levar o usuário à loja. A tela de login então percebia a sessão ativa e mandava para a home — funcionava, mas com um salto a mais e a impressão de que o login tinha falhado.
- **Causa:** o controller da tela de login chamava `Permissao::guardarDestino()`, que guarda a rota atual para retomar depois da autenticação. Só que a rota atual, naquele momento, era `entrar`. O sistema guardava o login como destino do próprio login.
- **Solução aplicada:** a chamada saiu do controller de login — quem guarda o destino é `Permissao::exigirCliente()`, no momento em que uma rota protegida barra o acesso. Como reforço, `guardarDestino()` passou a ignorar as telas de acesso (`entrar`, `cadastro`, `sair`, `recuperar-senha`, `redefinir-senha`, `trocar-senha`).
- **Como evitar no futuro:** "guardar de onde o usuário veio" só faz sentido no ponto em que ele é **interrompido**, nunca na tela que faz a interrupção.

---

## 07/08/2026 - Tela 404 exibia o caminho interno do arquivo

- **Sintoma:** ao acessar uma rota inexistente, a tela 404 mostrava, além da mensagem genérica, um bloco com `C:\xampp\htdocs\SistemaDelivery\app\Core\ErroHttp.php:46` e a pilha de chamadas.
- **Causa:** o tratador de erros montava o bloco de detalhe técnico para **qualquer** código de erro sempre que `APP_DEBUG` estivesse ligado. A intenção era ajudar no desenvolvimento, mas 404 e 403 não são defeitos: são respostas previstas do sistema. Além de inútil, o bloco expunha a estrutura de pastas — exatamente o que o FSD 24.5 proíbe.
- **Solução aplicada:** o detalhe técnico passou a aparecer **somente no erro 500**, e ainda assim só com `APP_DEBUG` ligado e `APP_ENV` diferente de `producao`. As telas 403 e 404 são genéricas em qualquer ambiente. Verificado depois com `APP_ENV = 'producao'`: nenhuma ocorrência de caminho, pilha ou mensagem de exceção na resposta.
- **Como evitar no futuro:** "modo desenvolvimento" não é permissão para exibir tudo. Antes de mostrar qualquer detalhe técnico numa tela, perguntar se aquela tela representa um **defeito** — se não representar, a informação não tem para que servir ali.

---

## 10/08/2026 - Menu administrativo estourou a largura da tela

- **Sintoma:** com a Fase 11, o menu da área administrativa passou a ter nove itens e apareceu barra de rolagem horizontal em toda tela administrativa — inclusive no desktop, com 946px de largura. O menu media 1002px numa linha só.
- **Causa:** a quebra de linha do cabeçalho administrativo tinha sido resolvida na Fase 7 **apenas dentro da media query de 720px**. Entre 721px e ~1100px, o `flex-wrap` continuava `nowrap` e o menu empurrava a página.
- **Solução aplicada:** `flex-wrap: wrap` em `.cabecalho-admin .cabecalho-publico__interno` e `.menu-admin` em **qualquer largura**, não só no celular.
- **Como evitar no futuro:** correção de estouro dentro de media query só resolve aquela faixa. Quando o elemento cresce com o tempo — um menu que ganha item a cada fase —, a quebra precisa valer sempre. E vale conferir a largura em uma faixa intermediária, não só em 375px e no monitor cheio.

---

## 10/08/2026 - Teste caía no login depois de redefinir a senha pelo banco

- **Sintoma:** o último bloco da suíte da Fase 10 reprovou sozinho. O teste de escape de conteúdo dizia que a observação não estava escapada, mas conferindo à mão a página escapava tudo corretamente.
- **Causa:** logo antes daquele bloco, o script devolvia a senha original do cliente com um `UPDATE` direto na tabela `usuarios`. A sessão guarda uma **impressão da senha** justamente para invalidar sessões antigas quando a senha muda (FSD 15.4). Trocar o hash por fora derrubou a sessão do próprio teste, e as requisições seguintes passaram a receber a tela de login — onde, claro, não há observação nenhuma para escapar.
- **Solução aplicada:** a devolução da senha foi movida para o bloco de limpeza, no fim do script, depois de todas as verificações.
- **Como evitar no futuro:** mexer em `senha_hash`, `situacao` ou `perfil` direto no banco **encerra a sessão** de quem estiver logado com aquele usuário. Num teste, isso vai para o fim; no meio do roteiro, é preciso autenticar de novo depois.

---

## 09/08/2026 - Script de teste dava falha em bloco por cookie e cache antigos

- **Sintoma:** a suíte da Fase 9 reprovou 32 de 50 verificações. O login do administrador parecia não funcionar, telas protegidas devolviam 200 em vez de 403, e um teste de arquivo apagado falhava. Pelo `curl`, na mão, tudo respondia certo.
- **Causa:** três problemas de higiene do próprio script, nenhum deles na aplicação.
  1. **Cookies antigos.** Uma execução anterior quebrou no meio e deixou o arquivo de cookie com um identificador de sessão que o servidor já não reconhecia. A execução seguinte tentava autenticar com ele.
  2. **Banco sujo.** As verificações de "estado vazio" e "carrossel não aparece" só dizem a verdade se a tabela começar vazia, e ela tinha sobras da execução quebrada.
  3. **Cache de `stat`.** O script chamou `is_file()` num caminho no começo do teste; depois o Apache apagou o arquivo, mas o `is_file()` seguinte devolveu o valor guardado em cache e o teste acusou que o arquivo não tinha sido removido.
- **Solução aplicada:** o script passou a apagar os arquivos de cookie e a limpar a tabela **no início**, não só no fim, e as verificações de arquivo passaram por uma função que chama `clearstatcache()` antes do `is_file()`.
- **Como evitar no futuro:** script de teste começa limpando o próprio estado, nunca só terminando. E, quando o arquivo é criado ou apagado por **outro processo** (o Apache), `is_file()` e `filesize()` exigem `clearstatcache()` antes — senão o teste enxerga o passado.

---

## 09/08/2026 - Commit quebrou quando a mensagem tinha aspas duplas

- **Sintoma:** `git commit -m @'...'@` no PowerShell falhou com vários `error: pathspec '...' did not match any file(s) known to git`. O Git leu pedaços da mensagem como se fossem nomes de arquivo. Commits anteriores, com o mesmo formato, tinham funcionado.
- **Causa:** a mensagem desta vez continha **aspas duplas** (`"Recebido"`, `"Saiu para entrega"`). O texto longo do PowerShell é literal, mas na hora de entregar o argumento a um executável **nativo**, o Windows PowerShell 5.1 remonta a linha de comando e as aspas duplas de dentro do texto passam a delimitar argumentos. A mensagem se parte em vários pedaços.
- **Solução aplicada:** escrever a mensagem num arquivo e usar `git commit -F caminho/arquivo.txt`. O texto vai inteiro, sem passar pela remontagem de argumentos.
- **Como evitar no futuro:** mensagem de commit com mais de uma linha **ou com aspas duplas** vai por arquivo, com `-F`. O `-m` com texto longo do PowerShell só é seguro quando não há aspas duplas no meio. Está relacionado ao erro de 06/08/2026 sobre heredoc — os dois nascem da diferença entre os dois terminais deste ambiente.

---

## 09/08/2026 - Filtro por cliente do painel não devolvia nada

- **Sintoma:** no painel de pedidos, filtrar por nome ou telefone do cliente não trazia resultado nenhum, e a tela de "nenhum pedido no filtro" também não aparecia direito. Os outros filtros (status, período) funcionavam.
- **Causa:** a consulta usava o **mesmo parâmetro nomeado duas vezes**: `... cliente_nome LIKE :cliente OR cliente_telefone LIKE :cliente`. A conexão do projeto tem `PDO::ATTR_EMULATE_PREPARES => false`, ou seja, usa prepared statements **nativos** do MySQL — e eles não aceitam um placeholder nomeado repetido na mesma instrução. A consulta lançava exceção e a requisição terminava na tela de erro.
- **Solução aplicada:** dois nomes distintos (`:cliente_nome` e `:cliente_telefone`) recebendo o mesmo valor.
- **Como evitar no futuro:** com prepares nativos, cada placeholder aparece **uma vez só** na instrução. Precisando do mesmo valor em dois lugares, criar dois parâmetros. Vale para todo `OR` de busca que compara o mesmo texto contra colunas diferentes.

---

## 09/08/2026 - Painel travado pelo diálogo de impressão

- **Sintoma:** ao abrir o painel de pedidos com um pedido ainda não impresso, a página congelava e nenhuma interação respondia. O navegador ficava preso.
- **Causa:** **não é defeito do código.** A impressão automática chama `window.print()`, que num navegador comum abre um diálogo modal e bloqueia a página até alguém responder. Com vários pedidos pendentes, um diálogo aparece atrás do outro.
- **Solução aplicada:** nenhuma alteração no código — o comportamento é o que o FSD especifica no fluxo F06, cuja pré-condição é "navegador configurado para impressão silenciosa". Para o ambiente da loja, o Chrome precisa ser iniciado com `--kiosk-printing` e ter a impressora térmica como padrão do sistema. A limitação ficou registrada em `docs/STATUS.md`, decisão A da Fase 7.
- **Como evitar no futuro:** ao testar o painel num navegador comum, deixar a fila sem pedidos pendentes de impressão (marcar como impresso no banco) ou aceitar que o diálogo vai aparecer. Não confundir esse travamento com defeito da tela.

---

## 09/08/2026 - Rolagem horizontal no celular depois do link "Carrinho"

- **Sintoma:** em 375px de largura, as telas do carrinho e do checkout tinham 691px de conteúdo, obrigando a rolar de lado. No desktop estava tudo certo.
- **Causa:** duas coisas somadas. (1) O cabeçalho ganhou o link "Carrinho" nesta fase, e `.cabecalho-publico__menu` era `display: flex` **sem `flex-wrap`** — os itens não quebravam linha e empurravam a página. (2) A regra de celular do item do carrinho usava `width: 100%` no subtotal dentro de um contêiner flex que também não quebrava, então o `100%` somava à largura da foto e dos dados em vez de ocupar uma linha nova.
- **Solução aplicada:** dentro da media query de 720px, `flex-wrap: wrap` em `.cabecalho-publico__interno`, `.cabecalho-publico__menu` e `.item-carrinho`, e troca de `width: 100%` por `flex-basis: 100%` no subtotal. O desktop não mudou.
- **Como evitar no futuro:** ao acrescentar item a um contêiner flex existente, conferir a largura em 375px **antes** de dar a tela por pronta. E em flex, para "ocupar a linha inteira", o certo é `flex-basis: 100%` com `flex-wrap: wrap` no pai — `width: 100%` não quebra linha sozinho.

---

## 07/08/2026 - Seed do administrador recusou o e-mail `admin@localhost`

- **Sintoma:** as 21 migrations aplicaram sem erro e as 12 configurações foram criadas, mas o executor terminou com `ERRO: ADMIN_EMAIL_INICIAL inválido em config/config.php: admin@localhost` e o administrador não foi criado.
- **Causa:** `filter_var($email, FILTER_VALIDATE_EMAIL)` recusa `admin@localhost`, porque o domínio não tem ponto. O valor tinha sido escolhido na Fase 1 pensando só em "é local, serve qualquer coisa", sem passar por validação nenhuma na época.
- **Solução aplicada:** `ADMIN_EMAIL_INICIAL` passou a ser `admin@devorandos.local` no `config/config.php`. A validação **não** foi afrouxada: ela está certa, porque é para esse endereço que a recuperação de senha seria enviada (FSD 15.4). O `config/config.exemplo.php` ganhou um comentário avisando que o valor precisa ser um e-mail em formato válido.
- **Como evitar no futuro:** valor de configuração que o código valida precisa ser testado quando é escrito, não quando é usado pela primeira vez. Ao criar um novo campo em `config.php`, conferir na hora qual validação a aplicação vai aplicar sobre ele.

---

## 06/08/2026 - Mensagem do primeiro commit gravada como "@"

- **Sintoma:** depois do `git commit`, o `git log` mostrava o commit com o assunto `@` em vez de "Estrutura inicial do projeto". Todo o texto da mensagem virou corpo do commit.
- **Causa:** a mensagem foi passada com a sintaxe de texto longo do PowerShell (`-m @'...'@`), mas o comando rodou no Bash, que não entende esse formato. O Bash leu o `@` como a primeira linha da mensagem.
- **Solução aplicada:** `git commit --amend -F -` com a mensagem vinda de um *heredoc* (`<<'MSG' ... MSG`), que é o formato correto no Bash. O `--amend` reescreve o commit anterior em vez de criar um novo.
- **Como evitar no futuro:** neste ambiente convivem dois terminais com sintaxes diferentes. Para mensagens de mais de uma linha, usar `git commit -F -` com heredoc no Bash, ou `git commit -m @'...'@` no PowerShell — nunca misturar os dois. Para mensagens de uma linha só, `git commit -m "texto"` funciona nos dois.

---

## 06/08/2026 - Pastas internas respondiam 403 em vez de 404

- **Sintoma:** o `.htaccess` de bloqueio das pastas internas devolvia 403, mas a verificação da Etapa 1 do FSD (seção 25) exige 404, para não confirmar a existência da pasta.
- **Causa:** `Require all denied` é avaliado na fase de autorização do Apache, que acontece **antes** da fase em que `RedirectMatch 404` e as regras de reescrita são aplicadas. O 403 sempre vencia.
- **Solução aplicada:** o `.htaccess` de cada pasta interna usa `RewriteRule ^ - [R=404,L]` dentro de `<IfModule mod_rewrite.c>` e mantém `Require all denied` / `Deny from all` dentro de `<IfModule !mod_rewrite.c>`. Assim os dois blocos nunca competem: com `mod_rewrite` a resposta é 404; sem ele, 403.
- **Como evitar no futuro:** ao combinar diretivas do Apache, lembrar da ordem das fases — autorização (`Require`, `Deny`) roda antes de reescrita e de `Redirect` declarados em `.htaccess`.

---

## 11/08/2026 - Rodar a bateria de testes duas vezes reprovava quase tudo

- **Sintoma:** a primeira execução das suítes passava com 374 aprovadas; a segunda reprovava 1; a terceira reprovava 246, com todas as telas devolvendo redirecionamento e a rota assíncrona devolvendo `{"erro":"sessao_expirada"}`. Parecia que a autenticação tinha quebrado por inteiro.
- **Causa:** não era defeito do sistema — era o bloqueio por excesso de tentativas do FSD 15.5 funcionando. As suítes erram a senha de propósito para exercitar o caminho de falha, e essas tentativas se acumulam em `tentativas_login` dentro da janela de `seguranca.tempo_bloqueio_min`. Passado o limite, a conta de teste para de autenticar e **todas** as verificações seguintes caem junto.
- **Solução aplicada:** `testes/preparar.php` apaga as tentativas das contas de teste antes de cada suíte. A regra do sistema fica intacta; só o ponto de partida é restaurado. Confirmado com três execuções seguidas: 374 aprovadas nas três.
- **Como evitar no futuro:** suíte que exercita caminho de falha precisa desfazer o efeito colateral dessa falha, não só o dado que criou. E uma bateria que só foi executada **uma vez** não provou ser repetível: rodar duas ou três vezes seguidas é parte do teste.

---

## 11/08/2026 - Suíte da Fase 6 deixava um pedido e reprovava a da Fase 7

- **Sintoma:** rodando as suítes em sequência, a da Fase 7 reprovava 19 verificações, começando por `Dois pedidos criados -> 3`. Rodada sozinha, passava.
- **Causa:** a suíte da Fase 6 apagava só os registros que criava direto no banco (endereço e pedido de outro cliente) e esquecia os pedidos criados pela própria aplicação durante o teste. A da Fase 7 conta pedidos e casa cada um pela posição, então um pedido sobrando desalinhava tudo.
- **Solução aplicada:** a suíte da Fase 6 guarda o maior identificador de pedido antes de começar e, no fim, apaga tudo acima dele — adicionais, itens e pedidos, nessa ordem — e verifica que nada sobrou. Além disso, `testes/rodar.php` repõe os dados de apoio antes de cada suíte, para que nenhuma dependa da ordem.
- **Como evitar no futuro:** limpar por marco (`id > marco anotado no início`) em vez de listar à mão o que apagar. A lista à mão sempre esquece o que o próprio sistema criou.

---

## 11/08/2026 - Aviso da tela estourando a largura no telefone

- **Sintoma:** a tela de horários (A18) tinha rolagem horizontal a 375 px de largura — 381 px de conteúdo em 360 px de tela. Nenhum elemento passava da borda pela medição de posição, o que confundia o diagnóstico.
- **Causa:** a classe `.aviso` é `display: flex` sem `flex-wrap`. Foi desenhada para ícone + texto, mas um parágrafo com `<strong>` dentro faz cada trecho virar um item de flex, e itens de flex não quebram linha por padrão. O texto ficava numa linha só. A medição por `getBoundingClientRect` não acusava porque o estouro estava no `scrollWidth` do contêiner, não na posição dos filhos.
- **Solução aplicada:** `flex-wrap: wrap` na própria regra `.aviso`, que conserta a classe inteira em vez de remendar uma tela. Confirmado em 28 combinações de tela e largura (1280, 946, 768 e 375 px), nenhuma com estouro.
- **Como evitar no futuro:** para achar estouro horizontal, comparar `scrollWidth` com `clientWidth` **elemento a elemento**, não só a posição das bordas. E lembrar que qualquer texto solto dentro de um contêiner flex vira item de flex.

---

## 11/08/2026 - Script da tela carregado do caminho errado

- **Sintoma:** a prévia da comanda não atualizava ao mudar o tamanho da fonte. O console acusava 404 e "Refused to execute script ... MIME type ('text/html')".
- **Causa:** `url_asset()` recebe o caminho **completo a partir da raiz do projeto**, incluindo o `assets/` — os layouts usam `url_asset('assets/js/app.js')`. Escrevi `url_asset('js/configuracoes.js')` supondo que a função acrescentasse o prefixo. O endereço resultante caiu no roteador, que devolveu a página de erro em HTML; o navegador recusou executar HTML como script.
- **Solução aplicada:** `url_asset('assets/js/configuracoes.js')`.
- **Como evitar no futuro:** o nome da função engana — ela não sabe o que é asset, só monta a URL a partir da base. Copiar o formato de uma chamada existente em `app/Views/layouts/` antes de escrever a primeira de um arquivo novo.
- **Observação:** o teste automatizado não pegaria isto sozinho, porque a tela funciona sem o script — a prévia é melhoria, não requisito. Foi o console do navegador que acusou. Vale a lembrança de que conferir a tela no navegador não é opcional.

---

## 11/08/2026 - Log de erros gravava sempre "usuário nenhum"

- **Sintoma:** o campo `usuario_id` do log de erros vinha vazio mesmo com administrador autenticado. O mesmo valia para o campo `usuario` do arquivo de contingência, desde a Fase 3.
- **Causa:** o código lia `$_SESSION['usuario_id']`, chave que nunca existiu. A `Autenticacao` guarda a sessão em `$_SESSION['sess_admin']` e `$_SESSION['sess_cliente']`, cada uma com o próprio `usuario_id` dentro — são duas sessões separadas por exigência do FSD 15.3.
- **Solução aplicada:** `Autenticacao::usuarioIdNaSessao()`, que olha as duas áreas (administrativa primeiro) e lê **apenas** o `$_SESSION`, sem consultar o banco. A consulta ao banco seria errada aqui: quem chama pode estar justamente tratando uma falha de banco.
- **Como evitar no futuro:** não adivinhar o formato da sessão. Quando precisar de um dado dela, procurar o método que a classe dona já expõe — e, se não existir, criar um lá em vez de ler a estrutura de fora.

---

## 11/08/2026 - Formulário de filtros quebrado na tela de logs

- **Sintoma:** na tela A20 os campos de filtro apareciam empilhados e jogados à direita, em vez de lado a lado como nas outras telas de filtro.
- **Causa:** escrevi `class="formulario filtros"`. As duas classes definem `display` conflitante — `.formulario` empilha em coluna e `.filtros` alinha em linha. As telas de filtro que já existiam usam `class="cartao filtros"`.
- **Solução aplicada:** `class="cartao filtros"`, igual às demais.
- **Como evitar no futuro:** antes de combinar duas classes de layout, conferir como o padrão já resolvido no projeto faz. O teste automatizado passa nos dois casos: layout quebrado não muda o HTML, só a aparência — quem pega isso é o navegador.

---

## 11/08/2026 - Falha intermitente na suíte da Fase 7, não reproduzida

- **Sintoma:** numa execução da bateria completa, a suíte da Fase 7 reprovou 38 verificações em cascata, a partir de "Comanda tem o total". A execução seguinte, sem nenhuma alteração, passou.
- **Causa: NÃO IDENTIFICADA.** A hipótese inicial era cache de bytecode do PHP servindo arquivo velho logo após uma edição, mas o `opcache` não está sequer habilitado no `php.ini` deste ambiente — a hipótese foi descartada.
- **O que foi feito:** 13 execuções seguidas da bateria completa depois disso, incluindo a repetição da sequência exata que precedeu a falha (suíte da Fase 14 isolada e depois a bateria). Todas as 13 passaram com 571 aprovadas e nenhuma reprovação. Não foi possível reproduzir.
- **Situação em 11/08/2026, mais tarde: reapareceu e a causa foi identificada.** Ver a entrada seguinte.

---

## 11/08/2026 - Suítes reprovando uma a outra por sujeira deixada para trás

- **Sintoma:** durante a Fase 15, a bateria completa passou a reprovar de forma instável — ora a suíte da Fase 7 em "Comanda tem o total", ora a da Fase 9 em "Pasta uploads/banners limpa", ora a da Fase 14. O número de reprovações mudava a cada execução (1, 2, 88), o que dava aparência de defeito aleatório. É a mesma instabilidade registrada na entrada anterior, agora reproduzível.
- **Causa: sujeira acumulada entre execuções**, de duas origens distintas:
  1. A suíte da Fase 15 enviava uma imagem de verdade para testar o upload legítimo e apagava só o registro no banco, deixando o **arquivo em `uploads/banners/`**. A suíte da Fase 9 confere que essa pasta termina vazia. A cada execução sobrava mais um arquivo, e o resultado dependia de quantos já havia.
  2. A suíte da Fase 14 contava eventos de acesso negado filtrando **só pelo identificador**, sem a entidade. Como pedido e endereço têm numeração própria, um evento de `enderecos` com o mesmo número era contado junto.
- **Solução aplicada:** a suíte da Fase 15 apaga também o arquivo do disco, e a da Fase 14 filtra por `entidade = 'pedidos'`. Os dois arquivos órfãos que já estavam em `uploads/banners/` foram removidos. Depois disso: **8 execuções seguidas da bateria completa, 653 aprovadas em todas**, incluindo as sequências que quebravam antes (suíte isolada seguida da bateria).
- **Como evitar no futuro:** limpar o que se cria **em disco**, não só no banco — a limpeza que olha apenas para tabelas parece completa e não é. E contagem de log filtra sempre por evento **e** entidade **e** identificador: numeração se repete entre tabelas, e o teste passa a medir coincidência.
- **Sobre a falha anterior:** a "Comanda tem o total" da entrada acima é dessa mesma família — estado vazando entre execuções. Não consegui amarrá-la a um artefato específico, então não afirmo que aquela ocorrência exata está explicada; afirmo que a classe de problema foi encontrada e corrigida, e que não reapareceu em 8 baterias seguidas.
