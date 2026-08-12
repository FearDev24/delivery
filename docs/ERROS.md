# ERROS â€” Devorandos

Registro dos erros encontrados durante a construÃ§Ã£o e das soluÃ§Ãµes aplicadas.

**Como usar:** sempre que um erro custar tempo para ser entendido â€” de ambiente, de configuraÃ§Ã£o, de banco, de servidor ou de regra mal interpretada â€”, registre-o aqui usando o modelo abaixo. Os registros ficam em ordem cronolÃ³gica, o mais recente no topo. Erros triviais, resolvidos na hora e sem chance de repetiÃ§Ã£o, nÃ£o precisam entrar.

**Modelo de registro:**

```text
## <data> - <tÃ­tulo curto do erro>

- Sintoma:
- Causa:
- SoluÃ§Ã£o aplicada:
- Como evitar no futuro:
```

---

## 07/08/2026 - FormulÃ¡rio de cadastro voltava vazio quando a validaÃ§Ã£o falhava

- **Sintoma:** ao errar um campo no cadastro, as mensagens de erro apareciam corretamente, mas **todos os campos voltavam em branco** â€” o cliente tinha de digitar tudo de novo. Descoberto na rodada de verificaÃ§Ã£o completa; o teste da Fase 4 tinha dado o comportamento como certo sem exercitÃ¡-lo.
- **Causa:** colisÃ£o de nome de variÃ¡vel dentro da `Visao`. O mÃ©todo `capturar(string $arquivo, array $dados)` fazia `extract($dados, EXTR_SKIP)`, e `EXTR_SKIP` **nÃ£o sobrescreve variÃ¡vel que jÃ¡ existe**. Como o parÃ¢metro do mÃ©todo jÃ¡ se chamava `$dados`, a chave `dados` enviada pelo controller era descartada, e a view enxergava o array inteiro da renderizaÃ§Ã£o no lugar dos dados do formulÃ¡rio. `$dados['nome']` nÃ£o existia, e o campo saÃ­a vazio.
- **SoluÃ§Ã£o aplicada:** os parÃ¢metros de `Visao::capturar()` passaram a ter o prefixo `__` (`$__arquivo`, `$__dados`, `$__erro`), o que torna a colisÃ£o praticamente impossÃ­vel. O motivo ficou comentado no prÃ³prio mÃ©todo.
- **Como evitar no futuro:** em qualquer funÃ§Ã£o que use `extract()`, os parÃ¢metros e variÃ¡veis locais precisam de nomes que nenhuma view vÃ¡ usar. Vale lembrar que `$arquivo` e `$erro` tinham o mesmo problema em potencial â€” `$erro` sÃ³ escapou porque sÃ³ existe dentro do `catch`, depois do `extract`.
- **LiÃ§Ã£o de teste:** este defeito estava atrÃ¡s de um caminho de FALHA (formulÃ¡rio invÃ¡lido reexibido). Testar sÃ³ o caminho de sucesso nÃ£o o teria encontrado nunca.

---

## 07/08/2026 - TrÃªs falsos alarmes durante a verificaÃ§Ã£o (erros nos testes, nÃ£o no sistema)

Registrados para que ninguÃ©m "corrija" um comportamento que estÃ¡ certo:

- **`expira_em` do token parecia estar no passado.** O script de conferÃªncia consultava o banco sem chamar `date_default_timezone_set(APP_TIMEZONE)`, entÃ£o comparava a hora de SÃ£o Paulo gravada com a hora de Berlim do `php.ini`. **Todo script que conferir data no banco precisa aplicar o fuso da aplicaÃ§Ã£o primeiro.**
- **SessÃ£o "nÃ£o expirava" por inatividade.** O teste fazia uma requisiÃ§Ã£o no meio da espera, e cada requisiÃ§Ã£o legÃ­tima renova a marca de atividade â€” que Ã© exatamente o que o FSD 15.6 manda ("verifica a atividade mais recente"). Para medir inatividade, nÃ£o pode haver nenhuma requisiÃ§Ã£o durante a espera.
- **Login administrativo "nÃ£o respondia".** O bloqueio por excesso de tentativas estava ativo para o IP `::1`, acumulado pelos testes anteriores da mesma sessÃ£o. Como a contagem Ã© por IP, **todos os testes locais somam no mesmo balde**: zerar `tentativas_login` antes de cada bloco de teste de login.

---

## 07/08/2026 - Cadastro de cliente falhava com "Invalid parameter number"

