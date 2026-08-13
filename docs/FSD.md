# DOCUMENTO DE ESPECIFICAÇÃO FUNCIONAL (FSD)

**Sistema:** Devorandos (nome tratado como configuração do sistema)
**Versão do documento:** 1.2
**Destino no projeto:** `docs/FSD.md`

> **Nota de revisão (versão 1.2):** esta versão resolve as 13 pendências levantadas na validação de insumos. Alterações: (1) envio de e-mail passa a usar a função nativa `mail()` do PHP, com os parâmetros SMTP mantidos como reserva; (2) o executor de migrations ganha o comando `exportar-sql` para viabilizar o deploy em hospedagem sem linha de comando; (3) unicidade de e-mail e de bairro definida como global, inclusive sobre registros excluídos logicamente; (4) fuso horário da aplicação definido explicitamente como decisão de configuração; (5) Bootstrap Icons em cópia local adotado como biblioteca de ícones; (6) tokens de cor de status do pedido definidos no `DESIGN.md`; (7) critério de raios de borda esclarecido; (8) faturamento do dia no dashboard passa a usar `concluido_em`, alinhado ao relatório; (9) programa de fidelidade reconfirmado fora de escopo; (10) `loja.nome` passa a ter "Devorandos" como valor padrão; (11) documentos consolidados na pasta `docs/`; (12) exemplos de caminho atualizados para `SistemaDelivery`; (13) regra de quantidade de adicionais por item explicitada.
>
> **Nota de revisão (versão 1.1):** esta versão incorpora ajustes de rastreabilidade identificados em relatório de validação técnica: (1) registro explícito da resolução da pendência 7 do PRD (regra de aceite de pedido); (2) registro explícito do desvio deliberado na modelagem da entidade Usuário em relação ao `DECISOES_TECNICAS.md`; (3) nota sobre a inconsistência interna do `DECISOES_TECNICAS.md` a respeito do número de usos de upload; (4) registro da senha provisória do administrador inicial como decisão técnica própria deste FSD. Nenhuma regra de negócio, permissão, tela ou modelo de dados foi alterado — apenas notas de rastreabilidade foram adicionadas.

---

## 1. Visão Geral

### 1.1 Nome do sistema

O sistema é chamado **Devorandos**. O nome é comercial e **não deve ser escrito de forma fixa dentro do código**. O nome exibido em telas, títulos de página, cabeçalho da comanda impressa e mensagens do sistema deve vir da configuração global `loja.nome`, permitindo troca sem alteração de código. O valor padrão dessa configuração, definido na carga inicial, é **"Devorandos"**.

Os nomes "DeliveryFácil" (usado no PRD) e "Velocity Delivery" (usado no documento de design) são registros históricos das etapas anteriores e não devem aparecer em nenhuma tela do sistema.

### 1.2 Objetivo principal

Unificar, em um único sistema web, a gestão operacional e financeira de uma empresa de delivery de lanches e a experiência de compra do cliente, do pedido até a entrega.

### 1.3 Resumo do funcionamento

O sistema possui duas áreas de navegação distintas que compartilham a mesma camada de dados e as mesmas regras de negócio:

- **Área pública e do cliente:** vitrine da loja com banners promocionais em carrossel, cardápio organizado por categorias, detalhe do produto com adicionais pagos, carrinho, checkout com escolha entre entrega e retirada, confirmação do pedido com dados de pagamento, acompanhamento de status, histórico de pedidos e avaliação de pedidos concluídos.
- **Área administrativa:** dashboard com resumo do dia, painel de pedidos com verificação periódica de novos pedidos e impressão automática da comanda, detalhe e gestão do pedido, cadastro de produtos, categorias e adicionais, banners e preços promocionais, controle manual de estoque, despesas e categorias de despesa, relatório de faturamento por período, gestão e bloqueio de clientes, leitura de avaliações, tabela de taxas de entrega por bairro, horário de funcionamento, configurações do sistema e consulta de logs.

O ciclo central do sistema é o pedido: o cliente monta o pedido no cardápio, o sistema valida horário de funcionamento, valor mínimo e taxa de entrega no servidor, registra o pedido com status "Recebido" e, no painel administrativo aberto no computador da loja, a comanda é impressa automaticamente. O administrador avança o status do pedido até a conclusão, confirma o pagamento e, quando necessário, cancela o pedido ou reimprime a comanda.

### 1.4 Público usuário

- **Administrador:** dono ou gestor de uma única lancheria. Usa o painel diariamente, em computador e celular, dentro da loja. Tem acesso completo ao sistema.
- **Cliente:** consumidor final que faz pedidos, majoritariamente pelo celular. Tem acesso restrito às próprias informações, pedidos e endereços.

Não existem outros perfis. Não há gestão de perfis customizáveis pelo usuário final.

### 1.5 Contexto de uso

A operação é de **uma única loja**, sem filiais, franquias, unidades ou multiempresa. O sistema roda inicialmente em ambiente local no XAMPP e depois em hospedagem compartilhada com PHP e MySQL. Todas as limitações típicas de hospedagem compartilhada devem ser assumidas: ausência de processos residentes, ausência de acesso a portas de rede arbitrárias, restrição de recursos e limite de tempo de execução de scripts.

### 1.6 Observações relevantes para implementação

1. **O documento de design foi fornecido.** O arquivo `docs/DESIGN.md` existe e define o design system "Velocity Delivery" (tokens de cor, tipografia, espaçamento, raios, elevação e componentes). Ele é a fonte visual obrigatória do projeto.
2. **Resolução de divergência de tokens no design.** O documento de design apresenta divergência entre o cabeçalho estruturado (YAML) e o texto descritivo: o cabeçalho define a cor primária como `#bb001b` e o fundo como `#fbf9f8`, enquanto o texto descritivo cita `#EA1D2C` e fundo branco puro. **O cabeçalho YAML é a fonte oficial dos tokens** e deve ser transcrito para variáveis CSS. O texto descritivo vale como descrição de intenção (hierarquia, densidade, comportamento dos componentes), não como valor de cor.
   - **Exceção — raios de borda.** O texto do design cita "12px (`rounded-lg` equivalente)" e "24px (`rounded-xl` equivalente)", mas no YAML `lg` vale 16px e `xl` vale 24px: os apelidos não correspondem aos valores. **Prevalecem os valores em pixels do texto descritivo**, mapeados aos tokens corretos do YAML: 12px (`rounded.md`) para botões, campos de formulário e cards pequenos; 24px (`rounded.xl`) para banners em destaque, cards grandes, modais e bottom sheets; 999px (`rounded.full`) para chips e barras de busca. Os apelidos `rounded-lg`/`rounded-xl` do texto descritivo devem ser ignorados.
3. **Fontes e bibliotecas hospedadas localmente.** Plus Jakarta Sans, Work Sans e Bootstrap devem ser servidos por arquivos do próprio projeto. Nenhuma CDN ou dependência externa em tempo de execução é permitida.
4. **Imagens fazem parte do escopo.** O cardápio depende de fotografia de produto. Há upload de imagem para produto, banner, QR Code do Pix e logo da loja.
5. **Preservação de valores históricos.** O pedido precisa preservar os valores praticados no momento da compra. Alterações posteriores de preço, promoção ou exclusão lógica não podem alterar retroativamente pedidos antigos nem o relatório de faturamento. Esse ponto é tratado em detalhe nas seções 10, 11 e 14.
6. **O sistema não processa pagamento.** Ele registra a forma escolhida e a situação de pagamento, que é confirmada manualmente pelo administrador.
7. **Resolução formal da pendência 7 do PRD (regra de aceite de pedido).** O PRD (seção 15) deixava em aberto se o administrador precisaria "aceitar" manualmente cada pedido recebido antes de avançar para "Em preparo", ou se o avanço seria automático. Esta pendência é resolvida por este FSD: **não há avanço automático de status em nenhuma transição**. Todo avanço, incluindo a saída de "Recebido" para "Em preparo", exige uma ação manual do administrador, conforme a máquina de estados da seção 14.7. Essa exigência de ação manual é a resposta funcional a essa pendência.
8. **Desvio deliberado em relação à modelagem de entidades do `DECISOES_TECNICAS.md`.** A seção 9 do `DECISOES_TECNICAS.md` lista "Usuário administrador" e "Cliente" como entidades separadas. Este FSD adota, na seção 10, uma única entidade `Usuário` diferenciada por campo de perfil. Trata-se de um desvio técnico deliberado e justificado (evita duplicar autenticação, hash de senha, recuperação de senha e controle de tentativas entre dois cadastros), e não de uma divergência funcional. Recomenda-se que o `DECISOES_TECNICAS.md` seja atualizado para refletir essa decisão.
9. **Senha provisória do administrador inicial.** O mecanismo de senha provisória, que força a troca de senha no primeiro acesso do administrador criado pela seed inicial (seção 11.4), é uma decisão técnica de segurança adotada por este FSD. Não decorre de nenhuma exigência explícita do PRD ou do `DECISOES_TECNICAS.md`, mas é coerente com os demais cuidados de segurança já exigidos por esses documentos (hash de senha, controle de tentativas, expiração de token).
10. **Envio de e-mail pela função nativa do PHP.** O único e-mail enviado pelo sistema é o de recuperação de senha. Como o projeto proíbe bibliotecas externas e gerenciadores de pacote, e como a hospedagem compartilhada não garante acesso a portas de rede arbitrárias, o envio usa a função nativa `mail()` do PHP. Os parâmetros SMTP permanecem no arquivo de configuração como reserva, para uso futuro caso a hospedagem exija SMTP autenticado. Detalhamento na seção 23.
11. **Biblioteca de ícones.** Nem o PRD, nem o `DECISOES_TECNICAS.md`, nem o `DESIGN.md` definiram uma biblioteca de ícones. Os mockups de referência usam Material Symbols carregado por CDN, o que é proibido pela stack. Este FSD adota **Bootstrap Icons em cópia local**, por pertencer à mesma família do Bootstrap já aprovado e não exigir build step. Detalhamento nas seções 3.1 e 3.4.
12. **Fuso horário explícito.** Nenhum documento anterior definiu o fuso horário da aplicação. Como a verificação de horário de funcionamento, o dashboard do dia e o relatório de faturamento dependem da data e hora corretas, e como o servidor de hospedagem pode operar em UTC, o fuso é definido explicitamente pela aplicação. Detalhamento na seção 20.2.
13. **Programa de fidelidade permanece fora de escopo.** A pasta de insumos do projeto contém quatro imagens de insígnia (bronze, prata, ouro e diamante) e um mockup de "perfil e fidelidade". Esses materiais **não fazem parte da primeira versão**: o programa de fidelidade está listado como fora de escopo no PRD, no `DECISOES_TECNICAS.md` e na seção 7 deste documento. Nenhuma tela, tabela, campo ou regra de pontuação deve ser implementada. As imagens ficam preservadas como insumo para uma versão futura.

---

## 2. Documentos do Projeto para Implementação

A IA codificadora deverá usar apenas os documentos abaixo para implementar o sistema:

| Documento | Papel |
|---|---|
| `docs/FSD.md` | Especificação funcional e técnica completa. Fonte principal de escopo, regras, entidades, modelo de dados, telas, fluxos, segurança e critérios de aceitação. |
| `docs/DESIGN.md` | Fonte visual. Tokens de cor (incluindo os tokens de status do pedido), tipografia, espaçamento, raios de borda, elevação, formas e especificação de componentes. |
| `docs/INSUMOS.md` | Inventário dos arquivos de apoio do projeto: o que cada um é, se o sistema o utiliza em execução e quais insumos ainda faltam ser obtidos (fontes, Bootstrap, ícones, placeholder). |

Os arquivos `docs/PRD-Sistema-Delivery.md` e `docs/DECISOES_TECNICAS.md` permanecem no repositório apenas como **histórico das etapas anteriores**. Eles não devem ser usados como fonte para codificar: onde divergirem deste FSD, **este FSD prevalece**.

A pasta `docs/referencias/` contém mockups e imagens de apoio. Eles são **referência visual**, nunca base de código nem assets do sistema — ver `docs/INSUMOS.md`.

Este FSD **já consolida todas as decisões técnicas e funcionais necessárias para implementação**. Nenhum outro documento, histórico de conversa ou arquivo preparatório é necessário para codificar o sistema.

Quando houver dúvida sobre aparência, hierarquia visual, cor, tipografia, espaçamento, raio de borda, sombra ou comportamento de componente, a resposta está em `docs/DESIGN.md`. Quando houver dúvida sobre comportamento, regra, permissão, dado ou fluxo, a resposta está neste FSD.

---

## 3. Stack Definida

### 3.1 Tecnologias

| Camada | Tecnologia | Observações |
|---|---|---|
| Linguagem de servidor | PHP, sem framework | Organização MVC implementada manualmente. |
| Banco de dados | MySQL | Acesso via PDO com consultas parametrizadas. |
| Interface | HTML, CSS e JavaScript puro | Sem framework de front-end, sem build step, sem empacotador. |
| Biblioteca de interface | Bootstrap em cópia local | Arquivos dentro do projeto. Sem CDN. |
| Biblioteca de ícones | Bootstrap Icons em cópia local | Mesma família do Bootstrap. Arquivos de fonte e CSS dentro do projeto. Sem CDN. |
| Tipografia | Plus Jakarta Sans e Work Sans | Arquivos de fonte hospedados localmente, carregados por `@font-face`. |
| Envio de e-mail | Função nativa `mail()` do PHP | Apenas para recuperação de senha. Sem biblioteca externa. |
| Fuso horário | `America/Sao_Paulo` | Definido pela aplicação, nunca herdado do servidor. |
| Servidor local | XAMPP (Apache, PHP, MySQL) | Ambiente de desenvolvimento. |
| Servidor de produção | Hospedagem compartilhada Hostnet (PHP + MySQL) | Ambiente de publicação. |

### 3.2 Dependências e restrições técnicas

- **Nenhuma biblioteca externa além do Bootstrap e do Bootstrap Icons, ambos em cópia local, foi aprovada.** Não usar Composer, gerenciadores de pacote, jQuery adicional além do que o Bootstrap exigir, bibliotecas de gráficos, bibliotecas de PDF, bibliotecas de envio de e-mail ou qualquer dependência baixada em tempo de execução.
- **Sem biblioteca de e-mail.** O envio de e-mail usa exclusivamente a função nativa `mail()` do PHP. Não usar PHPMailer, SwiftMailer ou cliente SMTP implementado à mão sobre sockets.
- **Sem Material Symbols, Font Awesome ou qualquer ícone carregado por CDN.** Os ícones vêm do Bootstrap Icons local. Ícones pontuais podem ser SVG inline dentro das views.
- **Sem `.env`.** As credenciais e parâmetros técnicos ficam em arquivo de configuração em código PHP (seção 20).
- **Sem processos em segundo plano, filas ou tarefas agendadas.** Toda execução acontece dentro do ciclo de uma requisição HTTP.
- **Sem WebSocket ou tecnologia de tempo real.** A atualização do painel de pedidos ocorre por verificação periódica feita pelo navegador.
- **Sem agente, serviço ou software instalado no computador da loja.** A impressão é feita pelo próprio navegador.
- **Sem API pública e sem integração externa.** O único ponto de contato externo é a abertura de um link do WhatsApp com mensagem pré-preenchida, que não constitui comunicação entre sistemas.

### 3.3 Padrão arquitetural

O sistema adota organização **MVC (Model-View-Controller)** implementada manualmente sobre PHP puro:

- **Model:** dados, regras ligadas aos dados e toda comunicação com o MySQL.
- **View:** interface exibida ao usuário, aplicando os tokens do design system.
- **Controller:** recebe as ações do usuário, aciona as regras necessárias e decide qual resposta ou tela será apresentada.

Regras invioláveis:

- Consultas SQL não podem aparecer em arquivos de tela.
- Regra de negócio não pode ser escrita dentro do HTML.
- As duas áreas de navegação (pública/cliente e administrativa) compartilham a mesma camada de dados e as mesmas regras, sem duplicação de lógica.

### 3.4 Uso local de bibliotecas

Bootstrap, Bootstrap Icons e as duas famílias tipográficas devem estar em `assets/vendor/` e `assets/fonts/`, versionados no repositório. O CSS do projeto deve declarar os tokens do design system como variáveis CSS em um arquivo próprio, carregado **depois** do Bootstrap, para que as customizações prevaleçam sem necessidade de recompilar o Bootstrap.

Ordem de carregamento obrigatória das folhas de estilo:

1. `assets/vendor/bootstrap/bootstrap.min.css`
2. `assets/vendor/bootstrap-icons/bootstrap-icons.css`
3. `assets/css/tokens.css` — variáveis CSS transcritas do `docs/DESIGN.md`
4. `assets/css/app.css` — estilos do projeto

As fontes do Bootstrap Icons (`bootstrap-icons.woff2` e `bootstrap-icons.woff`) ficam ao lado do CSS da biblioteca, com os caminhos relativos ajustados para não apontar para nenhum host externo.

---

## 4. Ambientes do Projeto

### 4.1 Desenvolvimento local

- XAMPP com Apache, PHP e MySQL.
- O projeto fica dentro de uma subpasta da pasta pública do XAMPP. **A pasta adotada neste projeto é `htdocs/SistemaDelivery/`.**
- O sistema deve funcionar corretamente quando acessado por uma subpasta (neste projeto, `http://localhost/SistemaDelivery/`). Nenhum caminho, link, redirecionamento, referência de asset ou rota pode assumir que o sistema está na raiz do domínio, nem que a subpasta tem esse nome específico.
- A URL base deve ser resolvida dinamicamente pela aplicação, ou lida de uma constante do arquivo de configuração, nunca escrita de forma fixa dentro das views.

### 4.2 Testes e homologação

- **Não existe ambiente de homologação na primeira versão.**
- O teste local completo é obrigatório antes de qualquer publicação. Os critérios da seção 26 devem ser verificados no ambiente local.

### 4.3 Produção

- Hospedagem compartilhada Hostnet, com PHP e MySQL.
- O projeto fica dentro de uma subpasta da pasta pública da hospedagem, normalmente `www/nome-do-projeto/`, podendo conviver com outros sistemas na mesma conta.
- Limitações que a implementação deve assumir: ausência de processos residentes, ausência de acesso a portas arbitrárias, limite de memória e de tempo de execução, limite de tamanho de upload definido pelo servidor.

### 4.4 Observações sobre deploy

O procedimento de deploy será tratado em etapa própria, fora deste documento. A implementação deve apenas garantir as condições que tornam o deploy possível e seguro:

- Credenciais de banco e configurações sensíveis **não podem ser versionadas**. O repositório versiona apenas um arquivo de exemplo (`config/config.exemplo.php`), e o arquivo real (`config/config.php`) é criado em cada ambiente.
- O sistema deve funcionar em qualquer subpasta, sem alteração de código.
- As migrations devem ser executáveis em ambos os ambientes por meio controlado (seção 11). Quando a hospedagem não oferecer linha de comando, a estrutura é aplicada pelo arquivo SQL gerado localmente pelo comando `exportar-sql` e importado por gerenciador de banco, conforme a seção 11.4.
- Diferenças entre ambientes (credenciais, URL base, modo de depuração) ficam isoladas no arquivo de configuração.

---

## 5. Arquitetura do Sistema

### 5.1 Referência de diretório

A raiz do projeto é referenciada como **`[Diretório do Projeto - Repositório]`**. Ela representa a pasta do projeto versionada no repositório.

Esse diretório poderá ser colocado dentro da pasta pública adequada de cada ambiente:

- no XAMPP, dentro de `htdocs/SistemaDelivery/`;
- na Hostnet, dentro de `www/SistemaDelivery/` ou equivalente;
- em outras hospedagens, dentro de `public_html/nome-do-projeto/` ou pasta equivalente.

O usuário pode manter vários sistemas no mesmo XAMPP ou na mesma hospedagem, cada um em sua subpasta. **A arquitetura não pode depender de o projeto ocupar sozinho a pasta pública principal**, e nenhum nome fixo de pasta pública pode aparecer em rotas, links, includes ou redirecionamentos.

### 5.2 Estrutura de diretórios sugerida

```
[Diretório do Projeto - Repositório]/
├── index.php                     Arquivo de entrada único da aplicação
├── .htaccess                     Roteamento e bloqueios de acesso direto
│
├── config/
│   ├── config.php                Configuração real do ambiente (NÃO versionado)
│   └── config.exemplo.php        Modelo versionado, sem credenciais reais
│
├── app/
│   ├── Core/                     Infraestrutura da aplicação
│   │   ├── Roteador.php
│   │   ├── Controlador.php       Controller base
│   │   ├── Modelo.php            Model base
│   │   ├── Banco.php             Conexão PDO
│   │   ├── Visao.php             Renderização de views
│   │   ├── Autenticacao.php
│   │   ├── Permissao.php
│   │   ├── Csrf.php
│   │   ├── Validador.php
│   │   ├── Upload.php
│   │   ├── Registrador.php       Log de erros e de segurança
│   │   └── Auditoria.php
│   ├── Controllers/
│   │   ├── Publico/
│   │   ├── Cliente/
│   │   └── Admin/
│   ├── Models/
│   ├── Views/
│   │   ├── layouts/
│   │   ├── parciais/
│   │   ├── publico/
│   │   ├── cliente/
│   │   ├── admin/
│   │   ├── comanda/
│   │   └── erros/
│   └── Helpers/
│
├── database/
│   ├── migrations/               Arquivos de migration versionados
│   ├── seeds/                    Dados iniciais obrigatórios
│   ├── exportado/                SQL gerado para importação manual (deploy)
│   └── migrar.php                Executor de migrations por linha de comando
│
├── storage/
│   └── logs/                     Log de contingência em arquivo
│
├── assets/                       Conteúdo estático de leitura pública
│   ├── css/
│   ├── js/
│   ├── img/
│   ├── fonts/                    Plus Jakarta Sans e Work Sans (.woff2)
│   └── vendor/
│       ├── bootstrap/
│       └── bootstrap-icons/
│
├── uploads/                      Imagens enviadas pelo administrador
│   ├── produtos/
│   ├── banners/
│   └── loja/
│
└── docs/                         Documentação — nunca servida ao navegador
    ├── FSD.md                    Especificação funcional e técnica (este documento)
    ├── DESIGN.md                 Design system "Velocity Delivery"
    ├── INSUMOS.md                Inventário dos insumos do projeto
    ├── PRD-Sistema-Delivery.md   Documento preparatório (histórico)
    ├── DECISOES_TECNICAS.md      Documento preparatório (histórico)
    └── referencias/              Mockups e imagens de referência (não são assets)
        ├── insignias/            Imagens de fidelidade — fora de escopo na v1
        └── mockups/              Telas geradas pelo Stitch, apenas referência visual
```

