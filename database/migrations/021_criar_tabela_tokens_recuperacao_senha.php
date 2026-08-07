<?php
/**
 * Cria a tabela `tokens_recuperacao_senha` (FSD 11.2 e 15.4).
 *
 * Somente o HASH do token é armazenado — nunca o token em texto legível
 * (FSD 24.5). Expiração de 2 horas e uso único, controlados pela aplicação.
 *
 * O índice de `token_hash` é de prefixo (64 caracteres): suficiente para
 * localizar o registro, sem o custo de indexar a coluna inteira.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela tokens_recuperacao_senha',
    'up' => [
        "CREATE TABLE `tokens_recuperacao_senha` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expira_em` DATETIME NOT NULL,
  `usado_em` DATETIME NULL DEFAULT NULL,
  `ip_solicitacao` VARCHAR(45) NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_tokens_usuario` (`usuario_id`, `expira_em`),
  KEY `ix_tokens_hash` (`token_hash`(64)),
  CONSTRAINT `fk_tokens_usuario` FOREIGN KEY (`usuario_id`)
    REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `tokens_recuperacao_senha`',
    ],
];