- **Sintoma:** o cadastro com dados vÃ¡lidos respondia com a tela 500. O arquivo de contingÃªncia registrou `SQLSTATE[HY093]: Invalid parameter number` na instruÃ§Ã£o `UPDATE usuarios SET criado_por = :id WHERE id = :id`.
- **Causa:** a conexÃ£o PDO usa `ATTR_EMULATE_PREPARES => false`, ou seja, quem prepara a consulta Ã© o prÃ³prio MySQL, e nÃ£o o PHP. Nesse modo **o mesmo parÃ¢metro nomeado nÃ£o pode aparecer duas vezes** na instruÃ§Ã£o: o MySQL espera um valor para cada marcador. Com a emulaÃ§Ã£o ligada (o padrÃ£o do PDO) o erro nÃ£o apareceria â€” o PHP substituiria os dois.
- **SoluÃ§Ã£o aplicada:** dois nomes diferentes para o mesmo valor: `UPDATE usuarios SET criado_por = :autor WHERE id = :id`, passando `[':autor' => $id, ':id' => $id]`.
- **Como evitar no futuro:** neste projeto, cada marcador da consulta precisa de um nome prÃ³prio, mesmo quando o valor se repete. Vale a pena lembrar que a emulaÃ§Ã£o estÃ¡ desligada de propÃ³sito: Ã© ela que garante consulta preparada de verdade no servidor, conforme o FSD 24.3.

---

## 07/08/2026 - Login redirecionava de volta para a prÃ³pria tela de login

- **Sintoma:** depois de entrar com e-mail e senha corretos, o sistema redirecionava para `/entrar` em vez de levar o usuÃ¡rio Ã  loja. A tela de login entÃ£o percebia a sessÃ£o ativa e mandava para a home â€” funcionava, mas com um salto a mais e a impressÃ£o de que o login tinha falhado.
- **Causa:** o controller da tela de login chamava `Permissao::guardarDestino()`, que guarda a rota atual para retomar depois da autenticaÃ§Ã£o. SÃ³ que a rota atual, naquele momento, era `entrar`. O sistema guardava o login como destino do prÃ³prio login.
- **SoluÃ§Ã£o aplicada:** a chamada saiu do controller de login â€” quem guarda o destino Ã© `Permissao::exigirCliente()`, no momento em que uma rota protegida barra o acesso. Como reforÃ§o, `guardarDestino()` passou a ignorar as telas de acesso (`entrar`, `cadastro`, `sair`, `recuperar-senha`, `redefinir-senha`, `trocar-senha`).
- **Como evitar no futuro:** "guardar de onde o usuÃ¡rio veio" sÃ³ faz sentido no ponto em que ele Ã© **interrompido**, nunca na tela que faz a interrupÃ§Ã£o.

---

## 07/08/2026 - Tela 404 exibia o caminho interno do arquivo

- **Sintoma:** ao acessar uma rota inexistente, a tela 404 mostrava, alÃ©m da mensagem genÃ©rica, um bloco com `C:\xampp\htdocs\SistemaDelivery\app\Core\ErroHttp.php:46` e a pilha de chamadas.
- **Causa:** o tratador de erros montava o bloco de detalhe tÃ©cnico para **qualquer** cÃ³digo de erro sempre que `APP_DEBUG` estivesse ligado. A intenÃ§Ã£o era ajudar no desenvolvimento, mas 404 e 403 nÃ£o sÃ£o defeitos: sÃ£o respostas previstas do sistema. AlÃ©m de inÃºtil, o bloco expunha a estrutura de pastas â€” exatamente o que o FSD 24.5 proÃ­be.
- **SoluÃ§Ã£o aplicada:** o detalhe tÃ©cnico passou a aparecer **somente no erro 500**, e ainda assim sÃ³ com `APP_DEBUG` ligado e `APP_ENV` diferente de `producao`. As telas 403 e 404 sÃ£o genÃ©ricas em qualquer ambiente. Verificado depois com `APP_ENV = 'producao'`: nenhuma ocorrÃªncia de caminho, pilha ou mensagem de exceÃ§Ã£o na resposta.
- **Como evitar no futuro:** "modo desenvolvimento" nÃ£o Ã© permissÃ£o para exibir tudo. Antes de mostrar qualquer detalhe tÃ©cnico numa tela, perguntar se aquela tela representa um **defeito** â€” se nÃ£o representar, a informaÃ§Ã£o nÃ£o tem para que servir ali.

---

## 10/08/2026 - Menu administrativo estourou a largura da tela

