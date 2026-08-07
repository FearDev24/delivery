<?php
/**
 * Cria a tabela `despesas` (FSD 11.2).
 *
 * `data_despesa` é DATE, não DATETIME: a despesa pode ser retroativa e o que
 * importa para o relatório é o dia, não a hora (FSD 14.10).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela despesas',
    'up' => [
        "CREATE TABLE `despesas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoria_despesa_id` INT UNSIGNED NOT NULL,
  `descricao` VARCHAR(200) NOT NULL,
  `valor` DECIMAL(10,2) NOT NULL,
  `data_despesa` DATE NOT NULL,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_despesas_periodo` (`data_despesa`, `excluido_em`),
  KEY `ix_despesas_categoria` (`categoria_despesa_id`, `data_despesa`),
  CONSTRAINT `fk_despesas_categoria` FOREIGN KEY (`categoria_despesa_id`)
    REFERENCES `categorias_despesa` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `despesas`',
    ],
];
