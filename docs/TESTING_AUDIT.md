# Registro de testes da auditoria

Data: 07/12/2026

## Passou

    C:\xampp\php\php.exe -l

Resultado: 180 arquivos PHP, 0 falhas.

    C:\xampp\php\php.exe database\migrar.php situacao

Resultado: 22 migrations aplicadas, 0 pendentes.

## Bloqueado

    php testes/preparar.php
    php testes/rodar.php

A execução contra o servidor embutido retornou 247 aprovados e 342 falhas. O padrão das falhas mostra incompatibilidade do servidor: regras de .htaccess/rewrite e bloqueios de diretório não são aplicados. A tentativa de Apache dedicado com Listen 127.0.0.1 também não ficou acessível neste ambiente. O número bruto deve ser tratado como diagnóstico, não como aprovação.
