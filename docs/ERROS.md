# ERROS Ã¢â‚¬â€ Devorandos

Registro dos erros encontrados durante a construÃƒÂ§ÃƒÂ£o e das soluÃƒÂ§ÃƒÂµes aplicadas.

**Como usar:** sempre que um erro custar tempo para ser entendido Ã¢â‚¬â€ de ambiente, de configuraÃƒÂ§ÃƒÂ£o, de banco, de servidor ou de regra mal interpretada Ã¢â‚¬â€, registre-o aqui usando o modelo abaixo. Os registros ficam em ordem cronolÃƒÂ³gica, o mais recente no topo. Erros triviais, resolvidos na hora e sem chance de repetiÃƒÂ§ÃƒÂ£o, nÃƒÂ£o precisam entrar.

**Modelo de registro:**

```text
## <data> - <tÃƒÂ­tulo curto do erro>

- Sintoma:
- Causa:
- SoluÃƒÂ§ÃƒÂ£o aplicada:
- Como evitar no futuro:
```

---

## 07/08/2026 - FormulÃƒÂ¡rio de cadastro voltava vazio quando a validaÃƒÂ§ÃƒÂ£o falhava

- **Sintoma:** ao errar um campo no cadastro, as mensagens de erro apareciam corretamente, mas **todos os campos voltavam em branco** Ã¢â‚¬â€ o cliente tinha de digitar tudo de novo. Descoberto na rodada de verificaÃƒÂ§ÃƒÂ£o completa; o teste da Fase 4 tinha dado o comportamento como certo sem exercitÃƒÂ¡-lo.
- **Causa:** colisÃƒÂ£o de nome de variÃƒÂ¡vel dentro da `Visao`. O mÃƒÂ©todo `capturar(string $arquivo, array $dados)` fazia `extract($dados, EXTR_SKIP)`, e `EXTR_SKIP` **nÃƒÂ£o sobrescreve variÃƒÂ¡vel que jÃƒÂ¡ existe**. Como o parÃƒÂ¢metro do mÃƒÂ©todo jÃƒÂ¡ se chamava `$dados`, a chave `dados` enviada pelo controller era descartada, e a view enxergava o array inteiro da renderizaÃƒÂ§ÃƒÂ£o no lugar dos dados do formulÃƒÂ¡rio. `$dados['nome']` nÃƒÂ£o existia, e o campo saÃƒÂ­a vazio.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** os parÃƒÂ¢metros de `Visao::capturar()` passaram a ter o prefixo `__` (`$__arquivo`, `$__dados`, `$__erro`), o que torna a colisÃƒÂ£o praticamente impossÃƒÂ­vel. O motivo ficou comentado no prÃƒÂ³prio mÃƒÂ©todo.
- **Como evitar no futuro:** em qualquer funÃƒÂ§ÃƒÂ£o que use `extract()`, os parÃƒÂ¢metros e variÃƒÂ¡veis locais precisam de nomes que nenhuma view vÃƒÂ¡ usar. Vale lembrar que `$arquivo` e `$erro` tinham o mesmo problema em potencial Ã¢â‚¬â€ `$erro` sÃƒÂ³ escapou porque sÃƒÂ³ existe dentro do `catch`, depois do `extract`.
- **LiÃƒÂ§ÃƒÂ£o de teste:** este defeito estava atrÃƒÂ¡s de um caminho de FALHA (formulÃƒÂ¡rio invÃƒÂ¡lido reexibido). Testar sÃƒÂ³ o caminho de sucesso nÃƒÂ£o o teria encontrado nunca.

---

## 07/08/2026 - TrÃƒÂªs falsos alarmes durante a verificaÃƒÂ§ÃƒÂ£o (erros nos testes, nÃƒÂ£o no sistema)

Registrados para que ninguÃƒÂ©m "corrija" um comportamento que estÃƒÂ¡ certo:

- **`expira_em` do token parecia estar no passado.** O script de conferÃƒÂªncia consultava o banco sem chamar `date_default_timezone_set(APP_TIMEZONE)`, entÃƒÂ£o comparava a hora de SÃƒÂ£o Paulo gravada com a hora de Berlim do `php.ini`. **Todo script que conferir data no banco precisa aplicar o fuso da aplicaÃƒÂ§ÃƒÂ£o primeiro.**
- **SessÃƒÂ£o "nÃƒÂ£o expirava" por inatividade.** O teste fazia uma requisiÃƒÂ§ÃƒÂ£o no meio da espera, e cada requisiÃƒÂ§ÃƒÂ£o legÃƒÂ­tima renova a marca de atividade Ã¢â‚¬â€ que ÃƒÂ© exatamente o que o FSD 15.6 manda ("verifica a atividade mais recente"). Para medir inatividade, nÃƒÂ£o pode haver nenhuma requisiÃƒÂ§ÃƒÂ£o durante a espera.
- **Login administrativo "nÃƒÂ£o respondia".** O bloqueio por excesso de tentativas estava ativo para o IP `::1`, acumulado pelos testes anteriores da mesma sessÃƒÂ£o. Como a contagem ÃƒÂ© por IP, **todos os testes locais somam no mesmo balde**: zerar `tentativas_login` antes de cada bloco de teste de login.

---

## 07/08/2026 - Cadastro de cliente falhava com "Invalid parameter number"

