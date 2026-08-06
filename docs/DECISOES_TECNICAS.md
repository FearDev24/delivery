# DECISÕES TÉCNICAS DO PROJETO

Sistema: **DeliveryFácil** (nome provisório)
Etapa: decisões técnicas — documento preparatório para a criação do FSD.

---

## 1. Documentos recebidos

- **`PRD.md`** — recebido (arquivo enviado como `PRD-Sistema-Delivery.md`). Documento completo, com 16 seções, escopo funcional detalhado, regras de negócio, fluxos, histórias de usuário, critérios de aceitação e uma seção própria de pendências.
- **`DESIGN.md`** — recebido. Design system nomeado "Velocity Delivery", com tokens de cor, tipografia (Plus Jakarta Sans + Work Sans), escala de espaçamento de 8px, raios de borda, elevação e especificação de componentes.

**Observações relevantes sobre os documentos:**

1. **Conflito interno do PRD.** A seção 6 (Funcionalidades Fora de Escopo) lista log de auditoria e log de erros como fora da primeira versão. A seção 15 (Pontos Pendentes) lista os mesmos itens como pendentes de decisão. O conflito foi resolvido nesta etapa: auditoria e logs **entram** na v1. O PRD deve ser atualizado para deixar de se contradizer com o FSD.

2. **Divergência entre PRD e DESIGN quanto a imagens.** O DESIGN foi construído sobre hierarquia "content-first", com a fotografia do produto como elemento principal e proporção de card favorecendo a imagem. O PRD, na seção 8, define os campos do produto sem qualquer campo de imagem. Resolvido nesta etapa: haverá upload de imagens.

3. **Inconsistência interna do DESIGN.** O cabeçalho YAML define a cor primária como `#bb001b` e a variante `primary-container` como `#e6182a`. O texto descritivo do mesmo documento afirma que a cor primária é `#EA1D2C`. Também há divergência de fundo: o YAML usa `#fbf9f8` e o texto afirma branco puro `#ffffff`. O FSD deve adotar **o cabeçalho YAML como fonte oficial dos tokens**, por ser a parte estruturada e diretamente aplicável em CSS, tratando o texto como descrição de intenção.

4. **Divergência de nome.** O PRD chama o sistema de "DeliveryFácil"; o DESIGN chama de "Velocity Delivery". O PRD declara explicitamente que o nome é provisório. O nome definitivo não é decisão técnica e não bloqueia o FSD.

5. **Ausência de fonte offline.** O DESIGN especifica duas fontes do Google Fonts. Como a stack determina Bootstrap **local**, o FSD deve tratar as fontes com o mesmo critério e prever hospedagem local dos arquivos, evitando dependência externa em produção.

---

## 2. Identificação do sistema

**Nome:** DeliveryFácil (provisório).

**Objetivo principal:** unificar, em um único sistema web, a gestão operacional e financeira de uma empresa de delivery de lanches e a experiência de compra do cliente, do pedido até a entrega.

**Público usuário:** administrador (dono ou gestor de uma única lancheria) e clientes finais que fazem pedidos.

**Contexto de uso:** o administrador utiliza o painel diariamente, em computador e celular, dentro da loja. O cliente utiliza majoritariamente pelo celular. A operação é de uma única loja, sem filiais, franquias ou múltiplas unidades.

**Resumo funcional:** cadastro e login de cliente; cardápio por categorias com adicionais pagos e disponibilidade controlada; promoções por banner e por preço promocional; carrinho com observações por item e geral; múltiplos endereços de entrega; entrega ou retirada no local; taxa fixa por bairro; valor mínimo de pedido; bloqueio por horário de funcionamento; impressão automática de comanda; fluxo de status do pedido com regras de cancelamento por perfil; controle manual de estoque; despesas por categoria; relatório de faturamento por período; gestão e bloqueio de clientes; avaliação de pedido visível apenas ao administrador; e dashboard de resumo diário.

---

## 3. Decisões técnicas confirmadas

### Stack
- PHP puro, sem framework.
- MySQL como banco de dados.
- HTML, CSS e JavaScript puro no front-end.
- Bootstrap em cópia local, sem CDN.
- Fontes do design system hospedadas localmente.

