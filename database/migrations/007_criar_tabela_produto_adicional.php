<?php
/**
 * Cria a tabela `produto_adicional` (FSD 11.2).
 *
 * Vínculo que define quais adicionais cada produto oferece. É a única tabela
 * sem soft delete: o vínculo é removido fisicamente, e isso não afeta pedidos
 * passados, porque o pedido guarda cópia do nome e do preço do adicional.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela produto_adicional',
    'up' => [
        "CREATE TABLE `produto_adicional` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` INT UNSIGNED NOT NULL,
  `adicional_id` INT UNSIGNED NOT NULL,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produto_adicional` (`produto_id`, `adicional_id`),
  KEY `ix_produto_adicional_adicional` (`adicional_id`),
  CONSTRAINT `fk_produto_adicional_produto` FOREIGN KEY (`produto_id`)
    REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_produto_adicional_adicional` FOREIGN KEY (`adicional_id`)
    REFERENCES `adicionais` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `produto_adicional`',
    ],
];