- **Sintoma:** o cadastro com dados vÃƒÂ¡lidos respondia com a tela 500. O arquivo de contingÃƒÂªncia registrou `SQLSTATE[HY093]: Invalid parameter number` na instruÃƒÂ§ÃƒÂ£o `UPDATE usuarios SET criado_por = :id WHERE id = :id`.
- **Causa:** a conexÃƒÂ£o PDO usa `ATTR_EMULATE_PREPARES => false`, ou seja, quem prepara a consulta ÃƒÂ© o prÃƒÂ³prio MySQL, e nÃƒÂ£o o PHP. Nesse modo **o mesmo parÃƒÂ¢metro nomeado nÃƒÂ£o pode aparecer duas vezes** na instruÃƒÂ§ÃƒÂ£o: o MySQL espera um valor para cada marcador. Com a emulaÃƒÂ§ÃƒÂ£o ligada (o padrÃƒÂ£o do PDO) o erro nÃƒÂ£o apareceria Ã¢â‚¬â€ o PHP substituiria os dois.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** dois nomes diferentes para o mesmo valor: `UPDATE usuarios SET criado_por = :autor WHERE id = :id`, passando `[':autor' => $id, ':id' => $id]`.
- **Como evitar no futuro:** neste projeto, cada marcador da consulta precisa de um nome prÃƒÂ³prio, mesmo quando o valor se repete. Vale a pena lembrar que a emulaÃƒÂ§ÃƒÂ£o estÃƒÂ¡ desligada de propÃƒÂ³sito: ÃƒÂ© ela que garante consulta preparada de verdade no servidor, conforme o FSD 24.3.

---

## 07/08/2026 - Login redirecionava de volta para a prÃƒÂ³pria tela de login

- **Sintoma:** depois de entrar com e-mail e senha corretos, o sistema redirecionava para `/entrar` em vez de levar o usuÃƒÂ¡rio ÃƒÂ  loja. A tela de login entÃƒÂ£o percebia a sessÃƒÂ£o ativa e mandava para a home Ã¢â‚¬â€ funcionava, mas com um salto a mais e a impressÃƒÂ£o de que o login tinha falhado.
- **Causa:** o controller da tela de login chamava `Permissao::guardarDestino()`, que guarda a rota atual para retomar depois da autenticaÃƒÂ§ÃƒÂ£o. SÃƒÂ³ que a rota atual, naquele momento, era `entrar`. O sistema guardava o login como destino do prÃƒÂ³prio login.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** a chamada saiu do controller de login Ã¢â‚¬â€ quem guarda o destino ÃƒÂ© `Permissao::exigirCliente()`, no momento em que uma rota protegida barra o acesso. Como reforÃƒÂ§o, `guardarDestino()` passou a ignorar as telas de acesso (`entrar`, `cadastro`, `sair`, `recuperar-senha`, `redefinir-senha`, `trocar-senha`).
- **Como evitar no futuro:** "guardar de onde o usuÃƒÂ¡rio veio" sÃƒÂ³ faz sentido no ponto em que ele ÃƒÂ© **interrompido**, nunca na tela que faz a interrupÃƒÂ§ÃƒÂ£o.

---

## 07/08/2026 - Tela 404 exibia o caminho interno do arquivo

- **Sintoma:** ao acessar uma rota inexistente, a tela 404 mostrava, alÃƒÂ©m da mensagem genÃƒÂ©rica, um bloco com `C:\xampp\htdocs\SistemaDelivery\app\Core\ErroHttp.php:46` e a pilha de chamadas.
- **Causa:** o tratador de erros montava o bloco de detalhe tÃƒÂ©cnico para **qualquer** cÃƒÂ³digo de erro sempre que `APP_DEBUG` estivesse ligado. A intenÃƒÂ§ÃƒÂ£o era ajudar no desenvolvimento, mas 404 e 403 nÃƒÂ£o sÃƒÂ£o defeitos: sÃƒÂ£o respostas previstas do sistema. AlÃƒÂ©m de inÃƒÂºtil, o bloco expunha a estrutura de pastas Ã¢â‚¬â€ exatamente o que o FSD 24.5 proÃƒÂ­be.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** o detalhe tÃƒÂ©cnico passou a aparecer **somente no erro 500**, e ainda assim sÃƒÂ³ com `APP_DEBUG` ligado e `APP_ENV` diferente de `producao`. As telas 403 e 404 sÃƒÂ£o genÃƒÂ©ricas em qualquer ambiente. Verificado depois com `APP_ENV = 'producao'`: nenhuma ocorrÃƒÂªncia de caminho, pilha ou mensagem de exceÃƒÂ§ÃƒÂ£o na resposta.
- **Como evitar no futuro:** "modo desenvolvimento" nÃƒÂ£o ÃƒÂ© permissÃƒÂ£o para exibir tudo. Antes de mostrar qualquer detalhe tÃƒÂ©cnico numa tela, perguntar se aquela tela representa um **defeito** Ã¢â‚¬â€ se nÃƒÂ£o representar, a informaÃƒÂ§ÃƒÂ£o nÃƒÂ£o tem para que servir ali.

---

## 10/08/2026 - Menu administrativo estourou a largura da tela

- **Sintoma:** com a Fase 11, o menu da ÃƒÂ¡rea administrativa passou a ter nove itens e apareceu barra de rolagem horizontal em toda tela administrativa Ã¢â‚¬â€ inclusive no desktop, com 946px de largura. O menu media 1002px numa linha sÃƒÂ³.
- **Causa:** a quebra de linha do cabeÃƒÂ§alho administrativo tinha sido resolvida na Fase 7 **apenas dentro da media query de 720px**. Entre 721px e ~1100px, o `flex-wrap` continuava `nowrap` e o menu empurrava a pÃƒÂ¡gina.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `flex-wrap: wrap` em `.cabecalho-admin .cabecalho-publico__interno` e `.menu-admin` em **qualquer largura**, nÃƒÂ£o sÃƒÂ³ no celular.
- **Como evitar no futuro:** correÃƒÂ§ÃƒÂ£o de estouro dentro de media query sÃƒÂ³ resolve aquela faixa. Quando o elemento cresce com o tempo Ã¢â‚¬â€ um menu que ganha item a cada fase Ã¢â‚¬â€, a quebra precisa valer sempre. E vale conferir a largura em uma faixa intermediÃƒÂ¡ria, nÃƒÂ£o sÃƒÂ³ em 375px e no monitor cheio.

