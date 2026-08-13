# Suítes de regressão

Ferramenta de **desenvolvimento**. Não faz parte do sistema entregue e **não vai para produção**.

O FSD 25 diz que o projeto não tem suíte de testes automatizados: a validação de cada fase é manual, pelos "critérios de pronto" do `docs/PLANO.md`. Isso continua valendo. O que existe aqui é o registro executável dos testes que já foram feitos à mão, guardado para que a regressão das fases anteriores não precise ser repetida no braço a cada fase nova.

Nada aqui é framework de teste: é PHP puro, sem dependência, coerente com a restrição do FSD 3.2.

---

## Como rodar

Apache e MySQL do XAMPP precisam estar de pé.

Da raiz do projeto:

```bash
C:\xampp\php\php.exe testes\preparar.php
```

```bash
C:\xampp\php\php.exe testes\rodar.php
```

Uma suíte só:

```bash
C:\xampp\php\php.exe testes\rodar.php fase08
```

Ou diretamente:

```bash
C:\xampp\php\php.exe testes\fase08_cancelamento.php
```

O executor devolve código de saída 0 quando tudo passa e 1 quando alguma suíte reprova. Quando uma suíte passa, só o total aparece; quando reprova, a saída inteira dela é mostrada.

---

## O que é cada arquivo

| Arquivo | O que cobre |
|---|---|
| `apoio.php` | Base comum: recusa execução web, carrega a configuração e define `RAIZ` e `BASE` |
| `preparar.php` | Cria bairros, horários, cardápio mínimo e usuários de teste. Idempotente |
| `rodar.php` | Executa todas as suítes e soma o resultado |
| `fase06_pedido.php` | Carrinho, checkout, cálculo do total e caminhos de falha do pedido |
| `fase07_painel.php` | Painel de pedidos, transições de status e comanda |
| `fase08_cancelamento.php` | Cancelamento, confirmação de pagamento, observação interna e WhatsApp |
| `fase09_banners.php` | Banners, carrossel e loja aberta/fechada na home |
| `fase10_area_cliente.php` | Meus pedidos, avaliação, conta e endereços |
| `fase11_financeiro.php` | Estoque, despesas, faturamento e dashboard |
| `fase12_clientes.php` | Clientes, bloqueio e avaliações na administração |
| `fase13_configuracoes.php` | Taxas por bairro, horários, configurações e comanda proporcional |
| `fase14_logs.php` | Log de erros em banco, contingência em arquivo e tela A20 |
| `fase15_seguranca.php` | Os dez itens da revisão de segurança da seção 24.9 do FSD |
| `fase16_qualidade.php` | Estados de tela, ausência de CDN e de depuração, estrutura e rótulos |
| `fase18_aplicativo.php` | Manifesto, ícones, trabalhador de serviço, convite e redirecionamento HTTPS |

> A suíte da Fase 16 cobre o que é verificável por máquina. **Aparência, hierarquia visual e comportamento em Firefox continuam sendo conferência humana** — o que foi medido no navegador está registrado no `docs/STATUS.md`.

> A suíte da Fase 15 altera temporariamente o `config/config.php` para conferir, na prática, o que o usuário veria em **produção** com um erro 500. O arquivo é restaurado por `register_shutdown_function`. Se algum dia ela for interrompida no pior instante, confira que `APP_DEBUG` voltou a `true` e `APP_ENV` a `desenvolvimento`.

> A suíte da Fase 14 provoca erros **de verdade**: ela renomeia temporariamente uma tabela para a consulta falhar. As tabelas voltam ao lugar por `register_shutdown_function`, de modo que uma interrupção no meio não deixe o sistema quebrado. Se algum dia sobrar uma tabela com sufixo `_oculta_f14`, é só renomeá-la de volta.

---

## Regras destas suítes

- **Nenhum caminho de máquina.** A raiz vem de `__DIR__`; a URL vem de `APP_URL`. Roda em qualquer subpasta.
- **Somente linha de comando.** `apoio.php` responde 404 e encerra se a requisição vier do navegador, antes de carregar configuração ou abrir conexão. O `.htaccess` desta pasta nega o acesso de qualquer forma.
- **Sem segredo no código.** As credenciais saem de `config/config.php`. A senha dos usuários de teste é fictícia e serve só para o ambiente local.
- **Cada suíte limpa o que criou** — no início e no fim. O início importa: uma execução interrompida deixa sujeira, e limpar só no fim não resolveria.
- **O sistema é exercitado por HTTP**, com sessão e token CSRF reais, como um usuário faria. Não é teste de unidade de método.

---

## Se uma suíte reprovar

1. Rode `preparar.php` de novo — quase sempre é dado de apoio faltando ou alterado.
2. Confira se o Apache e o MySQL estão de pé e se `APP_URL` bate com a URL real.
3. Apague os arquivos de cookie da pasta temporária do sistema (`devorandos_fase*`): sessão velha já causou falha falsa.
4. Só então suspeite do código. Falha reproduzível vira entrada no `docs/ERROS.md`.