> **A pasta `docs/` não é a pasta de assets do sistema.** Nenhum arquivo dentro dela é servido ao navegador. Imagens que o sistema precise exibir em execução (logo, placeholder) devem ser **copiadas** para `assets/img/` durante a construção, nunca referenciadas a partir de `docs/`.

### 5.3 Pastas que não podem ser acessadas pelo navegador

As pastas `config/`, `app/`, `database/`, `database/migrations/`, `storage/`, `storage/logs/` e `docs/` **não podem ser acessadas diretamente por URL**. Somente `index.php`, `assets/` e `uploads/` são de leitura pública.

A proteção deve ser feita em camadas, e **a aplicação não pode depender apenas do `.htaccess`**:

1. **Roteamento único.** Todo acesso público entra por `index.php`. O `.htaccess` da raiz redireciona qualquer requisição que não corresponda a um arquivo físico existente para `index.php`.
2. **Bloqueio por `.htaccess` nas pastas internas.** Cada pasta interna recebe um `.htaccess` próprio negando acesso. Prever compatibilidade com Apache 2.2 e 2.4 (`Require all denied` e, como alternativa, `Deny from all`).
3. **Guarda interna em código.** O `index.php` define uma constante de inicialização (por exemplo `APP_INICIADA`). Todo arquivo PHP interno começa verificando essa constante e, se ela não existir, responde 404 e encerra imediatamente. Isso protege o sistema mesmo se o `.htaccess` for ignorado pelo servidor.
4. **Nenhuma referência pública a arquivos internos.** Views, links, redirecionamentos e mensagens de erro nunca podem expor caminho de arquivo interno.
5. **Arquivos ocultos.** Bloquear acesso a arquivos iniciados por ponto e a extensões não previstas dentro de `uploads/`.

### 5.4 Aplicação do MVC

**Fluxo de uma requisição:**

1. O navegador solicita uma URL do sistema.
2. O `.htaccess` encaminha para `index.php`.
3. `index.php` carrega `config/config.php`, inicializa o autoload, o tratamento de erros, a sessão e a conexão de banco sob demanda.
4. O **Roteador** identifica a rota, a área (pública, cliente ou administrativa), o Controller e a ação correspondentes.
5. O **Roteador/Controller base** aplica as verificações de acesso: sessão válida, perfil permitido, cliente não bloqueado e token CSRF em requisições que alteram dados.
6. O **Controller** valida a entrada, aciona os **Models** e as regras de negócio, e monta os dados de saída.
7. O **Model** executa as consultas parametrizadas no MySQL e devolve dados já tratados.
8. O **Controller** escolhe a **View** e entrega os dados prontos para exibição.
9. A **View** apenas exibe, aplicando escape em todo conteúdo vindo do usuário.

**Organização das responsabilidades:**

- **Models** ficam em `app/Models/`, um por entidade principal. Contêm consultas, filtros, regras ligadas diretamente aos dados (unicidade, integridade, soft delete) e nada de HTML.
- **Controllers** ficam em `app/Controllers/`, separados por área: `Publico/`, `Cliente/` e `Admin/`. Não contêm SQL nem HTML.
- **Regras de negócio compartilhadas** (cálculo de total do pedido, validação de horário de funcionamento, resolução da taxa de entrega, transições de status permitidas) devem ficar em serviços dentro de `app/Core/` ou `app/Helpers/`, chamados pelos Controllers das duas áreas. **É proibido duplicar essas regras entre a área do cliente e a área administrativa.**
- **Views** ficam em `app/Views/`, com layouts compartilhados em `layouts/` e blocos reutilizáveis em `parciais/`. Nenhuma view abre conexão de banco nem executa consulta.
- **Assets** ficam em `assets/`, com um arquivo CSS de tokens que transcreve os valores do design system em variáveis CSS.
- **Comanda impressa** tem view própria em `app/Views/comanda/`, com CSS específico para impressão térmica, sem menus, sem navegação e sem dependência do layout normal.

### 5.5 Roteamento e compatibilidade com subpastas

- A aplicação deve calcular dinamicamente a URL base a partir das variáveis do servidor, para funcionar em qualquer subpasta.
- Deve existir uma função única de geração de URL, usada por todos os links, formulários, redirecionamentos e referências de asset.
- Se o `mod_rewrite` não estiver disponível, o sistema deve continuar funcionando por parâmetro de rota em `index.php`. A função de geração de URL é o único ponto que precisa conhecer esse detalhe.

### 5.6 Arquivo de configuração

As credenciais e parâmetros técnicos ficam em `config/config.php`, arquivo PHP carregado apenas internamente por `require`. **Não é permitido usar arquivo `.env` neste projeto.** O detalhamento está na seção 20.

---

## 6. Escopo Funcional da Primeira Versão

### Módulo 1 — Acesso e Conta

**1.1 Cadastro de cliente**
- Objetivo: permitir que o cliente crie uma conta para fazer pedidos.
- Usuários: visitante não autenticado.
- Ações: informar nome, e-mail, telefone e senha (obrigatórios) e, opcionalmente, CPF e data de nascimento.
- Resultado: conta criada com perfil "cliente" e autenticação imediata.
- Dependências: nenhuma.
- Regras: e-mail único no sistema; senha armazenada com hash; validações da seção 14.

**1.2 Login**
- Objetivo: autenticar cliente e administrador por e-mail e senha.
- Usuários: cliente e administrador.
- Ações: informar e-mail e senha.
- Resultado: sessão criada e redirecionamento para a área correspondente ao perfil.
- Regras: bloqueio temporário por excesso de tentativas inválidas; cliente bloqueado não acessa o sistema.

**1.3 Recuperação de senha**
- Objetivo: permitir redefinir a senha esquecida.
- Usuários: cliente e administrador.
- Ações: solicitar link por e-mail e definir nova senha por meio de token.
- Resultado: senha redefinida e token invalidado.
- Dependências: envio de e-mail pela função nativa `mail()` do PHP (seção 23).
- Regras: token com expiração e uso único; resposta genérica na solicitação, sem revelar se o e-mail existe.

**1.4 Meus dados**
- Objetivo: permitir que o cliente mantenha os próprios dados atualizados.
- Usuários: cliente.
- Ações: editar nome, telefone, CPF, data de nascimento e senha.
- Resultado: cadastro atualizado.
- Regras: o administrador **não** edita dados cadastrais do cliente.

**1.5 Endereços de entrega**
- Objetivo: permitir que o cliente mantenha múltiplos endereços e escolha um no pedido.
- Usuários: cliente.
- Ações: cadastrar, editar, excluir e marcar endereço principal.
- Resultado: lista de endereços disponível no checkout.
- Dependências: tabela de taxas de entrega por bairro.
- Regras: exatamente um endereço principal por cliente; o bairro é escolhido entre os bairros atendidos cadastrados pelo administrador.

### Módulo 2 — Cardápio e Produtos

**2.1 Categorias de produto**
- Objetivo: organizar o cardápio.
- Usuários: administrador (gestão), cliente (visualização).
- Ações: cadastrar, editar, ativar/desativar, excluir logicamente e ordenar.
- Regras: categoria com produtos ativos não pode ser excluída logicamente sem tratamento (seção 14).

**2.2 Produtos**
- Objetivo: manter o cardápio.
- Usuários: administrador (gestão), cliente (visualização).
- Ações: cadastrar, editar, definir preço, definir preço promocional, enviar foto, ativar/desativar disponibilidade, excluir logicamente e ordenar.
- Resultado: cardápio do cliente reflete imediatamente a alteração.
- Dependências: categorias e adicionais.
- Regras: produto indisponível aparece no cardápio identificado como indisponível e não pode ser adicionado ao carrinho; produto excluído logicamente não aparece.

**2.3 Adicionais pagos**
- Objetivo: permitir personalização paga do item.
- Usuários: administrador (gestão), cliente (seleção).
- Ações: cadastrar adicional com nome e preço; vincular adicionais aos produtos que os oferecem.
- Resultado: no detalhe do produto, o cliente escolhe adicionais e o preço final do item é recalculado.
- Regras: adicional inativo ou excluído logicamente não é oferecido em novos pedidos.

**2.4 Cardápio público**
- Objetivo: exibir produtos disponíveis por categoria.
- Usuários: visitante e cliente.
- Ações: navegar por categorias, buscar por nome, abrir detalhe do produto.
- Regras: produto em promoção exibe o valor original destacado (riscado) e o valor com desconto.

### Módulo 3 — Promoções

**3.1 Banners**
- Objetivo: comunicar promoções na home.
- Usuários: administrador (gestão), visitante e cliente (visualização).
- Ações: cadastrar banner com título, imagem e ordem; ativar e desativar manualmente; excluir logicamente.
- Regras: vários banners podem permanecer ativos simultaneamente, exibidos em carrossel na ordem definida pelo administrador; **não há expiração automática**.

**3.2 Preço promocional**
- Objetivo: aplicar desconto direto no produto.
- Usuários: administrador (definição), cliente (visualização).
- Ações: informar ou remover o preço promocional de um produto.
- Regras: o preço promocional precisa ser menor que o preço original; quando presente, é o preço praticado no pedido.

### Módulo 4 — Pedido do Cliente

**4.1 Carrinho**
- Objetivo: reunir os itens antes da finalização.
- Usuários: cliente.
- Ações: adicionar item com quantidade, adicionais e observação por item; alterar quantidade; remover item; informar observação geral do pedido; esvaziar carrinho.
- Regras: o carrinho é recalculado no servidor a cada exibição, usando preços atuais; itens que ficaram indisponíveis são sinalizados e bloqueiam a finalização até serem removidos.

**4.2 Checkout**
- Objetivo: finalizar o pedido.
- Usuários: cliente autenticado e não bloqueado.
- Ações: escolher entrega ou retirada no local; escolher endereço (quando entrega); escolher forma de pagamento (Pix, cartão ou dinheiro); revisar totais; confirmar.
- Dependências: horário de funcionamento, valor mínimo, taxa de entrega por bairro.
- Regras: todas as validações são refeitas no servidor no momento da confirmação.

**4.3 Confirmação do pedido**
- Objetivo: orientar o cliente após a finalização.
- Usuários: cliente.
- Ações: visualizar número do pedido, resumo e prazo estimado; quando a forma escolhida for Pix, visualizar chave Pix e imagem do QR Code e acionar o botão que abre o WhatsApp da loja com mensagem pré-preenchida para enviar o comprovante.
- Regras: o sistema **não** processa nem confirma pagamento automaticamente.

**4.4 Meus pedidos**
- Objetivo: acompanhar e consultar pedidos.
- Usuários: cliente.
- Ações: listar pedidos próprios, abrir detalhe, acompanhar status, cancelar quando permitido, avaliar quando permitido.
- Regras: sem atualização automática em tempo real; a informação é atualizada quando o cliente abre ou recarrega a tela.

**4.5 Cancelamento pelo cliente**
- Objetivo: permitir desistência antes do preparo.
- Usuários: cliente.
- Ações: cancelar o próprio pedido informando motivo opcional.
- Regras: permitido **somente** enquanto o status for "Recebido".

**4.6 Avaliação de pedido**
- Objetivo: coletar feedback.
- Usuários: cliente.
- Ações: registrar nota e comentário para um pedido concluído.
- Regras: uma avaliação por pedido; visível **apenas** ao administrador; nunca exibida publicamente.

### Módulo 5 — Operação de Pedidos (Administração)

**5.1 Painel de pedidos**
- Objetivo: acompanhar a fila de pedidos e imprimir comandas.
- Usuários: administrador.
- Ações: listar pedidos por status e período; abrir detalhe; identificar pedidos ainda não impressos.
- Regras: o painel consulta periodicamente o servidor em busca de pedidos novos e dispara a impressão automática da comanda.

**5.2 Detalhe e gestão do pedido**
- Objetivo: conduzir o pedido até a conclusão.
- Usuários: administrador.
- Ações: avançar status; cancelar com motivo opcional; ajustar o tempo estimado de entrega; confirmar o pagamento; reimprimir comanda; abrir o WhatsApp com a mensagem do pedido pré-preenchida; registrar observação interna.
- Regras: transições de status seguem a máquina de estados da seção 14; a edição de itens e valores do pedido **não faz parte da primeira versão**.

**5.3 Impressão de comanda**
- Objetivo: eliminar a escrita manual de comandas.
- Usuários: administrador.
- Ações: impressão automática a cada novo pedido detectado pelo painel; reimpressão manual sob demanda.
- Regras: a comanda contém número do pedido, data e horário, nome e telefone do cliente, itens com quantidades, adicionais e observações, observação geral, forma de pagamento e situação do pagamento, endereço de entrega ou indicação de retirada no local, taxa de entrega e total.

### Módulo 6 — Clientes e Avaliações (Administração)

**6.1 Consulta de clientes**
- Objetivo: identificar clientes recorrentes e casos de problema.
- Usuários: administrador.
- Ações: listar e buscar clientes; abrir detalhe com dados cadastrais e histórico de pedidos.
- Regras: o administrador **não** edita os dados cadastrais do cliente.

**6.2 Bloqueio de cliente**
- Objetivo: impedir o uso do sistema por cliente problemático.
- Usuários: administrador.
- Ações: bloquear e desbloquear.
- Regras: cliente bloqueado não acessa o sistema nem realiza pedidos; o evento é registrado no log de segurança.

**6.3 Avaliações recebidas**
- Objetivo: ler o feedback dos clientes.
- Usuários: administrador.
- Ações: listar avaliações por período e nota; abrir o pedido relacionado.

### Módulo 7 — Estoque

**7.1 Controle manual de estoque**
- Objetivo: registrar quantidades de insumos e itens controlados pela loja.
- Usuários: administrador.
- Ações: cadastrar item de estoque com nome, unidade e quantidade; atualizar quantidade manualmente; excluir logicamente.
- Regras: **não há qualquer vínculo automático com produtos ou pedidos**, nem baixa automática, nem alerta de estoque baixo.

### Módulo 8 — Financeiro

**8.1 Categorias de despesa**
- Objetivo: classificar despesas.
- Usuários: administrador.
- Ações: cadastrar, editar, ativar/desativar e excluir logicamente.

**8.2 Despesas**
- Objetivo: registrar saídas financeiras.
- Usuários: administrador.
- Ações: registrar despesa com valor, descrição, data e categoria; editar; excluir logicamente; filtrar por período e categoria.

**8.3 Relatório de faturamento**
- Objetivo: dar visibilidade do resultado do período.
- Usuários: administrador.
- Ações: informar período e consultar total de vendas, total de despesas e resultado.
- Regras: apenas em tela; **sem exportação** na primeira versão.

### Módulo 9 — Configurações

**9.1 Configurações do sistema**
- Objetivo: centralizar os parâmetros operacionais.
- Usuários: administrador.
- Conteúdo: nome e logo da loja, valor mínimo de pedido, tempo estimado de entrega padrão, chave Pix, imagem do QR Code do Pix, número de WhatsApp da loja, largura do papel da comanda, intervalo de verificação de novos pedidos no painel, limite de tentativas de login inválidas, tempo de bloqueio após excesso de tentativas e tempo de inatividade da sessão.

**9.2 Horário de funcionamento**
- Objetivo: bloquear pedidos fora do horário de atendimento.
- Usuários: administrador.
- Ações: definir intervalos de atendimento por dia da semana; marcar dia sem atendimento.

**9.3 Taxas de entrega por bairro**
- Objetivo: aplicar a taxa correta ao pedido.
- Usuários: administrador.
- Ações: cadastrar bairro atendido com valor de taxa; editar; ativar/desativar; excluir logicamente.
- Regras: taxa fixa por bairro, **não** calculada por distância.

### Módulo 10 — Observabilidade

**10.1 Consulta de logs**
- Objetivo: permitir diagnóstico e acompanhamento de segurança.
- Usuários: administrador, exclusivamente.
- Ações: consultar log de erros e log de segurança, com filtro por período e tipo de evento.

### Módulo 11 — Dashboard

**11.1 Resumo do dia**
- Objetivo: dar visão rápida da operação ao entrar no painel.
- Usuários: administrador.
- Conteúdo: pedidos novos aguardando ação, pedidos em preparo, pedidos saídos para entrega, pedidos concluídos no dia, faturamento do dia, pedidos com pagamento pendente e pedidos ainda não impressos.
- Regra de cálculo: o **faturamento do dia** e a **contagem de pedidos concluídos no dia** usam a data de conclusão (`concluido_em`), exatamente como o relatório de faturamento da seção 8.3. Os indicadores de fila em andamento (novos, em preparo, saíram para entrega, pagamento pendente, não impressos) usam a data de criação (`criado_em`), por se referirem ao trabalho do dia e não ao resultado financeiro.

---

## 7. Fora de Escopo

Os itens abaixo **não fazem parte da primeira versão e não devem ser implementados**:

| Item | Motivo |
|---|---|
| API própria ou endpoints públicos para uso externo | Não aprovado. O sistema não expõe serviços a terceiros. |
| Qualquer integração externa (gateway de pagamento, marketplaces, emissão fiscal, agenda, envio automático de mensagens) | Não aprovado. |
| Processamento ou confirmação automática de pagamento Pix | O sistema apenas registra a forma escolhida e a confirmação manual do administrador. |
| Upload de comprovante de pagamento dentro do sistema | O comprovante é enviado pelo cliente por WhatsApp, fora do sistema. |
| Exportação de dados em CSV, PDF ou Excel | Relatórios apenas em tela na primeira versão. |
| Relatórios gráficos, indicadores avançados, BI ou análises preditivas | Recursos avançados demais para a primeira versão. |
| Notificações automáticas por push ou e-mail sobre o andamento do pedido | O acompanhamento é feito pelo cliente consultando a tela de pedidos. |
| Atualização de status do pedido em tempo real para o cliente | Definido como funcionalidade futura, por simplicidade técnica. |
| Chat de atendimento dentro do sistema | O contato ocorre por um canal de WhatsApp exibido no site. |
| Programa de fidelidade, pontos ou cashback | Útil, mas não essencial na primeira versão. |
| Cupom de desconto digitado pelo cliente | A forma de promoção aprovada é banner e alteração direta de preço. |
| Recompra rápida | Não aprovado para a primeira versão. |
| Baixa automática de estoque, alerta de estoque baixo ou vínculo automático entre estoque, produtos e pedidos | O controle de estoque é totalmente manual. |
| Tela de cozinha (KDS), PDV físico ou integração com maquininha | Recursos avançados demais para o primeiro projeto. |
| Aplicativo mobile nativo | O sistema é web e responsivo. |
| Múltiplas lojas, unidades, franquias ou multiempresa | O sistema atende uma única operação. |
| Agente, serviço ou software instalado no computador da loja | A impressão ocorre pelo navegador. |
| Perfis além de administrador e cliente, ou permissões customizáveis | RBAC fixo com dois perfis. |
| Avaliação pública de produtos ou da loja exibida ao cliente | As avaliações são visíveis apenas ao administrador. |
| Tempo real por WebSocket ou equivalente | Fora do escopo técnico. |
| Processos em segundo plano, filas ou tarefas agendadas | Incompatível com o ambiente de hospedagem compartilhada adotado. |
| Edição de itens e valores de um pedido já registrado | Preserva a integridade financeira e histórica; registrado como decisão futura na seção 27. |

---

## 8. Perfis de Usuário e Permissões

### 8.1 Administrador

- **Descrição:** dono ou gestor da loja. Perfil fixo, criado na carga inicial do sistema.
- **Áreas acessíveis:** toda a área administrativa e toda a área pública.
- **Permissões:** gerenciar categorias, produtos, adicionais, disponibilidade e preços; gerenciar banners e preços promocionais; visualizar, avançar status, cancelar, ajustar tempo estimado e confirmar pagamento de qualquer pedido; imprimir e reimprimir comandas; abrir o WhatsApp com a mensagem do pedido; controlar estoque manualmente; registrar despesas e categorias de despesa; consultar faturamento; consultar clientes e histórico; bloquear e desbloquear clientes; visualizar avaliações; gerenciar taxas de entrega por bairro; gerenciar horário de funcionamento; alterar as configurações do sistema; consultar logs.
- **Restrições:** **não pode editar os dados cadastrais de um cliente**; não pode criar pedidos em nome do cliente; não pode alterar itens e valores de pedidos registrados; não pode ver senhas.
- **Ações bloqueadas:** qualquer ação não listada como permitida acima.

### 8.2 Cliente

- **Descrição:** consumidor final. Criado por autocadastro.
- **Áreas acessíveis:** área pública e área do cliente.
- **Permissões:** cadastrar-se e editar os próprios dados; gerenciar os próprios endereços; navegar no cardápio; montar e confirmar pedidos; escolher entrega ou retirada, endereço e forma de pagamento; acompanhar status e histórico dos próprios pedidos; cancelar o próprio pedido enquanto o status for "Recebido"; avaliar pedidos concluídos.
- **Restrições:** acesso restrito aos próprios registros. Não acessa nenhuma tela administrativa. Não visualiza avaliações, nem as próprias após o envio, uma vez que são exclusivas do administrador. Cliente bloqueado não acessa o sistema.
- **Ações bloqueadas:** acessar pedido, endereço ou dado de outro cliente por troca de identificador na URL; acessar qualquer rota administrativa; cancelar pedido após o status "Em preparo".

### 8.3 Visitante não autenticado

Não é um perfil do sistema, mas define o comportamento público: pode ver a home, os banners, o cardápio, o detalhe do produto e o canal de WhatsApp, e pode montar um carrinho. **Para finalizar o pedido é obrigatório autenticar-se.**

### 8.4 Matriz de permissões

