# DOCUMENTO DE REQUISITOS DO PRODUTO (PRD)

> **Nome provisório do sistema:** *DeliveryFácil* (nome apenas para referência neste documento — pode ser alterado livremente antes ou durante o desenvolvimento).

---

## 1. Visão Geral do Produto

O **DeliveryFácil** é um sistema web voltado para empresas de lanches e delivery (lancherias, restaurantes ou negócios similares que produzem e vendem alimentos para entrega).

O sistema reúne, em um único ambiente digital, duas frentes que hoje normalmente ficam separadas:

- A **administração do negócio**: produtos, cardápio, estoque, despesas, faturamento, promoções e pedidos.
- A **experiência de compra do cliente**: consulta de cardápio, promoções, criação de pedidos, pagamento, endereço de entrega e acompanhamento do pedido.

**Público principal:** pequenas e médias empresas de delivery de alimentos (donos/administradores) e seus clientes finais.

**Principal benefício esperado:** organizar em um só lugar o controle operacional e financeiro do negócio, reduzindo a dependência de processos manuais e de ferramentas soltas (planilhas, WhatsApp isolado, papel), enquanto oferece ao cliente uma forma simples de fazer pedidos e acompanhar o andamento deles.

**Contexto geral de uso:** o sistema será usado diariamente pelo administrador (no computador e no celular) para gerenciar a operação, e pelos clientes (provavelmente majoritariamente pelo celular) para fazer pedidos.

---

## 2. Problema que o Sistema Resolve

Atualmente, uma empresa de delivery de lanches costuma lidar com:

- **Controle de pedidos manual ou espalhado**, sem um fluxo único que mostre em que etapa cada pedido está (recebido, em preparo, saiu para entrega, entregue).
- **Comandas escritas ou impressas manualmente**, o que gera lentidão e risco de erro na hora de repassar o pedido para a cozinha.
- **Estoque, despesas e faturamento controlados separadamente** (papel, planilhas, memória), dificultando saber, de forma rápida, quanto entrou, quanto saiu e qual o resultado financeiro do período.
- **Cardápio e promoções desatualizados ou informados manualmente** ao cliente, sem um canal único e sempre atualizado.
- **Comunicação com o cliente fragmentada**, exigindo que o administrador copie informações do pedido manualmente para enviar por WhatsApp.
- **Dificuldade em aplicar regras consistentes**, como valor mínimo de pedido, taxa de entrega por região e horário de funcionamento, que hoje dependem do controle pessoal do administrador.

O sistema pretende reduzir esse retrabalho, os erros de comunicação entre a loja e a cozinha, e a falta de visão financeira clara, sem exigir que o administrador use várias ferramentas diferentes.

---

## 3. Objetivos do Sistema

### Objetivo principal

Unificar, em um único sistema web, a gestão operacional e financeira de uma empresa de delivery de lanches e a experiência de compra do cliente, do pedido até a entrega.

### Objetivos específicos

- Permitir que o cliente veja o cardápio atualizado, promoções ativas e faça pedidos sem intermediação manual.
- Dar ao administrador controle total sobre produtos, pedidos, estoque, despesas, faturamento e promoções em um só painel.
- Eliminar a necessidade de escrever comandas manualmente, automatizando a impressão a cada novo pedido.
- Dar visibilidade financeira simples (vendas − despesas = resultado) por período.
- Reduzir o trabalho manual de comunicar detalhes do pedido ao cliente via WhatsApp, preparando a mensagem automaticamente.
- Aplicar de forma automática regras de negócio já conhecidas pelo administrador (valor mínimo, taxa por região, horário de funcionamento), evitando que ele precise fiscalizar isso manualmente.

---

## 4. Personas e Perfis de Usuário

