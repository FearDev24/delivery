<?php
/**
 * Acrescenta a configuração `comanda.tamanho_fonte_px` (FSD 20.1 e 27, item 12).
 *
 * A chave nasceu depois do seed inicial, então bancos criados antes desta
 * migration não a têm. A leitura já funcionaria pelo valor padrão em código
 * (App\Models\Configuracao), mas sem o registro a tela A19 gravaria a chave
 * sem tipo nem descrição — e o `exportar-sql` sairia diferente do banco
 * aplicado por migration.
 *
 * O INSERT é condicional: rodar de novo num banco que já tenha a chave não
 * duplica nada.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return [
    'descricao' => 'Acrescenta a configuracao comanda.tamanho_fonte_px',
    'up' => [
        "INSERT INTO `configuracoes` (`chave`, `valor`, `tipo`, `descricao`)
 SELECT 'comanda.tamanho_fonte_px', '12', 'inteiro',
        'Tamanho base da fonte da comanda impressa, em pixels. Minimo 9, maximo 20. Os demais tamanhos da comanda sao proporcionais a este.'
   FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `configuracoes` WHERE `chave` = 'comanda.tamanho_fonte_px')",
    ],
    'down' => [
        "DELETE FROM `configuracoes` WHERE `chave` = 'comanda.tamanho_fonte_px'",
    ],
];
