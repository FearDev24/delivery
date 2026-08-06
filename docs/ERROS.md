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