- **Sintoma:** com a Fase 11, o menu da Ã¡rea administrativa passou a ter nove itens e apareceu barra de rolagem horizontal em toda tela administrativa â€” inclusive no desktop, com 946px de largura. O menu media 1002px numa linha sÃ³.
- **Causa:** a quebra de linha do cabeÃ§alho administrativo tinha sido resolvida na Fase 7 **apenas dentro da media query de 720px**. Entre 721px e ~1100px, o `flex-wrap` continuava `nowrap` e o menu empurrava a pÃ¡gina.
- **SoluÃ§Ã£o aplicada:** `flex-wrap: wrap` em `.cabecalho-admin .cabecalho-publico__interno` e `.menu-admin` em **qualquer largura**, nÃ£o sÃ³ no celular.
- **Como evitar no futuro:** correÃ§Ã£o de estouro dentro de media query sÃ³ resolve aquela faixa. Quando o elemento cresce com o tempo â€” um menu que ganha item a cada fase â€”, a quebra precisa valer sempre. E vale conferir a largura em uma faixa intermediÃ¡ria, nÃ£o sÃ³ em 375px e no monitor cheio.

---

## 10/08/2026 - Teste caÃ­a no login depois de redefinir a senha pelo banco

- **Sintoma:** o Ãºltimo bloco da suÃ­te da Fase 10 reprovou sozinho. O teste de escape de conteÃºdo dizia que a observaÃ§Ã£o nÃ£o estava escapada, mas conferindo Ã  mÃ£o a pÃ¡gina escapava tudo corretamente.
- **Causa:** logo antes daquele bloco, o script devolvia a senha original do cliente com um `UPDATE` direto na tabela `usuarios`. A sessÃ£o guarda uma **impressÃ£o da senha** justamente para invalidar sessÃµes antigas quando a senha muda (FSD 15.4). Trocar o hash por fora derrubou a sessÃ£o do prÃ³prio teste, e as requisiÃ§Ãµes seguintes passaram a receber a tela de login â€” onde, claro, nÃ£o hÃ¡ observaÃ§Ã£o nenhuma para escapar.
- **SoluÃ§Ã£o aplicada:** a devoluÃ§Ã£o da senha foi movida para o bloco de limpeza, no fim do script, depois de todas as verificaÃ§Ãµes.
- **Como evitar no futuro:** mexer em `senha_hash`, `situacao` ou `perfil` direto no banco **encerra a sessÃ£o** de quem estiver logado com aquele usuÃ¡rio. Num teste, isso vai para o fim; no meio do roteiro, Ã© preciso autenticar de novo depois.

---

## 09/08/2026 - Script de teste dava falha em bloco por cookie e cache antigos

- **Sintoma:** a suÃ­te da Fase 9 reprovou 32 de 50 verificaÃ§Ãµes. O login do administrador parecia nÃ£o funcionar, telas protegidas devolviam 200 em vez de 403, e um teste de arquivo apagado falhava. Pelo `curl`, na mÃ£o, tudo respondia certo.
- **Causa:** trÃªs problemas de higiene do prÃ³prio script, nenhum deles na aplicaÃ§Ã£o.
  1. **Cookies antigos.** Uma execuÃ§Ã£o anterior quebrou no meio e deixou o arquivo de cookie com um identificador de sessÃ£o que o servidor jÃ¡ nÃ£o reconhecia. A execuÃ§Ã£o seguinte tentava autenticar com ele.
  2. **Banco sujo.** As verificaÃ§Ãµes de "estado vazio" e "carrossel nÃ£o aparece" sÃ³ dizem a verdade se a tabela comeÃ§ar vazia, e ela tinha sobras da execuÃ§Ã£o quebrada.
  3. **Cache de `stat`.** O script chamou `is_file()` num caminho no comeÃ§o do teste; depois o Apache apagou o arquivo, mas o `is_file()` seguinte devolveu o valor guardado em cache e o teste acusou que o arquivo nÃ£o tinha sido removido.
- **SoluÃ§Ã£o aplicada:** o script passou a apagar os arquivos de cookie e a limpar a tabela **no inÃ­cio**, nÃ£o sÃ³ no fim, e as verificaÃ§Ãµes de arquivo passaram por uma funÃ§Ã£o que chama `clearstatcache()` antes do `is_file()`.
- **Como evitar no futuro:** script de teste comeÃ§a limpando o prÃ³prio estado, nunca sÃ³ terminando. E, quando o arquivo Ã© criado ou apagado por **outro processo** (o Apache), `is_file()` e `filesize()` exigem `clearstatcache()` antes â€” senÃ£o o teste enxerga o passado.

---

## 09/08/2026 - Commit quebrou quando a mensagem tinha aspas duplas