| Recurso / Ação | Visitante | Cliente | Administrador |
|---|---|---|---|
| Ver home, banners e cardápio | Sim | Sim | Sim |
| Ver detalhe do produto e adicionais | Sim | Sim | Sim |
| Montar carrinho | Sim | Sim | Sim |
| Finalizar pedido | Não | Sim | Não |
| Ver os próprios pedidos | Não | Sim | — |
| Ver todos os pedidos | Não | Não | Sim |
| Cancelar pedido em "Recebido" | Não | Sim (próprio) | Sim |
| Cancelar pedido após "Em preparo" | Não | Não | Sim |
| Avançar status do pedido | Não | Não | Sim |
| Confirmar pagamento | Não | Não | Sim |
| Ajustar tempo estimado | Não | Não | Sim |
| Imprimir e reimprimir comanda | Não | Não | Sim |
| Avaliar pedido concluído | Não | Sim (próprio) | Não |
| Ver avaliações | Não | Não | Sim |
| Gerenciar os próprios dados | Não | Sim | Sim (própria conta) |
| Gerenciar os próprios endereços | Não | Sim | — |
| Editar dados cadastrais de cliente | Não | Não | Não |
| Bloquear/desbloquear cliente | Não | Não | Sim |
| Gerenciar categorias, produtos e adicionais | Não | Não | Sim |
| Gerenciar banners e preço promocional | Não | Não | Sim |
| Gerenciar estoque | Não | Não | Sim |
| Gerenciar despesas e categorias de despesa | Não | Não | Sim |
| Consultar faturamento | Não | Não | Sim |
| Gerenciar taxas por bairro | Não | Não | Sim |
| Gerenciar horário de funcionamento | Não | Não | Sim |
| Alterar configurações do sistema | Não | Não | Sim |
| Consultar logs | Não | Não | Sim |
| Executar migrations | Não | Não | Somente por linha de comando no servidor |

---

## 9. Recursos Estruturais do Sistema

### 9.1 Autenticação

- **Objetivo:** identificar o usuário e proteger as áreas restritas.
- **Onde se aplica:** toda a área do cliente e toda a área administrativa.
- **Comportamento:** login por e-mail e senha; senha armazenada com hash; sessão do servidor; recuperação de senha por e-mail com token de expiração e uso único; bloqueio temporário após excesso de tentativas inválidas.
- **Permissões:** aberto a qualquer visitante para cadastro de cliente; o cadastro de administrador não é público.
- **Segurança:** mensagem genérica em falha de login; nunca informar se o e-mail existe; registrar tentativas inválidas no log de segurança.
- **Validação:** ver seção 15 e critérios da seção 26.

### 9.2 Controle de acesso (RBAC)

- **Objetivo:** garantir que cada perfil acesse apenas o que lhe é permitido.
- **Onde se aplica:** todas as rotas, menus, botões e ações.
- **Comportamento:** dois perfis fixos (administrador e cliente); verificação obrigatória no servidor em toda requisição, inclusive nas que alteram dados; verificação adicional de propriedade do registro nas ações do cliente.
- **Segurança:** esconder um botão na interface nunca substitui a verificação no servidor.
- **Validação:** tentativa de acesso a rota ou registro alheio resulta em negação e registro no log de segurança.

### 9.3 Auditoria

- **Objetivo:** saber quem criou e quem alterou cada registro principal.
- **Onde se aplica:** entidades listadas na seção 17.
- **Comportamento:** campos `criado_em`, `criado_por`, `atualizado_em`, `atualizado_por` preenchidos automaticamente pela camada de dados.
- **Permissões:** informação visível apenas ao administrador.
- **Segurança:** o autor nunca é informado pelo formulário; é sempre obtido da sessão ativa.

### 9.4 Soft delete

- **Objetivo:** evitar perda de dados e preservar histórico.
- **Onde se aplica:** cadastros principais (seção 18).
- **Comportamento:** campos `excluido_em` e `excluido_por`; registros excluídos logicamente somem de todas as listagens ativas e do cardápio.
- **Permissões:** exclusão lógica e restauração são exclusivas do administrador.
- **Segurança:** não há exclusão definitiva pela interface na primeira versão.

### 9.5 Log de erros

- **Objetivo:** permitir diagnóstico sem expor detalhes técnicos ao usuário.
- **Onde se aplica:** toda a aplicação.
- **Comportamento:** gravação em banco de dados, com contingência em arquivo quando o banco estiver indisponível.
- **Permissões:** consulta exclusiva do administrador.
- **Detalhamento:** seção 19.

### 9.6 Log de segurança

- **Objetivo:** registrar eventos sensíveis de acesso e de operação.
- **Onde se aplica:** autenticação, permissões, bloqueio de cliente, cancelamento de pedido, confirmação de pagamento, alteração de preço, alteração de configurações e exclusões e restaurações.
- **Permissões:** consulta exclusiva do administrador.
- **Detalhamento:** seção 19.

### 9.7 Configurações globais

- **Objetivo:** centralizar parâmetros operacionais editáveis pelo administrador.
- **Onde se aplica:** cardápio, checkout, comanda, painel, segurança e identidade visual.
- **Comportamento:** valores lidos do banco, com valor padrão de fallback quando a chave não existir.
- **Detalhamento:** seção 20.

### 9.8 Uploads de imagem

- **Objetivo:** dar suporte visual ao cardápio, às promoções e ao pagamento.
- **Onde se aplica:** foto do produto, imagem do banner, imagem do QR Code do Pix e logo da loja.
- **Permissões:** somente o administrador envia, substitui ou remove imagens; as imagens são de leitura pública.
- **Detalhamento:** seção 21.

### 9.9 Exportações

**Não fazem parte da primeira versão.** Os relatórios existem apenas em tela.

### 9.10 APIs e integrações externas

**Não fazem parte da primeira versão.** O sistema não expõe API própria nem consome serviços externos. O uso do WhatsApp ocorre apenas por link que abre o aplicativo com mensagem pré-preenchida, sem comunicação entre sistemas.

> **Observação necessária:** o painel administrativo possui uma rota interna, autenticada e restrita ao perfil administrador, usada exclusivamente pela própria tela do painel para verificar se há pedidos novos. Ela **não é uma API pública**, não é documentada para terceiros, não aceita origem externa e não retorna dados além do mínimo necessário para a verificação.

---

## 10. Entidades do Sistema

> **Decisão de modelagem registrada:** administrador e cliente são armazenados na mesma entidade **Usuário**, diferenciada pelo campo de perfil. A autenticação é única (e-mail e senha) para os dois perfis, o que evita duplicar login, hash de senha, recuperação de senha e controle de tentativas. Os campos específicos de cliente são opcionais e permanecem nulos para o administrador. As sessões continuam separadas por área conforme a seção 15.
>
> **Desvio deliberado em relação ao `DECISOES_TECNICAS.md`:** a seção 9 daquele documento lista "Usuário administrador" e "Cliente" como entidades separadas no rol mínimo esperado. Este FSD opta por unificá-las por razões técnicas (ver seção 1.6, item 8). O desvio é funcional apenas na modelagem de dados; nenhuma regra de negócio, permissão ou comportamento visível ao usuário é alterada por essa decisão.

**1. Usuário**
- Finalidade: identificar e autenticar quem usa o sistema, e definir o perfil de acesso.
- Principais informações: nome, e-mail, telefone, senha (hash), perfil (administrador ou cliente), CPF opcional, data de nascimento opcional, situação (ativo ou bloqueado), indicador de senha provisória.
- Relacionamentos: possui vários endereços; possui vários pedidos; possui várias avaliações.
- Criação: cliente por autocadastro público; administrador apenas pela carga inicial.
- Edição: cada usuário edita os próprios dados. O administrador **não** edita dados cadastrais de clientes; altera apenas a situação (bloqueio).
- Exclusão: soft delete, permitido apenas ao administrador e apenas para clientes. O bloqueio é o recurso normal de contenção.
- Visualização: o cliente vê apenas a si mesmo; o administrador vê todos os clientes.
- Soft delete: sim. Auditoria: sim.

**2. Endereço do cliente**
- Finalidade: armazenar os locais de entrega do cliente.
- Principais informações: apelido, CEP, logradouro, número, complemento, bairro atendido, cidade, UF, ponto de referência, indicador de principal.
- Relacionamentos: pertence a um usuário; referencia um bairro da tabela de taxas de entrega.
- Criação/edição/exclusão: apenas o próprio cliente.
- Visualização: o próprio cliente; o administrador vê apenas o endereço já copiado para o pedido, não a agenda de endereços.
- Regras: exatamente um endereço principal por cliente; excluir o principal exige que outro assuma o papel, se houver.
- Soft delete: sim. Auditoria: sim.

**3. Categoria de produto**
- Finalidade: organizar o cardápio.
- Principais informações: nome, ordem de exibição, situação ativa.
- Relacionamentos: possui vários produtos.
- Criação/edição/exclusão: apenas administrador.
- Visualização: pública quando ativa e com pelo menos um produto disponível.
- Soft delete: sim. Auditoria: sim.

**4. Produto**
- Finalidade: item vendável do cardápio.
- Principais informações: nome, descrição, categoria, preço, preço promocional opcional, imagem, disponibilidade, ordem de exibição.
- Relacionamentos: pertence a uma categoria; oferece vários adicionais; é referenciado por itens de pedido.
- Criação/edição/exclusão: apenas administrador.
- Visualização: pública quando não excluído logicamente; produto indisponível aparece marcado como indisponível e não pode ser pedido.
- Regras: o preço promocional, quando informado, precisa ser menor que o preço; produto em promoção exibe os dois valores.
- Soft delete: sim. Auditoria: sim.

**5. Adicional**
- Finalidade: opção paga que altera o preço final do item.
- Principais informações: nome, preço, situação ativa.
- Relacionamentos: vinculado a vários produtos; referenciado por adicionais aplicados a itens de pedido.
- Criação/edição/exclusão: apenas administrador.
- Soft delete: sim. Auditoria: sim.

**6. Vínculo produto-adicional**
- Finalidade: definir quais adicionais cada produto oferece.
- Principais informações: produto, adicional.
- Regras: combinação única; remover o vínculo não afeta pedidos passados.
- Soft delete: não (o vínculo é removido fisicamente). Auditoria: apenas data e autor da criação.

**7. Banner de promoção**
- Finalidade: comunicar promoções na home.
- Principais informações: título, imagem, ordem de exibição, situação ativa.
- Criação/edição/exclusão: apenas administrador.
- Regras: vários ativos simultaneamente, exibidos em carrossel; sem expiração automática.
- Soft delete: sim. Auditoria: sim.

**8. Taxa de entrega por bairro**
- Finalidade: definir a área atendida e o valor fixo da entrega.
- Principais informações: bairro, cidade, valor da taxa, situação ativa.
- Relacionamentos: referenciada pelos endereços dos clientes.
- Criação/edição/exclusão: apenas administrador.
- Regras: bairro único por cidade; desativar um bairro impede novos pedidos de entrega naquele bairro, sem afetar pedidos já registrados.
- Soft delete: sim. Auditoria: sim.

**9. Pedido**
- Finalidade: registro central da operação.
- Principais informações: cliente, tipo (entrega ou retirada), status, forma de pagamento, situação do pagamento, data e autor da confirmação de pagamento, subtotal, valor da taxa de entrega, valor total, observação geral, tempo estimado em minutos, dados do endereço copiados no momento da compra, dados de contato do cliente copiados no momento da compra, motivo e autor do cancelamento, controle de impressão, observação interna do administrador.
- Relacionamentos: pertence a um usuário cliente; possui vários itens; possui no máximo uma avaliação.
- Criação: apenas pelo cliente, por meio do checkout.
- Edição: apenas o administrador, e apenas nos campos de status, tempo estimado, situação de pagamento, observação interna e cancelamento.
- Exclusão: **não há exclusão de pedido**, nem lógica nem física. A saída válida é o cancelamento.
- Visualização: o cliente vê apenas os próprios pedidos; o administrador vê todos.
- Soft delete: não. Auditoria: sim.
- Observação: o pedido é imutável no que diz respeito a itens e valores, para preservar a integridade do faturamento.

**10. Item do pedido**
- Finalidade: registrar cada produto comprado, com os valores praticados na compra.
- Principais informações: pedido, produto de origem (referência), nome do produto copiado, preço unitário praticado, quantidade, subtotal do item, observação do item.
- Regras: nome e preço são cópias históricas e nunca são atualizados quando o produto muda.
- Soft delete: não. Auditoria: herdada do pedido.

**11. Adicional aplicado ao item do pedido**
- Finalidade: registrar os adicionais escolhidos, com o preço praticado.
- Principais informações: item do pedido, adicional de origem (referência), nome copiado, preço unitário praticado.
- Soft delete: não. Auditoria: herdada do pedido.

**12. Avaliação do pedido**
- Finalidade: registrar o feedback do cliente.
- Principais informações: pedido, cliente, nota de 1 a 5, comentário opcional, data.
- Regras: uma avaliação por pedido; permitida apenas para pedidos concluídos (Entregue ou Retirado); não editável após o envio; visível apenas ao administrador.
- Soft delete: não. Auditoria: data e autor de criação.

**13. Item de estoque**
- Finalidade: controle manual de quantidades.
- Principais informações: nome, unidade de medida, quantidade, observação.
- Regras: **sem qualquer vínculo automático** com produtos ou pedidos.
- Soft delete: sim. Auditoria: sim.

**14. Categoria de despesa**
- Finalidade: classificar despesas.
- Principais informações: nome, situação ativa.
- Soft delete: sim. Auditoria: sim.

**15. Despesa**
- Finalidade: registrar saídas financeiras.
- Principais informações: categoria, descrição, valor, data da despesa.
- Soft delete: sim. Auditoria: sim.

**16. Configuração do sistema**
- Finalidade: armazenar parâmetros operacionais editáveis pelo administrador.
- Principais informações: chave, valor, tipo, descrição, data e autor da última alteração.
- Regras: chave única; valor padrão de fallback definido em código quando a chave não existir.
- Soft delete: não. Auditoria: parcial (data e autor da alteração).

**17. Horário de funcionamento**
- Finalidade: definir os intervalos de atendimento por dia da semana.
- Principais informações: dia da semana, hora de início, hora de fim, situação ativa.
- Regras: pode haver mais de um intervalo por dia; ausência de intervalo ativo significa dia fechado.
- Soft delete: não. Auditoria: sim.

**18. Registro de log de erros**
- Finalidade: diagnóstico técnico.
- Principais informações: data, nível, mensagem, arquivo, linha, resumo da pilha, rota, método HTTP, usuário, IP, agente do navegador.
- Visualização: apenas administrador.
- Soft delete: não. Auditoria: não se aplica.

**19. Registro de log de segurança**
- Finalidade: rastrear eventos sensíveis.
- Principais informações: data, tipo de evento, descrição, usuário, e-mail informado na tentativa, IP, agente do navegador, entidade e identificador do registro afetado.
- Visualização: apenas administrador.
- Soft delete: não.

**20. Tentativa de login**
- Finalidade: sustentar o bloqueio temporário por excesso de tentativas.
- Principais informações: e-mail informado, IP, sucesso, data.
- Soft delete: não.

**21. Token de recuperação de senha**
- Finalidade: permitir redefinição segura de senha.
- Principais informações: usuário, hash do token, expiração, data de uso, IP da solicitação.
- Regras: uso único e expiração curta.
- Soft delete: não.

**22. Controle de migrations**
- Finalidade: registrar quais migrations já foram executadas.
- Principais informações: nome do arquivo, lote, data de execução.

---

## 11. Modelo de Dados Proposto

### 11.1 Convenções gerais

- Banco de dados MySQL, tabelas em `InnoDB`, charset `utf8mb4` e collation `utf8mb4_unicode_ci`.
- Nomes de tabela no plural e em minúsculas; nomes de coluna em minúsculas com separador `_`.
- Chave primária `id` do tipo `INT UNSIGNED AUTO_INCREMENT` em todas as tabelas.
- Valores monetários em `DECIMAL(10,2)`. **Nunca usar `FLOAT` ou `DOUBLE` para dinheiro.**
- Datas e horas em `DATETIME`. Datas puras em `DATE`.
- Indicadores booleanos em `TINYINT(1)` com valor padrão explícito.
- **Campos de auditoria** presentes nas entidades indicadas: `criado_em DATETIME NOT NULL`, `criado_por INT UNSIGNED NULL`, `atualizado_em DATETIME NULL`, `atualizado_por INT UNSIGNED NULL`.
- **Campos de soft delete** presentes nas entidades indicadas: `excluido_em DATETIME NULL`, `excluido_por INT UNSIGNED NULL`. Registro ativo é aquele com `excluido_em IS NULL`.
- `criado_por` e `atualizado_por` referenciam `usuarios.id`. Quando a ação parte do próprio cliente, é gravado o identificador do cliente. Quando a ação é do administrador, é gravado o identificador do administrador. Quando a ação é executada por rotina interna sem usuário na sessão (por exemplo, seed inicial), o campo fica nulo.
- Chaves estrangeiras com `ON DELETE RESTRICT` e `ON UPDATE CASCADE`, salvo indicação em contrário. Como não há exclusão física de cadastros, `RESTRICT` é uma proteção adicional contra remoção acidental.

### 11.2 Tabelas

#### `usuarios`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| nome | VARCHAR(120) NOT NULL | |
| email | VARCHAR(180) NOT NULL | Único no sistema inteiro, inclusive sobre registros excluídos logicamente |
| telefone | VARCHAR(20) NOT NULL | Somente dígitos |
| senha_hash | VARCHAR(255) NOT NULL | Hash gerado pela função nativa do PHP |
| perfil | ENUM('administrador','cliente') NOT NULL | |
| cpf | VARCHAR(11) NULL | Opcional, somente dígitos |
| data_nascimento | DATE NULL | Opcional |
| situacao | ENUM('ativo','bloqueado') NOT NULL DEFAULT 'ativo' | |
| senha_provisoria | TINYINT(1) NOT NULL DEFAULT 0 | Força troca no primeiro acesso |
| ultimo_acesso_em | DATETIME NULL | |
| *auditoria + soft delete* | | |

Índices: `UNIQUE (email)`; `INDEX (perfil, situacao)`; `INDEX (excluido_em)`.
Constraints: `email` único; `perfil` restrito ao ENUM.
Observação sobre a unicidade: o índice `UNIQUE (email)` é **global**, ou seja, vale também para usuários excluídos logicamente. Um e-mail já usado nunca pode ser reaproveitado por outro cadastro. Como o sistema não faz exclusão definitiva de usuários e o recurso normal de contenção é o bloqueio, o impacto prático dessa escolha é nulo, e ela evita a complexidade e as brechas de um índice único parcial.

#### `taxas_entrega`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| bairro | VARCHAR(120) NOT NULL | |
| cidade | VARCHAR(120) NOT NULL | |
| uf | CHAR(2) NOT NULL | |
| valor_taxa | DECIMAL(10,2) NOT NULL | Maior ou igual a zero |
| ativo | TINYINT(1) NOT NULL DEFAULT 1 | |
| *auditoria + soft delete* | | |

Índices: `UNIQUE (bairro, cidade, uf)`; `INDEX (ativo, excluido_em)`.

#### `enderecos`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| usuario_id | INT UNSIGNED NOT NULL | FK → `usuarios.id` |
| taxa_entrega_id | INT UNSIGNED NOT NULL | FK → `taxas_entrega.id` |
| apelido | VARCHAR(60) NULL | Ex.: "Casa", "Trabalho" |
| cep | VARCHAR(8) NULL | |
| logradouro | VARCHAR(180) NOT NULL | |
| numero | VARCHAR(20) NOT NULL | |
| complemento | VARCHAR(80) NULL | |
| referencia | VARCHAR(180) NULL | |
| principal | TINYINT(1) NOT NULL DEFAULT 0 | |
| *auditoria + soft delete* | | |

Índices: `INDEX (usuario_id, excluido_em)`; `INDEX (taxa_entrega_id)`.
Observação: bairro, cidade e UF do endereço vêm de `taxas_entrega`, evitando divergência de grafia entre o endereço e a tabela de taxas.

#### `categorias_produto`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| nome | VARCHAR(80) NOT NULL | Único entre ativos |
| ordem | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | |
| ativo | TINYINT(1) NOT NULL DEFAULT 1 | |
| *auditoria + soft delete* | | |

Índices: `INDEX (ativo, excluido_em, ordem)`.

#### `produtos`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| categoria_id | INT UNSIGNED NOT NULL | FK → `categorias_produto.id` |
| nome | VARCHAR(120) NOT NULL | |
| descricao | VARCHAR(500) NULL | |
| preco | DECIMAL(10,2) NOT NULL | Maior que zero |
| preco_promocional | DECIMAL(10,2) NULL | Quando informado, menor que `preco` |
| imagem_arquivo | VARCHAR(160) NULL | Nome do arquivo gerado pelo sistema |
| disponivel | TINYINT(1) NOT NULL DEFAULT 1 | |
| ordem | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | |
| *auditoria + soft delete* | | |

Índices: `INDEX (categoria_id, disponivel, excluido_em)`; `INDEX (excluido_em, disponivel, ordem)`.
Regra derivada: o produto está em promoção quando `preco_promocional IS NOT NULL`. Não existe campo redundante de "em promoção".

#### `adicionais`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| nome | VARCHAR(80) NOT NULL | |
| preco | DECIMAL(10,2) NOT NULL | Maior ou igual a zero |
| ativo | TINYINT(1) NOT NULL DEFAULT 1 | |
| *auditoria + soft delete* | | |

Índices: `INDEX (ativo, excluido_em)`.

#### `produto_adicional`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| produto_id | INT UNSIGNED NOT NULL | FK → `produtos.id`, `ON DELETE CASCADE` |
| adicional_id | INT UNSIGNED NOT NULL | FK → `adicionais.id` |
| criado_em | DATETIME NOT NULL | |
| criado_por | INT UNSIGNED NULL | |

Índices: `UNIQUE (produto_id, adicional_id)`; `INDEX (adicional_id)`.

#### `banners`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| titulo | VARCHAR(120) NOT NULL | Usado também como texto alternativo da imagem |
| imagem_arquivo | VARCHAR(160) NOT NULL | |
| ordem | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | |
| ativo | TINYINT(1) NOT NULL DEFAULT 1 | |
| *auditoria + soft delete* | | |