| Perfil | Descrição simples | Principais ações no sistema | Permissões básicas |
|---|---|---|---|
| **Administrador** | Responsável pela operação do negócio (dono ou gestor da lancheria/delivery). | Gerenciar produtos, cardápio, estoque, despesas, faturamento, promoções, pedidos, clientes e configurações de entrega/horário. | Acesso completo ao sistema. |
| **Cliente** | Pessoa que deseja comprar lanches pelo sistema. | Criar conta, navegar no cardápio, montar pedido, escolher pagamento e endereço, acompanhar status do pedido, avaliar pedidos recebidos, cancelar pedido enquanto ainda não entrou em preparo. | Acesso restrito às próprias informações, pedidos e dados de entrega. |

---

## 5. Escopo da Primeira Versão

### 5.1 Cadastro e Acesso

- **Cadastro de cliente**: nome, e-mail, telefone e senha (CPF e data de nascimento são opcionais). Usado para identificar o cliente e permitir login.
- **Login por e-mail e senha**, com **recuperação de senha**.
- **Diferentes níveis de acesso** (administrador x cliente), cada um vendo apenas as áreas permitidas ao seu perfil.

### 5.2 Cardápio e Produtos (Administração)

- **Cadastro, edição e remoção de produtos** pelo administrador.
- **Organização dos produtos por categorias** (ex.: lanches, bebidas, combos).
- **Produtos com adicionais pagos** (opções que alteram o preço final do item, como ingredientes extras).
- **Ativar/desativar disponibilidade de um produto** sem precisar excluí-lo do cadastro (útil quando um item está temporariamente indisponível).
- **Atualização de preços** pelo administrador.

### 5.3 Promoções

- **Banners de promoção** exibidos no site, criados pelo administrador.
- **Alteração de preço promocional em produtos**, exibindo ao cliente o valor original (destacado, ex. riscado) e o valor com desconto, para que ele veja a diferença.

### 5.4 Pedido e Carrinho (Cliente)

- **Montagem de pedido** a partir do cardápio, incluindo adicionais pagos.
- **Observações do pedido**: por item (ex.: "sem cebola") e uma observação geral do pedido (ex.: "entregar no portão dos fundos").
- **Escolha da forma de pagamento**: Pix, cartão ou dinheiro (o sistema registra a forma escolhida; o processamento efetivo do pagamento online não faz parte desta versão).
- **Cadastro de múltiplos endereços de entrega**, com um marcado como principal, e escolha do endereço na hora do pedido.
- **Aplicação automática de valor mínimo de pedido**, definido pelo administrador.
- **Cálculo da taxa de entrega fixa por bairro/região**, cadastrada manualmente pelo administrador.
- **Bloqueio de novos pedidos fora do horário de funcionamento**, cadastrado pelo administrador.

### 5.5 Status e Acompanhamento do Pedido

- Fluxo de status do pedido: **Recebido → Em preparo → Saiu para entrega → Entregue (ou Retirado) → Cancelado**.
- Tela "meus pedidos" onde o cliente consulta o status atual (sem atualização automática em tempo real nesta versão — o cliente precisa abrir/consultar a tela).
- **Histórico de pedidos** do cliente.
- **Horário estimado de entrega**: um tempo padrão configurável pelo administrador, que pode ser ajustado manualmente em pedidos específicos quando necessário.

### 5.6 Cancelamento de Pedido

- O **cliente** pode cancelar o próprio pedido **somente enquanto o status for "Recebido"**.
- Depois disso, **somente o administrador** pode cancelar.
- Ao cancelar, há um **campo de motivo opcional** (não obrigatório).

### 5.7 Impressão Automática de Comanda

- A cada novo pedido, o sistema **imprime automaticamente uma comanda** em uma impressora térmica de cupom (conectada via USB ou rede local), previamente selecionada pelo administrador no painel.
- Há também um **botão de reimpressão manual**, para casos de falha da impressora ou necessidade de segunda via.
- A comanda deve conter: número do pedido, data e horário, nome do cliente, itens/quantidades/observações, forma de pagamento, endereço de entrega (ou indicação de retirada no local) e total do pedido.