### Ambientes
- Desenvolvimento local em XAMPP (Apache, PHP e MySQL).
- Sem ambiente de homologação na primeira versão.
- Teste local obrigatório antes de qualquer publicação.
- Produção em hospedagem compartilhada com PHP e MySQL na Hostnet.
- O deploy será tratado em etapa própria do fluxo, fora deste documento.

### Arquitetura
- Organização inspirada em MVC, implementada manualmente.
- Separação obrigatória entre acesso a dados, regra de negócio e HTML.

### Autenticação
- Autenticação por e-mail e senha.
- Recuperação de senha confirmada no PRD, com envio por e-mail. O FSD deverá definir o uso de SMTP da hospedagem e token de redefinição com expiração e uso único.
- Senhas armazenadas com hash, nunca em texto legível.

### Usuários e permissões
- Dois perfis: administrador e cliente.
- Controle de acesso por perfil (RBAC simples, sem perfis customizáveis pelo usuário final).
- Cliente bloqueado pelo administrador não pode acessar o sistema nem realizar pedidos.

### Auditoria
- Auditoria básica nos registros principais: quem criou, quando criou, quem alterou e quando alterou.

### Soft delete
- Exclusão lógica nos cadastros principais.
- Exclusão definitiva apenas quando explicitamente confirmada, caso a caso, no FSD.

### Logs
- Log de erros técnico confirmado.
- Log de segurança confirmado.

### Configurações
- Sistema terá área de configurações administrativas, com o conjunto definido na seção 7 deste documento.

### Uploads
- Upload de imagens confirmado em três usos: foto de produto, imagem de banner e imagem do QR Code do Pix.

### Pagamento
- O sistema não processa pagamento. Ele registra a forma escolhida e a situação de pagamento.
- Chave Pix e imagem do QR Code cadastradas pelo administrador nas configurações e exibidas ao cliente na confirmação do pedido.
- Após pagar, o cliente aciona um botão que abre o WhatsApp da loja com mensagem previamente preenchida contendo os dados do pedido, para enviar o comprovante.
- O administrador confere o comprovante fora do sistema e registra a confirmação do pagamento dentro do sistema, na tela do pedido.

### Impressão de comanda
- A impressão automática ocorre pelo navegador, a partir do painel de pedidos aberto no computador da loja.
- O painel consulta periodicamente o servidor em busca de pedidos novos e dispara a impressão da comanda automaticamente.
- Depende de o computador da loja estar ligado, com o painel aberto e o navegador configurado para impressão silenciosa.
- Reimpressão manual mantida como contingência.

### Exportações
- Não haverá exportação de dados na primeira versão. Relatórios apenas em tela.

### APIs e integrações
- Não haverá API própria nem integração externa.
- O WhatsApp é utilizado apenas como link de abertura do aplicativo com mensagem pré-preenchida, sem comunicação entre sistemas.

### Segurança
- Todas as regras críticas devem ser validadas no servidor, nunca apenas no navegador: horário de funcionamento, valor mínimo, taxa de entrega, preço do item, permissão de cancelamento por status e propriedade do registro.
- O cliente só pode acessar os próprios pedidos, endereços e dados.
- Proteção contra envio de formulário forjado, controle de sessão e limite de tentativas de login.

### Desempenho
- A consulta periódica de novos pedidos rodará continuamente durante o expediente em hospedagem compartilhada, e é o ponto de maior atenção de desempenho do sistema.

### Fora de escopo técnico
- Sem tempo real por WebSocket ou tecnologia equivalente.
- Sem processos em segundo plano, filas ou tarefas agendadas.
- Sem agente ou software instalado no computador da loja.
- Sem múltiplas lojas ou multiempresa.

---

## 4. Decisões adotadas por padrão

Foram adotadas por padrão, por não haver preferência declarada:

- **Granularidade do estoque:** tela própria de estoque, com itens e quantidade atualizados manualmente, sem qualquer vínculo automático com produtos ou pedidos.
- **Banners de promoção:** vários banners podem permanecer ativos simultaneamente, exibidos em carrossel, com ordem definida pelo administrador, ativados e desativados manualmente, sem expiração automática.

