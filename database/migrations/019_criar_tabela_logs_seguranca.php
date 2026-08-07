<?php
/**
 * Cria a tabela `logs_seguranca` (FSD 11.2 e 19.2).
 *
 * `evento` guarda um código da lista fechada da seção 19.2 do FSD. Novos
 * eventos devem ser acrescentados àquela lista, nunca inventados no código.
 *
 * Como em `logs_erro`, `usuario_id` fica sem chave estrangeira para que o
 * registro do evento nunca dependa da integridade de outra tabela.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela logs_seguranca',
    'up' => [
        "CREATE TABLE `logs_seguranca` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ocorrido_em` DATETIME NOT NULL,
  `evento` VARCHAR(60) NOT NULL,
  `descricao` VARCHAR(500) NULL DEFAULT NULL,
  `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
  `email_informado` VARCHAR(180) NULL DEFAULT NULL,
  `entidade` VARCHAR(60) NULL DEFAULT NULL,
  `registro_id` INT UNSIGNED NULL DEFAULT NULL,
  `ip` VARCHAR(45) NULL DEFAULT NULL,
  `navegador` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_logs_seguranca_ocorrido_em` (`ocorrido_em`),
  KEY `ix_logs_seguranca_evento` (`evento`, `ocorrido_em`),
  KEY `ix_logs_seguranca_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `logs_seguranca`',
    ],
];