---

## 10/08/2026 - Teste caÃƒÂ­a no login depois de redefinir a senha pelo banco

- **Sintoma:** o ÃƒÂºltimo bloco da suÃƒÂ­te da Fase 10 reprovou sozinho. O teste de escape de conteÃƒÂºdo dizia que a observaÃƒÂ§ÃƒÂ£o nÃƒÂ£o estava escapada, mas conferindo ÃƒÂ  mÃƒÂ£o a pÃƒÂ¡gina escapava tudo corretamente.
- **Causa:** logo antes daquele bloco, o script devolvia a senha original do cliente com um `UPDATE` direto na tabela `usuarios`. A sessÃƒÂ£o guarda uma **impressÃƒÂ£o da senha** justamente para invalidar sessÃƒÂµes antigas quando a senha muda (FSD 15.4). Trocar o hash por fora derrubou a sessÃƒÂ£o do prÃƒÂ³prio teste, e as requisiÃƒÂ§ÃƒÂµes seguintes passaram a receber a tela de login Ã¢â‚¬â€ onde, claro, nÃƒÂ£o hÃƒÂ¡ observaÃƒÂ§ÃƒÂ£o nenhuma para escapar.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** a devoluÃƒÂ§ÃƒÂ£o da senha foi movida para o bloco de limpeza, no fim do script, depois de todas as verificaÃƒÂ§ÃƒÂµes.
- **Como evitar no futuro:** mexer em `senha_hash`, `situacao` ou `perfil` direto no banco **encerra a sessÃƒÂ£o** de quem estiver logado com aquele usuÃƒÂ¡rio. Num teste, isso vai para o fim; no meio do roteiro, ÃƒÂ© preciso autenticar de novo depois.

---

## 09/08/2026 - Script de teste dava falha em bloco por cookie e cache antigos

- **Sintoma:** a suÃƒÂ­te da Fase 9 reprovou 32 de 50 verificaÃƒÂ§ÃƒÂµes. O login do administrador parecia nÃƒÂ£o funcionar, telas protegidas devolviam 200 em vez de 403, e um teste de arquivo apagado falhava. Pelo `curl`, na mÃƒÂ£o, tudo respondia certo.
- **Causa:** trÃƒÂªs problemas de higiene do prÃƒÂ³prio script, nenhum deles na aplicaÃƒÂ§ÃƒÂ£o.
  1. **Cookies antigos.** Uma execuÃƒÂ§ÃƒÂ£o anterior quebrou no meio e deixou o arquivo de cookie com um identificador de sessÃƒÂ£o que o servidor jÃƒÂ¡ nÃƒÂ£o reconhecia. A execuÃƒÂ§ÃƒÂ£o seguinte tentava autenticar com ele.
  2. **Banco sujo.** As verificaÃƒÂ§ÃƒÂµes de "estado vazio" e "carrossel nÃƒÂ£o aparece" sÃƒÂ³ dizem a verdade se a tabela comeÃƒÂ§ar vazia, e ela tinha sobras da execuÃƒÂ§ÃƒÂ£o quebrada.
  3. **Cache de `stat`.** O script chamou `is_file()` num caminho no comeÃƒÂ§o do teste; depois o Apache apagou o arquivo, mas o `is_file()` seguinte devolveu o valor guardado em cache e o teste acusou que o arquivo nÃƒÂ£o tinha sido removido.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** o script passou a apagar os arquivos de cookie e a limpar a tabela **no inÃƒÂ­cio**, nÃƒÂ£o sÃƒÂ³ no fim, e as verificaÃƒÂ§ÃƒÂµes de arquivo passaram por uma funÃƒÂ§ÃƒÂ£o que chama `clearstatcache()` antes do `is_file()`.
- **Como evitar no futuro:** script de teste comeÃƒÂ§a limpando o prÃƒÂ³prio estado, nunca sÃƒÂ³ terminando. E, quando o arquivo ÃƒÂ© criado ou apagado por **outro processo** (o Apache), `is_file()` e `filesize()` exigem `clearstatcache()` antes Ã¢â‚¬â€ senÃƒÂ£o o teste enxerga o passado.

---

## 09/08/2026 - Commit quebrou quando a mensagem tinha aspas duplas

- **Sintoma:** `git commit -m @'...'@` no PowerShell falhou com vÃƒÂ¡rios `error: pathspec '...' did not match any file(s) known to git`. O Git leu pedaÃƒÂ§os da mensagem como se fossem nomes de arquivo. Commits anteriores, com o mesmo formato, tinham funcionado.
- **Causa:** a mensagem desta vez continha **aspas duplas** (`"Recebido"`, `"Saiu para entrega"`). O texto longo do PowerShell ÃƒÂ© literal, mas na hora de entregar o argumento a um executÃƒÂ¡vel **nativo**, o Windows PowerShell 5.1 remonta a linha de comando e as aspas duplas de dentro do texto passam a delimitar argumentos. A mensagem se parte em vÃƒÂ¡rios pedaÃƒÂ§os.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** escrever a mensagem num arquivo e usar `git commit -F caminho/arquivo.txt`. O texto vai inteiro, sem passar pela remontagem de argumentos.
- **Como evitar no futuro:** mensagem de commit com mais de uma linha **ou com aspas duplas** vai por arquivo, com `-F`. O `-m` com texto longo do PowerShell sÃƒÂ³ ÃƒÂ© seguro quando nÃƒÂ£o hÃƒÂ¡ aspas duplas no meio. EstÃƒÂ¡ relacionado ao erro de 06/08/2026 sobre heredoc Ã¢â‚¬â€ os dois nascem da diferenÃƒÂ§a entre os dois terminais deste ambiente.

