<?php
/**
 * Cria a tabela `tentativas_login` (FSD 11.2 e 15.5).
 *
 * Sustenta o bloqueio temporário por excesso de tentativas, contadas tanto
 * pelo e-mail informado quanto pelo IP de origem — daí os dois índices.
 *
 * Guarda o e-mail DIGITADO, que pode nem existir no sistema. Por isso não há
 * vínculo com `usuarios`. Senha nunca é registrada aqui (FSD 24.5).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela tentativas_login',
    'up' => [
        "CREATE TABLE `tentativas_login` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email_informado` VARCHAR(180) NOT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `sucesso` TINYINT(1) NOT NULL DEFAULT 0,
  `ocorrido_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_tentativas_email` (`email_informado`, `ocorrido_em`),
  KEY `ix_tentativas_ip` (`ip`, `ocorrido_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `tentativas_login`',
    ],
];