Índices: `INDEX (ativo, excluido_em, ordem)`.

#### `pedidos`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | Também é o número do pedido exibido, com preenchimento à esquerda |
| usuario_id | INT UNSIGNED NOT NULL | FK → `usuarios.id` |
| tipo_entrega | ENUM('entrega','retirada') NOT NULL | |
| status | ENUM('recebido','em_preparo','saiu_entrega','entregue','retirado','cancelado') NOT NULL DEFAULT 'recebido' | |
| forma_pagamento | ENUM('pix','cartao','dinheiro') NOT NULL | |
| situacao_pagamento | ENUM('pendente','confirmado') NOT NULL DEFAULT 'pendente' | |
| pagamento_confirmado_em | DATETIME NULL | |
| pagamento_confirmado_por | INT UNSIGNED NULL | FK → `usuarios.id` |
| subtotal | DECIMAL(10,2) NOT NULL | Soma dos itens com adicionais |
| valor_taxa_entrega | DECIMAL(10,2) NOT NULL DEFAULT 0.00 | Zero quando retirada |
| valor_total | DECIMAL(10,2) NOT NULL | `subtotal + valor_taxa_entrega` |
| tempo_estimado_min | SMALLINT UNSIGNED NOT NULL | Copiado da configuração e ajustável pelo administrador |
| observacao_geral | VARCHAR(500) NULL | Informada pelo cliente |
| observacao_interna | VARCHAR(500) NULL | Uso exclusivo do administrador |
| cliente_nome | VARCHAR(120) NOT NULL | Cópia histórica |
| cliente_telefone | VARCHAR(20) NOT NULL | Cópia histórica |
| endereco_id | INT UNSIGNED NULL | Referência, FK → `enderecos.id` |
| endereco_cep | VARCHAR(8) NULL | Cópia histórica |
| endereco_logradouro | VARCHAR(180) NULL | Cópia histórica |
| endereco_numero | VARCHAR(20) NULL | Cópia histórica |
| endereco_complemento | VARCHAR(80) NULL | Cópia histórica |
| endereco_referencia | VARCHAR(180) NULL | Cópia histórica |
| endereco_bairro | VARCHAR(120) NULL | Cópia histórica |
| endereco_cidade | VARCHAR(120) NULL | Cópia histórica |
| endereco_uf | CHAR(2) NULL | Cópia histórica |
| cancelado_em | DATETIME NULL | |
| cancelado_por | INT UNSIGNED NULL | FK → `usuarios.id` |
| cancelado_por_perfil | ENUM('administrador','cliente') NULL | |
| motivo_cancelamento | VARCHAR(300) NULL | Opcional |
| impresso | TINYINT(1) NOT NULL DEFAULT 0 | |
| impresso_em | DATETIME NULL | Primeira impressão bem-sucedida |
| qtd_impressoes | SMALLINT UNSIGNED NOT NULL DEFAULT 0 | |
| concluido_em | DATETIME NULL | Data em que entrou em `entregue` ou `retirado` |
| *auditoria* (sem soft delete) | | |

Índices:
- `INDEX (status, criado_em)` — painel de pedidos e filtros por status.
- `INDEX (criado_em)` — dashboard do dia e faturamento por período.
- `INDEX (usuario_id, criado_em)` — histórico do cliente e consulta de clientes.
- `INDEX (situacao_pagamento, status)` — pendências de pagamento.
- `INDEX (impresso, criado_em)` — verificação de pedidos não impressos.
- `INDEX (concluido_em)` — relatório de faturamento.

Constraints de integridade: quando `tipo_entrega = 'retirada'`, os campos de endereço e `valor_taxa_entrega` devem ficar nulos ou zerados; quando `tipo_entrega = 'entrega'`, os campos de endereço copiados são obrigatórios. A validação é feita na camada de aplicação, pois o MySQL da hospedagem pode não suportar `CHECK` com garantia.

#### `pedido_itens`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| pedido_id | INT UNSIGNED NOT NULL | FK → `pedidos.id`, `ON DELETE CASCADE` |
| produto_id | INT UNSIGNED NULL | FK → `produtos.id`, apenas referência |
| produto_nome | VARCHAR(120) NOT NULL | Cópia histórica |
| preco_unitario | DECIMAL(10,2) NOT NULL | Preço praticado, já considerando promoção |
| quantidade | SMALLINT UNSIGNED NOT NULL | Maior que zero |
| subtotal_item | DECIMAL(10,2) NOT NULL | `(preco_unitario + adicionais) * quantidade` |
| observacao_item | VARCHAR(300) NULL | |

Índices: `INDEX (pedido_id)`; `INDEX (produto_id)`.

#### `pedido_item_adicionais`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| pedido_item_id | INT UNSIGNED NOT NULL | FK → `pedido_itens.id`, `ON DELETE CASCADE` |
| adicional_id | INT UNSIGNED NULL | FK → `adicionais.id`, apenas referência |
| adicional_nome | VARCHAR(80) NOT NULL | Cópia histórica |
| preco_unitario | DECIMAL(10,2) NOT NULL | Cópia histórica |

Índices: `INDEX (pedido_item_id)`; `UNIQUE (pedido_item_id, adicional_id)`.
Observação: não existe coluna de quantidade porque **cada adicional entra no máximo uma vez por item**, conforme a seção 14.5. O índice único reforça essa regra no banco.

#### `avaliacoes_pedido`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| pedido_id | INT UNSIGNED NOT NULL | FK → `pedidos.id`, único |
| usuario_id | INT UNSIGNED NOT NULL | FK → `usuarios.id` |
| nota | TINYINT UNSIGNED NOT NULL | De 1 a 5 |
| comentario | VARCHAR(500) NULL | |
| criado_em | DATETIME NOT NULL | |

Índices: `UNIQUE (pedido_id)`; `INDEX (criado_em)`; `INDEX (nota)`.

#### `itens_estoque`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| nome | VARCHAR(120) NOT NULL | |
| unidade | VARCHAR(20) NOT NULL | Ex.: un, kg, L, pct |
| quantidade | DECIMAL(10,3) NOT NULL DEFAULT 0 | Pode ser fracionária |
| observacao | VARCHAR(300) NULL | |
| *auditoria + soft delete* | | |

Índices: `INDEX (excluido_em, nome)`.

#### `categorias_despesa`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| nome | VARCHAR(80) NOT NULL | Único entre ativos |
| ativo | TINYINT(1) NOT NULL DEFAULT 1 | |
| *auditoria + soft delete* | | |

Índices: `INDEX (ativo, excluido_em)`.

#### `despesas`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| categoria_despesa_id | INT UNSIGNED NOT NULL | FK → `categorias_despesa.id` |
| descricao | VARCHAR(200) NOT NULL | |
| valor | DECIMAL(10,2) NOT NULL | Maior que zero |
| data_despesa | DATE NOT NULL | |
| *auditoria + soft delete* | | |

Índices: `INDEX (data_despesa, excluido_em)`; `INDEX (categoria_despesa_id, data_despesa)`.

#### `configuracoes`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| chave | VARCHAR(80) NOT NULL | Única |
| valor | TEXT NULL | Sempre armazenado como texto |
| tipo | ENUM('texto','inteiro','decimal','booleano','arquivo') NOT NULL | Orienta a conversão na leitura |
| descricao | VARCHAR(200) NULL | |
| atualizado_em | DATETIME NULL | |
| atualizado_por | INT UNSIGNED NULL | FK → `usuarios.id` |

Índices: `UNIQUE (chave)`.

#### `horarios_funcionamento`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| dia_semana | TINYINT UNSIGNED NOT NULL | 0 = domingo … 6 = sábado |
| hora_inicio | TIME NOT NULL | |
| hora_fim | TIME NOT NULL | Quando menor ou igual a `hora_inicio`, o intervalo cruza a meia-noite |
| ativo | TINYINT(1) NOT NULL DEFAULT 1 | |
| *auditoria* | | |

Índices: `INDEX (dia_semana, ativo)`.

#### `logs_erro`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| ocorrido_em | DATETIME NOT NULL | |
| nivel | VARCHAR(20) NOT NULL | Ex.: erro, aviso, critico |
| mensagem | VARCHAR(500) NOT NULL | |
| arquivo | VARCHAR(255) NULL | |
| linha | INT UNSIGNED NULL | |
| pilha | TEXT NULL | Resumo da pilha de chamadas |
| rota | VARCHAR(255) NULL | |
| metodo_http | VARCHAR(10) NULL | |
| usuario_id | INT UNSIGNED NULL | |
| ip | VARCHAR(45) NULL | Comporta IPv6 |
| navegador | VARCHAR(255) NULL | |

Índices: `INDEX (ocorrido_em)`; `INDEX (nivel, ocorrido_em)`.

#### `logs_seguranca`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| ocorrido_em | DATETIME NOT NULL | |
| evento | VARCHAR(60) NOT NULL | Lista fechada na seção 19 |
| descricao | VARCHAR(500) NULL | Nunca contém senha ou dado sensível |
| usuario_id | INT UNSIGNED NULL | |
| email_informado | VARCHAR(180) NULL | Usado em tentativa de login |
| entidade | VARCHAR(60) NULL | Tabela ou recurso afetado |
| registro_id | INT UNSIGNED NULL | |
| ip | VARCHAR(45) NULL | |
| navegador | VARCHAR(255) NULL | |

Índices: `INDEX (ocorrido_em)`; `INDEX (evento, ocorrido_em)`; `INDEX (usuario_id)`.

#### `tentativas_login`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| email_informado | VARCHAR(180) NOT NULL | |
| ip | VARCHAR(45) NOT NULL | |
| sucesso | TINYINT(1) NOT NULL DEFAULT 0 | |
| ocorrido_em | DATETIME NOT NULL | |

Índices: `INDEX (email_informado, ocorrido_em)`; `INDEX (ip, ocorrido_em)`.

#### `tokens_recuperacao_senha`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| usuario_id | INT UNSIGNED NOT NULL | FK → `usuarios.id`, `ON DELETE CASCADE` |
| token_hash | VARCHAR(255) NOT NULL | Somente o hash é armazenado |
| expira_em | DATETIME NOT NULL | |
| usado_em | DATETIME NULL | |
| ip_solicitacao | VARCHAR(45) NULL | |
| criado_em | DATETIME NOT NULL | |

Índices: `INDEX (usuario_id, expira_em)`; `INDEX (token_hash(64))`.

#### `migrations`

| Campo | Tipo | Regras |
|---|---|---|
| id | INT UNSIGNED, PK, AI | |
| arquivo | VARCHAR(180) NOT NULL | Único |
| lote | INT UNSIGNED NOT NULL | |
| executada_em | DATETIME NOT NULL | |

Índices: `UNIQUE (arquivo)`.

### 11.3 Observações sobre integridade dos dados

1. **Imutabilidade histórica do pedido.** O pedido e seus itens armazenam cópias de nome do produto, preço unitário praticado, nome e preço dos adicionais, valor da taxa de entrega, endereço completo e dados de contato do cliente. Nenhuma alteração posterior em produtos, adicionais, taxas, endereços ou cadastro do cliente pode modificar um pedido já registrado. As colunas `produto_id`, `adicional_id` e `endereco_id` existem **apenas como referência de origem** e podem apontar para registros excluídos logicamente; toda exibição deve usar as colunas copiadas, nunca uma junção com os cadastros atuais.
2. **Cálculo no servidor.** Subtotal, taxa e total são sempre calculados no servidor a partir dos preços lidos do banco no momento da confirmação. Valores enviados pelo navegador nunca são aceitos.
3. **Transação única na criação do pedido.** A gravação do pedido, dos itens e dos adicionais ocorre dentro de uma única transação. Falha em qualquer etapa reverte tudo e nenhum pedido parcial é registrado.
4. **Soft delete e listagens.** Toda consulta de listagem, cardápio, seleção de formulário e relatório deve filtrar `excluido_em IS NULL`. A única exceção é a leitura de dados copiados dentro do pedido, que não depende dos cadastros atuais.
5. **Unicidade de e-mail e de bairro.** O e-mail do usuário é único **no sistema inteiro**, inclusive sobre registros excluídos logicamente, garantido por índice `UNIQUE` global. A mesma regra vale para a combinação bairro + cidade + UF em `taxas_entrega`. A implementação deve verificar duplicidade na aplicação antes de inserir e tratar o erro de chave única como falha de validação amigável. Não devem ser usados índices únicos parciais nem colunas auxiliares para "liberar" valores de registros excluídos.
6. **Endereço principal.** A marcação de principal é mantida por regra de aplicação dentro de transação: ao marcar um endereço como principal, os demais do mesmo cliente são desmarcados.

### 11.4 Estratégia de migrations

O projeto **deve** utilizar migrations para criar e atualizar a estrutura do banco de dados. O usuário não deve precisar criar tabelas, campos ou índices manualmente no phpMyAdmin.

**Localização:** `database/migrations/`, dentro do `[Diretório do Projeto - Repositório]`. A pasta é interna e **não pode ser acessada diretamente pelo navegador**.

**Formato:** um arquivo por alteração, com prefixo numérico sequencial e nome descritivo, por exemplo `001_criar_tabela_usuarios.php`. Cada arquivo expõe uma rotina de aplicação (`up`) e, quando possível, uma rotina de reversão (`down`).

**Conteúdo esperado das migrations, quando aplicável:** criação das tabelas; criação dos campos; definição de chaves primárias; definição de chaves estrangeiras; criação de índices; criação de constraints; criação dos campos de auditoria; criação dos campos de soft delete; e, apenas quando realmente necessário, dados iniciais obrigatórios.

**Ordem sugerida das migrations** (respeitando as dependências de chave estrangeira):

1. `migrations` (tabela de controle, criada pelo próprio executor caso não exista)
2. `usuarios`
3. `taxas_entrega`
4. `enderecos`
5. `categorias_produto`
6. `produtos`
7. `adicionais`
8. `produto_adicional`
9. `banners`
10. `pedidos`
11. `pedido_itens`
12. `pedido_item_adicionais`
13. `avaliacoes_pedido`
14. `itens_estoque`
15. `categorias_despesa`
16. `despesas`
17. `configuracoes`
18. `horarios_funcionamento`
19. `logs_erro`
20. `logs_seguranca`
21. `tentativas_login`
22. `tokens_recuperacao_senha`

**Dados iniciais obrigatórios (seeds):**

- Usuário administrador inicial, criado a partir do e-mail definido no arquivo de configuração, com senha gerada aleatoriamente pelo executor, exibida **uma única vez** na saída da linha de comando e marcada como senha provisória, forçando a troca no primeiro acesso. *(Decisão técnica deste FSD, não exigida explicitamente pelo PRD ou pelo `DECISOES_TECNICAS.md`, mas coerente com os demais cuidados de segurança já exigidos por esses documentos — ver seção 1.6, item 9.)*
- Registros de configuração com os valores padrão listados na seção 20.
- Nenhum outro dado inicial é criado. Produtos, categorias, bairros e demais cadastros são inseridos pelo administrador.

**Controle de execução duplicada:** o executor mantém a tabela `migrations`. Antes de aplicar um arquivo, ele verifica se o nome já consta na tabela; se constar, o arquivo é ignorado. Após aplicar com sucesso, o nome é registrado com o número do lote e a data. Cada migration roda dentro de uma transação sempre que a operação for transacionável, e uma falha interrompe a execução das seguintes, deixando registrado o que já foi aplicado.

**Execução segura:** as migrations são executadas **somente por linha de comando**, pelo script `database/migrar.php`. O script deve recusar execução quando detectar que está sendo chamado por requisição web (verificando `php_sapi_name() === 'cli'`). **Não existe rota, tela ou URL pública ou administrativa para executar migrations.**

**Comandos do executor:**

| Comando | Efeito |
|---|---|
| `php database/migrar.php aplicar` | Aplica todas as migrations pendentes, em ordem, registrando o lote. |
| `php database/migrar.php situacao` | Lista as migrations aplicadas e as pendentes, sem alterar nada. |
| `php database/migrar.php reverter` | Reverte o último lote aplicado, quando houver rotina `down`. |
| `php database/migrar.php exportar-sql` | **Não toca no banco.** Gera um arquivo `.sql` completo com toda a estrutura e os dados iniciais, a partir das mesmas migrations e seeds. |

**Deploy em hospedagem sem linha de comando.** A hospedagem compartilhada pode não oferecer acesso SSH nem PHP em modo CLI. Para que a estrutura do banco ainda possa ser criada em produção sem intervenção manual em gerenciador de banco e sem criar nenhuma rota web:

1. O responsável técnico executa `php database/migrar.php exportar-sql` **no ambiente local**.
2. O executor grava o arquivo em `database/exportado/estrutura-AAAA-MM-DD-HHMM.sql`, contendo, na mesma ordem das migrations: criação das tabelas, chaves, índices, campos de auditoria e soft delete, os registros de configuração padrão e os `INSERT` na tabela `migrations` correspondentes a cada arquivo aplicado.
3. O arquivo é importado uma única vez no banco de produção pelo phpMyAdmin ou ferramenta equivalente da hospedagem.
4. Como os `INSERT` na tabela `migrations` já vão no arquivo, uma execução futura do executor reconhece essas migrations como aplicadas e não as repete.
5. O arquivo exportado **nunca contém credenciais** e **nunca cria o usuário administrador** — o seed do administrador gera senha aleatória e continua exigindo execução por linha de comando ou, na ausência dela, a criação do primeiro administrador pelo mesmo arquivo SQL com senha provisória informada manualmente pelo responsável técnico.
6. A pasta `database/exportado/` é interna, bloqueada por `.htaccess` e **não versionada**, pois o arquivo é regenerável.

**Proteção:** a pasta `database/` recebe bloqueio por `.htaccess` e todos os seus arquivos PHP verificam a constante de inicialização ou o modo de execução em linha de comando antes de qualquer operação.

### 11.5 Índices para consultas críticas

Os índices abaixo existem para atender diretamente as consultas mais sensíveis do sistema. **Não devem ser criados índices adicionais sem necessidade demonstrada.**

| Consulta crítica | Índice de apoio |
|---|---|
| Verificação periódica de novos pedidos no painel | `pedidos (id)` como chave primária, consultada por `id > :ultimo_conhecido`, complementada por `pedidos (impresso, criado_em)` |
| Dashboard do dia — filas em andamento | `pedidos (criado_em)` e `pedidos (status, criado_em)` |
| Dashboard do dia — faturamento e concluídos | `pedidos (concluido_em)` |
| Relatório de faturamento | `pedidos (concluido_em)` e `despesas (data_despesa, excluido_em)` |
| Cardápio público | `produtos (categoria_id, disponivel, excluido_em)` e `categorias_produto (ativo, excluido_em, ordem)` |
| Histórico de pedidos do cliente | `pedidos (usuario_id, criado_em)` |
| Pedidos com pagamento pendente | `pedidos (situacao_pagamento, status)` |
| Taxa de entrega por bairro | `taxas_entrega (bairro, cidade, uf)` único |
| Consulta de logs por período | `logs_erro (ocorrido_em)` e `logs_seguranca (evento, ocorrido_em)` |
| Bloqueio por tentativas de login | `tentativas_login (email_informado, ocorrido_em)` e `tentativas_login (ip, ocorrido_em)` |

Nenhum SQL final completo é definido neste documento. A materialização da estrutura acontece pelas migrations.

---

## 12. Módulos e Telas

O layout visual detalhado (cores, tipografia, espaçamento, raios, sombras e anatomia dos componentes) está definido em `docs/DESIGN.md` e não é repetido aqui. Esta seção define o que cada tela faz, quem acessa, quais informações exibe e quais estados precisa tratar.

**Estados obrigatórios em todas as telas de listagem e formulário:** carregando, vazio, sucesso, erro de validação, erro inesperado e sem permissão. As telas públicas precisam ainda tratar o estado "loja fechada".

**Aplicação do design system:** área pública e do cliente usam a hierarquia "content-first", com a fotografia do produto como elemento principal, cards com raio grande e sombra difusa, chips em formato de pílula para categorias e bottom sheet para ações em telas estreitas. A área administrativa usa densidade maior, listagens com divisores sutis e a mesma paleta de tokens.

### 12.1 Área pública e do cliente

**T01 — Home**
- Objetivo: apresentar a loja, as promoções e o caminho para o cardápio.
- Acesso: todos.
- Exibe: logo e nome da loja, carrossel de banners ativos na ordem definida, indicação de loja aberta ou fechada com o horário do dia, atalho para o cardápio, botão de contato por WhatsApp.
- Ações: abrir cardápio, abrir WhatsApp, entrar ou cadastrar-se.
- Estados: sem banners cadastrados (o carrossel não é exibido); loja fechada (aviso destacado, navegação liberada, finalização bloqueada).

**T02 — Cardápio**
- Objetivo: exibir os produtos disponíveis organizados por categoria.
- Acesso: todos.
- Exibe: chips de categorias, lista de produtos com foto, nome, descrição curta e preço; produto em promoção exibe o preço original riscado e o preço com desconto destacado; produto indisponível aparece com marcação clara.
- Filtros e busca: por categoria e por texto no nome do produto.
- Ações: abrir detalhe do produto.
- Estados: categoria sem produtos; cardápio vazio; imagem ausente (usar imagem padrão do sistema).

**T03 — Detalhe do produto**
- Objetivo: montar o item antes de adicioná-lo ao carrinho.
- Acesso: todos.
- Exibe: foto ampliada, nome, descrição, preço (com valor original e promocional quando aplicável), lista de adicionais pagos com preço, campo de observação do item, seletor de quantidade e total parcial calculado.
- Ações: adicionar ao carrinho, voltar ao cardápio.
- Mensagens: "Item adicionado ao carrinho."
- Estados: produto indisponível (botão desabilitado com aviso); produto sem adicionais vinculados (a seção não aparece).

**T04 — Carrinho**
- Objetivo: revisar os itens antes do checkout.
- Acesso: todos (finalização exige login).
- Exibe: itens com nome, adicionais, observação, quantidade, valor unitário e subtotal; subtotal geral; aviso do valor mínimo quando não atingido; campo de observação geral do pedido.
- Ações: alterar quantidade, remover item, esvaziar carrinho, continuar comprando, ir para o checkout.
- Estados: carrinho vazio; item que ficou indisponível ou teve preço alterado (aviso explícito com o novo valor e bloqueio até o cliente confirmar ou remover).

