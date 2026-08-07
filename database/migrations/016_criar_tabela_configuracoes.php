<?php
/**
 * Cria a tabela `configuracoes` (FSD 11.2).
 *
 * O valor é sempre TEXT; a coluna `tipo` orienta a conversão na leitura.
 * Quando a chave não existir no banco, a aplicação usa o valor padrão
 * definido em código (FSD 9.7 e 20.1).
 *
 * Auditoria parcial: só data e autor da alteração, sem soft delete.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela configuracoes',
    'up' => [
        "CREATE TABLE `configuracoes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chave` VARCHAR(80) NOT NULL,
  `valor` TEXT NULL DEFAULT NULL,
  `tipo` ENUM('texto','inteiro','decimal','booleano','arquivo') NOT NULL,
  `descricao` VARCHAR(200) NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_configuracoes_chave` (`chave`),
  KEY `ix_configuracoes_atualizado_por` (`atualizado_por`),
  CONSTRAINT `fk_configuracoes_atualizado_por` FOREIGN KEY (`atualizado_por`)
    REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `configuracoes`',
    ],
];