As demais decisões de stack, ambientes e arquitetura foram confirmadas explicitamente, ainda que coincidam com os padrões previstos para esta etapa.

---

## 5. Stack e ambientes

- **Linguagem de servidor:** PHP, sem framework.
- **Banco de dados:** MySQL.
- **Interface:** HTML, CSS e JavaScript puro.
- **Bibliotecas:** Bootstrap local; fontes Plus Jakarta Sans e Work Sans hospedadas localmente. Nenhuma outra biblioteca externa foi aprovada.
- **Ambiente local:** XAMPP com Apache, PHP e MySQL.
- **Ambiente de testes ou homologação:** não existirá nesta versão. O teste local é obrigatório antes de publicar.
- **Ambiente de produção:** hospedagem compartilhada Hostnet, com PHP e MySQL.
- **Observações sobre deploy:** o deploy será definido em etapa própria. O FSD deve assumir as limitações típicas de hospedagem compartilhada: ausência de acesso a portas de rede arbitrárias, ausência de processos residentes, restrição de recursos e possível limite de execução de scripts. Credenciais de banco e configurações sensíveis não podem ficar versionadas nem acessíveis pela web.

---

## 6. Arquitetura obrigatória

O sistema deverá seguir organização baseada em MVC, implementada manualmente sobre PHP puro.

- **Model:** responsável pelos dados, pelas regras ligadas aos dados e por toda comunicação com o MySQL.
- **View:** responsável pela interface exibida ao usuário, aplicando os tokens do design system.
- **Controller:** responsável por receber as ações do usuário, acionar as regras necessárias e decidir qual resposta ou tela será apresentada.

Observações de alto nível:

- Consultas SQL não devem aparecer dentro de arquivos de tela.
- Regra de negócio não deve ser escrita dentro do HTML.
- O sistema terá duas áreas de navegação distintas — pública/cliente e administrativa — que devem compartilhar a mesma camada de dados e as mesmas regras, sem duplicação de lógica.
- A estrutura de pastas será definida no FSD, não neste documento.

---

## 7. Recursos estruturais definidos

- **Autenticação:** confirmada, por e-mail e senha, com recuperação de senha por e-mail.
- **RBAC:** confirmado, com dois perfis fixos (administrador e cliente), sem gestão de perfis pelo usuário final.
- **Auditoria:** confirmada, em nível básico, nos registros principais.
- **Soft delete:** confirmado nos cadastros principais.
- **Log de erros:** confirmado, com contingência em arquivo.
- **Log de segurança:** confirmado.
- **Configurações globais:** confirmadas, contendo identidade da loja (nome e logo), horário de funcionamento, valor mínimo de pedido, tempo estimado de entrega padrão, chave Pix, imagem do QR Code, número de WhatsApp da loja, largura do papel da comanda, intervalo de verificação de novos pedidos no painel e limite de tentativas de login inválidas. A taxa de entrega por bairro fica em tela própria, por ser uma lista de registros e não um valor único.
- **Uploads e anexos:** confirmados apenas para imagens (produto, banner e QR Code do Pix).
- **Exportações:** não fazem parte da primeira versão.
- **APIs:** não fazem parte da primeira versão.
- **Integrações externas:** não fazem parte da primeira versão.

---

## 8. Perfis e permissões em nível alto

**Administrador**
- Acesso completo à área administrativa.
- Gerencia produtos, categorias, adicionais, disponibilidade e preços.
- Gerencia promoções, banners e preços promocionais.
- Visualiza, edita, cancela e atualiza o status de qualquer pedido.
- Registra a confirmação de pagamento dos pedidos.
- Reimprime comandas.
- Controla estoque manualmente.
- Registra despesas e consulta o faturamento.
- Consulta clientes e histórico, e bloqueia ou desativa clientes.
- Visualiza avaliações de pedidos.
- Altera as configurações do sistema e a tabela de taxas por bairro.
- Não pode editar diretamente os dados cadastrais de um cliente.

**Cliente**
- Cadastra-se e edita os próprios dados.
- Gerencia os próprios endereços.
- Navega no cardápio e monta pedidos.
- Escolhe entrega ou retirada, endereço e forma de pagamento.
- Acompanha status e histórico dos próprios pedidos.
- Cancela o próprio pedido apenas enquanto o status for "Recebido".
- Avalia pedidos recebidos.
- Não acessa nenhuma área administrativa nem dados de outros clientes.
- Não visualiza avaliações, que são exclusivas do administrador.

