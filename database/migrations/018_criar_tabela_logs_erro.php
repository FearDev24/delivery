<?php
/**
 * Cria a tabela `logs_erro` (FSD 11.2 e 19.1).
 *
 * `usuario_id` NÃO tem chave estrangeira de propósito: o log precisa ser
 * gravável mesmo quando algo está inconsistente no banco, e uma restrição
 * aqui poderia impedir o registro justamente no momento da falha.
 *
 * O log nunca guarda senha, token ou dado de cartão (FSD 24.5).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela logs_erro',
    'up' => [
        "CREATE TABLE `logs_erro` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ocorrido_em` DATETIME NOT NULL,
  `nivel` VARCHAR(20) NOT NULL,
  `mensagem` VARCHAR(500) NOT NULL,
  `arquivo` VARCHAR(255) NULL DEFAULT NULL,
  `linha` INT UNSIGNED NULL DEFAULT NULL,
  `pilha` TEXT NULL DEFAULT NULL,
  `rota` VARCHAR(255) NULL DEFAULT NULL,
  `metodo_http` VARCHAR(10) NULL DEFAULT NULL,
  `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
  `ip` VARCHAR(45) NULL DEFAULT NULL,
  `navegador` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_logs_erro_ocorrido_em` (`ocorrido_em`),
  KEY `ix_logs_erro_nivel` (`nivel`, `ocorrido_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `logs_erro`',
    ],
];
