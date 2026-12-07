# Devorandos

Sistema web local de delivery de uma única loja, feito em PHP puro, MVC manual, MySQL/PDO, HTML/CSS/JavaScript e Bootstrap local. O escopo funcional, visual e de segurança é definido pelos documentos vivos em docs/.

## Estado da auditoria

Em 07/12/2026, PHP 8.0.30 validou 180 arquivos PHP sem erro de sintaxe e o banco local mostrou 22 migrations aplicadas, sem pendências.

A suíte HTTP completa não foi declarada aprovada: o servidor embutido do PHP não aplica as regras de rewrite e proteção exigidas pelo projeto; uma tentativa de Apache dedicado em loopback também não permaneceu acessível neste ambiente. O resultado bruto, 247 aprovados e 342 falhas, é registrado em docs/STATUS.md e não é convertido em uma métrica positiva.

Nenhum pagamento real, SMTP, dado de cliente real ou publicação foi usado. A configuração local config/config.php é ignorada pelo Git e contém apenas valores fictícios.

## Executar localmente

Leia primeiro docs/FSD.md, docs/DESIGN.md, docs/INSUMOS.md, docs/PLANO.md, docs/STATUS.md e docs/ERROS.md. Com XAMPP local:

    C:\xampp\php\php.exe database\migrar.php situacao
    C:\xampp\php\php.exe database\migrar.php aplicar

Use Apache/XAMPP com o VirtualHost ou subpasta previsto pelo projeto. O PHP embutido é útil para lint e diagnósticos, mas não substitui o Apache para as regras de acesso.

## AI-assisted development — Vibe Coding

Neste projeto, o uso de agentes é guiado pelo FSD: ler a especificação antes de editar, testar sucesso e falha, separar o que depende de Apache de um teste de código puro e registrar bloqueios sem maquiar resultados. A evidência individualizada desta auditoria é o lint completo e o estado das migrations; a bateria HTTP continua pendente de um Apache loopback funcional.