A matriz detalhada de permissões, por tela e por ação, será construída no FSD.

---

## 9. Entidades prováveis em nível alto

O FSD deverá considerar, no mínimo, as seguintes entidades:

- Usuário administrador
- Cliente
- Endereço do cliente (múltiplos por cliente, com um principal)
- Categoria de produto
- Produto
- Adicional pago (com vínculo aos produtos que o oferecem)
- Banner de promoção
- Pedido
- Item do pedido
- Adicional aplicado ao item do pedido
- Avaliação do pedido (uma por pedido, vinculada ao cliente)
- Taxa de entrega por bairro
- Item de estoque
- Despesa
- Categoria de despesa
- Configurações do sistema
- Registro de log de erros
- Registro de log de segurança

Relações evidentes que merecem atenção: um cliente possui vários endereços e vários pedidos; um pedido pertence a um cliente e possui vários itens; um item pertence a um produto e pode ter vários adicionais; um produto pertence a uma categoria.

**Alerta importante de integridade:** o pedido precisa preservar os valores praticados no momento da compra (nome do item, preço unitário, preço dos adicionais, taxa de entrega e endereço utilizado). Sem isso, uma alteração de preço, uma promoção ou uma exclusão lógica futura alteraria retroativamente pedidos antigos e o relatório de faturamento deixaria de refletir a realidade. O FSD deve tratar isso explicitamente.

Este documento não define modelo de dados, campos técnicos, chaves ou índices.

---

## 10. Módulos, telas e fluxos esperados em nível alto

O FSD deverá detalhar:

**Área pública e do cliente**
- Home com banners em carrossel e canal de contato por WhatsApp
- Cardápio por categorias, com preço original e promocional quando aplicável
- Detalhe do produto com adicionais pagos e observação do item
- Carrinho com observação geral do pedido
- Cadastro, login e recuperação de senha
- Gestão dos próprios dados e dos endereços de entrega
- Checkout, incluindo escolha entre entrega e retirada, endereço, forma de pagamento e validação de valor mínimo e horário
- Tela de confirmação do pedido, com chave Pix, QR Code e botão de envio do comprovante por WhatsApp
- Meus pedidos, com status atual e histórico
- Avaliação de pedido recebido

**Área administrativa**
- Login administrativo
- Dashboard com resumo do dia
- Painel de pedidos, com verificação periódica de novos pedidos e disparo automático da impressão
- Detalhe do pedido, com avanço de status, cancelamento, ajuste do tempo estimado, confirmação de pagamento, reimpressão e envio por WhatsApp
- Comanda em formato próprio para impressão térmica
- Produtos, categorias e adicionais
- Banners e preços promocionais
- Estoque
- Despesas e categorias de despesa
- Relatório de faturamento por período
- Clientes, com histórico e bloqueio
- Avaliações recebidas
- Taxas de entrega por bairro
- Configurações do sistema
- Consulta de logs

**Fluxos que exigem atenção especial no FSD**
- Pedido, do carrinho até a impressão da comanda
- Cancelamento, com regras diferentes por perfil e por status
- Confirmação de pagamento e seu efeito sobre o faturamento
- Comportamento do painel quando a impressão falha ou o computador estava desligado

Este documento não descreve telas em profundidade nem fluxos passo a passo.

---

## 11. Alertas para relatórios, consultas, exportações e desempenho

**Relatórios e consultas definidos**
- Faturamento por período, com total de vendas, total de despesas e resultado.
- Histórico de pedidos, do cliente e do administrador.
- Consulta de clientes com histórico de pedidos.
- Dashboard com resumo do dia.
- Avaliações de pedidos, visíveis apenas ao administrador.

**Exportações**
- Nenhuma exportação confirmada. Relatórios apenas em tela.

**Filtros importantes**
- Pedidos por status, por período e por cliente.
- Produtos por categoria e por disponibilidade.
- Despesas por período e por categoria.
- Registros excluídos logicamente devem ser excluídos de todas as listagens ativas.

