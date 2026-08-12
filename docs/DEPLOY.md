# Publicação na Hostnet — Devorandos

Roteiro da Fase 17. Todos os caminhos são relativos à raiz do projeto.

> **Antes de começar**, rode o conferidor de ambiente **no servidor**. Ele responde às perguntas que só a hospedagem responde e evita descobrir um impedimento no meio da publicação:
>
> ```bash
> php database/verificar-ambiente.php
> ```
>
> Ele devolve código de saída 0 quando o ambiente atende, e 1 quando há impedimento.

---

## 1. O que sobe e o que não sobe

**Sobe:**

```text
index.php
.htaccess
app/
assets/
config/config.exemplo.php
database/          (migrations, seeds, migrar.php, verificar-ambiente.php)
storage/logs/      (a pasta, vazia)
uploads/           (as três subpastas, vazias)
```

**NÃO sobe:**

| Item | Por quê |
|---|---|
| `docs/` | Documentação de construção. Não é servida ao navegador nem usada em execução. |
| `testes/` | Ferramenta de desenvolvimento. Mexe no banco e altera a configuração. |
| `CLAUDE.md` | Contexto de desenvolvimento. |
| `.git/` | Histórico do repositório. |
| `database/exportado/` | Contém o SQL gerado, com o hash do administrador. |
| `config/config.php` | **Nunca.** É criado à mão no servidor, a partir do exemplo. |

> A pasta `testes/` responde 404 e recusa execução web mesmo se subir por engano — mas o lugar dela não é a produção.

---

## 2. Configuração

Copie `config/config.exemplo.php` para `config/config.php` **no servidor** e preencha:

| Constante | Valor em produção |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Os dados do painel da Hostnet |
| `APP_ENV` | `'producao'` |
| `APP_DEBUG` | `false` |
| `APP_URL` | O endereço real, **sem barra final** |
| `APP_TIMEZONE` | `'America/Sao_Paulo'` |
| `MAIL_FROM` | Um endereço no domínio da hospedagem |
| `ADMIN_EMAIL_INICIAL` | **Um e-mail real.** É para onde vai a recuperação de senha do administrador |

`APP_ENV = 'producao'` e `APP_DEBUG = false` fazem a tela de erro esconder caminho, SQL e pilha (FSD 20.2). Isso foi testado: ver `docs/STATUS.md`, Fase 15.

---

## 3. Banco de dados

**Caminho principal — com acesso a linha de comando:**

```bash
php database/migrar.php aplicar
```

Cria as tabelas, grava as configurações padrão e cria o administrador, **exibindo a senha provisória uma única vez**. Anote na hora.

**Caminho alternativo — sem linha de comando:**

Gere o arquivo na sua máquina:

```bash
php database/migrar.php exportar-sql
```

O comando gera `database/exportado/estrutura-AAAA-MM-DD-HHMM.sql` e mostra na tela a **senha provisória do administrador**. Anote: ela não fica gravada em lugar nenhum — o arquivo `.sql` guarda apenas o hash.

Importe esse arquivo pelo phpMyAdmin da Hostnet, num banco vazio. Ele recria as 22 tabelas, os dados iniciais, o administrador, e registra as migrations como aplicadas — de modo que um `aplicar` futuro não tente refazer o que já existe.

> Verificado de verdade: o arquivo foi importado num banco vazio e comparado tabela a tabela com o banco de desenvolvimento. Estrutura idêntica, nenhum dado de operação junto.

---

## 4. Permissões de pasta

Precisam ser graváveis pelo PHP:

```text
storage/logs/
uploads/produtos/
uploads/banners/
uploads/loja/
```

Sem escrita em `storage/logs/`, o log de contingência não funciona — e ele é justamente o que registra o erro quando o banco cai.

---

## 5. Primeiro acesso