**T05 — Cadastro de cliente**
- Objetivo: criar conta.
- Acesso: visitante.
- Campos: nome, e-mail, telefone, senha, confirmação de senha, CPF (opcional), data de nascimento (opcional).
- Ações: cadastrar, ir para o login.
- Mensagens: "Cadastro realizado com sucesso."; "Este e-mail já está cadastrado."

**T06 — Login**
- Objetivo: autenticar o cliente.
- Campos: e-mail e senha.
- Ações: entrar, ir para o cadastro, recuperar senha.
- Mensagens: "E-mail ou senha inválidos." (mensagem única para qualquer falha); "Muitas tentativas. Tente novamente em X minutos."; "Seu acesso está bloqueado. Entre em contato com a loja."

**T07 — Solicitação de recuperação de senha**
- Campos: e-mail.
- Mensagem única, independentemente de o e-mail existir: "Se este e-mail estiver cadastrado, enviaremos as instruções em instantes."

**T08 — Redefinição de senha**
- Acesso: por link com token válido.
- Campos: nova senha e confirmação.
- Estados: token inválido, expirado ou já utilizado (mensagem clara e link para solicitar novamente).

**T09 — Meus dados**
- Acesso: cliente autenticado.
- Campos: nome, telefone, CPF, data de nascimento; e-mail exibido; alteração de senha exigindo a senha atual.
- Ações: salvar dados, alterar senha.

**T10 — Meus endereços**
- Acesso: cliente autenticado.
- Exibe: lista dos endereços com apelido, endereço completo, bairro e marcação de principal.
- Ações: cadastrar, editar, excluir, definir como principal.
- Estados: sem endereços cadastrados (chamada para cadastrar); nenhum bairro atendido cadastrado pela loja (aviso de que a entrega está indisponível e que a retirada permanece possível).

**T11 — Formulário de endereço**
- Campos: apelido, CEP, logradouro, número, complemento, referência, bairro atendido (seleção entre os bairros ativos), marcação de principal. Cidade e UF são exibidas a partir do bairro escolhido.
- Mensagens: "Endereço salvo."; "Selecione um bairro atendido pela loja."

**T12 — Checkout**
- Acesso: cliente autenticado e não bloqueado, com carrinho não vazio.
- Exibe: resumo dos itens, escolha entre entrega e retirada, seleção de endereço (quando entrega), taxa de entrega aplicada, subtotal, total, tempo estimado, seleção da forma de pagamento (Pix, cartão ou dinheiro) e observação geral.
- Ações: confirmar pedido, voltar ao carrinho.
- Estados e mensagens: loja fechada ("No momento estamos fechados. Nosso horário de hoje é ..."); valor mínimo não atingido ("O pedido mínimo é de R$ X. Faltam R$ Y."); endereço sem bairro atendido ativo ("Não atendemos este bairro no momento."); item indisponível ("Um item do seu carrinho não está mais disponível.").

**T13 — Confirmação do pedido**
- Objetivo: encerrar a compra e orientar o pagamento.
- Exibe: número do pedido, resumo, tempo estimado, forma de pagamento escolhida; quando a forma for Pix, exibe a chave Pix com botão de copiar e a imagem do QR Code.
- Ações: botão que abre o WhatsApp da loja com mensagem pré-preenchida contendo os dados do pedido para envio do comprovante; ir para "Meus pedidos".
- Estados: chave Pix ou QR Code não configurados (exibir apenas o que existir e orientar contato pelo WhatsApp).

**T14 — Meus pedidos**
- Exibe: lista dos pedidos do cliente com número, data, total, status atual e situação do pagamento.
- Filtros: por período e por status.
- Estados: sem pedidos.

**T15 — Detalhe do pedido (cliente)**
- Exibe: itens com adicionais e observações, endereço ou indicação de retirada, forma de pagamento, situação do pagamento, taxa, total, tempo estimado, linha do tempo do status e motivo do cancelamento quando houver.
- Ações: cancelar pedido (apenas quando o status for "Recebido"), avaliar pedido (apenas quando concluído e ainda não avaliado), abrir o WhatsApp da loja.
- Mensagens: "Pedido cancelado."; "Este pedido não pode mais ser cancelado."
- Observação: a tela **não** atualiza sozinha. Deve indicar que a informação corresponde ao momento da abertura e oferecer um botão de atualizar.

**T16 — Avaliação do pedido**
- Campos: nota de 1 a 5 e comentário opcional.
- Mensagem: "Obrigado pela avaliação!"
- Estados: pedido já avaliado; pedido não concluído (acesso negado).

### 12.2 Área administrativa

**A01 — Login administrativo**
- Tela de acesso própria, separada da tela do cliente, validando o perfil administrador.
- Mensagens idênticas às do login do cliente, sem revelar a existência da conta.

**A02 — Dashboard**
- Exibe: pedidos aguardando ação, pedidos em preparo, pedidos saídos para entrega, pedidos concluídos no dia, faturamento do dia, pedidos com pagamento pendente e pedidos ainda não impressos.
- Ações: atalhos para o painel de pedidos filtrado por cada indicador.
- **Base de data de cada indicador:**

  | Indicador | Coluna de data | Filtro de status |
  |---|---|---|
  | Pedidos aguardando ação | `criado_em` | `recebido` |
  | Pedidos em preparo | `criado_em` | `em_preparo` |
  | Pedidos saídos para entrega | `criado_em` | `saiu_entrega` |
  | Pedidos concluídos no dia | **`concluido_em`** | `entregue` ou `retirado` |
  | **Faturamento do dia** | **`concluido_em`** | `entregue` ou `retirado` |
  | Pagamentos pendentes | `criado_em` | `situacao_pagamento = pendente`, exceto `cancelado` |
  | Pedidos não impressos | `criado_em` | `impresso = 0`, exceto `cancelado` |

  O faturamento do dia usa **obrigatoriamente `concluido_em`**, para que o número exibido no dashboard seja idêntico ao que o relatório de faturamento (A13) apresenta ao filtrar o mesmo dia. Usar `criado_em` produziria dois valores diferentes para a mesma pergunta e é proibido.
- Desempenho: os números do dia devem ser obtidos por consultas agregadas restritas ao dia corrente, apoiadas nos índices de `criado_em`, `concluido_em` e `status`. **Nunca varrer a tabela inteira de pedidos.** O limite do dia é calculado pelo PHP no fuso da aplicação (seção 20.3) e passado como parâmetro.

**A03 — Painel de pedidos**
- Exibe: fila de pedidos com número, horário, cliente, tipo (entrega ou retirada), forma e situação de pagamento, total, status e marcação de comanda não impressa.
- Filtros: status, período e cliente.
- Ações: abrir detalhe, reimprimir comanda, avançar status diretamente na lista.
- Comportamento: verificação periódica de novos pedidos e disparo automático da impressão, conforme a seção 13.
- Estados: nenhum pedido no filtro; verificação suspensa por erro de comunicação (aviso visível, sem quebrar a tela); impressão pendente.

**A04 — Detalhe do pedido (administrador)**
- Exibe: todos os dados do pedido, itens, adicionais, observações, endereço ou retirada, valores, histórico de status, dados de impressão e avaliação quando existir.
- Ações: avançar status, cancelar com motivo opcional, ajustar tempo estimado, confirmar pagamento, reimprimir comanda, abrir WhatsApp com mensagem pré-preenchida, registrar observação interna.
- Mensagens: "Status atualizado."; "Pagamento confirmado."; "Pedido cancelado."; "Transição de status não permitida."

**A05 — Comanda para impressão**
- Tela dedicada, sem menu e sem navegação, formatada para impressora térmica na largura configurada.
- Conteúdo: nome da loja, número do pedido, data e hora, nome e telefone do cliente, tipo de entrega, endereço completo ou indicação de retirada, itens com quantidade, adicionais e observações, observação geral, forma e situação do pagamento, taxa de entrega e total.

**A06 — Categorias de produto** — listagem com nome, ordem e situação; formulário de cadastro e edição; ativar/desativar; excluir logicamente.

**A07 — Produtos** — listagem com foto, nome, categoria, preço, preço promocional, disponibilidade e situação; filtros por categoria, disponibilidade e texto; formulário com upload de imagem e seleção dos adicionais oferecidos; ativar/desativar disponibilidade; excluir logicamente.

**A08 — Adicionais** — listagem com nome, preço e situação; formulário de cadastro e edição; ativar/desativar; excluir logicamente.

**A09 — Banners** — listagem com miniatura, título, ordem e situação; formulário com upload de imagem; ativar/desativar; reordenar; excluir logicamente.

**A10 — Estoque** — listagem com nome, unidade e quantidade; formulário de cadastro e edição; atualização rápida de quantidade; excluir logicamente. A tela deve deixar explícito que o controle é manual e não tem vínculo com pedidos.

**A11 — Categorias de despesa** — listagem e formulário simples, com ativar/desativar e exclusão lógica.

**A12 — Despesas** — listagem com data, categoria, descrição e valor, com total do período filtrado; filtros por período e categoria; formulário de cadastro e edição; exclusão lógica.

**A13 — Relatório de faturamento**
- Filtros: período (data inicial e final), obrigatório.
- Exibe: total de vendas do período, total de despesas do período, resultado (lucro ou prejuízo), quantidade de pedidos concluídos, ticket médio, e a divisão das vendas entre pagamento confirmado e pagamento pendente.
- Ações: apenas consulta em tela. **Sem exportação.**

**A14 — Clientes** — listagem com nome, e-mail, telefone, situação, data de cadastro e quantidade de pedidos; busca por nome, e-mail ou telefone; abrir detalhe.

**A15 — Detalhe do cliente** — dados cadastrais em modo somente leitura, histórico de pedidos com status e total, e ações de bloquear e desbloquear. A tela deve deixar claro que os dados cadastrais não são editáveis pelo administrador.

**A16 — Avaliações** — listagem com data, número do pedido, cliente, nota e comentário; filtros por período e nota; link para o pedido.

**A17 — Taxas de entrega por bairro** — listagem com bairro, cidade, UF, valor e situação; formulário de cadastro e edição; ativar/desativar; excluir logicamente. Aviso ao desativar um bairro que possui endereços de clientes vinculados.

**A18 — Horário de funcionamento** — grade por dia da semana com os intervalos cadastrados; adicionar e remover intervalos; marcar dia como fechado.

**A19 — Configurações do sistema** — formulário agrupado por blocos: identidade da loja, regras de pedido, pagamento, comanda, painel e segurança. Campos conforme a seção 20, com upload para logo e QR Code.
- No bloco "comanda", os campos são a **largura do papel** e o **tamanho da fonte**. Ao lado deles, uma **pré-visualização** da comanda com um pedido de exemplo, para o administrador ver o efeito antes de salvar, e um botão de **restaurar os valores padrão**. A pré-visualização é apenas exibição em tela: a conferência definitiva é imprimindo.

**A20 — Logs** — duas abas: log de erros e log de segurança. Filtros por período, nível ou tipo de evento; listagem paginada; detalhe do registro. Acesso exclusivo do administrador.

**A21 — Telas de erro** — páginas dedicadas para 403 (sem permissão), 404 (não encontrado) e 500 (erro inesperado), com mensagem genérica, identificador do registro de log quando aplicável e caminho de volta. **Nunca exibem detalhe técnico, caminho de arquivo ou informação de banco.**

---

## 13. Fluxos Funcionais

### F01 — Cadastro do cliente

- **Perfil:** visitante.
- **Pré-condições:** e-mail ainda não cadastrado.
- **Passos:**
  1. O visitante abre a tela de cadastro e informa nome, e-mail, telefone e senha, e opcionalmente CPF e data de nascimento.
  2. O servidor valida os campos obrigatórios, o formato do e-mail e do telefone, a força mínima da senha e a confirmação.
  3. O servidor verifica se o e-mail já existe entre os registros ativos.
  4. A senha é convertida em hash e o usuário é gravado com perfil "cliente" e situação "ativo".
  5. A sessão é iniciada e o cliente é direcionado ao cardápio ou ao carrinho, se havia um em andamento.
- **Resultado:** conta criada e cliente autenticado.
- **Erros possíveis:** campo obrigatório ausente, e-mail em formato inválido, e-mail já cadastrado, senhas divergentes, token CSRF inválido.
- **Auditoria e logs:** registro criado com `criado_em` e `criado_por` apontando para o próprio usuário.

### F02 — Login

- **Perfil:** cliente ou administrador.
- **Passos:**
  1. O usuário informa e-mail e senha.
  2. O servidor verifica se há bloqueio temporário vigente para o e-mail ou para o IP.
  3. O usuário é localizado entre os registros ativos e é feita a verificação do hash da senha.
  4. Em caso de falha, a tentativa é registrada, o log de segurança recebe o evento e a mensagem genérica é exibida.
  5. Em caso de sucesso, verifica-se a situação do usuário. Cliente bloqueado é impedido de entrar, com registro no log de segurança.
  6. A sessão é criada, o identificador de sessão é regenerado e o usuário é direcionado conforme o perfil: administrador para o dashboard, cliente para a área do cliente.
  7. Se o usuário estiver marcado com senha provisória, é direcionado obrigatoriamente à troca de senha antes de qualquer outra tela.
- **Erros possíveis:** credenciais inválidas, bloqueio temporário por tentativas, usuário bloqueado.
- **Regras de permissão:** o login administrativo só conclui para o perfil administrador.

### F03 — Recuperação de senha

- **Perfil:** cliente ou administrador.
- **Passos:**
  1. O usuário informa o e-mail.
  2. O sistema sempre responde com a mesma mensagem, exista ou não a conta.
  3. Se a conta existir e estiver ativa, os tokens anteriores não utilizados são invalidados, um token aleatório é gerado, apenas o hash é armazenado com prazo de expiração curto, e o link é enviado por e-mail pela função nativa `mail()` do PHP, conforme as regras da seção 23.
  4. Ao abrir o link, o sistema valida o token pelo hash, verifica expiração e uso anterior.
  5. O usuário define a nova senha, o hash é atualizado, o token é marcado como usado e todas as sessões ativas daquele usuário são encerradas.
- **Erros possíveis:** token inválido, expirado ou já usado; falha no envio do e-mail (registrada no log de erros, com mensagem genérica ao usuário).
- **Logs:** solicitação e redefinição registradas no log de segurança.

### F04 — Montagem do carrinho

- **Perfil:** visitante ou cliente.
- **Passos:**
  1. O usuário abre o detalhe do produto, escolhe adicionais, quantidade e observação do item.
  2. O servidor valida a disponibilidade do produto e dos adicionais escolhidos e confirma que cada adicional está vinculado àquele produto.
  3. O item é gravado na sessão do carrinho, guardando identificadores e quantidades, **nunca preços vindos do navegador**.
  4. A cada exibição do carrinho, o servidor relê os preços atuais e recalcula os totais.
- **Erros possíveis:** produto indisponível ou excluído; adicional não pertencente ao produto; quantidade inválida.
- **Regras:** o carrinho vive na sessão; não é gravado em banco na primeira versão.

### F05 — Finalização do pedido

- **Perfil:** cliente autenticado e não bloqueado.
- **Pré-condições:** carrinho com pelo menos um item; endereço cadastrado quando o tipo for entrega.
- **Passos:**
  1. O cliente abre o checkout e escolhe entrega ou retirada.
  2. Quando entrega, escolhe um dos próprios endereços; o sistema resolve a taxa pelo bairro vinculado ao endereço.
  3. O cliente escolhe a forma de pagamento e revisa os totais.
  4. Ao confirmar, o servidor executa, **nesta ordem e obrigatoriamente no servidor**:
     - valida o token CSRF;
     - confirma que o cliente está autenticado, ativo e não bloqueado;
     - confirma que a loja está aberta no momento, conforme o horário de funcionamento;
     - relê cada produto e adicional do carrinho, verificando existência, disponibilidade e vínculo;
     - recalcula o preço unitário praticado de cada item, aplicando o preço promocional quando houver;
     - calcula o subtotal e verifica o valor mínimo de pedido;
     - resolve a taxa de entrega pelo bairro ativo do endereço escolhido, ou zera a taxa quando for retirada;
     - calcula o total.
  5. Dentro de uma única transação, grava o pedido com status "Recebido" e situação de pagamento "pendente", copiando nome e telefone do cliente, o endereço completo e o tempo estimado padrão; grava os itens com nome e preço praticados; grava os adicionais aplicados com nome e preço praticados.
  6. Confirma a transação, limpa o carrinho da sessão e direciona para a tela de confirmação.
- **Resultado:** pedido registrado, visível no painel administrativo e elegível para impressão automática.
- **Erros possíveis:** loja fechada, valor mínimo não atingido, bairro não atendido ou desativado, item indisponível, preço alterado durante a navegação, falha de gravação (transação revertida, nenhum pedido parcial).
- **Auditoria e logs:** pedido gravado com autoria do cliente. Falhas de gravação vão para o log de erros.

### F06 — Detecção e impressão automática da comanda

- **Perfil:** administrador, com o painel de pedidos aberto no computador da loja.
- **Pré-condições:** computador ligado, painel aberto, navegador configurado para impressão silenciosa e impressora térmica definida como padrão do sistema operacional.
- **Passos:**
  1. Ao abrir o painel, a tela guarda o maior identificador de pedido conhecido.
  2. Em intervalos definidos pela configuração `painel.intervalo_verificacao_seg`, a tela consulta uma rota interna, autenticada e restrita ao administrador, enviando o último identificador conhecido.
  3. A rota responde com o mínimo necessário: a quantidade de pedidos novos e a lista de identificadores desses pedidos. **Ela não devolve a listagem completa e não recarrega a tela.**
  4. Para cada pedido novo, a tela abre a comanda em um quadro oculto e dispara a impressão.
  5. Após a impressão ser disparada, a tela informa o servidor, que marca o pedido como impresso, grava a data da primeira impressão e incrementa o contador.
  6. A fila visível é atualizada de forma incremental, inserindo apenas os pedidos novos.
- **Contingência:**
  - Se o computador estava desligado ou o painel fechado, ao abrir o painel o sistema identifica os pedidos ainda não impressos. Se forem até cinco, imprime em sequência; se forem mais, exibe um aviso com a quantidade e um botão para imprimir todos, evitando uma rajada inesperada de impressões.
  - Se a comunicação falhar, o painel exibe um aviso discreto, mantém a última fila carregada e tenta novamente no próximo ciclo, sem quebrar a tela.
  - Se a impressão falhar, o pedido permanece marcado como não impresso e destacado na fila, com o botão de reimpressão sempre disponível.
- **Desempenho:** a consulta de verificação deve ser a mais enxuta possível, filtrando por identificador maior que o último conhecido e retornando apenas identificadores. O intervalo padrão é de 30 segundos, com mínimo de 10 e máximo de 300.

### F07 — Avanço de status pelo administrador

- **Perfil:** administrador.
- **Passos:**
  1. O administrador abre o pedido no painel ou no detalhe.
  2. Escolhe a próxima situação entre as transições permitidas para o status atual e o tipo de entrega.
  3. O servidor revalida a transição, ignorando qualquer valor recebido que não seja permitido.
  4. O status é gravado; ao entrar em "Entregue" ou "Retirado", a data de conclusão é preenchida.
- **Resultado:** status atualizado e visível ao cliente na próxima consulta.
- **Erros possíveis:** transição não permitida; pedido já em estado terminal.
- **Regras de permissão:** exclusivo do administrador.
- **Auditoria:** `atualizado_em` e `atualizado_por` do pedido.

### F08 — Cancelamento de pedido

- **Perfil:** cliente (apenas com status "Recebido") ou administrador (em qualquer status anterior à conclusão).
- **Passos:**
  1. O usuário abre o pedido e escolhe cancelar.
  2. Informa o motivo, que é opcional.
  3. O servidor revalida o perfil, a propriedade do registro quando for cliente e o status atual.
  4. O status passa a "Cancelado", com data, autor, perfil do autor e motivo.
- **Resultado:** pedido cancelado e excluído dos totais de faturamento.
- **Erros possíveis:** cancelamento fora da regra de status; tentativa de cancelar pedido de outro cliente.
- **Logs:** evento registrado no log de segurança com o identificador do pedido e o perfil do autor.

### F09 — Confirmação de pagamento

- **Perfil:** administrador.
- **Pré-condições:** pedido não cancelado com situação de pagamento pendente.
- **Passos:**
  1. O cliente paga fora do sistema e envia o comprovante pelo WhatsApp.
  2. O administrador confere o comprovante fora do sistema.
  3. No detalhe do pedido, aciona a confirmação de pagamento.
  4. O servidor grava a situação como confirmada, com data e autor.
- **Resultado:** pedido marcado como pago; o relatório de faturamento passa a contabilizá-lo na parcela confirmada.
- **Erros possíveis:** pedido cancelado; pagamento já confirmado.
- **Logs:** evento sensível registrado no log de segurança.
- **Observação:** o sistema **não** processa, verifica ou confirma pagamento automaticamente, em nenhuma forma de pagamento.

### F10 — Reimpressão manual da comanda

- **Perfil:** administrador.
- **Passos:** abrir o pedido, acionar a reimpressão, o sistema abre a comanda e dispara a impressão, incrementando o contador de impressões.
- **Regras:** disponível para qualquer pedido, inclusive já impresso ou cancelado.

### F11 — Envio das informações do pedido pelo WhatsApp

- **Perfil:** administrador (do detalhe do pedido) e cliente (da tela de confirmação).
- **Passos:** o sistema monta a mensagem com os dados do pedido, codifica o texto e abre o aplicativo do WhatsApp com a mensagem pré-preenchida, direcionada ao número configurado da loja quando acionado pelo cliente, e ao telefone do cliente quando acionado pelo administrador.
- **Regras:** o envio depende de uma ação do usuário no próprio aplicativo. **Não há envio automático e não há comunicação entre sistemas.**

### F12 — Avaliação do pedido

- **Perfil:** cliente.
- **Pré-condições:** pedido próprio, com status "Entregue" ou "Retirado", ainda sem avaliação.
- **Passos:** o cliente abre o pedido, informa a nota de 1 a 5 e um comentário opcional, e envia.
- **Resultado:** avaliação gravada, visível apenas ao administrador.
- **Erros possíveis:** pedido já avaliado; pedido não concluído; pedido de outro cliente.