- **Sintoma:** `git commit -m @'...'@` no PowerShell falhou com vÃ¡rios `error: pathspec '...' did not match any file(s) known to git`. O Git leu pedaÃ§os da mensagem como se fossem nomes de arquivo. Commits anteriores, com o mesmo formato, tinham funcionado.
- **Causa:** a mensagem desta vez continha **aspas duplas** (`"Recebido"`, `"Saiu para entrega"`). O texto longo do PowerShell Ã© literal, mas na hora de entregar o argumento a um executÃ¡vel **nativo**, o Windows PowerShell 5.1 remonta a linha de comando e as aspas duplas de dentro do texto passam a delimitar argumentos. A mensagem se parte em vÃ¡rios pedaÃ§os.
- **SoluÃ§Ã£o aplicada:** escrever a mensagem num arquivo e usar `git commit -F caminho/arquivo.txt`. O texto vai inteiro, sem passar pela remontagem de argumentos.
- **Como evitar no futuro:** mensagem de commit com mais de uma linha **ou com aspas duplas** vai por arquivo, com `-F`. O `-m` com texto longo do PowerShell sÃ³ Ã© seguro quando nÃ£o hÃ¡ aspas duplas no meio. EstÃ¡ relacionado ao erro de 06/08/2026 sobre heredoc â€” os dois nascem da diferenÃ§a entre os dois terminais deste ambiente.

---

## 09/08/2026 - Filtro por cliente do painel nÃ£o devolvia nada

- **Sintoma:** no painel de pedidos, filtrar por nome ou telefone do cliente nÃ£o trazia resultado nenhum, e a tela de "nenhum pedido no filtro" tambÃ©m nÃ£o aparecia direito. Os outros filtros (status, perÃ­odo) funcionavam.
- **Causa:** a consulta usava o **mesmo parÃ¢metro nomeado duas vezes**: `... cliente_nome LIKE :cliente OR cliente_telefone LIKE :cliente`. A conexÃ£o do projeto tem `PDO::ATTR_EMULATE_PREPARES => false`, ou seja, usa prepared statements **nativos** do MySQL â€” e eles nÃ£o aceitam um placeholder nomeado repetido na mesma instruÃ§Ã£o. A consulta lanÃ§ava exceÃ§Ã£o e a requisiÃ§Ã£o terminava na tela de erro.
- **SoluÃ§Ã£o aplicada:** dois nomes distintos (`:cliente_nome` e `:cliente_telefone`) recebendo o mesmo valor.
- **Como evitar no futuro:** com prepares nativos, cada placeholder aparece **uma vez sÃ³** na instruÃ§Ã£o. Precisando do mesmo valor em dois lugares, criar dois parÃ¢metros. Vale para todo `OR` de busca que compara o mesmo texto contra colunas diferentes.

---

## 09/08/2026 - Painel travado pelo diÃ¡logo de impressÃ£o

- **Sintoma:** ao abrir o painel de pedidos com um pedido ainda nÃ£o impresso, a pÃ¡gina congelava e nenhuma interaÃ§Ã£o respondia. O navegador ficava preso.
- **Causa:** **nÃ£o Ã© defeito do cÃ³digo.** A impressÃ£o automÃ¡tica chama `window.print()`, que num navegador comum abre um diÃ¡logo modal e bloqueia a pÃ¡gina atÃ© alguÃ©m responder. Com vÃ¡rios pedidos pendentes, um diÃ¡logo aparece atrÃ¡s do outro.
- **SoluÃ§Ã£o aplicada:** nenhuma alteraÃ§Ã£o no cÃ³digo â€” o comportamento Ã© o que o FSD especifica no fluxo F06, cuja prÃ©-condiÃ§Ã£o Ã© "navegador configurado para impressÃ£o silenciosa". Para o ambiente da loja, o Chrome precisa ser iniciado com `--kiosk-printing` e ter a impressora tÃ©rmica como padrÃ£o do sistema. A limitaÃ§Ã£o ficou registrada em `docs/STATUS.md`, decisÃ£o A da Fase 7.
- **Como evitar no futuro:** ao testar o painel num navegador comum, deixar a fila sem pedidos pendentes de impressÃ£o (marcar como impresso no banco) ou aceitar que o diÃ¡logo vai aparecer. NÃ£o confundir esse travamento com defeito da tela.

---

## 09/08/2026 - Rolagem horizontal no celular depois do link "Carrinho"

- **Sintoma:** em 375px de largura, as telas do carrinho e do checkout tinham 691px de conteÃºdo, obrigando a rolar de lado. No desktop estava tudo certo.
- **Causa:** duas coisas somadas. (1) O cabeÃ§alho ganhou o link "Carrinho" nesta fase, e `.cabecalho-publico__menu` era `display: flex` **sem `flex-wrap`** â€” os itens nÃ£o quebravam linha e empurravam a pÃ¡gina. (2) A regra de celular do item do carrinho usava `width: 100%` no subtotal dentro de um contÃªiner flex que tambÃ©m nÃ£o quebrava, entÃ£o o `100%` somava Ã  largura da foto e dos dados em vez de ocupar uma linha nova.
- **SoluÃ§Ã£o aplicada:** dentro da media query de 720px, `flex-wrap: wrap` em `.cabecalho-publico__interno`, `.cabecalho-publico__menu` e `.item-carrinho`, e troca de `width: 100%` por `flex-basis: 100%` no subtotal. O desktop nÃ£o mudou.
- **Como evitar no futuro:** ao acrescentar item a um contÃªiner flex existente, conferir a largura em 375px **antes** de dar a tela por pronta. E em flex, para "ocupar a linha inteira", o certo Ã© `flex-basis: 100%` com `flex-wrap: wrap` no pai â€” `width: 100%` nÃ£o quebra linha sozinho.

