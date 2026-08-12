# CLAUDE.md — Devorandos

Arquivo de contexto do projeto. Vale para qualquer chat futuro, em qualquer máquina.
Todos os caminhos aqui são **relativos à raiz do projeto**.

---

## Idioma

Responder **sempre em português do Brasil**. Comentários de código, mensagens de tela, nomes de arquivos de documentação e commits também em português do Brasil.

---

## Protocolo dos arquivos vivos

```text
Antes de iniciar qualquer trabalho:
1. Ler `docs/FSD.md`.
2. Ler `docs/DESIGN.md`.
3. Ler `docs/INSUMOS.md`.
4. Ler `docs/PLANO.md`.
5. Ler `docs/STATUS.md`.
6. Ler `docs/ERROS.md`.

Use sempre caminhos relativos à raiz do projeto.
Não transformar estes caminhos em links absolutos.
Não usar links `file:///`.
Não registrar caminhos locais da máquina atual dentro do `CLAUDE.md`.

Ao terminar qualquer trabalho:
1. TESTAR DE VERDADE a fase entregue (ver "Protocolo de testes" abaixo).
2. Atualizar `docs/STATUS.md`.
3. Registrar erros e soluções em `docs/ERROS.md`, se houver.
4. Informar ao usuário o que foi feito.
5. Informar como testar ou validar a entrega.
```

---

## Protocolo de testes — obrigatório ao final de cada fase

**Nada é declarado funcionando por suposição.** Ler o código e concluir que "deve funcionar" não conta como teste. Cada item precisa ser exercitado de verdade e o resultado observado precisa ser reportado.

```text
Ao final de toda fase:
1. Percorrer os "critérios de pronto" da fase em `docs/PLANO.md`, um a um.
2. Executar cada um: requisição HTTP real, consulta ao banco, comando de terminal.
3. Testar também o caminho de FALHA, não só o de sucesso:
   senha errada, token já usado, rota sem permissão, campo inválido,
   registro de outro usuário, método HTTP errado.
4. Registrar no `docs/STATUS.md` a tabela do que foi testado e o resultado observado.
5. Limpar os dados de teste criados e informar as credenciais que ficarem.
6. Se algum teste não puder ser executado no ambiente, dizer isso explicitamente.
   Nunca assumir que passaria.