### F13 — Bloqueio de cliente

- **Perfil:** administrador.
- **Passos:** localizar o cliente, abrir o detalhe e acionar o bloqueio ou o desbloqueio.
- **Resultado:** cliente bloqueado não consegue autenticar-se; se houver sessão ativa, ela é invalidada na próxima requisição, com mensagem clara e retorno à tela pública.
- **Logs:** evento registrado no log de segurança.

### F14 — Cadastro e alteração de produto

- **Perfil:** administrador.
- **Passos:** preencher os dados, selecionar a categoria, informar preço e, opcionalmente, preço promocional; enviar a imagem; selecionar os adicionais oferecidos; salvar.
- **Regras:** o preço promocional precisa ser menor que o preço; a alteração vale imediatamente no cardápio e **não altera pedidos já registrados**.
- **Logs:** alteração de preço e de preço promocional registrada no log de segurança por ser evento sensível.

### F15 — Registro de despesa e consulta de faturamento

- **Perfil:** administrador.
- **Passos:** registrar a despesa com valor, descrição, data e categoria; depois, informar o período no relatório de faturamento e consultar os totais.
- **Regra de cálculo do relatório:**
  - **Vendas do período:** soma do valor total dos pedidos com status "Entregue" ou "Retirado" cuja data de conclusão esteja dentro do período. Pedidos cancelados nunca entram.
  - **Despesas do período:** soma das despesas ativas com data dentro do período.
  - **Resultado:** vendas menos despesas.
  - O relatório também exibe a divisão das vendas entre pagamento confirmado e pagamento pendente, para que o administrador enxergue quanto do faturamento ainda não foi confirmado.

### F16 — Alteração de configurações

- **Perfil:** administrador.
- **Passos:** abrir as configurações, alterar os campos desejados, enviar imagens quando aplicável e salvar.
- **Regras:** validação de cada campo conforme a seção 20; valores inválidos não são gravados.
- **Logs:** alteração de configurações registrada no log de segurança, com destaque para chave Pix, QR Code e horário de funcionamento.

### F17 — Execução de migrations

- **Perfil:** responsável técnico, no servidor.
- **Pré-condições:** arquivo de configuração criado com credenciais válidas.
- **Passos:** executar o script de migrations pela linha de comando; o executor cria a tabela de controle se necessário, lista os arquivos pendentes em ordem, aplica cada um dentro de transação quando possível e registra o nome e o lote.
- **Resultado:** estrutura do banco criada ou atualizada sem intervenção manual em gerenciador de banco.
- **Erros possíveis:** credenciais inválidas, arquivo com erro de sintaxe, falha em uma migration (a execução para e o que já foi aplicado permanece registrado).
- **Regras de segurança:** o script recusa execução por requisição web. **Não existe rota web para migrations.**

---

## 14. Validações e Regras de Negócio

### 14.1 Usuário e autenticação

| Campo / Regra | Detalhe |
|---|---|
| Nome | Obrigatório. Mínimo 3 e máximo 120 caracteres. |
| E-mail | Obrigatório. Formato válido. Único no sistema inteiro, inclusive sobre registros excluídos logicamente. |
| Telefone | Obrigatório. Somente dígitos. Entre 10 e 11 dígitos (com DDD). |
| Senha | Obrigatória. Mínimo 8 caracteres. Recomendado exigir ao menos uma letra e um número. |
| Confirmação de senha | Deve ser idêntica à senha. |
| CPF | Opcional. Somente dígitos. 11 dígitos. Validação do dígito verificador. |
| Data de nascimento | Opcional. Data válida. Não pode ser data futura. |
| Senha armazenada | Nunca em texto legível. Apenas o hash gerado pela função nativa do PHP (`password_hash`). |
| Bloqueio por tentativas | Após atingir o limite configurado de tentativas inválidas (para o mesmo e-mail ou IP), bloquear por tempo configurado. Limites são lidos de `configuracoes`. |
| Token de recuperação de senha | Expiração de 2 horas. Uso único. Ao ser usado, marcado imediatamente como utilizado. Token nunca circula em claro na URL sem um hash seguro. |
| Mensagem de login | Sempre genérica. Nunca revelar se o e-mail existe. |

### 14.2 Endereços

| Campo / Regra | Detalhe |
|---|---|
| Logradouro | Obrigatório. Máximo 180 caracteres. |
| Número | Obrigatório. Máximo 20 caracteres. |
| Bairro atendido | Obrigatório para endereço de entrega. Selecionado entre os bairros ativos da tabela de taxas. |
| Principal | Cada cliente tem exatamente um endereço principal entre os ativos. Ao marcar um como principal, os demais são desmarcados dentro de transação. |
| Exclusão de endereço principal | Se o cliente tentar excluir o único endereço principal, o sistema exige que outro seja marcado primeiro. |
| Endereço em pedido existente | Excluir logicamente um endereço não afeta pedidos já registrados, pois os dados do endereço são copiados no pedido. |

### 14.3 Categorias de produto

| Campo / Regra | Detalhe |
|---|---|
| Nome | Obrigatório. Máximo 80 caracteres. Único entre registros ativos. |
| Exclusão lógica | Não é permitida quando a categoria tem produtos **ativos e não excluídos logicamente**. O administrador precisa reclassificar ou excluir logicamente os produtos primeiro. |

### 14.4 Produtos

| Campo / Regra | Detalhe |
|---|---|
| Nome | Obrigatório. Máximo 120 caracteres. |
| Categoria | Obrigatória. Deve existir e estar ativa. |
| Preço | Obrigatório. Maior que zero. `DECIMAL(10,2)`. |
| Preço promocional | Opcional. Quando informado, deve ser maior que zero e **menor que o preço regular**. |
| Imagem | Opcional na primeira versão, mas recomendada. Regras de upload na seção 21. |
| Disponibilidade | Produto indisponível não pode ser adicionado ao carrinho. Aparece no cardápio com marcação. |
| Exclusão lógica | Não impede consulta dos dados copiados em pedidos existentes. |
| Alteração de preço | Não retroativa. Pedidos já registrados preservam o preço praticado no momento. Evento sensível registrado no log de segurança. |

### 14.5 Adicionais

| Campo / Regra | Detalhe |
|---|---|
| Nome | Obrigatório. Máximo 80 caracteres. |
| Preço | Obrigatório. Maior ou igual a zero. `DECIMAL(10,2)`. |
| Vínculo com produto | O adicional só é oferecido ao cliente nos produtos em que o vínculo está ativo. |
| Quantidade por item | **Cada adicional entra no máximo uma vez por item do pedido.** O cliente apenas marca ou desmarca o adicional; não existe seletor de quantidade de adicional. Um mesmo adicional repetido na requisição é contabilizado uma única vez pelo servidor. Por isso a tabela `pedido_item_adicionais` não tem coluna de quantidade. |
| Quantidade de adicionais distintos | Sem limite definido. O cliente pode marcar todos os adicionais vinculados ao produto. |
| Efeito no preço | O preço do item é `preço unitário praticado + soma dos adicionais marcados`, multiplicado pela quantidade do item. Se o cliente quiser o mesmo adicional "em dobro", deve adicionar o produto novamente ao carrinho. |
| Exclusão lógica | Não afeta adicionais já copiados em pedidos existentes. |

### 14.6 Banners

| Campo / Regra | Detalhe |
|---|---|
| Título | Obrigatório. Máximo 120 caracteres. Também é o texto alternativo da imagem. |
| Imagem | Obrigatória. Regras de upload na seção 21. |
| Múltiplos ativos | Permitido. Exibidos em carrossel. |
| Expiração | Não há. O administrador desativa manualmente. |

### 14.7 Pedidos

| Campo / Regra | Detalhe |
|---|---|
| Horário de funcionamento | Verificado no servidor no momento da confirmação. Se a loja estiver fechada, o pedido é rejeitado mesmo que o cliente tenha chegado ao checkout enquanto estava aberta. |
| Valor mínimo | Verificado no servidor. O subtotal dos itens, sem a taxa de entrega, deve ser maior ou igual ao valor mínimo configurado. |
| Taxa de entrega | Resolvida pelo bairro do endereço escolhido. Se o bairro não tiver taxa ativa, o pedido não pode ser finalizado como entrega. |
| Cálculo de preços | Sempre no servidor, a partir dos preços lidos do banco no momento da confirmação. Preço promocional vigente tem precedência. |
| Itens indisponíveis | Se um produto do carrinho ficou indisponível entre a montagem e a confirmação, o pedido é rejeitado com mensagem explicando o item afetado. |
| Transação de criação | Pedido, itens e adicionais são gravados em uma única transação. Falha reverte tudo. |
| Imutabilidade | Após a gravação, itens, quantidades, preços e adicionais não podem ser editados por nenhum perfil. |
| Status — máquina de estados | Ver tabela abaixo. |
| Cancelamento — cliente | Permitido apenas enquanto o status for `recebido`. |
| Cancelamento — administrador | Permitido enquanto o status for `recebido`, `em_preparo` ou `saiu_entrega`. Não pode cancelar pedido já em `entregue` ou `retirado`. |
| Motivo do cancelamento | Opcional para ambos os perfis. |
| Confirmação de pagamento | Apenas o administrador confirma. Não pode confirmar pedido cancelado. Não pode confirmar duas vezes. |
| Retirada no local | Quando `tipo_entrega = retirada`, o campo de endereço na confirmação indica "retirada no local", a taxa de entrega é zero e o status de conclusão termina em `retirado` em vez de `entregue`. |

**Máquina de estados do pedido:**

| De | Para | Quem pode executar |
|---|---|---|
| `recebido` | `em_preparo` | Administrador |
| `em_preparo` | `saiu_entrega` | Administrador (apenas quando `tipo_entrega = entrega`) |
| `em_preparo` | `retirado` | Administrador (apenas quando `tipo_entrega = retirada`) |
| `saiu_entrega` | `entregue` | Administrador |
| `recebido` | `cancelado` | Administrador ou cliente |
| `em_preparo` | `cancelado` | Administrador |
| `saiu_entrega` | `cancelado` | Administrador |

Qualquer transição não listada é inválida e deve ser rejeitada pelo servidor.

> **Observação de rastreabilidade:** esta máquina de estados é a resolução formal da pendência 7 da seção 15 do PRD ("regra de aceite de pedido"). Não existe avanço automático de status: a transição de "Recebido" para "Em preparo" — assim como todas as demais — depende sempre de uma ação manual do administrador. Não é necessária uma tela de "aceite" separada, pois o próprio avanço de status já cumpre esse papel.

### 14.8 Avaliações

| Campo / Regra | Detalhe |
|---|---|
| Nota | Obrigatória. Inteiro de 1 a 5. |
| Comentário | Opcional. Máximo 500 caracteres. |
| Uma por pedido | Tentativa de avaliar duas vezes o mesmo pedido é rejeitada. |
| Pedido concluído | Apenas pedidos com status `entregue` ou `retirado` podem ser avaliados. |
| Propriedade | O cliente só pode avaliar os próprios pedidos. |
| Visibilidade | Nunca exibida publicamente. Exclusiva do administrador. |

### 14.9 Estoque

| Campo / Regra | Detalhe |
|---|---|
| Nome | Obrigatório. Máximo 120 caracteres. |
| Unidade | Obrigatória. Máximo 20 caracteres. |
| Quantidade | Numérica, maior ou igual a zero, pode ser fracionária. |
| Sem vínculo | Nenhuma regra de negócio conecta estoque a produtos ou pedidos. |

### 14.10 Despesas

| Campo / Regra | Detalhe |
|---|---|
| Categoria | Obrigatória. Deve existir e estar ativa. |
| Descrição | Obrigatória. Máximo 200 caracteres. |
| Valor | Obrigatório. Maior que zero. `DECIMAL(10,2)`. |
| Data da despesa | Obrigatória. Data válida. Pode ser retroativa (registro de despesas passadas). |

### 14.11 Configurações do sistema

| Campo / Regra | Detalhe |
|---|---|
| Valor mínimo de pedido | Maior ou igual a zero. Zero desativa a regra. |
| Tempo estimado de entrega padrão | Inteiro positivo em minutos. |
| Intervalo de verificação | Inteiro entre 10 e 300 segundos. |
| Limite de tentativas de login | Inteiro positivo. |
| Tempo de bloqueio | Inteiro positivo em minutos. |
| Chave Pix | Texto. Quando ausente, a tela de confirmação não exibe o bloco de Pix. |
| QR Code | Arquivo de imagem. Exibido junto à chave Pix. |
| Número de WhatsApp | Somente dígitos com DDI e DDD, no formato esperado pela API de links do WhatsApp. |
| Logo da loja | Arquivo de imagem. Quando ausente, exibir um placeholder. |
| Largura do papel da comanda | Inteiro positivo em milímetros. Valor padrão: 80 mm. |
| Tamanho da fonte da comanda | Inteiro entre 9 e 20, em pixels. Valor padrão: 12. Fora dessa faixa o valor é recusado: abaixo de 9 a comanda fica ilegível no papel térmico, e acima de 20 os itens quebram linha e a comanda deixa de caber na largura configurada. Os demais tamanhos da comanda são derivados deste, em unidade relativa. |

### 14.12 Taxas de entrega

| Campo / Regra | Detalhe |
|---|---|
| Bairro | Obrigatório. Máximo 120 caracteres. Único por combinação bairro + cidade + UF **no sistema inteiro**, inclusive sobre registros excluídos logicamente. Para reativar um bairro removido, o administrador restaura o registro existente em vez de criar outro. |
| Cidade e UF | Obrigatórias. |
| Valor da taxa | Obrigatório. Maior ou igual a zero. Zero significa entrega gratuita naquele bairro. |

### 14.13 Horário de funcionamento

| Campo / Regra | Detalhe |
|---|---|
| Dia da semana | Valor de 0 (domingo) a 6 (sábado). |
| Hora de início / hora de fim | Horários válidos. Quando `hora_fim <= hora_inicio`, o intervalo é interpretado como cruzando a meia-noite. |
| Verificação de loja aberta | No momento da confirmação do pedido, o servidor verifica se a data e hora atuais do servidor coincidem com algum intervalo ativo do dia da semana corrente. Quando não há intervalo ativo, a loja está fechada. |

### 14.14 Escape e validação de entrada

- Todo conteúdo enviado pelo usuário e exibido em tela deve passar por escape adequado (`htmlspecialchars` com `ENT_QUOTES` em PHP), sem exceção.
- Atenção especial às observações de pedido (por item e geral) e aos comentários de avaliação, que são texto livre e de alta visibilidade no painel e na comanda.
- Consultas ao banco de dados devem ser feitas exclusivamente por PDO com parâmetros nomeados. **Interpolação de variáveis em SQL é proibida.**

---

## 15. Autenticação e Sessão

### 15.1 Tipo de autenticação

E-mail e senha. Sem autenticação de terceiros, OAuth ou autenticação por token de API.

### 15.2 Fluxo de login

1. O usuário informa e-mail e senha.
2. O servidor verifica bloqueio temporário (e-mail ou IP com excesso de tentativas recentes).
3. O usuário é localizado entre os registros ativos pelo e-mail. Se não existir, a resposta é idêntica à de senha errada.
4. O hash é verificado com `password_verify`. Em caso de falha, a tentativa é registrada em `tentativas_login` e no log de segurança.
5. O sistema verifica a situação: cliente bloqueado é impedido de entrar.
6. A sessão é criada, o identificador é regenerado com `session_regenerate_id(true)` e o perfil é gravado na sessão.
7. Se `senha_provisoria = 1`, o usuário é redirecionado obrigatoriamente à tela de troca de senha antes de qualquer outra ação.
8. Perfil `administrador` redireciona para o dashboard. Perfil `cliente` redireciona para a última rota pública ou para os próprios pedidos.

### 15.3 Fluxo de logout

1. O usuário aciona o logout.
2. O servidor destrói a sessão (`session_destroy`) e o cookie de sessão.
3. Redireciona para a tela de login correspondente à área de origem.

### 15.4 Recuperação de acesso

Descrita no fluxo F03. Token aleatório de pelo menos 32 bytes, armazenado apenas como hash. Expiração de 2 horas. Uso único. O link de redefinição aponta para uma rota pública que lê o token da URL, verifica o hash e apresenta o formulário de nova senha. Após a redefinição, todas as sessões ativas do usuário são encerradas e o token é marcado como utilizado.

### 15.5 Bloqueio por tentativas

- O servidor conta as tentativas inválidas dos últimos N minutos (configurável) para o e-mail informado e para o IP de origem.
- Quando o limite configurado é atingido, o servidor rejeita qualquer tentativa com mensagem genérica, sem verificar a senha.
- O bloqueio se encerra automaticamente após o período configurado.
- Cada bloqueio disparado é registrado no log de segurança.

### 15.6 Tempo de sessão

- O tempo de inatividade da sessão é configurável em `configuracoes`. Valor padrão sugerido: 120 minutos.
- A aplicação verifica a atividade mais recente na sessão a cada requisição. Se o tempo tiver expirado, a sessão é destruída e o usuário é redirecionado para o login com mensagem neutra.
- As configurações do PHP relevantes para a sessão (`session.cookie_httponly`, `session.cookie_secure` quando em HTTPS, `session.use_strict_mode`) devem ser definidas pelo código da aplicação, não dependendo das configurações do `php.ini` da hospedagem.

### 15.7 Proteção de rotas

- Toda rota da área administrativa verifica a sessão válida e o perfil administrador antes de qualquer processamento.
- Toda rota da área do cliente verifica a sessão válida e o perfil cliente antes de qualquer processamento.
- Toda ação que opera sobre o registro de um cliente (pedido, endereço, avaliação) verifica que o identificador do recurso pertence ao usuário da sessão.
- Verificações de permissão são feitas no servidor, em toda requisição, **inclusive nas requisições AJAX ou de verificação periódica**.

### 15.8 Comportamento para usuário sem permissão

- Rota administrativa acessada sem sessão: redirecionar para o login administrativo.
- Rota do cliente acessada sem sessão: redirecionar para o login do cliente com retorno à rota original após autenticação.
- Perfil incorreto para a rota: responder com página de erro 403 genérica e registrar o evento no log de segurança.
- Cliente bloqueado em sessão ativa: na próxima requisição, encerrar a sessão e redirecionar para a tela pública com mensagem neutra.

### 15.9 Separação entre sessões de cliente e administrador

As duas áreas usam namespaces distintos dentro da sessão para garantir que a sessão de um perfil não contamine a verificação do outro. Uma implementação possível é usar chaves diferentes (`sess_admin_*` e `sess_cliente_*`) ou verificar explicitamente o campo de perfil antes de qualquer autorização.

---

## 16. Controle de Acesso

### 16.1 Papéis

Dois perfis fixos: `administrador` e `cliente`. Não existem outros perfis, subperfis ou permissões customizáveis.

### 16.2 Menus por perfil

**Área pública (todos):** Home, Cardápio, Login / Cadastrar-se, Carrinho.

**Área do cliente (cliente autenticado):** Cardápio, Carrinho, Meus pedidos, Minha conta, Meus endereços, Sair.

**Área administrativa (administrador):** Dashboard, Pedidos, Produtos (submenu: Categorias, Produtos, Adicionais), Promoções (submenu: Banners), Estoque, Financeiro (submenu: Despesas, Categorias de despesa, Faturamento), Clientes, Avaliações, Configurações (submenu: Configurações, Horários, Taxas de entrega), Logs, Sair.

### 16.3 Validação no servidor

Ocultar um elemento de menu ou botão na interface **nunca substitui** a verificação de permissão no servidor. Toda rota, toda ação e todo acesso a dados deve ser validado no servidor, como se a interface não existisse.

### 16.4 Mensagens para acesso negado

- Recurso inexistente ou sem permissão de leitura: página 404 genérica (para não revelar a existência do recurso).
- Ação sem permissão sobre recurso existente: página 403 genérica.
- Ambas as páginas registram o evento no log de segurança e exibem uma referência ao identificador do registro de log para facilitar o diagnóstico sem expor dados técnicos.

---

## 17. Auditoria e Histórico

### 17.1 Entidades auditadas

Todas as entidades com o indicador "Auditoria: sim" na seção 10: `usuarios`, `enderecos`, `categorias_produto`, `produtos`, `adicionais`, `banners`, `taxas_entrega`, `pedidos`, `itens_estoque`, `categorias_despesa`, `despesas`, `horarios_funcionamento`.

### 17.2 Campos de auditoria

- `criado_em DATETIME NOT NULL` — preenchido na inserção.
- `criado_por INT UNSIGNED NULL` — identificador do usuário da sessão no momento da inserção.
- `atualizado_em DATETIME NULL` — preenchido em cada alteração.
- `atualizado_por INT UNSIGNED NULL` — identificador do usuário da sessão no momento da alteração.

Quando a ação parte do sistema (seed inicial ou rotina interna sem sessão ativa), `criado_por` e `atualizado_por` ficam nulos. O código nunca confia no valor enviado pelo formulário para identificar o autor; usa sempre o identificador da sessão ativa no servidor.

### 17.3 Ações registradas

As ações de criação e alteração nos campos acima são os registros de auditoria. Eventos de maior sensibilidade (cancelamento de pedido, confirmação de pagamento, alteração de preço, bloqueio de cliente, alteração de configurações e exclusão/restauração de registros) também são registrados no log de segurança (seção 19), que preserva um histórico mais detalhado e imutável.

### 17.4 Visibilidade da auditoria

Os dados de auditoria são exibidos nas telas de detalhe da área administrativa (`criado por [nome] em [data]`, `última alteração por [nome] em [data]`). O cliente não tem acesso a esses dados.

### 17.5 Retenção

Não há exclusão dos campos de auditoria. O soft delete apenas oculta o registro das listagens ativas; os dados de auditoria são preservados.

---

## 18. Soft Delete e Exclusões

### 18.1 Entidades com soft delete

`usuarios`, `enderecos`, `categorias_produto`, `produtos`, `adicionais`, `banners`, `taxas_entrega`, `itens_estoque`, `categorias_despesa`, `despesas`.

### 18.2 Campos