### 5.8 Estoque

- **Controle de estoque manual**, feito exclusivamente pelo administrador. O sistema **não realiza baixa automática de estoque** a partir dos pedidos e não gera alertas automáticos de estoque baixo.

### 5.9 Financeiro (Despesas e Faturamento)

- **Registro de despesas** com valor, descrição, data e categoria (ex.: ingredientes, aluguel).
- **Relatório de faturamento** mostrando total de vendas e total de despesas do mesmo período, com o resultado (lucro ou prejuízo).

### 5.10 Gestão de Pedidos (Administração)

- Visualização, edição e cancelamento de pedidos.
- Atualização do status do pedido.
- Encaminhamento manual das informações do pedido pelo WhatsApp, por meio de um **botão que abre o WhatsApp com a mensagem já preenchida** (o envio automático não faz parte desta versão).

### 5.11 Gestão de Clientes (Administração)

- **Consulta das informações e do histórico** de cada cliente.
- **Bloqueio/desativação de cliente** em casos de problema (o administrador não edita diretamente os dados do próprio cliente — essa edição é feita pelo cliente).

### 5.12 Avaliação de Pedido

- O cliente pode registrar uma **avaliação (nota e comentário)** sobre o pedido recebido.
- Essa avaliação é **visível apenas para o administrador** (não é exibida publicamente no cardápio ou site nesta versão).

### 5.13 Atendimento ao Cliente

- **Canal de contato via WhatsApp exibido no site**, sem chat integrado dentro do sistema.

### 5.14 Painel Administrativo — Visão Geral

- **Dashboard inicial** com um resumo do dia (ex.: pedidos novos, faturamento do dia) ao entrar no painel.
- O painel administrativo deve funcionar bem tanto em computador quanto em celular (prioridade de uso; a forma técnica de viabilizar isso será definida na etapa de arquitetura).

---

## 6. Funcionalidades Fora de Escopo

Os itens abaixo foram discutidos, mas **não farão parte da primeira versão**:

| Item | Motivo de ficar fora do escopo |
|---|---|
| Programa de fidelidade (pontos, cashback) | Classificado como recurso útil, mas não essencial para o funcionamento inicial. |
| Notificações automáticas (push/e-mail) sobre o pedido | O acompanhamento na v1 será feito pelo cliente consultando a tela "meus pedidos"; notificação automática fica para depois. |
| Atualização de status do pedido em tempo real (sem precisar recarregar a tela) | Definido explicitamente como funcionalidade de versão futura, por simplicidade técnica na v1. |
| Exportação de dados (relatórios em Excel/PDF, etc.) | Recurso útil, mas não crítico para a primeira versão. |
| Registro de alterações (log de auditoria) e registro de erros (log técnico) | Mencionados no levantamento inicial, mas não aprofundados nem confirmados como parte da v1 (ver seção 15). |
| Cupom de desconto digitado pelo cliente no carrinho | A forma de promoção aprovada foi banner + alteração direta de preço; cupom digitado não foi confirmado. |
| Recompra rápida ("peça de novo") | Recurso comum em sistemas maduros, mas não aprovado para a v1. |
| Processamento de pagamento online de fato (Pix/cartão integrados automaticamente) | Na v1 o sistema apenas registra a forma de pagamento escolhida; a confirmação/processamento efetivo não foi definido tecnicamente. |
| Chat de atendimento integrado ao sistema | Optou-se por um canal de contato via WhatsApp exibido no site, sem chat interno. |
| Envio automático da mensagem de pedido pelo WhatsApp (sem clique do administrador) | Optou-se pelo envio manual com mensagem pré-preenchida, por ser mais simples. |
| Alertas automáticos de estoque baixo / baixa automática de estoque | O controle de estoque definido é totalmente manual, sem automações do sistema. |
| Tela de cozinha (Kitchen Display System), PDV físico com maquininha integrada, emissão fiscal automática (NFC-e), importação automática de cardápio de marketplaces, atendimento por IA conversacional, análises preditivas/BI avançado, pixel de rastreamento de marketing | Classificados desde o início como recursos avançados demais para este primeiro projeto. |