**Alertas de desempenho**

1. **Verificação periódica de novos pedidos.** É o ponto mais sensível do sistema. Essa consulta rodará repetidamente durante todo o expediente, em hospedagem compartilhada. O FSD deverá definir um intervalo razoável, uma consulta enxuta que retorne o mínimo necessário para saber se há pedido novo, e o cuidado de não recarregar a listagem inteira a cada verificação.

2. **Dashboard do dia.** É a primeira tela aberta pelo administrador e agrega pedidos e valores do dia. Deve ser projetada para não varrer a tabela inteira de pedidos.

3. **Relatório de faturamento.** Agrega pedidos e despesas por intervalo de datas e tende a piorar conforme o histórico cresce.

4. **Cardápio.** É a tela mais acessada pelos clientes e cruza produtos, categorias, disponibilidade e promoções.

**Necessidade de avaliar índices**

O FSD deverá avaliar a criação de índices para as consultas críticas, considerando especialmente: data de criação do pedido, status do pedido, vínculo do pedido com o cliente, situação de pagamento, categoria e disponibilidade do produto, data e categoria da despesa, bairro na tabela de taxas, e a coluna de exclusão lógica quando ela participar de filtros frequentes.

Não devem ser criados índices indiscriminadamente. A definição final ocorre no FSD, junto ao modelo de dados. Nenhum SQL é definido nesta etapa.

---

## 12. Alertas para uploads, anexos e arquivos

**Onde será usado**
- Foto do produto, exibida no cardápio ao cliente.
- Imagem do banner de promoção, exibida na home.
- Imagem do QR Code do Pix, exibida ao cliente na confirmação do pedido.
- Logo da loja, nas configurações.

**Regras já confirmadas**
- Formatos aceitos: JPG, PNG e WebP.
- Tamanho máximo de 2 MB por arquivo.
- Apenas o administrador envia, substitui ou remove imagens.
- As imagens são de leitura pública, por natureza do cardápio.

**Cuidados de segurança que o FSD deverá detalhar**
- Validar o tipo real do arquivo, não apenas a extensão ou o tipo informado pelo navegador.
- Gerar nome de arquivo pelo próprio sistema, descartando o nome original enviado.
- Impedir a gravação de arquivos executáveis no diretório de uploads e bloquear a execução de scripts nessa pasta.
- Definir o comportamento quando uma imagem referenciada não existir mais.
- Considerar limite de tamanho e de tempo de upload da hospedagem compartilhada.

---

## 13. Alertas para logs, auditoria e segurança

**Auditoria**
- Registrar criação e alteração nos registros principais, incluindo autor e data.
- O FSD deverá definir quais entidades recebem auditoria e como o autor é identificado quando a ação parte do cliente e não do administrador.

**Log de erros**
O FSD deverá especificar:
- quais erros serão registrados;
- quais informações serão gravadas em cada registro;
- que o usuário verá sempre uma mensagem genérica e segura, sem detalhes técnicos, caminho de arquivo ou informação de banco;
- que apenas o administrador poderá consultar os logs;
- que o log será gravado em banco de dados;
- e a estratégia de contingência: quando o banco estiver indisponível, a conexão falhar ou o próprio erro impedir a gravação, o erro deve ser registrado em arquivo.

O arquivo de contingência deve ficar fora da pasta pública sempre que possível, com proteção contra acesso direto pela web. O FSD deverá também prever o crescimento do arquivo ao longo do tempo.

**Log de segurança**
Deverá registrar, no mínimo:
- tentativa de login inválida;
- acesso negado a área ou registro sem permissão;
- bloqueio por excesso de tentativas;
- bloqueio ou desbloqueio de cliente;
- cancelamento de pedido;
- exclusão ou restauração de registros importantes.

**Eventos e pontos sensíveis**
- Confirmação de pagamento, por afetar diretamente o faturamento.
- Alteração de preço e de preço promocional.
- Cancelamento de pedido por qualquer perfil.
- Alteração das configurações, especialmente chave Pix, QR Code e horário de funcionamento.