```

**A fase só é marcada como concluída depois disso.** Se um critério de pronto não foi testado, a fase não está concluída.

Ferramentas do ambiente local: `curl` para as requisições, `C:\xampp\php\php.exe` para linha de comando e consultas ao banco, e o navegador para conferir a aparência conforme `docs/DESIGN.md`.

**Hierarquia das fontes:** `docs/FSD.md` decide comportamento, regra, permissão, dado e fluxo. `docs/DESIGN.md` decide aparência, hierarquia visual, cor, tipografia, espaçamento, raio, sombra e componente. `docs/PRD-Sistema-Delivery.md` e `docs/DECISOES_TECNICAS.md` são **histórico**: onde divergirem do FSD, prevalece o FSD, e não devem ser usados para codificar.

---

## O que é o sistema

**Devorandos** — sistema web de delivery de lanches de **uma única loja**, com duas áreas que compartilham a mesma camada de dados e as mesmas regras:

- **Pública e do cliente:** home com banners, cardápio por categorias, detalhe do produto com adicionais pagos, carrinho, checkout (entrega ou retirada), confirmação com dados de pagamento, meus pedidos, avaliação e perfil.
- **Administrativa:** dashboard do dia, painel de pedidos com impressão automática da comanda, cardápio, banners, estoque manual, despesas, faturamento, clientes, avaliações, taxas por bairro, horários, configurações e logs.

O nome "Devorandos" **nunca é escrito de forma fixa no código** — vem sempre da configuração `loja.nome`.

---

## Stack (FSD 3.1) — não presumir nada além disto

| Camada | Tecnologia |
|---|---|
| Servidor | PHP puro, **sem framework**, MVC implementado manualmente |
| Banco | MySQL, acesso via **PDO com parâmetros nomeados** |
| Interface | HTML, CSS e JavaScript puro — sem framework de front-end, **sem build step** |
| Interface (biblioteca) | Bootstrap em cópia local |
| Ícones | Bootstrap Icons em cópia local |
| Tipografia | Plus Jakarta Sans e Work Sans, `.woff2` locais via `@font-face` |
| E-mail | Função nativa `mail()` do PHP, só para recuperação de senha |
| Fuso horário | `America/Sao_Paulo`, definido pela aplicação |

### Restrições invioláveis (FSD 3.2)

- **Sem CDN.** Nenhuma referência a host externo em nenhum arquivo.
- **Sem Composer, npm ou qualquer gerenciador de pacote.** Nenhuma biblioteca além de Bootstrap e Bootstrap Icons.
- **Sem `.env`.** Configuração em código PHP, em `config/config.php`.
- **Sem processos em segundo plano, filas ou tarefas agendadas.**
- **Sem WebSocket ou tempo real.** O painel usa verificação periódica pelo navegador.
- **Sem agente ou software instalado na loja.** A impressão é do navegador.
- **Sem API pública e sem integração externa.** O WhatsApp é apenas um link `wa.me`.
- **Sem exportação** de dados (CSV, PDF, Excel) na primeira versão.

### Arquitetura (FSD 3.3 e 5.4)

- **Model** (`app/Models/`): dados e SQL. Sem HTML.
- **View** (`app/Views/`): só exibe, com escape em todo conteúdo do usuário. Sem SQL, sem conexão de banco.
- **Controller** (`app/Controllers/`, separado em `Publico/`, `Cliente/` e `Admin/`): valida entrada, aciona regras, escolhe a view. Sem SQL, sem HTML.
- **Regras compartilhadas** (total do pedido, horário de funcionamento, taxa de entrega, transições de status) ficam em `app/Core/` ou `app/Helpers/` e são chamadas pelas duas áreas. **É proibido duplicá-las.**
- Toda requisição entra por `index.php`, que define `APP_INICIADA`.
- **URL base dinâmica.** O sistema precisa funcionar em qualquer subpasta. Nenhum caminho, link ou asset pode assumir a raiz do domínio nem um nome fixo de pasta. Usar sempre as funções de `app/Helpers/url.php`.

---

## Ambientes (FSD 4)

- **Desenvolvimento:** XAMPP (Apache, PHP, MySQL), projeto em uma subpasta da pasta pública. URL de exemplo: `http://localhost/SistemaDelivery/`.
- **Homologação:** não existe na primeira versão. O teste local completo é obrigatório antes de publicar.
- **Produção:** hospedagem compartilhada Hostnet (PHP + MySQL), também em subpasta. Assumir: sem processos residentes, sem portas arbitrárias, limites de memória, de tempo de execução e de upload.
- Diferenças entre ambientes ficam isoladas em `config/config.php`, que **não é versionado**. O repositório versiona apenas `config/config.exemplo.php`.

---

## Estrutura de pastas

```text
index.php                     Entrada única da aplicação
.htaccess                     Roteamento e bloqueios
config/
  config.php                  Configuração real (NÃO versionada)
  config.exemplo.php          Modelo versionado, sem credenciais
app/
  Core/                       Roteador, Controlador, Modelo, Banco, Visao,
                              Autenticacao, Permissao, Csrf, Validador,
                              Upload, Registrador, Auditoria
  Controllers/                Publico/ Cliente/ Admin/
  Models/
  Views/                      layouts/ parciais/ publico/ cliente/ admin/
                              comanda/ erros/
  Helpers/
database/
  migrations/                 Migrations versionadas
  seeds/                      Dados iniciais obrigatórios
  exportado/                  SQL gerado para importação manual (não versionado)
  migrar.php                  Executor de migrations — somente linha de comando
  verificar-ambiente.php      Conferência da hospedagem — somente linha de comando
storage/logs/                 Log de contingência em arquivo
assets/                       Leitura pública
  css/ js/ img/ fonts/ vendor/bootstrap/ vendor/bootstrap-icons/
uploads/                      Imagens enviadas pelo administrador
  produtos/ banners/ loja/
testes/                       Suítes de regressão — desenvolvimento, não vai para produção
docs/                         Documentação — nunca servida ao navegador
```