1. Abra `SUA-URL/admin/entrar`.
2. Entre com o `ADMIN_EMAIL_INICIAL` e a senha provisória anotada.
3. O sistema **obriga** a trocar a senha antes de qualquer outra tela.
4. Vá em **Configurações** e preencha: nome da loja, WhatsApp, logo, chave Pix, QR Code, valor mínimo, largura do papel e tamanho da fonte da comanda.
5. Cadastre **Taxas** (bairros atendidos) e **Horários**. Sem horário ativo a loja fica permanentemente fechada e nenhum pedido entra.
6. Cadastre categorias, produtos e adicionais.

---

## 6. Conferência depois de publicar

Percorra na ordem. Qualquer item que falhe é impedimento, não detalhe.

| # | O que conferir | Esperado |
|---|---|---|
| 1 | `SUA-URL/config/config.php` | 404 |
| 2 | `SUA-URL/app/rotas.php` | 404 |
| 3 | `SUA-URL/database/migrar.php` | 404 |
| 4 | `SUA-URL/storage/logs/` | 404 |
| 5 | `SUA-URL/docs/` | 404 (ou pasta ausente) |
| 6 | Cabeçalhos de resposta | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` |
| 7 | Uma rota inventada | Tela 404 do sistema, sem caminho de arquivo |
| 8 | Cardápio, carrinho e checkout | Pedido completo, do começo ao fim |
| 9 | Painel administrativo | O pedido aparece e a comanda imprime |
| 10 | Recuperação de senha | O e-mail chega de verdade |
| 11 | Upload de imagem | Uma foto de produto sobe e aparece |
| 12 | Hora do sistema | Bate com o relógio da loja |

O item 10 é o único que **não pôde ser testado em desenvolvimento**: o XAMPP não tem servidor de e-mail. É a primeira coisa a conferir no servidor.

---

## 7. Impressão da comanda

A impressão silenciosa depende do computador da loja, não do sistema:

- Chrome aberto com `--kiosk-printing`.
- Impressora térmica como padrão do sistema operacional.
- Largura do papel conferindo com a configurada em **Configurações**.

Sem `--kiosk-printing`, o Chrome abre a caixa de diálogo de impressão a cada comanda e o painel fica esperando.

---

## 8. Ambiente de demonstração

Um sistema recém-instalado sobe **vazio**: sem produto, sem categoria, sem bairro. Uma tela em branco não demonstra nada.

```bash
php database/migrar.php restaurar-demo confirmar
```

Cria um cardápio de exemplo — 4 categorias, 16 produtos com descrição e preço promocional, 7 adicionais vinculados aos lanches, 6 bairros (um deles inativo, para mostrar a diferença), horários, categorias de despesa e itens de estoque.

Serve também para **limpar a vitrine**: numa demonstração pública qualquer visitante cria cadastro e pedido, e em uma semana o painel vira um amontoado. O comando apaga tudo que é de operação e recria o cardápio. Rode de tempos em tempos.

> **Ele APAGA dados** — pedidos, clientes, avaliações, endereços. Por isso exige a palavra `confirmar`. O administrador e a estrutura do banco não são tocados.

**Duas coisas que ele não faz:**

- **Não cria imagens.** Fotos de produto e banners são enviados pelo administrador, nas telas de produto e de banners. Sem foto, o sistema mostra o placeholder — funciona, mas uma demonstração de delivery sem foto de comida vende mal. Vale subir de cinco a dez fotos de licença livre.
- **Não deve ser usado na máquina de desenvolvimento.** Os dados de demonstração e os de teste são ambientes diferentes: as suítes de `testes/` esperam o estado montado por `testes/preparar.php`, e algumas dependem de identificadores fixos de produto. Rodar `restaurar-demo` aqui faz a bateria reprovar até você restaurar. **Este comando é para o servidor de demonstração.**

---

## 9. O que ficou pendente

| Pendência | Situação |
|---|---|
| Firefox | Não testado em desenvolvimento. Abra as telas principais antes de liberar. |
| `ServerTokens` do Apache | A hospedagem anuncia a versão do servidor no cabeçalho. É configuração do servidor, não do sistema. |
| Envio real de e-mail | Só verificável no servidor (item 10 acima). |