---

## 07/08/2026 - Seed do administrador recusou o e-mail `admin@localhost`

- **Sintoma:** as 21 migrations aplicaram sem erro e as 12 configuraÃ§Ãµes foram criadas, mas o executor terminou com `ERRO: ADMIN_EMAIL_INICIAL invÃ¡lido em config/config.php: admin@localhost` e o administrador nÃ£o foi criado.
- **Causa:** `filter_var($email, FILTER_VALIDATE_EMAIL)` recusa `admin@localhost`, porque o domÃ­nio nÃ£o tem ponto. O valor tinha sido escolhido na Fase 1 pensando sÃ³ em "Ã© local, serve qualquer coisa", sem passar por validaÃ§Ã£o nenhuma na Ã©poca.
- **SoluÃ§Ã£o aplicada:** `ADMIN_EMAIL_INICIAL` passou a ser `admin@devorandos.local` no `config/config.php`. A validaÃ§Ã£o **nÃ£o** foi afrouxada: ela estÃ¡ certa, porque Ã© para esse endereÃ§o que a recuperaÃ§Ã£o de senha seria enviada (FSD 15.4). O `config/config.exemplo.php` ganhou um comentÃ¡rio avisando que o valor precisa ser um e-mail em formato vÃ¡lido.
- **Como evitar no futuro:** valor de configuraÃ§Ã£o que o cÃ³digo valida precisa ser testado quando Ã© escrito, nÃ£o quando Ã© usado pela primeira vez. Ao criar um novo campo em `config.php`, conferir na hora qual validaÃ§Ã£o a aplicaÃ§Ã£o vai aplicar sobre ele.

---

## 06/08/2026 - Mensagem do primeiro commit gravada como "@"

- **Sintoma:** depois do `git commit`, o `git log` mostrava o commit com o assunto `@` em vez de "Estrutura inicial do projeto". Todo o texto da mensagem virou corpo do commit.
- **Causa:** a mensagem foi passada com a sintaxe de texto longo do PowerShell (`-m @'...'@`), mas o comando rodou no Bash, que nÃ£o entende esse formato. O Bash leu o `@` como a primeira linha da mensagem.
- **SoluÃ§Ã£o aplicada:** `git commit --amend -F -` com a mensagem vinda de um *heredoc* (`<<'MSG' ... MSG`), que Ã© o formato correto no Bash. O `--amend` reescreve o commit anterior em vez de criar um novo.
- **Como evitar no futuro:** neste ambiente convivem dois terminais com sintaxes diferentes. Para mensagens de mais de uma linha, usar `git commit -F -` com heredoc no Bash, ou `git commit -m @'...'@` no PowerShell â€” nunca misturar os dois. Para mensagens de uma linha sÃ³, `git commit -m "texto"` funciona nos dois.

---

## 06/08/2026 - Pastas internas respondiam 403 em vez de 404

- **Sintoma:** o `.htaccess` de bloqueio das pastas internas devolvia 403, mas a verificaÃ§Ã£o da Etapa 1 do FSD (seÃ§Ã£o 25) exige 404, para nÃ£o confirmar a existÃªncia da pasta.
- **Causa:** `Require all denied` Ã© avaliado na fase de autorizaÃ§Ã£o do Apache, que acontece **antes** da fase em que `RedirectMatch 404` e as regras de reescrita sÃ£o aplicadas. O 403 sempre vencia.
- **SoluÃ§Ã£o aplicada:** o `.htaccess` de cada pasta interna usa `RewriteRule ^ - [R=404,L]` dentro de `<IfModule mod_rewrite.c>` e mantÃ©m `Require all denied` / `Deny from all` dentro de `<IfModule !mod_rewrite.c>`. Assim os dois blocos nunca competem: com `mod_rewrite` a resposta Ã© 404; sem ele, 403.
- **Como evitar no futuro:** ao combinar diretivas do Apache, lembrar da ordem das fases â€” autorizaÃ§Ã£o (`Require`, `Deny`) roda antes de reescrita e de `Redirect` declarados em `.htaccess`.

---

## 11/08/2026 - Rodar a bateria de testes duas vezes reprovava quase tudo