**Somente `index.php`, `assets/` e `uploads/` são de leitura pública.** `config/`, `app/`, `database/`, `storage/`, `testes/` e `docs/` respondem 404.

**`docs/` não é pasta de assets.** Imagem que o sistema precise exibir em execução deve ser copiada para `assets/img/` ou enviada para `uploads/`, nunca referenciada a partir de `docs/`.

---

## Comandos principais

```bash
php database/migrar.php aplicar
```

```bash
php database/migrar.php situacao
```

```bash
php database/migrar.php reverter
```

```bash
php database/migrar.php exportar-sql
```

```bash
php database/verificar-ambiente.php
```

```bash
php database/migrar.php restaurar-demo confirmar
```

- As migrations rodam **exclusivamente por linha de comando**. O executor recusa execução por requisição web. **Não existe rota, tela ou URL para migrations.**
- `exportar-sql` gera o `.sql` completo em `database/exportado/` para importar em hospedagem sem linha de comando. O arquivo inclui o administrador inicial com **apenas o hash** da senha; a senha aparece uma vez no terminal.
- `verificar-ambiente` roda **na hospedagem**, antes de publicar, e reporta versão do PHP, extensões, limites de upload, tempo, memória, permissões de pasta e fuso. Não altera nada. O roteiro completo de publicação está em `docs/DEPLOY.md`.
- `restaurar-demo` é do **ambiente de demonstração**, não do sistema: cria o cardápio de exemplo e limpa os dados de operação acumulados pelos visitantes. **APAGA dados**, por isso exige `confirmar`. **Não usar na máquina de desenvolvimento** — as suítes de `testes/` esperam o estado de `testes/preparar.php` e reprovam depois dele.
- Não há instalação de dependências, build nem bundler. A validação de cada fase é **manual**, pelos critérios da seção 26 do FSD e pelos "critérios de pronto" de cada fase de `docs/PLANO.md`.

```bash
C:\xampp\php\php.exe testes\rodar.php
```

- `testes/` guarda o registro **executável** do que já foi verificado à mão nas fases anteriores, para a regressão não precisar ser repetida no braço a cada fase nova. É ferramenta de desenvolvimento em PHP puro, sem dependência, e **não vai para produção**. Não substitui a validação manual da fase que está sendo construída. Detalhes em `testes/LEIA-ME.md`.
- Ao terminar uma fase, rodar a bateria **duas vezes seguidas**: uma passagem só não prova que é repetível.

---

## Interface

Seguir `docs/DESIGN.md` em telas, componentes, cores, espaçamentos e referências visuais.

- **A fonte oficial dos tokens é o cabeçalho YAML** do `docs/DESIGN.md`. O texto descritivo vale como intenção, não como valor: prevalecem `primary: #bb001b` e `surface: #fbf9f8`, não os `#EA1D2C`/branco puro citados no texto.
- Os tokens já estão transcritos em `assets/css/tokens.css`. Toda tela usa as variáveis CSS de lá — **nenhuma cor escrita direto no código**.
- **Raios:** 12px em botões, campos e cards pequenos; 24px em banners, cards grandes, modais e bottom sheets; 999px em chips e barras de busca. Ignorar os apelidos `rounded-lg`/`rounded-xl` do texto do design.
- **Status do pedido:** chip em pílula com os tokens do bloco `status`. **A cor nunca é a única informação** — o texto do status acompanha sempre o chip. A comanda impressa não usa cor alguma.
- **Ordem obrigatória das folhas de estilo:** `assets/vendor/bootstrap/bootstrap.min.css` → `assets/vendor/bootstrap-icons/bootstrap-icons.css` → `assets/css/tokens.css` → `assets/css/app.css`.
- Os mockups em `docs/referencias/mockups/` são **referência visual, nunca base de código**: usam Tailwind, Google Fonts e Material Symbols por CDN, todos proibidos.
- **Fidelidade (pontos, níveis, insígnias) está fora de escopo.** Não construir nada disso, mesmo aparecendo nos mockups.

