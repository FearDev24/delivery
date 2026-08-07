<?php
/**
 * Cria a tabela `categorias_despesa` (FSD 11.2).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela categorias_despesa',
    'up' => [
        "CREATE TABLE `categorias_despesa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(80) NOT NULL,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_categorias_despesa_ativo` (`ativo`, `excluido_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `categorias_despesa`',
    ],
];