---

## 7. Regras de Negócio

**Pedidos e status**
- Um pedido segue o fluxo: Recebido → Em preparo → Saiu para entrega → Entregue (ou Retirado) → Cancelado.
- O cliente só pode cancelar o próprio pedido enquanto o status for "Recebido". A partir de "Em preparo", apenas o administrador pode cancelar.
- O motivo do cancelamento é opcional.
- Não há limite artificial de pedidos simultâneos imposto pelo sistema; novos pedidos entram na fila normalmente conforme os anteriores são concluídos (requisito não-funcional a detalhar na etapa de arquitetura).
- Não é possível fazer pedidos fora do horário de funcionamento cadastrado pelo administrador.
- Existe um valor mínimo de pedido, definido pelo administrador, que deve ser respeitado para finalizar a compra.

**Entrega**
- A taxa de entrega é fixa por bairro/região, cadastrada manualmente pelo administrador (não é calculada por distância).
- O horário estimado de entrega tem um valor padrão configurável, que pode ser ajustado manualmente pelo administrador em pedidos específicos.

**Produtos e promoções**
- Um produto pode ter adicionais pagos, que alteram o valor final do item.
- Um produto pode ser desativado (ficar indisponível) sem ser excluído do cadastro.
- Promoções são aplicadas por banner no site e/ou por alteração direta do preço do produto, exibindo o valor original e o valor com desconto.

**Estoque**
- O controle de estoque é feito manualmente pelo administrador; o sistema não realiza baixa automática nem gera alertas de estoque baixo.

**Clientes**
- O administrador pode visualizar e bloquear/desativar um cliente, mas não edita diretamente os dados cadastrais do cliente.

**Impressão de comanda**
- Toda vez que um pedido entra, o sistema deve enviar automaticamente a comanda para a impressora configurada.
- Deve existir uma opção de reimpressão manual pelo administrador.

**Avaliações**
- A avaliação (nota e comentário) feita pelo cliente sobre um pedido é visível apenas para o administrador.

---

## 8. Informações que o Sistema Precisa Controlar

| Informação | Para que serve no sistema | Observações importantes |
|---|---|---|
| Dados do cliente | Identificação e login do cliente | Nome, e-mail, telefone e senha obrigatórios; CPF e data de nascimento opcionais |
| Endereços de entrega | Permitir escolha do endereço no pedido | Cliente pode ter vários; um marcado como principal |
| Produtos | Base do cardápio | Nome, categoria, preço, adicionais pagos, disponibilidade (ativo/inativo) |
| Categorias de produto | Organização do cardápio | — |
| Promoções/banners | Comunicar descontos ao cliente | Associadas a produtos com preço promocional (valor original x valor com desconto) |
| Pedidos | Registro central da operação | Itens, adicionais, observações (por item e geral), forma de pagamento, endereço, status, motivo de cancelamento (se houver) |
| Status do pedido | Acompanhamento do andamento | Recebido, Em preparo, Saiu para entrega, Entregue/Retirado, Cancelado |
| Estoque | Controle manual de quantidades | Atualizado manualmente pelo administrador; sem baixa automática |
| Despesas | Controle financeiro | Valor, descrição, data, categoria |
| Faturamento | Visão de resultado financeiro | Calculado a partir dos pedidos e despesas de um período |
| Configuração de horário de funcionamento | Bloquear pedidos fora do horário | Definido pelo administrador |
| Configuração de taxa de entrega por região | Calcular valor da entrega | Definida manualmente pelo administrador |
| Configuração de valor mínimo de pedido | Aplicar regra de valor mínimo | Definida pelo administrador |
| Configuração da impressora de comanda | Selecionar impressora para impressão automática | Definida pelo administrador no painel |
| Avaliações de pedido | Feedback do cliente sobre o pedido | Nota e comentário, visíveis apenas ao administrador |
| Histórico de pedidos do cliente | Consulta de pedidos anteriores | Vinculado ao cadastro do cliente |