---

## Regras de segurança (FSD 24)

1. **SQL:** exclusivamente PDO com parâmetros nomeados. Nenhuma variável interpolada em string SQL.
2. **XSS:** todo conteúdo do usuário passa por `htmlspecialchars` com `ENT_QUOTES | ENT_HTML5` na exibição. Atenção redobrada em observações de pedido e comentários de avaliação, que aparecem no painel e na comanda.
3. **CSRF:** todo formulário e toda requisição que altera dados carrega token de sessão, validado no servidor antes de qualquer processamento — inclusive nas requisições assíncronas.
4. **Senhas:** sempre com hash. Nunca em texto legível, nunca em log. Token de recuperação também armazenado com hash, com expiração e uso único.
5. **Autenticação e sessão:** sessão do servidor, identificador regenerado no login, sessões de cliente e de administrador separadas, encerramento por inatividade e bloqueio temporário por excesso de tentativas.
6. **Controle de acesso:** verificação de perfil no servidor em **toda** requisição. Esconder botão na interface nunca substitui a verificação. Toda ação sobre registro de cliente confere a propriedade do registro.
7. **Proteção de arquivos internos:** `.htaccess` negando acesso em cada pasta interna **e** verificação de `APP_INICIADA` como primeira instrução executável de todo arquivo PHP interno. A aplicação não pode depender só do `.htaccess`.
8. **Uploads:** validar o tipo real por `finfo_file` (`FILEINFO_MIME_TYPE`); nome gerado pelo sistema, nunca o original; só JPG, PNG e WebP até 2 MB; execução de script bloqueada em `uploads/` por `.htaccess`.
9. **Mensagens de erro:** genéricas. Nunca expor caminho de arquivo, nome de tabela, SQL ou rastreamento de pilha. Em produção, `display_errors` desligado.
10. **Logs protegidos:** log de erros e log de segurança em banco, com contingência em arquivo; consulta exclusiva do administrador; nunca registram senha, token ou dado de cartão.
11. **Cabeçalhos HTTP:** `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` em todas as respostas.
12. **Credenciais:** só em `config/config.php`, fora do versionamento. Nunca em código, nunca em `.env`, nunca em log.
13. **Validação de entrada:** sempre no servidor, mesmo quando já existe validação no navegador.

---

## Regras de dados que costumam ser esquecidas

- **Datas sempre do PHP**, no fuso da aplicação. **Nunca** `NOW()`, `CURDATE()`, `CURRENT_TIMESTAMP`, `DEFAULT CURRENT_TIMESTAMP` ou `ON UPDATE CURRENT_TIMESTAMP` (FSD 20.3).
- **Imutabilidade histórica do pedido:** o pedido guarda cópia de nome, preço, adicionais e endereço praticados na compra. Alteração ou exclusão posterior nunca muda pedido antigo nem relatório.
- **Soft delete:** `excluido_em` e `excluido_por`. Toda listagem filtra `excluido_em IS NULL`.
- **Auditoria:** `criado_em`, `criado_por`, `atualizado_em`, `atualizado_por` preenchidos pela camada de dados, com o autor vindo **da sessão**, nunca do formulário.
- **Faturamento e concluídos usam `concluido_em`**; as filas em andamento usam `criado_em`. O dashboard tem que bater com o relatório no mesmo dia.
- **Preço vem sempre do servidor.** Nada de valor vindo do navegador.

---

## Boas práticas de código

- Código claro acima de código esperto. Funções pequenas, com uma responsabilidade.
- Nomes descritivos em português do Brasil, coerentes com os nomes do FSD (entidades, status, telas).
- Comentários em português do Brasil onde ajudarem a entender **por que**, não **o que**.
- Sem duplicação: regra que serve às duas áreas mora em um lugar só.
- **Nada fora do escopo.** A seção 7 do FSD lista o que não deve existir; se algo não está no FSD, perguntar antes de construir.
- Uma fase por vez, na ordem de `docs/PLANO.md`, cada uma verificável no navegador antes da seguinte.