---

## 09/08/2026 - Filtro por cliente do painel nÃƒÂ£o devolvia nada

- **Sintoma:** no painel de pedidos, filtrar por nome ou telefone do cliente nÃƒÂ£o trazia resultado nenhum, e a tela de "nenhum pedido no filtro" tambÃƒÂ©m nÃƒÂ£o aparecia direito. Os outros filtros (status, perÃƒÂ­odo) funcionavam.
- **Causa:** a consulta usava o **mesmo parÃƒÂ¢metro nomeado duas vezes**: `... cliente_nome LIKE :cliente OR cliente_telefone LIKE :cliente`. A conexÃƒÂ£o do projeto tem `PDO::ATTR_EMULATE_PREPARES => false`, ou seja, usa prepared statements **nativos** do MySQL Ã¢â‚¬â€ e eles nÃƒÂ£o aceitam um placeholder nomeado repetido na mesma instruÃƒÂ§ÃƒÂ£o. A consulta lanÃƒÂ§ava exceÃƒÂ§ÃƒÂ£o e a requisiÃƒÂ§ÃƒÂ£o terminava na tela de erro.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** dois nomes distintos (`:cliente_nome` e `:cliente_telefone`) recebendo o mesmo valor.
- **Como evitar no futuro:** com prepares nativos, cada placeholder aparece **uma vez sÃƒÂ³** na instruÃƒÂ§ÃƒÂ£o. Precisando do mesmo valor em dois lugares, criar dois parÃƒÂ¢metros. Vale para todo `OR` de busca que compara o mesmo texto contra colunas diferentes.

---

## 09/08/2026 - Painel travado pelo diÃƒÂ¡logo de impressÃƒÂ£o

- **Sintoma:** ao abrir o painel de pedidos com um pedido ainda nÃƒÂ£o impresso, a pÃƒÂ¡gina congelava e nenhuma interaÃƒÂ§ÃƒÂ£o respondia. O navegador ficava preso.
- **Causa:** **nÃƒÂ£o ÃƒÂ© defeito do cÃƒÂ³digo.** A impressÃƒÂ£o automÃƒÂ¡tica chama `window.print()`, que num navegador comum abre um diÃƒÂ¡logo modal e bloqueia a pÃƒÂ¡gina atÃƒÂ© alguÃƒÂ©m responder. Com vÃƒÂ¡rios pedidos pendentes, um diÃƒÂ¡logo aparece atrÃƒÂ¡s do outro.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** nenhuma alteraÃƒÂ§ÃƒÂ£o no cÃƒÂ³digo Ã¢â‚¬â€ o comportamento ÃƒÂ© o que o FSD especifica no fluxo F06, cuja prÃƒÂ©-condiÃƒÂ§ÃƒÂ£o ÃƒÂ© "navegador configurado para impressÃƒÂ£o silenciosa". Para o ambiente da loja, o Chrome precisa ser iniciado com `--kiosk-printing` e ter a impressora tÃƒÂ©rmica como padrÃƒÂ£o do sistema. A limitaÃƒÂ§ÃƒÂ£o ficou registrada em `docs/STATUS.md`, decisÃƒÂ£o A da Fase 7.
- **Como evitar no futuro:** ao testar o painel num navegador comum, deixar a fila sem pedidos pendentes de impressÃƒÂ£o (marcar como impresso no banco) ou aceitar que o diÃƒÂ¡logo vai aparecer. NÃƒÂ£o confundir esse travamento com defeito da tela.

---

## 09/08/2026 - Rolagem horizontal no celular depois do link "Carrinho"

- **Sintoma:** em 375px de largura, as telas do carrinho e do checkout tinham 691px de conteÃƒÂºdo, obrigando a rolar de lado. No desktop estava tudo certo.
- **Causa:** duas coisas somadas. (1) O cabeÃƒÂ§alho ganhou o link "Carrinho" nesta fase, e `.cabecalho-publico__menu` era `display: flex` **sem `flex-wrap`** Ã¢â‚¬â€ os itens nÃƒÂ£o quebravam linha e empurravam a pÃƒÂ¡gina. (2) A regra de celular do item do carrinho usava `width: 100%` no subtotal dentro de um contÃƒÂªiner flex que tambÃƒÂ©m nÃƒÂ£o quebrava, entÃƒÂ£o o `100%` somava ÃƒÂ  largura da foto e dos dados em vez de ocupar uma linha nova.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** dentro da media query de 720px, `flex-wrap: wrap` em `.cabecalho-publico__interno`, `.cabecalho-publico__menu` e `.item-carrinho`, e troca de `width: 100%` por `flex-basis: 100%` no subtotal. O desktop nÃƒÂ£o mudou.
- **Como evitar no futuro:** ao acrescentar item a um contÃƒÂªiner flex existente, conferir a largura em 375px **antes** de dar a tela por pronta. E em flex, para "ocupar a linha inteira", o certo ÃƒÂ© `flex-basis: 100%` com `flex-wrap: wrap` no pai Ã¢â‚¬â€ `width: 100%` nÃƒÂ£o quebra linha sozinho.

---

## 07/08/2026 - Seed do administrador recusou o e-mail `admin@localhost`