---

## 9. Fluxos Principais de Uso

### Cadastro e login do cliente
1. O cliente acessa a tela de cadastro.
2. Informa nome, e-mail, telefone e senha (CPF e data de nascimento são opcionais).
3. O sistema valida as informações obrigatórias.
4. O sistema cria a conta e permite o login.
5. Em acessos futuros, o cliente faz login com e-mail e senha, com opção de recuperação de senha caso esqueça.

### Realização de um pedido
1. O cliente acessa o cardápio.
2. Escolhe os produtos, adicionais pagos e adiciona observações por item, se necessário.
3. Revisa o carrinho e adiciona uma observação geral do pedido, se desejar.
4. Escolhe o endereço de entrega (entre os cadastrados) e a forma de pagamento (Pix, cartão ou dinheiro).
5. O sistema verifica se o pedido atende ao valor mínimo e se está dentro do horário de funcionamento.
6. O sistema calcula a taxa de entrega conforme o bairro/região.
7. O cliente confirma o pedido.
8. O sistema registra o pedido com status "Recebido" e envia a comanda automaticamente para a impressora configurada.

### Gestão do pedido pelo administrador
1. O administrador acessa a lista de pedidos no painel.
2. Visualiza os detalhes do pedido recebido (itens, cliente, endereço, pagamento).
3. Atualiza o status do pedido conforme avança (Em preparo, Saiu para entrega, Entregue/Retirado).
4. Se necessário, informa/ajusta manualmente o horário estimado de entrega.
5. Pode reimprimir a comanda manualmente, se preciso.
6. Pode encaminhar as informações do pedido pelo WhatsApp usando o botão que já prepara a mensagem.

### Cancelamento de pedido
1. O usuário (cliente ou administrador, conforme a regra de status) acessa o pedido.
2. Seleciona a opção de cancelar.
3. O sistema verifica se o cancelamento é permitido conforme o status atual.
4. O usuário pode informar um motivo (opcional).
5. O sistema confirma o cancelamento e atualiza o status do pedido para "Cancelado".

### Gestão de produtos e cardápio
1. O administrador acessa a área de produtos.
2. Cadastra, edita ou remove um produto, definindo categoria, preço e adicionais pagos.
3. Pode ativar ou desativar a disponibilidade do produto.
4. O sistema atualiza o cardápio visível para os clientes imediatamente.

### Criação de promoção
1. O administrador acessa a área de promoções.
2. Cria um banner para exibição no site e/ou altera o preço de um produto para um valor promocional.
3. O sistema exibe, no cardápio, o valor original e o valor com desconto para os produtos em promoção.

### Controle financeiro
1. O administrador registra uma despesa, informando valor, descrição, data e categoria.
2. O sistema acumula despesas e vendas por período.
3. O administrador consulta o relatório de faturamento, vendo o total de vendas, o total de despesas e o resultado do período.

### Consulta de clientes
1. O administrador acessa a área de clientes.
2. Consulta os dados e o histórico de pedidos de um cliente específico.
3. Se necessário, bloqueia/desativa o cliente.

---

## 10. Histórias de Usuário