- **Sintoma:** a primeira execuÃ§Ã£o das suÃ­tes passava com 374 aprovadas; a segunda reprovava 1; a terceira reprovava 246, com todas as telas devolvendo redirecionamento e a rota assÃ­ncrona devolvendo `{"erro":"sessao_expirada"}`. Parecia que a autenticaÃ§Ã£o tinha quebrado por inteiro.
- **Causa:** nÃ£o era defeito do sistema â€” era o bloqueio por excesso de tentativas do FSD 15.5 funcionando. As suÃ­tes erram a senha de propÃ³sito para exercitar o caminho de falha, e essas tentativas se acumulam em `tentativas_login` dentro da janela de `seguranca.tempo_bloqueio_min`. Passado o limite, a conta de teste para de autenticar e **todas** as verificaÃ§Ãµes seguintes caem junto.
- **SoluÃ§Ã£o aplicada:** `testes/preparar.php` apaga as tentativas das contas de teste antes de cada suÃ­te. A regra do sistema fica intacta; sÃ³ o ponto de partida Ã© restaurado. Confirmado com trÃªs execuÃ§Ãµes seguidas: 374 aprovadas nas trÃªs.
- **Como evitar no futuro:** suÃ­te que exercita caminho de falha precisa desfazer o efeito colateral dessa falha, nÃ£o sÃ³ o dado que criou. E uma bateria que sÃ³ foi executada **uma vez** nÃ£o provou ser repetÃ­vel: rodar duas ou trÃªs vezes seguidas Ã© parte do teste.

---

## 11/08/2026 - SuÃ­te da Fase 6 deixava um pedido e reprovava a da Fase 7

- **Sintoma:** rodando as suÃ­tes em sequÃªncia, a da Fase 7 reprovava 19 verificaÃ§Ãµes, comeÃ§ando por `Dois pedidos criados -> 3`. Rodada sozinha, passava.
- **Causa:** a suÃ­te da Fase 6 apagava sÃ³ os registros que criava direto no banco (endereÃ§o e pedido de outro cliente) e esquecia os pedidos criados pela prÃ³pria aplicaÃ§Ã£o durante o teste. A da Fase 7 conta pedidos e casa cada um pela posiÃ§Ã£o, entÃ£o um pedido sobrando desalinhava tudo.
- **SoluÃ§Ã£o aplicada:** a suÃ­te da Fase 6 guarda o maior identificador de pedido antes de comeÃ§ar e, no fim, apaga tudo acima dele â€” adicionais, itens e pedidos, nessa ordem â€” e verifica que nada sobrou. AlÃ©m disso, `testes/rodar.php` repÃµe os dados de apoio antes de cada suÃ­te, para que nenhuma dependa da ordem.
- **Como evitar no futuro:** limpar por marco (`id > marco anotado no inÃ­cio`) em vez de listar Ã  mÃ£o o que apagar. A lista Ã  mÃ£o sempre esquece o que o prÃ³prio sistema criou.

---

## 11/08/2026 - Aviso da tela estourando a largura no telefone

- **Sintoma:** a tela de horÃ¡rios (A18) tinha rolagem horizontal a 375 px de largura â€” 381 px de conteÃºdo em 360 px de tela. Nenhum elemento passava da borda pela mediÃ§Ã£o de posiÃ§Ã£o, o que confundia o diagnÃ³stico.
- **Causa:** a classe `.aviso` Ã© `display: flex` sem `flex-wrap`. Foi desenhada para Ã­cone + texto, mas um parÃ¡grafo com `<strong>` dentro faz cada trecho virar um item de flex, e itens de flex nÃ£o quebram linha por padrÃ£o. O texto ficava numa linha sÃ³. A mediÃ§Ã£o por `getBoundingClientRect` nÃ£o acusava porque o estouro estava no `scrollWidth` do contÃªiner, nÃ£o na posiÃ§Ã£o dos filhos.
- **SoluÃ§Ã£o aplicada:** `flex-wrap: wrap` na prÃ³pria regra `.aviso`, que conserta a classe inteira em vez de remendar uma tela. Confirmado em 28 combinaÃ§Ãµes de tela e largura (1280, 946, 768 e 375 px), nenhuma com estouro.
- **Como evitar no futuro:** para achar estouro horizontal, comparar `scrollWidth` com `clientWidth` **elemento a elemento**, nÃ£o sÃ³ a posiÃ§Ã£o das bordas. E lembrar que qualquer texto solto dentro de um contÃªiner flex vira item de flex.

---

## 11/08/2026 - Script da tela carregado do caminho errado