- **Sintoma:** as 21 migrations aplicaram sem erro e as 12 configuraÃƒÂ§ÃƒÂµes foram criadas, mas o executor terminou com `ERRO: ADMIN_EMAIL_INICIAL invÃƒÂ¡lido em config/config.php: admin@localhost` e o administrador nÃƒÂ£o foi criado.
- **Causa:** `filter_var($email, FILTER_VALIDATE_EMAIL)` recusa `admin@localhost`, porque o domÃƒÂ­nio nÃƒÂ£o tem ponto. O valor tinha sido escolhido na Fase 1 pensando sÃƒÂ³ em "ÃƒÂ© local, serve qualquer coisa", sem passar por validaÃƒÂ§ÃƒÂ£o nenhuma na ÃƒÂ©poca.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `ADMIN_EMAIL_INICIAL` passou a ser `admin@devorandos.local` no `config/config.php`. A validaÃƒÂ§ÃƒÂ£o **nÃƒÂ£o** foi afrouxada: ela estÃƒÂ¡ certa, porque ÃƒÂ© para esse endereÃƒÂ§o que a recuperaÃƒÂ§ÃƒÂ£o de senha seria enviada (FSD 15.4). O `config/config.exemplo.php` ganhou um comentÃƒÂ¡rio avisando que o valor precisa ser um e-mail em formato vÃƒÂ¡lido.
- **Como evitar no futuro:** valor de configuraÃƒÂ§ÃƒÂ£o que o cÃƒÂ³digo valida precisa ser testado quando ÃƒÂ© escrito, nÃƒÂ£o quando ÃƒÂ© usado pela primeira vez. Ao criar um novo campo em `config.php`, conferir na hora qual validaÃƒÂ§ÃƒÂ£o a aplicaÃƒÂ§ÃƒÂ£o vai aplicar sobre ele.

---

## 06/08/2026 - Mensagem do primeiro commit gravada como "@"

- **Sintoma:** depois do `git commit`, o `git log` mostrava o commit com o assunto `@` em vez de "Estrutura inicial do projeto". Todo o texto da mensagem virou corpo do commit.
- **Causa:** a mensagem foi passada com a sintaxe de texto longo do PowerShell (`-m @'...'@`), mas o comando rodou no Bash, que nÃƒÂ£o entende esse formato. O Bash leu o `@` como a primeira linha da mensagem.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `git commit --amend -F -` com a mensagem vinda de um *heredoc* (`<<'MSG' ... MSG`), que ÃƒÂ© o formato correto no Bash. O `--amend` reescreve o commit anterior em vez de criar um novo.
- **Como evitar no futuro:** neste ambiente convivem dois terminais com sintaxes diferentes. Para mensagens de mais de uma linha, usar `git commit -F -` com heredoc no Bash, ou `git commit -m @'...'@` no PowerShell Ã¢â‚¬â€ nunca misturar os dois. Para mensagens de uma linha sÃƒÂ³, `git commit -m "texto"` funciona nos dois.

---

## 06/08/2026 - Pastas internas respondiam 403 em vez de 404

- **Sintoma:** o `.htaccess` de bloqueio das pastas internas devolvia 403, mas a verificaÃƒÂ§ÃƒÂ£o da Etapa 1 do FSD (seÃƒÂ§ÃƒÂ£o 25) exige 404, para nÃƒÂ£o confirmar a existÃƒÂªncia da pasta.
- **Causa:** `Require all denied` ÃƒÂ© avaliado na fase de autorizaÃƒÂ§ÃƒÂ£o do Apache, que acontece **antes** da fase em que `RedirectMatch 404` e as regras de reescrita sÃƒÂ£o aplicadas. O 403 sempre vencia.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** o `.htaccess` de cada pasta interna usa `RewriteRule ^ - [R=404,L]` dentro de `<IfModule mod_rewrite.c>` e mantÃƒÂ©m `Require all denied` / `Deny from all` dentro de `<IfModule !mod_rewrite.c>`. Assim os dois blocos nunca competem: com `mod_rewrite` a resposta ÃƒÂ© 404; sem ele, 403.
- **Como evitar no futuro:** ao combinar diretivas do Apache, lembrar da ordem das fases Ã¢â‚¬â€ autorizaÃƒÂ§ÃƒÂ£o (`Require`, `Deny`) roda antes de reescrita e de `Redirect` declarados em `.htaccess`.

---

## 11/08/2026 - Rodar a bateria de testes duas vezes reprovava quase tudo

- **Sintoma:** a primeira execuÃƒÂ§ÃƒÂ£o das suÃƒÂ­tes passava com 374 aprovadas; a segunda reprovava 1; a terceira reprovava 246, com todas as telas devolvendo redirecionamento e a rota assÃƒÂ­ncrona devolvendo `{"erro":"sessao_expirada"}`. Parecia que a autenticaÃƒÂ§ÃƒÂ£o tinha quebrado por inteiro.
- **Causa:** nÃƒÂ£o era defeito do sistema Ã¢â‚¬â€ era o bloqueio por excesso de tentativas do FSD 15.5 funcionando. As suÃƒÂ­tes erram a senha de propÃƒÂ³sito para exercitar o caminho de falha, e essas tentativas se acumulam em `tentativas_login` dentro da janela de `seguranca.tempo_bloqueio_min`. Passado o limite, a conta de teste para de autenticar e **todas** as verificaÃƒÂ§ÃƒÂµes seguintes caem junto.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `testes/preparar.php` apaga as tentativas das contas de teste antes de cada suÃƒÂ­te. A regra do sistema fica intacta; sÃƒÂ³ o ponto de partida ÃƒÂ© restaurado. Confirmado com trÃƒÂªs execuÃƒÂ§ÃƒÂµes seguidas: 374 aprovadas nas trÃƒÂªs.
- **Como evitar no futuro:** suÃƒÂ­te que exercita caminho de falha precisa desfazer o efeito colateral dessa falha, nÃƒÂ£o sÃƒÂ³ o dado que criou. E uma bateria que sÃƒÂ³ foi executada **uma vez** nÃƒÂ£o provou ser repetÃƒÂ­vel: rodar duas ou trÃƒÂªs vezes seguidas ÃƒÂ© parte do teste.

