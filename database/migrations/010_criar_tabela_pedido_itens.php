<?php
/**
 * Cria a tabela `pedido_itens` (FSD 11.2).
 *
 * `produto_nome` e `preco_unitario` são CÓPIAS históricas: nunca são
 * atualizados quando o produto muda de nome ou de preço. `produto_id` fica
 * apenas como referência de origem (FSD 11.3, item 1).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela pedido_itens',
    'up' => [
        "CREATE TABLE `pedido_itens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` INT UNSIGNED NOT NULL,
  `produto_id` INT UNSIGNED NULL DEFAULT NULL,
  `produto_nome` VARCHAR(120) NOT NULL,
  `preco_unitario` DECIMAL(10,2) NOT NULL,
  `quantidade` SMALLINT UNSIGNED NOT NULL,
  `subtotal_item` DECIMAL(10,2) NOT NULL,
  `observacao_item` VARCHAR(300) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_pedido_itens_pedido` (`pedido_id`),
  KEY `ix_pedido_itens_produto` (`produto_id`),
  CONSTRAINT `fk_pedido_itens_pedido` FOREIGN KEY (`pedido_id`)
    REFERENCES `pedidos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pedido_itens_produto` FOREIGN KEY (`produto_id`)
    REFERENCES `produtos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `pedido_itens`',
    ],
];
