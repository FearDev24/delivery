<?php
/**
 * Cria a tabela `pedido_item_adicionais` (FSD 11.2).
 *
 * Não existe coluna de quantidade porque cada adicional entra NO MÁXIMO uma
 * vez por item — o cliente apenas marca ou desmarca (FSD 14.5). O índice
 * único reforça essa regra no banco.
 *
 * O índice único já cobre `pedido_item_id` como coluna mais à esquerda, então
 * não é criado um índice separado para ele (FSD 11.5: nada de índice sem
 * necessidade demonstrada).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela pedido_item_adicionais',
    'up' => [
        "CREATE TABLE `pedido_item_adicionais` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_item_id` INT UNSIGNED NOT NULL,
  `adicional_id` INT UNSIGNED NULL DEFAULT NULL,
  `adicional_nome` VARCHAR(80) NOT NULL,
  `preco_unitario` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pedido_item_adicional` (`pedido_item_id`, `adicional_id`),
  KEY `ix_pedido_item_adicionais_adicional` (`adicional_id`),
  CONSTRAINT `fk_pedido_item_adicionais_item` FOREIGN KEY (`pedido_item_id`)
    REFERENCES `pedido_itens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pedido_item_adicionais_adicional` FOREIGN KEY (`adicional_id`)
    REFERENCES `adicionais` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `pedido_item_adicionais`',
    ],
];
