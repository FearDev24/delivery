<?php
/**
 * Cria a tabela `usuarios` (FSD 11.2).
 *
 * Administrador e cliente moram na mesma tabela, diferenciados pelo campo
 * `perfil` (FSD 10, decisão de modelagem registrada).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela usuarios',
    'up' => [
        "CREATE TABLE `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(120) NOT NULL,
  `email` VARCHAR(180) NOT NULL,
  `telefone` VARCHAR(20) NOT NULL,
  `senha_hash` VARCHAR(255) NOT NULL,
  `perfil` ENUM('administrador','cliente') NOT NULL,
  `cpf` VARCHAR(11) NULL DEFAULT NULL,
  `data_nascimento` DATE NULL DEFAULT NULL,
  `situacao` ENUM('ativo','bloqueado') NOT NULL DEFAULT 'ativo',
  `senha_provisoria` TINYINT(1) NOT NULL DEFAULT 0,
  `ultimo_acesso_em` DATETIME NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  KEY `ix_usuarios_perfil_situacao` (`perfil`, `situacao`),
  KEY `ix_usuarios_excluido_em` (`excluido_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `usuarios`',
    ],
];