`excluido_em DATETIME NULL` e `excluido_por INT UNSIGNED NULL`. Registro ativo é aquele com `excluido_em IS NULL`.

### 18.3 Quem pode excluir e restaurar

Apenas o administrador. O cliente não tem acesso a ações de exclusão, nem das próprias entidades (apenas desativar endereço e, no futuro, excluir endereço não principal).

### 18.4 Comportamento em tela

Registros excluídos logicamente desaparecem de todas as listagens ativas, de seletores de formulário e do cardápio público imediatamente. O administrador pode ter uma visão de "registros excluídos" na tela de estoque e de produtos, para fins de restauração, se isso for necessário.

### 18.5 Restauração

O administrador pode restaurar um registro excluído logicamente limpando os campos `excluido_em` e `excluido_por`. Antes de restaurar uma categoria, verificar se o nome não conflita com outra categoria ativa.

### 18.6 Exclusão definitiva

**Não existe exclusão definitiva na primeira versão pela interface.** Exclusões definitivas, se necessárias para manutenção, são operações manuais no banco, fora do sistema.

### 18.7 Proteção contra exclusão indevida

- Categoria com produtos ativos não pode ser excluída logicamente.
- Bairro desativado com endereços de clientes vinculados recebe um aviso informativo, mas a desativação pode ser concluída (o endereço permanece, mas o bairro não será oferecido em novos endereços).
- Eventos de exclusão e restauração de registros importantes são registrados no log de segurança.

---

## 19. Logs

### 19.1 Log de erros

**O que é registrado:** erros PHP não tratados, exceções capturadas pelo handler global, falhas de consulta ao banco de dados, falhas de envio de e-mail, falhas de upload e qualquer condição que impeça o sistema de responder corretamente.

**Informações gravadas em cada registro:**
- Data e hora da ocorrência
- Nível (aviso, erro, crítico)
- Mensagem do erro (sem detalhe técnico de caminho ou de banco na mensagem exibida ao usuário)
- Arquivo e linha de origem
- Resumo da pilha de chamadas
- Rota acessada e método HTTP
- Identificador do usuário da sessão, quando houver
- IP do cliente
- Agente do navegador

**O que o usuário vê:** sempre uma mensagem genérica, como "Ocorreu um erro inesperado. Por favor, tente novamente." com uma referência ao identificador do registro de log para facilitar o diagnóstico. **Nenhum detalhe técnico, caminho de arquivo ou dado do banco é exibido.**

**Quem pode consultar:** apenas o administrador, na tela A20.

**Onde é armazenado:** na tabela `logs_erro` do banco de dados.

**Estratégia de contingência em arquivo:** quando o banco de dados estiver indisponível, a conexão falhar, ou o próprio erro impedir o registro normal, o erro deve ser escrito em arquivo de contingência. O arquivo fica em `storage/logs/erros-AAAA-MM.log`, **fora da pasta de acesso público quando possível** e bloqueado contra acesso direto por `.htaccess`. O arquivo cresce mensalmente, sendo criado um novo a cada mês. A gravação em arquivo deve usar `error_log()` nativo do PHP como fallback de último recurso, evitando que a tentativa de registrar um erro gere outro erro. O arquivo de log não é uma API; não deve ser acessível pela web.

**Crescimento do arquivo de contingência:** o arquivo é mantido localmente no servidor. Para evitar crescimento indefinido, o responsável técnico deve monitorar e arquivar os logs periodicamente. Na primeira versão, não há rotação automática de arquivos.

### 19.2 Log de segurança

**Eventos registrados** (lista fechada; novos eventos devem ser adicionados à lista, não inventados):

| Código do evento | Descrição |
|---|---|
| `LOGIN_INVALIDO` | Tentativa de login com credencial errada. |
| `LOGIN_BLOQUEIO_TENTATIVAS` | Login bloqueado por excesso de tentativas. |
| `LOGIN_USUARIO_BLOQUEADO` | Tentativa de login de usuário bloqueado. |
| `LOGIN_SUCESSO` | Login concluído com sucesso (opcional, para rastreamento). |
| `SENHA_RECUPERACAO_SOLICITADA` | Solicitação de recuperação de senha. |
| `SENHA_REDEFINIDA` | Senha redefinida com sucesso. |
| `ACESSO_NEGADO` | Tentativa de acesso a rota ou registro sem permissão. |
| `CLIENTE_BLOQUEADO` | Administrador bloqueou um cliente. |
| `CLIENTE_DESBLOQUEADO` | Administrador desbloqueou um cliente. |
| `PEDIDO_CANCELADO` | Pedido cancelado por cliente ou administrador. |
| `PAGAMENTO_CONFIRMADO` | Administrador confirmou o pagamento de um pedido. |
| `PRECO_ALTERADO` | Administrador alterou o preço ou o preço promocional de um produto. |
| `CONFIGURACAO_ALTERADA` | Administrador alterou configurações do sistema. |
| `REGISTRO_EXCLUIDO` | Exclusão lógica de um registro importante. |
| `REGISTRO_RESTAURADO` | Restauração de um registro excluído logicamente. |

**Informações gravadas:** data, código do evento, descrição complementar (sem dado sensível como senha), identificador do usuário da sessão, e-mail informado quando aplicável (login), entidade e identificador do registro afetado, IP e agente do navegador.

**Armazenamento:** na tabela `logs_seguranca` do banco de dados.

**Quem pode consultar:** apenas o administrador, na tela A20.

**Retenção:** logs de segurança e de erros não têm soft delete. Não são excluídos pela interface na primeira versão.

---

## 20. Configurações Globais

### 20.1 Configurações administrativas (em banco)

Armazenadas na tabela `configuracoes`, editáveis pelo administrador na tela A19. Cada configuração tem um valor padrão definido em código, usado como fallback quando a chave não existir no banco.

| Chave | Tipo | Padrão | Descrição |
|---|---|---|---|
| `loja.nome` | texto | "Devorandos" | Nome exibido em telas e na comanda. Alterável pelo administrador sem tocar no código. |
| `loja.logo` | arquivo | (vazio) | Nome do arquivo da logo. |
| `loja.whatsapp` | texto | (vazio) | Número com DDI e DDD para links do WhatsApp. |
| `pedido.valor_minimo` | decimal | 0.00 | Valor mínimo do subtotal dos itens. Zero desativa. |
| `pedido.tempo_estimado_padrao_min` | inteiro | 45 | Tempo estimado de entrega padrão, em minutos. |
| `pagamento.chave_pix` | texto | (vazio) | Chave Pix exibida ao cliente. |
| `pagamento.qrcode_pix` | arquivo | (vazio) | Nome do arquivo do QR Code do Pix. |
| `comanda.largura_mm` | inteiro | 80 | Largura do papel da impressora térmica em mm. |
| `comanda.tamanho_fonte_px` | inteiro | 12 | Tamanho base da fonte da comanda impressa. Os demais tamanhos da comanda (título, detalhe de adicional, total) são proporcionais a ele, de modo que alterar este número reduz ou aumenta a comanda inteira de forma harmônica. |
| `painel.intervalo_verificacao_seg` | inteiro | 30 | Intervalo de verificação de novos pedidos, em segundos. Mínimo 10, máximo 300. |
| `seguranca.limite_tentativas_login` | inteiro | 5 | Tentativas inválidas antes do bloqueio. |
| `seguranca.tempo_bloqueio_min` | inteiro | 15 | Duração do bloqueio em minutos. |
| `seguranca.inatividade_sessao_min` | inteiro | 120 | Tempo de inatividade que encerra a sessão. |

### 20.2 Arquivo de configuração técnica (em código, nunca em `.env`)

As credenciais e parâmetros técnicos sensíveis ficam em `config/config.php`. **Não é permitido usar arquivo `.env` neste projeto.**

O arquivo `config/config.php`:

- Fica dentro do `[Diretório do Projeto - Repositório]`, na pasta `config/`.
- **Não é versionado.** O repositório versiona apenas `config/config.exemplo.php`, que contém a estrutura com os campos em branco.
- Só pode ser acessado por carregamento interno do código, via `require`.
- Nunca pode ser acessado diretamente pelo navegador. A pasta `config/` recebe bloqueio por `.htaccess` e todos os arquivos PHP internos verificam a constante de inicialização.

**Conteúdo esperado de `config/config.php`:**

```
<?php
// Verificação de acesso direto — deve ser a primeira instrução executável
if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

// Banco de dados
define('DB_HOST', '');
define('DB_NAME', '');
define('DB_USER', '');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Remetente do e-mail de recuperação de senha (enviado pela função nativa mail())
define('MAIL_FROM', '');
define('MAIL_FROM_NAME', '');

// Parâmetros SMTP — RESERVA. Não são usados na primeira versão.
// Mantidos apenas para uso futuro, caso a hospedagem passe a exigir SMTP autenticado.
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');

// Ambiente: 'desenvolvimento' ou 'producao'
define('APP_ENV', 'desenvolvimento');

// Fuso horário da aplicação — nunca herdar o do servidor
define('APP_TIMEZONE', 'America/Sao_Paulo');

// URL base da aplicação (sem barra final)
// Exemplo: 'http://localhost/SistemaDelivery' ou 'https://minha-loja.com.br'
define('APP_URL', 'http://localhost/SistemaDelivery');

// Log de erros em arquivo (caminho fora da pasta pública, se possível)
define('LOG_ARQUIVO_DIR', __DIR__ . '/../storage/logs/');

// Ativar exibição de erros (somente em desenvolvimento)
define('APP_DEBUG', true);
```

Quando `APP_ENV = 'producao'`, a aplicação deve suprimir qualquer exibição de erro do PHP (`display_errors = 0`) e redirecionar erros para o log de arquivo de contingência.

### 20.3 Fuso horário

O `index.php` deve chamar `date_default_timezone_set(APP_TIMEZONE)` **antes de qualquer outra inicialização**, logo após carregar o arquivo de configuração. Essa é a primeira decisão de ambiente da aplicação, e dela dependem:

- a verificação de loja aberta ou fechada no checkout (seção 14.13);
- a data considerada "hoje" no dashboard (tela A02);
- o intervalo do relatório de faturamento (tela A13);
- os campos `criado_em`, `atualizado_em`, `concluido_em`, `cancelado_em`, `impresso_em` e a expiração dos tokens de recuperação de senha.

Regras obrigatórias:

- **Todas as datas e horas gravadas no banco vêm do PHP**, já no fuso da aplicação. **Nunca usar `NOW()`, `CURDATE()` ou `CURRENT_TIMESTAMP` do MySQL**, porque o servidor de banco da hospedagem pode operar em outro fuso e produziria registros inconsistentes com os do PHP.
- Nenhuma coluna usa `DEFAULT CURRENT_TIMESTAMP` nem `ON UPDATE CURRENT_TIMESTAMP`.
- Comparações de período em consultas usam parâmetros de data calculados pelo PHP, não funções de data do MySQL.
- O valor padrão do fuso é `America/Sao_Paulo`. Se a operação mudar de região, basta alterar a constante no arquivo de configuração.

---

## 21. Uploads, Anexos e Arquivos

### 21.1 Onde os uploads são usados

| Uso | Local de armazenamento | Visibilidade |
|---|---|---|
| Foto do produto | `uploads/produtos/` | Pública (cardápio) |
| Imagem do banner | `uploads/banners/` | Pública (home) |
| QR Code do Pix | `uploads/loja/` | Pública (tela de confirmação) |
| Logo da loja | `uploads/loja/` | Pública (cabeçalho e comanda) |

> **Nota de rastreabilidade:** o `DECISOES_TECNICAS.md`, na seção 3 ("Uploads"), afirma que o upload de imagens foi confirmado em "três usos" (produto, banner e QR Code do Pix), mas a seção 12 do mesmo documento ("Alertas para uploads, anexos e arquivos") já lista um quarto uso, a logo da loja, junto às regras de formato e tamanho. Este FSD segue a lista mais detalhada da seção 12 (quatro usos, incluindo a logo), por ser a mais específica e por a logo já constar como parte da identidade da loja nas configurações (seção 7 do `DECISOES_TECNICAS.md`). Recomenda-se corrigir o número "três" para "quatro" no `DECISOES_TECNICAS.md` em uma revisão futura desse documento.

### 21.2 Tipos e tamanho permitidos

- **Formatos aceitos:** JPG, PNG e WebP.
- **Tamanho máximo:** 2 MB por arquivo.
- O limite também deve ser validado pelo PHP (`upload_max_filesize` e `post_max_size`), mas a validação da aplicação não pode depender apenas das configurações do servidor.

### 21.3 Regras de segurança no upload

1. **Validar o tipo real do arquivo**, lendo o conteúdo binário (via `finfo_file` com a constante `FILEINFO_MIME_TYPE`), nunca confiando apenas na extensão ou no `Content-Type` informado pelo navegador.
2. **Gerar o nome do arquivo pelo sistema**: nunca usar o nome original enviado pelo cliente. O nome gerado deve ser um identificador único (por exemplo, um hash do conteúdo e da data), sem caráter de sequência previsível.
3. **Somente extensões de imagem são permitidas** na pasta de uploads. Um arquivo `.php`, `.phtml`, `.cgi` ou qualquer extensão executável deve ser recusado imediatamente.
4. **Bloquear execução de scripts na pasta de uploads** por `.htaccess` específico nessa pasta, negando a execução de qualquer tipo interpretável (PHP, Perl, CGI). Também adicionar o cabeçalho `X-Content-Type-Options: nosniff` nas respostas de imagem.
5. **Apenas o administrador** pode enviar, substituir ou remover imagens.
6. **Imagens são de leitura pública** por natureza do cardápio; não é necessário autenticação para visualizá-las.

### 21.4 Comportamento quando a imagem não existe

Quando a imagem referenciada não for encontrada no sistema de arquivos, a aplicação exibe uma imagem padrão do projeto (placeholder) em vez de um link quebrado. Isso se aplica a produtos, banners e às imagens da loja.

### 21.5 Exclusão e substituição de imagem

- Ao substituir a imagem de um produto ou de um banner, o arquivo antigo é excluído do disco.
- A exclusão lógica do produto ou do banner **não exclui o arquivo de imagem do disco** imediatamente, para preservar a possibilidade de restauração. A limpeza de arquivos órfãos é manual, pelo responsável técnico.

### 21.6 Restrições da hospedagem compartilhada

O sistema deve verificar e tratar graciosamente as limitações de `upload_max_filesize` e `max_file_uploads` do servidor. Quando o arquivo for rejeitado pelo PHP antes de chegar ao código da aplicação, a mensagem exibida deve ser clara ("O arquivo é muito grande para ser enviado") e o evento deve ser registrado no log de erros.

---

## 22. Relatórios, Consultas e Exportações

### 22.1 Relatórios disponíveis

**Dashboard do dia (A02)**
- Acesso: administrador.
- Exibe: pedidos novos (recebido), em preparo, saídos para entrega, concluídos no dia, faturamento do dia, pagamentos pendentes e pedidos não impressos.
- Filtro implícito: data atual, calculada pelo PHP no fuso da aplicação (seção 20.3).
- Base de data: indicadores de fila por `criado_em`; **concluídos no dia e faturamento do dia por `concluido_em`**, conforme a tabela da tela A02.
- Índices de suporte: `pedidos (criado_em)`, `pedidos (status, criado_em)`, `pedidos (concluido_em)`.

**Painel de pedidos (A03)**
- Acesso: administrador.
- Filtros opcionais: status, período (data inicial e final), cliente.
- Exibe: listagem de pedidos com campos relevantes, total e contagem.

**Histórico de pedidos do cliente (T14)**
- Acesso: cliente autenticado (apenas os próprios pedidos).
- Filtros opcionais: status, período.

**Consulta de clientes (A14 e A15)**
- Acesso: administrador.
- Filtros: nome, e-mail, telefone.
- Detalhe inclui o histórico de pedidos do cliente.

**Relatório de faturamento (A13)**
- Acesso: administrador.
- Filtro obrigatório: período (data inicial e data final).
- Exibe: total de vendas (pedidos concluídos), total de despesas, resultado, ticket médio, divisão entre pagamento confirmado e pendente.
- Regra: vendas computadas pela data de conclusão do pedido (`concluido_em`), não pela data de criação.

**Avaliações recebidas (A16)**
- Acesso: administrador.
- Filtros opcionais: período, nota mínima/máxima.

**Consulta de logs (A20)**
- Acesso: administrador.
- Filtros: período e nível (log de erros) ou tipo de evento (log de segurança).

### 22.2 Exportações

**Não existem exportações na primeira versão.** Todos os relatórios são exibidos apenas em tela.

---

## 23. APIs e Integrações Externas

**Não existem APIs públicas, endpoints externos, webhooks ou integrações com serviços de terceiros na primeira versão.**

O sistema não expõe serviços a terceiros e não consome APIs externas.

**WhatsApp:** o contato com o WhatsApp acontece exclusivamente pela abertura de um link no formato `https://wa.me/{numero}?text={mensagem_codificada}`, que abre o aplicativo no dispositivo do usuário. **Isso não é uma integração entre sistemas.** Nenhum dado é enviado a servidores externos pelo sistema.

**Envio de e-mail:** o único e-mail enviado pelo sistema é o de recuperação de senha. Ele usa a **função nativa `mail()` do PHP**, que entrega a mensagem pelo agente de envio da própria hospedagem. Não é uma integração com terceiros e não há comunicação entre sistemas.

Regras de implementação do envio:

- O remetente vem das constantes `MAIL_FROM` e `MAIL_FROM_NAME` do arquivo de configuração. Em produção, `MAIL_FROM` **deve** usar um domínio da própria hospedagem, sob pena de a mensagem ser recusada ou marcada como spam.
- Os cabeçalhos são montados pela aplicação, no mínimo: `From`, `Reply-To`, `MIME-Version: 1.0`, `Content-Type: text/html; charset=UTF-8` e `Content-Transfer-Encoding: 8bit`.
- O assunto é codificado para UTF-8 antes do envio, para não corromper acentuação.
- Nenhum dado vindo do usuário entra em cabeçalho de e-mail sem validação. O endereço de destino é lido do banco, nunca do formulário, e passa por `filter_var` com `FILTER_VALIDATE_EMAIL` antes do envio, prevenindo injeção de cabeçalho.
- O retorno de `mail()` é verificado. Quando o envio falhar, o erro vai para o log de erros com o identificador do usuário, e o usuário continua vendo a mesma mensagem genérica da seção 12 (tela T07), sem saber se a conta existe ou se o envio falhou.
- **As constantes `SMTP_*` do arquivo de configuração não são usadas na primeira versão.** Ficam registradas como reserva, para o caso de a hospedagem passar a exigir SMTP autenticado. Se isso acontecer, a decisão de adotar uma biblioteca de envio precisa ser tomada explicitamente, pois hoje o projeto proíbe bibliotecas externas (seção 3.2).

---

## 24. Segurança Funcional

### 24.1 Proteção de rotas e ações

- Toda rota protegida verifica sessão válida e perfil antes de qualquer processamento.
- Toda ação sobre um registro do cliente verifica a propriedade: o identificador na URL deve pertencer ao usuário da sessão.
- Nenhuma verificação de permissão acontece apenas no front-end.

### 24.2 Proteção contra envio de formulário forjado (CSRF)

- Todo formulário que altera dados inclui um token CSRF gerado na sessão.
- O servidor valida o token antes de processar qualquer alteração.
- Requisições AJAX que alteram dados também devem enviar o token CSRF no cabeçalho ou no corpo da requisição.

### 24.3 Injeção SQL

- Todas as consultas ao banco de dados usam PDO com parâmetros nomeados.
- Nenhuma variável é interpolada em strings SQL.

### 24.4 XSS

- Todo conteúdo enviado pelo usuário e exibido em tela passa por `htmlspecialchars` com `ENT_QUOTES | ENT_HTML5`.
- Atenção especial para observações de pedido e comentários de avaliação, que são texto livre e aparecem em telas de alta visibilidade (painel, comanda).

### 24.5 Dados sensíveis

- Senhas nunca são armazenadas em texto legível.
- O token de recuperação de senha nunca é armazenado em texto legível.
- Logs nunca registram senhas, tokens ou dados de cartão.
- Mensagens de erro exibidas ao usuário nunca contêm caminhos de arquivo, nomes de tabela, detalhes de SQL ou rastreamento de pilha.

### 24.6 Proteção de uploads

- Validação do tipo real do arquivo antes de qualquer processamento.
- Nome do arquivo gerado pelo sistema, descartando o nome original.
- `.htaccess` na pasta de uploads bloqueia execução de scripts.
- Formatos fora da lista de aceitos são recusados imediatamente.

### 24.7 Proteção de arquivos internos

- Toda pasta interna tem um `.htaccess` negando o acesso direto.
- Todo arquivo PHP interno verifica a constante `APP_INICIADA` como primeira instrução executável.
- Nenhum caminho interno é exposto em links, redirecionamentos ou mensagens.

### 24.8 Cabeçalhos HTTP de segurança