---

## 11/08/2026 - SuÃƒÂ­te da Fase 6 deixava um pedido e reprovava a da Fase 7

- **Sintoma:** rodando as suÃƒÂ­tes em sequÃƒÂªncia, a da Fase 7 reprovava 19 verificaÃƒÂ§ÃƒÂµes, comeÃƒÂ§ando por `Dois pedidos criados -> 3`. Rodada sozinha, passava.
- **Causa:** a suÃƒÂ­te da Fase 6 apagava sÃƒÂ³ os registros que criava direto no banco (endereÃƒÂ§o e pedido de outro cliente) e esquecia os pedidos criados pela prÃƒÂ³pria aplicaÃƒÂ§ÃƒÂ£o durante o teste. A da Fase 7 conta pedidos e casa cada um pela posiÃƒÂ§ÃƒÂ£o, entÃƒÂ£o um pedido sobrando desalinhava tudo.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** a suÃƒÂ­te da Fase 6 guarda o maior identificador de pedido antes de comeÃƒÂ§ar e, no fim, apaga tudo acima dele Ã¢â‚¬â€ adicionais, itens e pedidos, nessa ordem Ã¢â‚¬â€ e verifica que nada sobrou. AlÃƒÂ©m disso, `testes/rodar.php` repÃƒÂµe os dados de apoio antes de cada suÃƒÂ­te, para que nenhuma dependa da ordem.
- **Como evitar no futuro:** limpar por marco (`id > marco anotado no inÃƒÂ­cio`) em vez de listar ÃƒÂ  mÃƒÂ£o o que apagar. A lista ÃƒÂ  mÃƒÂ£o sempre esquece o que o prÃƒÂ³prio sistema criou.

---

## 11/08/2026 - Aviso da tela estourando a largura no telefone

- **Sintoma:** a tela de horÃƒÂ¡rios (A18) tinha rolagem horizontal a 375 px de largura Ã¢â‚¬â€ 381 px de conteÃƒÂºdo em 360 px de tela. Nenhum elemento passava da borda pela mediÃƒÂ§ÃƒÂ£o de posiÃƒÂ§ÃƒÂ£o, o que confundia o diagnÃƒÂ³stico.
- **Causa:** a classe `.aviso` ÃƒÂ© `display: flex` sem `flex-wrap`. Foi desenhada para ÃƒÂ­cone + texto, mas um parÃƒÂ¡grafo com `<strong>` dentro faz cada trecho virar um item de flex, e itens de flex nÃƒÂ£o quebram linha por padrÃƒÂ£o. O texto ficava numa linha sÃƒÂ³. A mediÃƒÂ§ÃƒÂ£o por `getBoundingClientRect` nÃƒÂ£o acusava porque o estouro estava no `scrollWidth` do contÃƒÂªiner, nÃƒÂ£o na posiÃƒÂ§ÃƒÂ£o dos filhos.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `flex-wrap: wrap` na prÃƒÂ³pria regra `.aviso`, que conserta a classe inteira em vez de remendar uma tela. Confirmado em 28 combinaÃƒÂ§ÃƒÂµes de tela e largura (1280, 946, 768 e 375 px), nenhuma com estouro.
- **Como evitar no futuro:** para achar estouro horizontal, comparar `scrollWidth` com `clientWidth` **elemento a elemento**, nÃƒÂ£o sÃƒÂ³ a posiÃƒÂ§ÃƒÂ£o das bordas. E lembrar que qualquer texto solto dentro de um contÃƒÂªiner flex vira item de flex.

---

## 11/08/2026 - Script da tela carregado do caminho errado

- **Sintoma:** a prÃƒÂ©via da comanda nÃƒÂ£o atualizava ao mudar o tamanho da fonte. O console acusava 404 e "Refused to execute script ... MIME type ('text/html')".
- **Causa:** `url_asset()` recebe o caminho **completo a partir da raiz do projeto**, incluindo o `assets/` Ã¢â‚¬â€ os layouts usam `url_asset('assets/js/app.js')`. Escrevi `url_asset('js/configuracoes.js')` supondo que a funÃƒÂ§ÃƒÂ£o acrescentasse o prefixo. O endereÃƒÂ§o resultante caiu no roteador, que devolveu a pÃƒÂ¡gina de erro em HTML; o navegador recusou executar HTML como script.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `url_asset('assets/js/configuracoes.js')`.
- **Como evitar no futuro:** o nome da funÃƒÂ§ÃƒÂ£o engana Ã¢â‚¬â€ ela nÃƒÂ£o sabe o que ÃƒÂ© asset, sÃƒÂ³ monta a URL a partir da base. Copiar o formato de uma chamada existente em `app/Views/layouts/` antes de escrever a primeira de um arquivo novo.
- **ObservaÃƒÂ§ÃƒÂ£o:** o teste automatizado nÃƒÂ£o pegaria isto sozinho, porque a tela funciona sem o script Ã¢â‚¬â€ a prÃƒÂ©via ÃƒÂ© melhoria, nÃƒÂ£o requisito. Foi o console do navegador que acusou. Vale a lembranÃƒÂ§a de que conferir a tela no navegador nÃƒÂ£o ÃƒÂ© opcional.

---

## 11/08/2026 - Log de erros gravava sempre "usuÃƒÂ¡rio nenhum"