- **Sintoma:** a prÃ©via da comanda nÃ£o atualizava ao mudar o tamanho da fonte. O console acusava 404 e "Refused to execute script ... MIME type ('text/html')".
- **Causa:** `url_asset()` recebe o caminho **completo a partir da raiz do projeto**, incluindo o `assets/` â€” os layouts usam `url_asset('assets/js/app.js')`. Escrevi `url_asset('js/configuracoes.js')` supondo que a funÃ§Ã£o acrescentasse o prefixo. O endereÃ§o resultante caiu no roteador, que devolveu a pÃ¡gina de erro em HTML; o navegador recusou executar HTML como script.
- **SoluÃ§Ã£o aplicada:** `url_asset('assets/js/configuracoes.js')`.
- **Como evitar no futuro:** o nome da funÃ§Ã£o engana â€” ela nÃ£o sabe o que Ã© asset, sÃ³ monta a URL a partir da base. Copiar o formato de uma chamada existente em `app/Views/layouts/` antes de escrever a primeira de um arquivo novo.
- **ObservaÃ§Ã£o:** o teste automatizado nÃ£o pegaria isto sozinho, porque a tela funciona sem o script â€” a prÃ©via Ã© melhoria, nÃ£o requisito. Foi o console do navegador que acusou. Vale a lembranÃ§a de que conferir a tela no navegador nÃ£o Ã© opcional.

---

## 11/08/2026 - Log de erros gravava sempre "usuÃ¡rio nenhum"

- **Sintoma:** o campo `usuario_id` do log de erros vinha vazio mesmo com administrador autenticado. O mesmo valia para o campo `usuario` do arquivo de contingÃªncia, desde a Fase 3.
- **Causa:** o cÃ³digo lia `$_SESSION['usuario_id']`, chave que nunca existiu. A `Autenticacao` guarda a sessÃ£o em `$_SESSION['sess_admin']` e `$_SESSION['sess_cliente']`, cada uma com o prÃ³prio `usuario_id` dentro â€” sÃ£o duas sessÃµes separadas por exigÃªncia do FSD 15.3.
- **SoluÃ§Ã£o aplicada:** `Autenticacao::usuarioIdNaSessao()`, que olha as duas Ã¡reas (administrativa primeiro) e lÃª **apenas** o `$_SESSION`, sem consultar o banco. A consulta ao banco seria errada aqui: quem chama pode estar justamente tratando uma falha de banco.
- **Como evitar no futuro:** nÃ£o adivinhar o formato da sessÃ£o. Quando precisar de um dado dela, procurar o mÃ©todo que a classe dona jÃ¡ expÃµe â€” e, se nÃ£o existir, criar um lÃ¡ em vez de ler a estrutura de fora.

---

## 11/08/2026 - FormulÃ¡rio de filtros quebrado na tela de logs

- **Sintoma:** na tela A20 os campos de filtro apareciam empilhados e jogados Ã  direita, em vez de lado a lado como nas outras telas de filtro.
- **Causa:** escrevi `class="formulario filtros"`. As duas classes definem `display` conflitante â€” `.formulario` empilha em coluna e `.filtros` alinha em linha. As telas de filtro que jÃ¡ existiam usam `class="cartao filtros"`.
- **SoluÃ§Ã£o aplicada:** `class="cartao filtros"`, igual Ã s demais.
- **Como evitar no futuro:** antes de combinar duas classes de layout, conferir como o padrÃ£o jÃ¡ resolvido no projeto faz. O teste automatizado passa nos dois casos: layout quebrado nÃ£o muda o HTML, sÃ³ a aparÃªncia â€” quem pega isso Ã© o navegador.

---

## 11/08/2026 - Falha intermitente na suÃ­te da Fase 7, nÃ£o reproduzida

- **Sintoma:** numa execuÃ§Ã£o da bateria completa, a suÃ­te da Fase 7 reprovou 38 verificaÃ§Ãµes em cascata, a partir de "Comanda tem o total". A execuÃ§Ã£o seguinte, sem nenhuma alteraÃ§Ã£o, passou.
- **Causa: NÃƒO IDENTIFICADA.** A hipÃ³tese inicial era cache de bytecode do PHP servindo arquivo velho logo apÃ³s uma ediÃ§Ã£o, mas o `opcache` nÃ£o estÃ¡ sequer habilitado no `php.ini` deste ambiente â€” a hipÃ³tese foi descartada.
- **O que foi feito:** 13 execuÃ§Ãµes seguidas da bateria completa depois disso, incluindo a repetiÃ§Ã£o da sequÃªncia exata que precedeu a falha (suÃ­te da Fase 14 isolada e depois a bateria). Todas as 13 passaram com 571 aprovadas e nenhuma reprovaÃ§Ã£o. NÃ£o foi possÃ­vel reproduzir.
- **SituaÃ§Ã£o em 11/08/2026, mais tarde: reapareceu e a causa foi identificada.** Ver a entrada seguinte.

