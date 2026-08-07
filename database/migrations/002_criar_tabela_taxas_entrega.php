<?php
/**
 * Cria a tabela `taxas_entrega` (FSD 11.2).
 *
 * Define a área atendida e o valor FIXO da entrega por bairro — nunca por
 * distância (FSD 9.3 do escopo). É também a origem de bairro, cidade e UF
 * dos endereços dos clientes, evitando divergência de grafia.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela taxas_entrega',
    'up' => [
        "CREATE TABLE `taxas_entrega` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bairro` VARCHAR(120) NOT NULL,
  `cidade` VARCHAR(120) NOT NULL,
  `uf` CHAR(2) NOT NULL,
  `valor_taxa` DECIMAL(10,2) NOT NULL,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_taxas_entrega_bairro` (`bairro`, `cidade`, `uf`),
  KEY `ix_taxas_entrega_ativo` (`ativo`, `excluido_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `taxas_entrega`',
    ],
];
