<?php
/**
 * Cria a tabela `avaliacoes_pedido` (FSD 11.2).
 *
 * Uma avaliação por pedido, garantida pelo índice único. A avaliação é
 * visível APENAS ao administrador e nunca é exibida publicamente (FSD 14.8).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela avaliacoes_pedido',
    'up' => [
        "CREATE TABLE `avaliacoes_pedido` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` INT UNSIGNED NOT NULL,
  `usuario_id` INT UNSIGNED NOT NULL,
  `nota` TINYINT UNSIGNED NOT NULL,
  `comentario` VARCHAR(500) NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_avaliacoes_pedido` (`pedido_id`),
  KEY `ix_avaliacoes_criado_em` (`criado_em`),
  KEY `ix_avaliacoes_nota` (`nota`),
  KEY `ix_avaliacoes_usuario` (`usuario_id`),
  CONSTRAINT `fk_avaliacoes_pedido` FOREIGN KEY (`pedido_id`)
    REFERENCES `pedidos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_avaliacoes_usuario` FOREIGN KEY (`usuario_id`)
    REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `avaliacoes_pedido`',
    ],
];
