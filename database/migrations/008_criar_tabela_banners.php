<?php
/**
 * Cria a tabela `banners` (FSD 11.2).
 *
 * Vários banners podem ficar ativos ao mesmo tempo, exibidos em carrossel na
 * ordem definida pelo administrador. Não há expiração automática — por isso
 * não existe coluna de data de validade (FSD 14.6).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela banners',
    'up' => [
        "CREATE TABLE `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(120) NOT NULL,
  `imagem_arquivo` VARCHAR(160) NOT NULL,
  `ordem` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_banners_carrossel` (`ativo`, `excluido_em`, `ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `banners`',
    ],
];