- **Sintoma:** o campo `usuario_id` do log de erros vinha vazio mesmo com administrador autenticado. O mesmo valia para o campo `usuario` do arquivo de contingÃƒÂªncia, desde a Fase 3.
- **Causa:** o cÃƒÂ³digo lia `$_SESSION['usuario_id']`, chave que nunca existiu. A `Autenticacao` guarda a sessÃƒÂ£o em `$_SESSION['sess_admin']` e `$_SESSION['sess_cliente']`, cada uma com o prÃƒÂ³prio `usuario_id` dentro Ã¢â‚¬â€ sÃƒÂ£o duas sessÃƒÂµes separadas por exigÃƒÂªncia do FSD 15.3.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `Autenticacao::usuarioIdNaSessao()`, que olha as duas ÃƒÂ¡reas (administrativa primeiro) e lÃƒÂª **apenas** o `$_SESSION`, sem consultar o banco. A consulta ao banco seria errada aqui: quem chama pode estar justamente tratando uma falha de banco.
- **Como evitar no futuro:** nÃƒÂ£o adivinhar o formato da sessÃƒÂ£o. Quando precisar de um dado dela, procurar o mÃƒÂ©todo que a classe dona jÃƒÂ¡ expÃƒÂµe Ã¢â‚¬â€ e, se nÃƒÂ£o existir, criar um lÃƒÂ¡ em vez de ler a estrutura de fora.

---

## 11/08/2026 - FormulÃƒÂ¡rio de filtros quebrado na tela de logs

- **Sintoma:** na tela A20 os campos de filtro apareciam empilhados e jogados ÃƒÂ  direita, em vez de lado a lado como nas outras telas de filtro.
- **Causa:** escrevi `class="formulario filtros"`. As duas classes definem `display` conflitante Ã¢â‚¬â€ `.formulario` empilha em coluna e `.filtros` alinha em linha. As telas de filtro que jÃƒÂ¡ existiam usam `class="cartao filtros"`.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** `class="cartao filtros"`, igual ÃƒÂ s demais.
- **Como evitar no futuro:** antes de combinar duas classes de layout, conferir como o padrÃƒÂ£o jÃƒÂ¡ resolvido no projeto faz. O teste automatizado passa nos dois casos: layout quebrado nÃƒÂ£o muda o HTML, sÃƒÂ³ a aparÃƒÂªncia Ã¢â‚¬â€ quem pega isso ÃƒÂ© o navegador.

---

## 11/08/2026 - Falha intermitente na suÃƒÂ­te da Fase 7, nÃƒÂ£o reproduzida

- **Sintoma:** numa execuÃƒÂ§ÃƒÂ£o da bateria completa, a suÃƒÂ­te da Fase 7 reprovou 38 verificaÃƒÂ§ÃƒÂµes em cascata, a partir de "Comanda tem o total". A execuÃƒÂ§ÃƒÂ£o seguinte, sem nenhuma alteraÃƒÂ§ÃƒÂ£o, passou.
- **Causa: NÃƒÆ’O IDENTIFICADA.** A hipÃƒÂ³tese inicial era cache de bytecode do PHP servindo arquivo velho logo apÃƒÂ³s uma ediÃƒÂ§ÃƒÂ£o, mas o `opcache` nÃƒÂ£o estÃƒÂ¡ sequer habilitado no `php.ini` deste ambiente Ã¢â‚¬â€ a hipÃƒÂ³tese foi descartada.
- **O que foi feito:** 13 execuÃƒÂ§ÃƒÂµes seguidas da bateria completa depois disso, incluindo a repetiÃƒÂ§ÃƒÂ£o da sequÃƒÂªncia exata que precedeu a falha (suÃƒÂ­te da Fase 14 isolada e depois a bateria). Todas as 13 passaram com 571 aprovadas e nenhuma reprovaÃƒÂ§ÃƒÂ£o. NÃƒÂ£o foi possÃƒÂ­vel reproduzir.
- **SituaÃƒÂ§ÃƒÂ£o em 11/08/2026, mais tarde: reapareceu e a causa foi identificada.** Ver a entrada seguinte.

---

## 11/08/2026 - SuÃƒÂ­tes reprovando uma a outra por sujeira deixada para trÃƒÂ¡s

- **Sintoma:** durante a Fase 15, a bateria completa passou a reprovar de forma instÃƒÂ¡vel Ã¢â‚¬â€ ora a suÃƒÂ­te da Fase 7 em "Comanda tem o total", ora a da Fase 9 em "Pasta uploads/banners limpa", ora a da Fase 14. O nÃƒÂºmero de reprovaÃƒÂ§ÃƒÂµes mudava a cada execuÃƒÂ§ÃƒÂ£o (1, 2, 88), o que dava aparÃƒÂªncia de defeito aleatÃƒÂ³rio. Ãƒâ€° a mesma instabilidade registrada na entrada anterior, agora reproduzÃƒÂ­vel.
- **Causa: sujeira acumulada entre execuÃƒÂ§ÃƒÂµes**, de duas origens distintas:
  1. A suÃƒÂ­te da Fase 15 enviava uma imagem de verdade para testar o upload legÃƒÂ­timo e apagava sÃƒÂ³ o registro no banco, deixando o **arquivo em `uploads/banners/`**. A suÃƒÂ­te da Fase 9 confere que essa pasta termina vazia. A cada execuÃƒÂ§ÃƒÂ£o sobrava mais um arquivo, e o resultado dependia de quantos jÃƒÂ¡ havia.
  2. A suÃƒÂ­te da Fase 14 contava eventos de acesso negado filtrando **sÃƒÂ³ pelo identificador**, sem a entidade. Como pedido e endereÃƒÂ§o tÃƒÂªm numeraÃƒÂ§ÃƒÂ£o prÃƒÂ³pria, um evento de `enderecos` com o mesmo nÃƒÂºmero era contado junto.