- Como **cliente**, eu quero **criar uma conta com meus dados básicos** para **poder fazer pedidos no sistema**.
- Como **cliente**, eu quero **navegar pelo cardápio por categorias** para **encontrar rapidamente o que quero comprar**.
- Como **cliente**, eu quero **adicionar itens extras pagos ao meu lanche** para **personalizar meu pedido conforme minha preferência**.
- Como **cliente**, eu quero **escolher entre vários endereços salvos** para **não precisar digitar o endereço a cada pedido**.
- Como **cliente**, eu quero **ver o preço original e o preço com desconto de um produto em promoção** para **entender quanto estou economizando**.
- Como **cliente**, eu quero **acompanhar o status do meu pedido** para **saber quando ele vai chegar**.
- Como **cliente**, eu quero **cancelar meu pedido enquanto ele ainda não entrou em preparo** para **evitar receber algo que não quero mais**.
- Como **cliente**, eu quero **avaliar meu pedido depois de recebê-lo** para **dar meu feedback sobre a experiência**.
- Como **administrador**, eu quero **que a comanda seja impressa automaticamente a cada novo pedido** para **agilizar o preparo na cozinha sem digitar manualmente**.
- Como **administrador**, eu quero **gerenciar produtos e disponibilidade do cardápio** para **manter as informações sempre atualizadas para os clientes**.
- Como **administrador**, eu quero **controlar manualmente o estoque** para **saber o que tenho disponível, sem depender de automações**.
- Como **administrador**, eu quero **registrar despesas por categoria** para **entender para onde o dinheiro do negócio está indo**.
- Como **administrador**, eu quero **ver o resultado financeiro (vendas menos despesas) de um período** para **saber se o negócio está tendo lucro**.
- Como **administrador**, eu quero **definir a taxa de entrega por bairro e o valor mínimo de pedido** para **aplicar as regras comerciais do meu negócio automaticamente**.
- Como **administrador**, eu quero **bloquear pedidos fora do horário de funcionamento** para **não receber pedidos que não poderei atender**.
- Como **administrador**, eu quero **enviar rapidamente as informações do pedido pelo WhatsApp** para **me comunicar com o cliente ou entregador sem retrabalho**.
- Como **administrador**, eu quero **ver um resumo do dia ao entrar no sistema** para **ter uma visão rápida da operação sem navegar por vários menus**.
- Como **administrador**, eu quero **consultar e, se necessário, bloquear um cliente** para **lidar com casos de abuso ou problema**.

---

## 11. Critérios de Aceitação

**Cadastro e login**
- [ ] O cliente consegue se cadastrar informando nome, e-mail, telefone e senha.
- [ ] O sistema impede o cadastro sem os campos obrigatórios preenchidos.
- [ ] O cliente consegue recuperar a senha caso a esqueça.
- [ ] O sistema direciona administrador e cliente para as áreas correspondentes ao seu perfil.

**Cardápio e produtos**
- [ ] O administrador consegue cadastrar, editar e remover produtos.
- [ ] O administrador consegue ativar/desativar a disponibilidade de um produto sem excluí-lo.
- [ ] Produtos com adicionais pagos exibem corretamente o preço final ao cliente.
- [ ] O cardápio exibido ao cliente reflete imediatamente as alterações feitas pelo administrador.

**Pedido**
- [ ] O cliente consegue montar um pedido com itens, adicionais, observações por item e observação geral.
- [ ] O sistema impede a finalização do pedido se o valor mínimo não for atingido.
- [ ] O sistema impede pedidos fora do horário de funcionamento cadastrado.
- [ ] A taxa de entrega é aplicada corretamente conforme o bairro/região do endereço escolhido.
- [ ] Ao confirmar o pedido, a comanda é impressa automaticamente na impressora configurada.
- [ ] O administrador consegue reimprimir a comanda manualmente quando necessário.

**Status e cancelamento**
- [ ] O pedido segue corretamente a sequência de status definida.
- [ ] O cliente só consegue cancelar o pedido enquanto o status for "Recebido".
- [ ] O administrador consegue cancelar o pedido em qualquer status anterior à entrega.
- [ ] O sistema aceita o cancelamento com ou sem motivo informado.

