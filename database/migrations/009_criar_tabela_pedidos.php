<?php
/**
 * Cria a tabela `pedidos` (FSD 11.2) — registro central da operação.
 *
 * Pontos que sustentam a integridade financeira do sistema:
 *
 * - NÃO tem soft delete. Pedido não se exclui; a saída válida é o cancelamento
 *   (FSD 10, entidade 9).
 * - Guarda CÓPIA histórica de nome e telefone do cliente e do endereço inteiro.
 *   `endereco_id` existe só como referência de origem e pode apontar para um
 *   endereço já excluído logicamente — toda exibição usa as colunas copiadas
 *   (FSD 11.3, item 1).
 * - `concluido_em` é a base do faturamento e do dashboard; `criado_em` é a base
 *   das filas em andamento (FSD 12.2, tela A02).
 *
 * As restrições que dependem de `tipo_entrega` (endereço obrigatório na entrega,
 * taxa zerada na retirada) são validadas na camada de aplicação, porque o MySQL
 * da hospedagem pode não garantir `CHECK` (FSD 11.2).
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Cria a tabela pedidos',
    'up' => [
        "CREATE TABLE `pedidos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `tipo_entrega` ENUM('entrega','retirada') NOT NULL,
  `status` ENUM('recebido','em_preparo','saiu_entrega','entregue','retirado','cancelado') NOT NULL DEFAULT 'recebido',
  `forma_pagamento` ENUM('pix','cartao','dinheiro') NOT NULL,
  `situacao_pagamento` ENUM('pendente','confirmado') NOT NULL DEFAULT 'pendente',
  `pagamento_confirmado_em` DATETIME NULL DEFAULT NULL,
  `pagamento_confirmado_por` INT UNSIGNED NULL DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `valor_taxa_entrega` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `valor_total` DECIMAL(10,2) NOT NULL,
  `tempo_estimado_min` SMALLINT UNSIGNED NOT NULL,
  `observacao_geral` VARCHAR(500) NULL DEFAULT NULL,
  `observacao_interna` VARCHAR(500) NULL DEFAULT NULL,
  `cliente_nome` VARCHAR(120) NOT NULL,
  `cliente_telefone` VARCHAR(20) NOT NULL,
  `endereco_id` INT UNSIGNED NULL DEFAULT NULL,
  `endereco_cep` VARCHAR(8) NULL DEFAULT NULL,
  `endereco_logradouro` VARCHAR(180) NULL DEFAULT NULL,
  `endereco_numero` VARCHAR(20) NULL DEFAULT NULL,
  `endereco_complemento` VARCHAR(80) NULL DEFAULT NULL,
  `endereco_referencia` VARCHAR(180) NULL DEFAULT NULL,
  `endereco_bairro` VARCHAR(120) NULL DEFAULT NULL,
  `endereco_cidade` VARCHAR(120) NULL DEFAULT NULL,
  `endereco_uf` CHAR(2) NULL DEFAULT NULL,
  `cancelado_em` DATETIME NULL DEFAULT NULL,
  `cancelado_por` INT UNSIGNED NULL DEFAULT NULL,
  `cancelado_por_perfil` ENUM('administrador','cliente') NULL DEFAULT NULL,
  `motivo_cancelamento` VARCHAR(300) NULL DEFAULT NULL,
  `impresso` TINYINT(1) NOT NULL DEFAULT 0,
  `impresso_em` DATETIME NULL DEFAULT NULL,
  `qtd_impressoes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `concluido_em` DATETIME NULL DEFAULT NULL,
  `criado_em` DATETIME NOT NULL,
  `criado_por` INT UNSIGNED NULL DEFAULT NULL,
  `atualizado_em` DATETIME NULL DEFAULT NULL,
  `atualizado_por` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_pedidos_status` (`status`, `criado_em`),
  KEY `ix_pedidos_criado_em` (`criado_em`),
  KEY `ix_pedidos_usuario` (`usuario_id`, `criado_em`),
  KEY `ix_pedidos_pagamento` (`situacao_pagamento`, `status`),
  KEY `ix_pedidos_impresso` (`impresso`, `criado_em`),
  KEY `ix_pedidos_concluido_em` (`concluido_em`),
  CONSTRAINT `fk_pedidos_usuario` FOREIGN KEY (`usuario_id`)
    REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pedidos_endereco` FOREIGN KEY (`endereco_id`)
    REFERENCES `enderecos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pedidos_pagamento_confirmado_por` FOREIGN KEY (`pagamento_confirmado_por`)
    REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pedidos_cancelado_por` FOREIGN KEY (`cancelado_por`)
    REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        'DROP TABLE IF EXISTS `pedidos`',
    ],
];
