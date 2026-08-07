<?php
/**
 * Tabela de rotas do sistema.
 *
 * Ponto único onde uma URL vira controller e ação. Rota que não estiver
 * declarada aqui responde 404 — não existe descoberta automática de
 * controller a partir da URL, justamente para que nenhuma classe interna
 * possa ser alcançada por um endereço inventado.
 *
 * As rotas são acumuladas fase a fase, na ordem de docs/PLANO.md.
 */

declare(strict_types=1);

use App\Controllers\Publico\CardapioControlador;
use App\Controllers\Publico\HomeControlador;
use App\Core\Roteador;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return static function (Roteador $roteador): void {
    // --- Área pública (FSD 12.1) -----------------------------------------
    $roteador->get('', HomeControlador::class, 'inicial');
    $roteador->get('cardapio', CardapioControlador::class, 'listar');

    // Fase 4  — cadastro, login, logout e recuperação de senha
    // Fase 5  — detalhe do produto e área administrativa do cardápio
    // Fase 6  — carrinho, checkout e confirmação do pedido
};