**Estoque e financeiro**
- [ ] O administrador consegue registrar e atualizar manualmente o estoque.
- [ ] O sistema não realiza nenhuma baixa automática de estoque a partir dos pedidos.
- [ ] O administrador consegue registrar despesas com valor, descrição, data e categoria.
- [ ] O relatório de faturamento exibe corretamente vendas, despesas e resultado do período.

**Clientes e avaliações**
- [ ] O administrador consegue consultar dados e histórico de um cliente.
- [ ] O administrador consegue bloquear/desativar um cliente.
- [ ] O administrador não tem acesso para editar diretamente os dados cadastrais do cliente.
- [ ] O cliente consegue registrar nota e comentário sobre um pedido recebido.
- [ ] A avaliação do pedido não é exibida publicamente, apenas ao administrador.

**Permissões**
- [ ] O sistema respeita as permissões de cada perfil (administrador x cliente) em todas as telas.

---

## 12. Consultas, Relatórios e Indicadores

- **Faturamento por período**: total de vendas, total de despesas e resultado (lucro/prejuízo). Acesso: administrador. Ajuda a decidir sobre custos e desempenho financeiro do negócio.
- **Histórico de pedidos**: lista de pedidos passados, tanto para o cliente (seus próprios pedidos) quanto para o administrador (todos os pedidos, com filtro por status, período ou cliente). Ajuda o administrador a acompanhar a operação e o cliente a repetir pedidos anteriores manualmente.
- **Consulta de clientes**: dados cadastrais e histórico de pedidos de cada cliente. Acesso: administrador. Ajuda a identificar clientes recorrentes e casos de problema.
- **Dashboard/resumo do dia**: visão rápida ao entrar no painel (ex.: pedidos novos, faturamento do dia). Acesso: administrador. Ajuda a ter uma visão geral sem precisar abrir vários menus.

Não foram definidos, nesta versão, relatórios gráficos, exportação de dados ou indicadores preditivos — esses ficam fora do escopo da primeira versão (ver seção 6).

---

## 13. Permissões e Segurança Funcional

| Perfil | Pode fazer | Não pode fazer | Observações |
|---|---|---|---|
| **Administrador** | Cadastrar, editar e excluir produtos e categorias; criar promoções/banners; controlar estoque manualmente; registrar despesas; visualizar faturamento; visualizar, editar, cancelar e atualizar status de pedidos; reimprimir comandas; configurar impressora, horário de funcionamento, taxa de entrega e valor mínimo; consultar e bloquear/desativar clientes; visualizar avaliações de pedidos; encaminhar pedidos pelo WhatsApp manualmente. | Editar diretamente os dados cadastrais de um cliente. | Acesso completo às demais áreas do sistema. |
| **Cliente** | Cadastrar-se e editar os próprios dados; gerenciar os próprios endereços; navegar pelo cardápio; montar e confirmar pedidos; escolher forma de pagamento; acompanhar status e histórico dos próprios pedidos; cancelar o próprio pedido enquanto "Recebido"; avaliar pedidos recebidos. | Acessar dados de outros clientes; acessar áreas administrativas (produtos, estoque, despesas, faturamento, configurações); ver avaliações de pedidos (são visíveis só ao administrador); cancelar pedido após ele entrar em preparo. | Acesso restrito às próprias informações. |

---

## 14. Limitações da Primeira Versão

- Não haverá processamento de pagamento online automatizado (Pix/cartão) — o sistema apenas registra a forma escolhida.
- Não haverá atualização de status do pedido em tempo real; o cliente precisa consultar a tela "meus pedidos".
- Não haverá notificações automáticas (push/e-mail) sobre o andamento do pedido.
- Não haverá programa de fidelidade nesta versão.
- Não haverá chat de atendimento integrado ao sistema; o contato ocorrerá por um canal de WhatsApp exibido no site.
- Não haverá envio automático de mensagens pelo WhatsApp; o envio é manual, com mensagem pré-preenchida.
- Não haverá baixa automática de estoque nem alertas de estoque baixo — o controle é manual.
- Não haverá exportação de dados, relatórios gráficos ou indicadores avançados nesta versão.
- Não haverá múltiplas lojas, unidades ou franquias — o sistema foi discutido para uma única operação.
- Não haverá integração com marketplaces (ex.: iFood), emissão fiscal automática ou telas de cozinha (KDS) nesta versão.

