# Desenvolvimento assistido por IA

## Fluxo específico

O agente deve:

1. ler FSD, DESIGN, INSUMOS, PLANO, STATUS e ERROS antes de alterar o sistema;
2. preservar a separação Model/View/Controller e a URL dinâmica de subpasta;
3. testar caminhos de sucesso e falha, incluindo acesso sem permissão e método HTTP inválido;
4. separar lint, migrations e regras de negócio de testes que dependem do Apache;
5. atualizar STATUS com o resultado observado, inclusive quando o resultado é bloqueado pelo ambiente.

## Evidência da auditoria — 07/12/2026

- 180 arquivos PHP passaram em php -l;
- 22 migrations estão aplicadas e não há migration pendente;
- a suíte HTTP não foi certificada: o PHP embutido ignorou .htaccess e o Apache dedicado de loopback não permaneceu acessível;
- nenhum dado real, pagamento, SMTP ou publicação foi usado.

O ponto importante para o portfólio é a disciplina de evidência: o código puro foi verificado, mas a aceitação web permanece aberta até rodar no servidor compatível com as regras do projeto.