A aplicação deve emitir os seguintes cabeçalhos em todas as respostas:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`

### 24.9 Revisão de segurança recomendada

Antes de publicar em produção, revisar:

1. Proteção de todas as pastas internas.
2. Funcionamento do bloqueio por tentativas de login.
3. Funcionamento do CSRF em todos os formulários de alteração.
4. Funcionamento do escape de conteúdo em observações e avaliações.
5. Validação do tipo real de arquivo no upload.
6. Verificação de propriedade de registro nas ações do cliente (troca de identificador na URL).
7. Funcionamento do bloqueio de cliente (sessão encerrada na próxima requisição).
8. Nenhuma mensagem de erro exibe detalhe técnico.
9. Arquivo `config/config.php` não versionado e não acessível pela web.
10. Cabeçalhos HTTP de segurança presentes.

---

## 25. Organização Sugerida da Implementação

A implementação deve ser feita em etapas pequenas e progressivas, em que cada etapa termina em algo verificável no navegador antes de a seguinte começar. O ambiente de desenvolvimento é o XAMPP, com o projeto dentro de `htdocs/SistemaDelivery/`.

### Etapa 0 — Obtenção dos insumos externos

Antes de escrever código, obter e colocar no projeto os arquivos que o FSD exige e que ainda não existem, conforme `docs/INSUMOS.md`:

- Bootstrap (CSS e JS minificados) em `assets/vendor/bootstrap/`.
- Bootstrap Icons (CSS e fontes `.woff2`/`.woff`) em `assets/vendor/bootstrap-icons/`, com os caminhos do CSS ajustados para apontar apenas para arquivos locais.
- Plus Jakarta Sans e Work Sans em `.woff2` dentro de `assets/fonts/`, nos pesos usados pelo design (Jakarta 600/700/800; Work Sans 400/500/600).
- Imagem placeholder para produto e banner sem foto, em `assets/img/`.

**Verificação:** nenhuma referência a `cdn.tailwindcss.com`, `fonts.googleapis.com`, `fonts.gstatic.com` ou qualquer host externo em nenhum arquivo do projeto. Com a internet desligada, as fontes e os ícones continuam carregando.

### Etapa 1 — Estrutura base

Criar o `[Diretório do Projeto - Repositório]` com a estrutura de pastas da seção 5.2. Criar o `index.php` definindo `APP_INICIADA`, incluindo o arquivo de configuração e chamando `date_default_timezone_set(APP_TIMEZONE)` antes de qualquer outra inicialização (seção 20.3). Criar `config/config.exemplo.php` e `config/config.php` (não versionado) com os dados locais. Criar `.htaccess` na raiz para o roteamento básico. Criar `.htaccess` em cada pasta interna para bloqueio. Criar o verificador de `APP_INICIADA` nas pastas internas.

**Verificação:** acessar as pastas internas pelo navegador (`config/`, `app/`, `database/`, `storage/`, `docs/`) e confirmar que todas resultam em 404. Confirmar que `date('T')` na aplicação devolve o fuso configurado, e não o do servidor.

### Etapa 2 — Banco de dados e migrations

Criar o script executor de migrations `database/migrar.php` com verificação de linha de comando. Criar a migration da tabela `migrations`. Executar pela linha de comando (`php database/migrar.php`) e verificar que a tabela foi criada no MySQL. Criar as migrations restantes na ordem da seção 11.4 e executá-las.

**Verificação:** todas as tabelas criadas corretamente, sem erros. Executar novamente e confirmar que nada é reexecutado. Executar `php database/migrar.php exportar-sql` e confirmar que o arquivo gerado, importado num banco vazio, produz a mesma estrutura e já marca as migrations como aplicadas.

### Etapa 3 — Infraestrutura MVC e roteamento

Criar o Roteador, o Controller base, o Model base, a classe de banco (`Banco.php` com PDO), o sistema de views e o layout base. Criar as rotas públicas básicas (home e cardápio vazio).

**Verificação:** a home abre sem erros.

### Etapa 4 — Autenticação

Implementar cadastro de cliente, login, logout, recuperação de senha, verificação de sessão e bloqueio por tentativas. Criar o seed do administrador inicial. Implementar a proteção de rotas.

**Verificação:** cadastro e login funcionando; rotas protegidas redirecionando corretamente; senha provisória forçando a troca; e-mail de recuperação saindo pela função `mail()` com acentuação correta e link válido.

### Etapa 5 — Cardápio e produtos

Criar a gestão de categorias, produtos e adicionais na área administrativa. Criar o upload de imagens. Exibir o cardápio para o visitante.

**Verificação:** administrador cadastra produto com imagem e adicionais; cardápio exibe o produto corretamente.

### Etapa 6 — Carrinho, checkout e pedido

Implementar o carrinho na sessão, o checkout com todas as validações do servidor (horário, valor mínimo, taxa, disponibilidade, preço recalculado) e a gravação transacional do pedido.

**Verificação:** pedido finalizado com sucesso; pedido bloqueado fora do horário; valor mínimo verificado; taxa correta aplicada.

### Etapa 7 — Painel administrativo de pedidos

Implementar o painel de pedidos com a verificação periódica de novos pedidos, a view da comanda, a impressão automática, a reimpressão manual e o avanço de status.

**Verificação:** novo pedido detectado pelo painel; comanda impressa; status avançado corretamente; transições inválidas bloqueadas.

### Etapa 8 — Cancelamento, confirmação de pagamento e WhatsApp

Implementar o cancelamento por cliente (somente em "Recebido") e por administrador, a confirmação de pagamento e o botão de WhatsApp com mensagem pré-preenchida.

**Verificação:** cancelamento funcionando com as regras corretas; pagamento confirmado; link do WhatsApp abrindo com a mensagem correta.

### Etapa 9 — Promoções e banners

Implementar o carrossel de banners na home e o preço promocional no cardápio.

**Verificação:** banner ativo exibido na home; produto com promoção mostrando os dois valores.

### Etapa 10 — Meus pedidos, avaliação e perfil do cliente

Implementar a tela de pedidos do cliente, o detalhe do pedido com acompanhamento de status, a avaliação e a edição dos próprios dados e endereços.

**Verificação:** cliente vê apenas os próprios pedidos; avaliação gravada e visível apenas ao administrador.

### Etapa 11 — Estoque, financeiro e faturamento

Implementar o controle manual de estoque, o registro de despesas e categorias de despesa e o relatório de faturamento.

**Verificação:** despesa registrada; relatório exibindo totais corretos para o período.

### Etapa 12 — Clientes e avaliações (área administrativa)

Implementar a listagem de clientes, o detalhe com histórico, o bloqueio/desbloqueio e a tela de avaliações.

**Verificação:** cliente bloqueado impedido de acessar o sistema; sessão encerrada na próxima requisição.

### Etapa 13 — Taxas, horários e configurações

Implementar a tabela de taxas de entrega, o horário de funcionamento e a tela de configurações com os campos da seção 20.

**Verificação:** configurações salvas e lidas corretamente; horário funcionando no checkout.

### Etapa 14 — Logs

Implementar o handler de erros, o log de erros em banco com contingência em arquivo, o log de segurança e a tela de consulta de logs.

**Verificação:** erro forçado registrado no banco; banco desativado e erro registrado no arquivo de contingência; eventos de segurança aparecendo no log.

### Etapa 15 — Revisão de segurança

Executar a lista da seção 24.9 item a item. Corrigir todas as falhas encontradas.

**Verificação:** todas as proteções funcionando.

### Etapa 16 — Revisão de qualidade e compatibilidade

Testar o sistema completo no Firefox e no Chrome em desktop e celular. Verificar responsividade do painel e da área do cliente. Confirmar adesão ao `docs/DESIGN.md`. Revisar mensagens ao usuário. Remover código de depuração.

**Verificação:** sistema funcionando sem erro visível em todos os cenários testados.

### Etapa 17 — Preparação para o deploy

Configurar o `config/config.php` para o ambiente de produção (credenciais reais, `APP_ENV = 'producao'`, `APP_DEBUG = false`, `APP_URL` correto, `APP_TIMEZONE` confirmado, `MAIL_FROM` com domínio da própria hospedagem). Confirmar que o arquivo não está versionado. Confirmar que os cabeçalhos de segurança estão presentes. Verificar os limites de upload e tempo de execução da hospedagem.

Criar a estrutura do banco em produção por um dos dois caminhos, conforme a hospedagem oferecer:

- **Com linha de comando disponível:** `php database/migrar.php aplicar`.
- **Sem linha de comando:** gerar o arquivo localmente com `php database/migrar.php exportar-sql` e importá-lo pelo phpMyAdmin da hospedagem, conforme a seção 11.4.

**Verificação:** sistema funcionando no ambiente de produção com todas as proteções ativas.

---

## 26. Critérios de Aceitação Técnica e Funcional

O sistema é considerado pronto quando **todos** os critérios abaixo forem satisfeitos:

**Funcionalidades**
- [ ] Cadastro, login, logout e recuperação de senha funcionando para cliente e administrador.
- [ ] Cardápio público exibindo produtos, categorias e preços promocionais corretamente.
- [ ] Carrinho com recálculo de preço pelo servidor na exibição.
- [ ] Checkout com todas as validações no servidor: horário, valor mínimo, taxa, disponibilidade.
- [ ] Pedido gravado em transação única, sem dado enviado pelo navegador nos preços.
- [ ] Fluxo de status seguindo a máquina de estados definida; transições inválidas rejeitadas.
- [ ] Cancelamento respeitando as regras por perfil e por status.
- [ ] Confirmação de pagamento exclusiva do administrador, sem automação.
- [ ] Impressão automática da comanda ao detectar pedidos novos no painel.
- [ ] Reimpressão manual sempre disponível.
- [ ] Botão de WhatsApp com mensagem pré-preenchida; sem envio automático.
- [ ] Avaliação visível apenas ao administrador.
- [ ] Estoque manual, sem qualquer vínculo com produtos ou pedidos.
- [ ] Relatório de faturamento com cálculo correto (pedidos concluídos, pela data de conclusão).
- [ ] Dashboard com dados do dia em consultas otimizadas, e faturamento do dia idêntico ao do relatório filtrado pelo mesmo dia.
- [ ] Cada adicional entrando no máximo uma vez por item do pedido.
- [ ] Bloqueio de cliente impedindo autenticação e pedidos.
- [ ] Configurações alteráveis pelo administrador; lidas de forma consistente por toda a aplicação.
- [ ] Banners em carrossel com ordem definida pelo administrador.
- [ ] Taxa de entrega correta por bairro; zero para retirada no local.
- [ ] Horário de funcionamento bloqueando pedidos fora do intervalo.

**Arquitetura e qualidade**
- [ ] Estrutura MVC mantida: sem SQL em views, sem HTML em controllers, sem regra de negócio duplicada entre as áreas.
- [ ] Estrutura de pastas baseada no `[Diretório do Projeto - Repositório]`, sem dependência de nome fixo de pasta pública.
- [ ] `config/config.php` criado, protegido e não versionado. Sem uso de `.env`.
- [ ] Bootstrap, Bootstrap Icons e fontes servidos localmente, sem CDN. Nenhuma referência a host externo em nenhum arquivo.
- [ ] Fuso horário definido pela aplicação; nenhuma data gravada por função de data do MySQL.
- [ ] E-mail de recuperação enviado pela função nativa `mail()`, sem biblioteca externa.
- [ ] Sistema funcionando corretamente em subpasta (não apenas na raiz do domínio).
- [ ] URL base dinâmica, sem caminhos fixos de ambiente no código.
- [ ] Imutabilidade histórica do pedido: cópias de nome, preço, endereço e adicionais preservadas.

**Banco de dados**
- [ ] Todas as tabelas criadas pelas migrations, sem intervenção manual.
- [ ] Migrations não reexecutadas quando já aplicadas.
- [ ] Migrations não acessíveis pelo navegador.
- [ ] Execução de migrations exclusivamente por linha de comando.
- [ ] Comando `exportar-sql` gerando arquivo que recria a estrutura completa e registra as migrations como aplicadas.
- [ ] Unicidade global de e-mail e de bairro + cidade + UF garantida por índice `UNIQUE`.
- [ ] Índices criados para todas as consultas críticas listadas na seção 11.5.
- [ ] Soft delete aplicado nas entidades corretas; listagens filtrando `excluido_em IS NULL`.
- [ ] Campos de auditoria preenchidos automaticamente, sem dependência do formulário.

**Segurança**
- [ ] CSRF verificado em todos os formulários e ações que alteram dados.
- [ ] Escape de conteúdo do usuário em todas as exibições.
- [ ] Consultas ao banco exclusivamente por PDO com parâmetros nomeados.
- [ ] Nenhuma mensagem de erro exibe detalhe técnico.
- [ ] Validação do tipo real do arquivo em todos os uploads.
- [ ] Nome de arquivo de upload gerado pelo sistema.
- [ ] Execução de scripts bloqueada na pasta de uploads.
- [ ] Pastas internas protegidas por `.htaccess` e por verificação em código.
- [ ] Bloqueio por tentativas de login funcionando.
- [ ] Token de recuperação de senha com expiração e uso único.
- [ ] Verificação de propriedade de registro nas ações do cliente.
- [ ] Cabeçalhos HTTP de segurança presentes.

**Logs**
- [ ] Log de erros gravando no banco com todos os campos definidos.
- [ ] Log de contingência em arquivo funcionando quando o banco está indisponível.
- [ ] Log de segurança gravando todos os eventos da lista fechada na seção 19.2.
- [ ] Tela de consulta de logs acessível apenas ao administrador.

**Visual e UX**
- [ ] Design aderente ao `docs/DESIGN.md`: tokens de cor do cabeçalho YAML, tipografia local, espaçamento, raios (12px / 24px / 999px) e componentes.
- [ ] Indicadores de status usando os tokens do bloco `status`, sempre acompanhados do texto do status.
- [ ] Ícones vindos do Bootstrap Icons local; nenhum ícone carregado de CDN.
- [ ] Responsividade verificada no painel e na área do cliente em tela estreita.
- [ ] Todos os estados de tela implementados: carregando, vazio, sucesso, erro, sem permissão.
- [ ] Comanda formatada corretamente para o papel configurado.

**Ausências**
- [ ] Nenhuma funcionalidade da seção 7 foi implementada.
- [ ] Nenhuma API pública ou rota de acesso externo foi criada.
- [ ] Nenhuma exportação de dados foi implementada.

---

## 27. Pontos Pendentes e Decisões Futuras

As decisões abaixo não bloqueiam a implementação e foram classificadas como melhorias futuras:

1. **Nome definitivo do sistema.** ~~Pendente.~~ **Resolvido na v1.2:** o nome adotado é **Devorandos**, definido como valor padrão da configuração `loja.nome`. O nome continua sendo configuração e não valor fixo no código, então uma troca futura não exige alteração alguma.

2. **Edição de itens e valores de pedidos existentes.** Deliberadamente excluída da primeira versão para preservar a integridade financeira e histórica. Em versões futuras, qualquer mecanismo de correção deve registrar o estado anterior e o estado novo com autoria e data.

3. **Notificações automáticas de status.** Definidas como fora do escopo da primeira versão. Em versões futuras, o modelo de dados está preparado para essa adição.

4. **Atualização de status em tempo real para o cliente.** A tela de meus pedidos já exibe o status atual, mas sem atualização automática. Em versões futuras, polling no lado do cliente ou WebSocket podem ser avaliados conforme o ambiente de hospedagem evoluir.

5. **Programa de fidelidade.** Fora do escopo. O histórico de pedidos por cliente já fornece a base de dados necessária para uma implementação futura.

6. **Rotação automática de arquivos de log.** Na primeira versão, o responsável técnico gerencia os arquivos manualmente. Em versões futuras, uma rotina de arquivamento ou limpeza pode ser adicionada.

7. **Limpeza de imagens órfãs.** Imagens de produtos e banners excluídos logicamente permanecem no disco. Uma rotina de limpeza pode ser implementada em versões futuras.

8. **Categorias de despesa: lista fixa ou gerenciável.** O sistema adota categorias gerenciáveis pelo administrador, conforme decisão de padrão adotado. Se a operação preferir uma lista fixa, o modelo já permite isso sem alteração estrutural.

9. **Programa de fidelidade.** Os insumos visuais existem (quatro insígnias e um mockup de tela), mas o recurso permanece **fora do escopo da primeira versão**, conforme o PRD, o `DECISOES_TECNICAS.md` e a seção 7 deste documento. Quando for implementado, os níveis precisam ser definidos: as insígnias fornecidas são Bronze, Prata, Ouro e Diamante, enquanto o mockup usa Iron, Bronze, Silver e Gold. Os dois conjuntos não coincidem e a decisão fica para a etapa que aprovar o recurso.

10. **SMTP autenticado.** A primeira versão envia e-mail pela função nativa `mail()`. Se a hospedagem passar a exigir SMTP autenticado, será necessário decidir explicitamente entre adotar uma biblioteca de envio em cópia local ou escrever um cliente SMTP próprio — hoje ambos são vedados pela seção 3.2. Os parâmetros `SMTP_*` já estão previstos no arquivo de configuração.

11. **Status "Pronto para retirada".** Nos pedidos de retirada, o fluxo vai direto de `em_preparo` para `retirado`, e o cliente se orienta pelo tempo estimado. Um status intermediário avisando que o pedido está pronto para ser buscado seria útil, mas exigiria alterar a máquina de estados e ficou para uma versão futura.

12. **Editor de layout da comanda.** Foi avaliada, em 09/08/2026, a possibilidade de o administrador personalizar a comanda: reordenar blocos, ocultar blocos, escolher negrito e alinhamento por bloco. **A decisão foi não fazer** na primeira versão. Entra apenas o **tamanho da fonte** (configuração `comanda.tamanho_fonte_px`), junto da largura do papel que já existia.

    Registros dessa análise, para quem retomar o assunto:

    - **Posicionamento livre não é possível.** A comanda térmica é um fluxo de texto vertical numa tira estreita; não há canvas, coordenadas nem colunas. O que seria controlável é ordem, visibilidade, tamanho, negrito e alinhamento — nada além disso.
    - **Ocultar blocos conflita com a seção 5.3.** Aquela seção define o conteúdo **obrigatório** da comanda. Um editor que permitisse ocultá-los deixaria o sistema produzir comanda fora da própria especificação. Se um dia isso for aprovado, a seção 5.3 precisa ser alterada junto, definindo qual é o piso que nunca pode sumir.
    - **A comanda é crítica na operação.** Qualquer editor precisa nascer com pré-visualização e com restauração dos valores padrão, para um layout ruim não parar a cozinha no meio do movimento.

Não foram identificadas pendências que impeçam o início da codificação com base neste FSD.

---

## 28. Conclusão

Este FSD está pronto para orientar a implementação do sistema **Devorandos** por uma IA codificadora ou por um desenvolvedor.

O documento consolida todas as decisões funcionais e técnicas necessárias, incluindo escopo, regras de negócio, modelo de dados, migrations, telas, fluxos, validações, autenticação, controle de acesso, auditoria, soft delete, logs, uploads, configurações, segurança e organização da implementação. **Nenhum outro documento de entrada (PRD, decisões técnicas ou histórico de conversa) é necessário para iniciar a codificação.**

**Documentos a serem entregues à IA codificadora:**

| Documento | Localização | Conteúdo |
|---|---|---|
| `docs/FSD.md` | Este documento | Especificação funcional e técnica completa |
| `docs/DESIGN.md` | Fornecido pelo projeto | Tokens visuais, tipografia, componentes, tokens de status e layout |
| `docs/INSUMOS.md` | Fornecido pelo projeto | Inventário dos insumos e lista dos que ainda faltam obter |

O `docs/DESIGN.md` deve ser lido pela IA codificadora antes de implementar qualquer tela, especialmente para aplicar corretamente os tokens de cor do cabeçalho YAML, as famílias tipográficas locais, a escala de espaçamento, os raios de borda e a especificação dos componentes (botões, cards, chips, inputs, bottom sheets e status indicators).

A implementação deve seguir a ordem de etapas da seção 25, garantindo que cada etapa seja verificável antes de a próxima começar.


---

## 28. Aplicativo instalavel no celular (ACRESCIMO POSTERIOR)

> **Esta secao nao fazia parte da especificacao original.** Foi acrescentada em
> 12/08/2026, a pedido do usuario, depois de as Fases 1 a 17 estarem
> concluidas. Fica registrada aqui para que ninguem encontre `sw.js` e
> `manifesto` no repositorio sem saber de onde sairam.

### 28.1 O que e

O site passa a poder ser **instalado na tela inicial do celular**, abrindo em
janela propria, sem a barra de enderecos do navegador. Nao e aplicativo de
loja: e o proprio site, instalado pelo navegador.

### 28.2 O que foi construido

| Peca | Onde | Papel |
|---|---|---|
| Manifesto | rota `manifesto`, `AplicativoControlador` | Nome, icones, cores e endereco inicial |
| Trabalhador de servico | `sw.js`, na raiz | Exigencia do navegador para permitir a instalacao |
| Convite | `assets/js/instalar-app.js` | A faixa que oferece a instalacao ao cliente |
| Icones | `assets/img/icone-192.png` e `icone-512.png` | Icone na tela inicial |

**O manifesto e ROTA, nao arquivo.** Dois motivos: o `.htaccess` bloqueia
`.json` (secao 5.3, item 5), e os enderecos dentro dele precisam sair de
`url()` para o sistema continuar funcionando em subpasta (secoes 4.1 e 5.5).

**O `sw.js` e arquivo fisico na RAIZ.** O alcance de um trabalhador de servico
e a pasta de onde ele e servido: vindo de uma rota, ele nao controlaria o site
inteiro.

### 28.3 O que o aplicativo NAO faz

Lista fechada, na mesma linha da secao 7:

- **Nao guarda paginas em cache.** Num sistema de pedidos, servir tela velha e
  pior que nao servir: o cliente veria preco antigo, produto esgotado como
  disponivel ou o status errado do pedido. So folha de estilo, icone e fonte
  entram em cache.
- **Nao envia notificacao.** Nem push, nem local.
- **Nao sincroniza em segundo plano.** Coerente com a secao 3.2, que proibe
  processo em segundo plano.
- **Nao funciona sem conexao.** Sem internet aparece um aviso curto, nao a
  loja. Fazer pedido exige servidor.
- **Nao substitui o site.** Quem nao instalar usa o site normalmente, sem
  perder nada.

### 28.4 Regras do convite

- Aparece **somente no celular**. No computador nao faz sentido.
- **Nao depende do navegador oferecer.** O Chrome tem criterios proprios e
  pode nao disparar o evento de instalacao; o iPhone nunca dispara. Nesses
  casos o convite ensina o caminho manual. Depender so do evento significa nao
  mostrar nada — foi o defeito da primeira versao.
- Sai da tela por **7 dias** quando dispensado, e para sempre depois de
  instalado.
- Nunca aparece na area administrativa.

### 28.5 Redirecionamento para HTTPS

Entrou junto, no `.htaccess` da raiz. Duas condicoes sao exigidas ao mesmo
tempo:

- `%{HTTPS}` diferente de `on`
- `X-Forwarded-Proto` diferente de `https`

Em hospedagem compartilhada o certificado costuma terminar num servidor
intermediario, e o Apache de tras enxerga a requisicao como comum. Olhar so
`%{HTTPS}` criaria **laco infinito de redirecionamento**.

O `localhost` e o `127.0.0.1` ficam de fora: em desenvolvimento nao ha
certificado, e a regra mandaria o XAMPP para um `https` que nao existe.