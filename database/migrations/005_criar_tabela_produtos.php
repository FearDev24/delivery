<?php
/**
 * Cria a tabela `produtos` (FSD 11.2).
 *
 * Não existe coluna de "em promoção": o produto está em promoção quando
 * `preco_promocional` não é nulo (regra derivada, FSD 11.2).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela produtos',
    'up' => [
        "CREATE TABLE `produtos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoria_id` INT UNSIGNED NOT NULL,
  `nome` VARCHAR(120) NOT NULL,
  `descricao` VARCHAR(500) NULL DEFAULT NULL,
  `preco` DECIMAL(10,2) NOT NULL,
  `preco_promocional` DECIMAL(10,2) NULL DEFAULT NULL,
  `imagem_arquivo` VARCHAR(160) NULL DEFAULT NULL,
  `disponivel` TINYINT(1) NOT NULL DEFAULT 1,
  `ordem` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_produtos_categoria` (`categoria_id`, `disponivel`, `excluido_em`),
  KEY `ix_produtos_cardapio` (`excluido_em`, `disponivel`, `ordem`),
  CONSTRAINT `fk_produtos_categoria` FOREIGN KEY (`categoria_id`)
    REFERENCES `categorias_produto` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `produtos`',
    ],
];