- **SoluÃƒÂ§ÃƒÂ£o aplicada:** a suÃƒÂ­te da Fase 15 apaga tambÃƒÂ©m o arquivo do disco, e a da Fase 14 filtra por `entidade = 'pedidos'`. Os dois arquivos ÃƒÂ³rfÃƒÂ£os que jÃƒÂ¡ estavam em `uploads/banners/` foram removidos. Depois disso: **8 execuÃƒÂ§ÃƒÂµes seguidas da bateria completa, 653 aprovadas em todas**, incluindo as sequÃƒÂªncias que quebravam antes (suÃƒÂ­te isolada seguida da bateria).
- **Como evitar no futuro:** limpar o que se cria **em disco**, nÃƒÂ£o sÃƒÂ³ no banco Ã¢â‚¬â€ a limpeza que olha apenas para tabelas parece completa e nÃƒÂ£o ÃƒÂ©. E contagem de log filtra sempre por evento **e** entidade **e** identificador: numeraÃƒÂ§ÃƒÂ£o se repete entre tabelas, e o teste passa a medir coincidÃƒÂªncia.
- **Sobre a falha anterior:** a "Comanda tem o total" da entrada acima ÃƒÂ© dessa mesma famÃƒÂ­lia Ã¢â‚¬â€ estado vazando entre execuÃƒÂ§ÃƒÂµes. NÃƒÂ£o consegui amarrÃƒÂ¡-la a um artefato especÃƒÂ­fico, entÃƒÂ£o nÃƒÂ£o afirmo que aquela ocorrÃƒÂªncia exata estÃƒÂ¡ explicada; afirmo que a classe de problema foi encontrada e corrigida, e que nÃƒÂ£o reapareceu em 8 baterias seguidas.

---

## 12/08/2026 - Menu publico estourando a largura em tela de 768px

- **Sintoma:** todas as telas da area publica e do cliente tinham rolagem horizontal a 768px â€” 851px de conteudo em 753px de tela. Nas telas administrativas, nada.
- **Causa:** `.cabecalho-publico__menu` e `display: flex` e so ganhava `flex-wrap: wrap` dentro da consulta de midia de 720px. A 768px, portanto, ficava sem quebra, e o menu â€” que cresceu conforme as telas nasceram â€” deixava de caber e empurrava a pagina inteira. E o mesmo defeito que o menu administrativo teve e ja havia sido corrigido; a correcao nao foi aplicada ao menu publico na epoca.
- **Solucao aplicada:** `flex-wrap: wrap` na regra base, valendo em qualquer largura.
- **Como evitar no futuro:** medir varias larguras, nao so as duas dos extremos. O defeito nao aparecia nem a 1280px nem a 375px, so na faixa do meio. E quando um defeito de layout for corrigido num lugar, procurar o irmao gemeo nos outros.

---

## 12/08/2026 - Card de produto estourando a tela em aparelho estreito

- **Sintoma:** o cardapio e o checkout tinham rolagem horizontal a 320px, por 11px.
- **Causa:** `grid-template-columns: repeat(auto-fill, minmax(300px, 1fr))`. O `minmax` com minimo fixo nao encolhe: com 305px uteis, os 300px mais o espacamento nao cabiam.
- **Solucao aplicada:** `minmax(min(300px, 100%), 1fr)`. O `min()` faz o minimo ceder quando a tela e menor que ele.
- **Como evitar no futuro:** `minmax(Npx, 1fr)` em grade responsiva quase sempre quer ser `minmax(min(Npx, 100%), 1fr)`. O valor fixo vira piso intransponivel e estoura em tela estreita.
---

## 12/08/2026 - SQL exportado abortava a importacao num banco vazio

- **Sintoma:** o arquivo gerado por `exportar-sql`, importado num banco vazio, parava com `ERROR 1062 Duplicate entry 'comanda.tamanho_fonte_px' for key 'uq_configuracoes_chave'`. Nada era criado dali para a frente — nem as migrations restantes, nem o registro delas.
- **Causa:** duas fontes gravando a mesma linha. A migration 022, criada na Fase 13, insere a chave `comanda.tamanho_fonte_px` para bancos anteriores a ela; o bloco de dados iniciais do proprio arquivo exportado insere a mesma chave. Num banco que ja tinha a chave, a migration nao fazia nada (ela testa `WHERE NOT EXISTS`) e o problema nao aparecia. Num banco VAZIO as duas rodam, e a segunda bate no indice unico.
- **Solucao aplicada:** o bloco de configuracoes do arquivo exportado passou a usar `INSERT IGNORE`. A linha que ja existe e ignorada, e o arquivo continua aplicavel de ponta a ponta.
- **Como evitar no futuro:** migration que insere DADO — e nao so estrutura — passa a concorrer com o seed. Quando isso for inevitavel, o lado do seed precisa ser idempotente. E o unico jeito de descobrir esse tipo de defeito e importar de verdade num banco vazio: rodar a exportacao e olhar o arquivo nao prova nada.

---

## 12/08/2026 - SQL exportado deixava quem importa sem como entrar

- **Sintoma:** depois de corrigido o erro acima, a importacao completava, mas o banco resultante ficava com zero administradores. Como o administrador nao tem cadastro publico (FSD 9.1) e nao existe tela para cria-lo, o sistema ficava inacessivel.
- **Causa:** decisao anterior de nao incluir o administrador no arquivo, para cumprir a regra de nao gravar senha em arquivo. A regra estava certa; a consequencia pratica e que o caminho "publicar sem linha de comando" nao chegava a um sistema utilizavel.
- **Solucao aplicada:** o arquivo passou a incluir o administrador com **apenas o hash** da senha, e o comando exibe a senha provisoria uma unica vez no terminal. O usuario nasce com `senha_provisoria = 1`, entao o primeiro login obriga a troca. A senha em si continua fora do arquivo.
- **Como evitar no futuro:** ao decidir o que NAO vai para um artefato, perguntar se o que sobra ainda serve para alguma coisa. Aqui o artefato estava tecnicamente correto e praticamente inutil.