---

## 11/08/2026 - SuÃ­tes reprovando uma a outra por sujeira deixada para trÃ¡s

- **Sintoma:** durante a Fase 15, a bateria completa passou a reprovar de forma instÃ¡vel â€” ora a suÃ­te da Fase 7 em "Comanda tem o total", ora a da Fase 9 em "Pasta uploads/banners limpa", ora a da Fase 14. O nÃºmero de reprovaÃ§Ãµes mudava a cada execuÃ§Ã£o (1, 2, 88), o que dava aparÃªncia de defeito aleatÃ³rio. Ã‰ a mesma instabilidade registrada na entrada anterior, agora reproduzÃ­vel.
- **Causa: sujeira acumulada entre execuÃ§Ãµes**, de duas origens distintas:
  1. A suÃ­te da Fase 15 enviava uma imagem de verdade para testar o upload legÃ­timo e apagava sÃ³ o registro no banco, deixando o **arquivo em `uploads/banners/`**. A suÃ­te da Fase 9 confere que essa pasta termina vazia. A cada execuÃ§Ã£o sobrava mais um arquivo, e o resultado dependia de quantos jÃ¡ havia.
  2. A suÃ­te da Fase 14 contava eventos de acesso negado filtrando **sÃ³ pelo identificador**, sem a entidade. Como pedido e endereÃ§o tÃªm numeraÃ§Ã£o prÃ³pria, um evento de `enderecos` com o mesmo nÃºmero era contado junto.
- **SoluÃ§Ã£o aplicada:** a suÃ­te da Fase 15 apaga tambÃ©m o arquivo do disco, e a da Fase 14 filtra por `entidade = 'pedidos'`. Os dois arquivos Ã³rfÃ£os que jÃ¡ estavam em `uploads/banners/` foram removidos. Depois disso: **8 execuÃ§Ãµes seguidas da bateria completa, 653 aprovadas em todas**, incluindo as sequÃªncias que quebravam antes (suÃ­te isolada seguida da bateria).
- **Como evitar no futuro:** limpar o que se cria **em disco**, nÃ£o sÃ³ no banco â€” a limpeza que olha apenas para tabelas parece completa e nÃ£o Ã©. E contagem de log filtra sempre por evento **e** entidade **e** identificador: numeraÃ§Ã£o se repete entre tabelas, e o teste passa a medir coincidÃªncia.
- **Sobre a falha anterior:** a "Comanda tem o total" da entrada acima Ã© dessa mesma famÃ­lia â€” estado vazando entre execuÃ§Ãµes. NÃ£o consegui amarrÃ¡-la a um artefato especÃ­fico, entÃ£o nÃ£o afirmo que aquela ocorrÃªncia exata estÃ¡ explicada; afirmo que a classe de problema foi encontrada e corrigida, e que nÃ£o reapareceu em 8 baterias seguidas.

---

## 12/08/2026 - Menu publico estourando a largura em tela de 768px

- **Sintoma:** todas as telas da area publica e do cliente tinham rolagem horizontal a 768px — 851px de conteudo em 753px de tela. Nas telas administrativas, nada.
- **Causa:** `.cabecalho-publico__menu` e `display: flex` e so ganhava `flex-wrap: wrap` dentro da consulta de midia de 720px. A 768px, portanto, ficava sem quebra, e o menu — que cresceu conforme as telas nasceram — deixava de caber e empurrava a pagina inteira. E o mesmo defeito que o menu administrativo teve e ja havia sido corrigido; a correcao nao foi aplicada ao menu publico na epoca.
- **Solucao aplicada:** `flex-wrap: wrap` na regra base, valendo em qualquer largura.
- **Como evitar no futuro:** medir varias larguras, nao so as duas dos extremos. O defeito nao aparecia nem a 1280px nem a 375px, so na faixa do meio. E quando um defeito de layout for corrigido num lugar, procurar o irmao gemeo nos outros.

---

## 12/08/2026 - Card de produto estourando a tela em aparelho estreito

- **Sintoma:** o cardapio e o checkout tinham rolagem horizontal a 320px, por 11px.
- **Causa:** `grid-template-columns: repeat(auto-fill, minmax(300px, 1fr))`. O `minmax` com minimo fixo nao encolhe: com 305px uteis, os 300px mais o espacamento nao cabiam.
- **Solucao aplicada:** `minmax(min(300px, 100%), 1fr)`. O `min()` faz o minimo ceder quando a tela e menor que ele.
- **Como evitar no futuro:** `minmax(Npx, 1fr)` em grade responsiva quase sempre quer ser `minmax(min(Npx, 100%), 1fr)`. O valor fixo vira piso intransponivel e estoura em tela estreita.