**Cuidados de segurança que o FSD deverá detalhar**
- Armazenamento de senha com hash apropriado.
- Controle de sessão, expiração e separação clara entre sessão de cliente e de administrador.
- Proteção contra envio de formulário forjado nas ações que alteram dados.
- Consultas parametrizadas em todo acesso ao banco.
- Escape de conteúdo enviado pelo usuário na exibição, com atenção às observações do pedido e aos comentários de avaliação.
- Verificação de propriedade do registro em toda ação do cliente, impedindo acesso a pedido ou endereço alheio pela simples troca de identificador na URL.
- Token de recuperação de senha com expiração e uso único.
- Bloqueio temporário após excesso de tentativas de login.
- Impedimento de acesso e de novos pedidos por cliente bloqueado.

---

## 14. Itens que não devem ser inventados

Os itens abaixo não foram aprovados e não devem aparecer no FSD:

- API própria ou endpoints públicos para uso externo.
- Qualquer integração externa, incluindo gateway de pagamento, marketplaces, emissão fiscal, Google Calendar ou envio automático de mensagens por WhatsApp.
- Processamento ou confirmação automática de pagamento Pix.
- Upload de comprovante de pagamento dentro do sistema.
- Exportação de dados em CSV, PDF ou Excel.
- Relatórios gráficos, indicadores avançados, BI ou análises preditivas.
- Notificações automáticas por push ou e-mail sobre o andamento do pedido.
- Atualização de status do pedido em tempo real para o cliente.
- Chat de atendimento dentro do sistema.
- Programa de fidelidade, pontos ou cashback.
- Cupom de desconto digitado pelo cliente.
- Recompra rápida.
- Baixa automática de estoque, alerta de estoque baixo ou qualquer vínculo automático entre estoque, produtos e pedidos.
- Tela de cozinha (KDS), PDV físico ou integração com maquininha.
- Aplicativo mobile nativo.
- Múltiplas lojas, unidades, franquias ou multiempresa.
- Agente, serviço ou software instalado no computador da loja.
- Perfis de usuário além de administrador e cliente, ou gestão de permissões customizáveis.
- Avaliação pública de produtos ou da loja exibida ao cliente.

---

## 15. Pendências não bloqueantes

1. **Nome definitivo do sistema.** O PRD usa "DeliveryFácil" e declara o nome como provisório; o DESIGN usa "Velocity Delivery". A decisão é comercial e pode ser tomada a qualquer momento, bastando que o FSD trate o nome como configuração e não como valor fixo no código.

2. **Divergência de tokens de cor no DESIGN.** Já registrada na seção 1, com critério de resolução definido: prevalece o cabeçalho YAML. Uma revisão futura do DESIGN é recomendável, mas não impede a construção do FSD.

3. **Categorias de despesa.** O PRD cita exemplos, mas não define se são uma lista fixa ou cadastráveis pelo administrador. O FSD pode adotar cadastro simples pelo administrador sem prejuízo às demais decisões.

4. **Atualização do PRD.** As decisões desta etapa que ampliam ou contrariam o PRD — auditoria e logs entrando no escopo, upload de imagens, retirada no local confirmada, redirecionamento do cliente ao WhatsApp após o pedido Pix, chave Pix e QR Code, confirmação de pagamento e tela de estoque — deveriam ser incorporadas ao PRD para manter os dois documentos coerentes. Isso não impede a criação do FSD, que já parte deste documento.

---

## 16. Pronto para o FSD

As decisões técnicas estão consolidadas e não restam lacunas essenciais em aberto. Todas as pendências listadas na seção 15 do PRD foram resolvidas nesta etapa, assim como as decisões de stack, ambientes, arquitetura, recursos estruturais, uploads, impressão e pagamento.

O próximo passo será gerar:

`docs/FSD.md`

O FSD deverá ser criado com base em:

- `PRD.md`;
- `DECISOES_TECNICAS.md`;
- `DESIGN.md`.

O FSD deverá incluir uma seção de implementação sugerida, orientando a divisão do trabalho em etapas pequenas, progressivas e testáveis, em que cada etapa termine em algo verificável no navegador antes de a seguinte começar. A ordem sugerida é: estrutura MVC e configuração base, banco de dados, autenticação e permissões, cardápio e produtos, carrinho e pedido, painel administrativo e status, impressão de comanda, e por fim financeiro e estoque.
