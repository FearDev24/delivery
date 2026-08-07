<?php
/**
 * Cria a tabela `horarios_funcionamento` (FSD 11.2).
 *
 * Pode haver mais de um intervalo por dia (almoço e jantar, por exemplo).
 * Dia sem nenhum intervalo ativo significa loja fechada — não existe registro
 * de "fechado", é a ausência dele (FSD 14.13).
 *
 * Quando `hora_fim` for menor ou igual a `hora_inicio`, o intervalo cruza a
 * meia-noite. A interpretação fica na camada de aplicação.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela horarios_funcionamento',
    'up' => [
        "CREATE TABLE `horarios_funcionamento` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dia_semana` TINYINT UNSIGNED NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_fim` TIME NOT NULL,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_horarios_dia` (`dia_semana`, `ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `horarios_funcionamento`',
    ],
];