---

## 15. Pontos Pendentes Antes do FSD

- **Confirmação de pagamento (Pix/cartão/dinheiro):** ficou definido que o sistema registra a forma escolhida, mas não foi detalhado como o administrador confirma que o pagamento foi de fato realizado (ex.: conferência manual, upload de comprovante pelo cliente, ou apenas confiança no combinado na entrega). Precisa ser esclarecido antes do FSD.
- **Granularidade do controle de estoque manual:** foi confirmado que o controle é manual e sem automações, mas não ficou claro se o sistema deve ter uma tela/área para o administrador registrar quantidades (por produto), ou se o estoque é controlado totalmente fora do sistema. Precisa ser esclarecido.
- **Opção de retirada no local ("Retirado"):** o fluxo de status inclui essa possibilidade, mas não foi confirmado se a empresa realmente oferecerá retirada no local como opção ao cliente, ou se o status "Retirado" deve ser removido do fluxo.
- **Tela de configurações gerais do sistema:** mencionada no levantamento inicial de recursos possíveis, mas não foi detalhada nem confirmada como parte da v1. Precisa ser decidido o que ela deve conter, se existir.
- **Registro de alterações (log de auditoria) e registro de erros (log técnico):** mencionados inicialmente como recursos possíveis, mas não foram aprofundados nem confirmados para a v1.
- **Detalhes do banner de promoção:** não foi definido se pode haver mais de um banner ativo ao mesmo tempo, se há data de validade automática, ou se o administrador precisa desativar manualmente.
- **Regra de aceite de pedido:** não foi discutido se o administrador precisa "aceitar" manualmente cada pedido recebido antes de avançar para "Em preparo", ou se o status já avança automaticamente após a confirmação do cliente.

Se algum desses pontos for esclarecido, o PRD pode ser atualizado antes da criação do FSD.

---

## 16. Resumo Final do PRD

O **DeliveryFácil** será um sistema web para empresas de lanches e delivery, com dois perfis de usuário: **administrador** (controle total sobre produtos, estoque, despesas, faturamento, promoções e pedidos) e **cliente** (cardápio, pedidos, pagamento, endereços e acompanhamento).

As principais funcionalidades confirmadas para a primeira versão incluem: cadastro/login, cardápio por categorias com adicionais pagos, promoções por banner e preço promocional, carrinho e pedido com observações, múltiplos endereços, taxa de entrega fixa por região, valor mínimo de pedido, bloqueio por horário de funcionamento, impressão automática de comanda, fluxo completo de status do pedido, cancelamento com regras por status, controle manual de estoque, despesas por categoria, faturamento com resultado do período, envio manual de pedido por WhatsApp, gestão/bloqueio de clientes, avaliação de pedidos (visível só ao admin) e dashboard de resumo diário.

Ficam **fora da primeira versão**: pagamento online automatizado, notificações automáticas, atualização de status em tempo real, programa de fidelidade, chat interno, exportação de dados, integrações externas (marketplaces, emissão fiscal), tela de cozinha e recursos de automação avançada.

Existem **7 pontos pendentes** (seção 15) que precisam ser esclarecidos com o solicitante antes da criação do FSD — principalmente sobre confirmação de pagamento, granularidade do controle de estoque e a opção de retirada no local.

**Status do projeto:** o levantamento funcional está bem avançado e cobre a maior parte das áreas do sistema. Recomenda-se esclarecer os pontos pendentes listados antes de avançar para o FSD, para que o documento técnico não nasça com dúvidas de regra de negócio em aberto.
