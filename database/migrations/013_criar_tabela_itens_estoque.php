<?php
/**
 * Cria a tabela `itens_estoque` (FSD 11.2).
 *
 * Controle TOTALMENTE manual: nenhuma coluna liga o estoque a produtos ou
 * pedidos, e não existe baixa automática nem alerta de estoque baixo
 * (FSD 7, Módulo 7.1 e 14.9). A ausência de chave estrangeira aqui é
 * intencional, não esquecimento.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela itens_estoque',
    'up' => [
        "CREATE TABLE `itens_estoque` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(120) NOT NULL,
  `unidade` VARCHAR(20) NOT NULL,
  `quantidade` DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  `observacao` VARCHAR(300) NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_itens_estoque_listagem` (`excluido_em`, `nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `itens_estoque`',
    ],
];
