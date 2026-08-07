<?php
/**
 * Cria a tabela `enderecos` (FSD 11.2).
 *
 * Bairro, cidade e UF NÃO são colunas daqui: vêm de `taxas_entrega` pelo
 * vínculo `taxa_entrega_id`. Isso evita que o endereço do cliente e a tabela
 * de taxas divirjam na grafia do bairro.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela enderecos',
    'up' => [
        "CREATE TABLE `enderecos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `taxa_entrega_id` INT UNSIGNED NOT NULL,
  `apelido` VARCHAR(60) NULL DEFAULT NULL,
  `cep` VARCHAR(8) NULL DEFAULT NULL,
  `logradouro` VARCHAR(180) NOT NULL,
  `numero` VARCHAR(20) NOT NULL,
  `complemento` VARCHAR(80) NULL DEFAULT NULL,
  `referencia` VARCHAR(180) NULL DEFAULT NULL,
  `principal` TINYINT(1) NOT NULL DEFAULT 0,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  `excluido_em` DATETIME NULL DEFAULT NULL,
  `excluido_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_enderecos_usuario` (`usuario_id`, `excluido_em`),
  KEY `ix_enderecos_taxa` (`taxa_entrega_id`),
  CONSTRAINT `fk_enderecos_usuario` FOREIGN KEY (`usuario_id`)
    REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_enderecos_taxa` FOREIGN KEY (`taxa_entrega_id`)
    REFERENCES `taxas_entrega` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `enderecos`',
    ],
];
