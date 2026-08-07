<?php
/**
 * Formatação de valores para exibição.
 *
 * Ponto único de formatação: se o padrão mudar, muda aqui e vale em todas as
 * telas, inclusive na comanda impressa.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

if (!function_exists('moeda')) {
    /**
     * Valor em reais, no padrão brasileiro: R$ 1.234,56.
     */
    function moeda(float $valor): string
    {
        return 'R$ ' . number_format($valor, 2, ',', '.');
    }
}

if (!function_exists('data_br')) {
    /**
     * Data no formato brasileiro. Recebe o valor como veio do banco.
     */
    function data_br(?string $dataHora, bool $comHora = false): string
    {
        if ($dataHora === null || $dataHora === '') {
            return '';
        }

        $momento = strtotime($dataHora);

        if ($momento === false) {
            return '';
        }

        return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $momento);
    }
}
