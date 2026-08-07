<?php
/**
 * Tabela de rotas do sistema.
 *
 * Ponto único onde uma URL vira controller e ação. Rota que não estiver
 * declarada aqui responde 404 — não existe descoberta automática de
 * controller a partir da URL, justamente para que nenhuma classe interna
 * possa ser alcançada por um endereço inventado.
 *
 * Toda ação que ALTERA dados é POST e valida o token CSRF no controller.
 *
 * As rotas são acumuladas fase a fase, na ordem de docs/PLANO.md.
 */

declare(strict_types=1);

use App\Controllers\Admin\LoginControlador as LoginAdminControlador;
use App\Controllers\Admin\PainelControlador;
use App\Controllers\Publico\CadastroControlador;
use App\Controllers\Publico\CardapioControlador;
use App\Controllers\Publico\HomeControlador;
use App\Controllers\Publico\LoginControlador;
use App\Controllers\Publico\RecuperacaoSenhaControlador;
use App\Controllers\Publico\SenhaProvisoriaControlador;
use App\Core\Roteador;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

return static function (Roteador $roteador): void {
    // --- Área pública (FSD 12.1) -----------------------------------------
    $roteador->get('', HomeControlador::class, 'inicial');
    $roteador->get('cardapio', CardapioControlador::class, 'listar');

    // --- Acesso e conta (FSD 12.1, telas T05 a T08) ----------------------
    $roteador->get('cadastro', CadastroControlador::class, 'formulario');
    $roteador->post('cadastro', CadastroControlador::class, 'cadastrar');

    $roteador->get('entrar', LoginControlador::class, 'formulario');
    $roteador->post('entrar', LoginControlador::class, 'entrar');
    $roteador->post('sair', LoginControlador::class, 'sair');

    $roteador->get('recuperar-senha', RecuperacaoSenhaControlador::class, 'formularioSolicitacao');
    $roteador->post('recuperar-senha', RecuperacaoSenhaControlador::class, 'solicitar');

    $roteador->get('redefinir-senha', RecuperacaoSenhaControlador::class, 'formularioRedefinicao');
    $roteador->post('redefinir-senha', RecuperacaoSenhaControlador::class, 'redefinir');

    // Troca obrigatória da senha provisória (FSD 15.2, passo 7).
    $roteador->get('trocar-senha', SenhaProvisoriaControlador::class, 'formulario');
    $roteador->post('trocar-senha', SenhaProvisoriaControlador::class, 'trocar');

    // --- Área administrativa (FSD 12.2) ----------------------------------
    $roteador->get('admin/entrar', LoginAdminControlador::class, 'formulario');
    $roteador->post('admin/entrar', LoginAdminControlador::class, 'entrar');
    $roteador->post('admin/sair', LoginAdminControlador::class, 'sair');

    $roteador->get('admin', PainelControlador::class, 'inicial');

    // Fase 5  — cardápio: categorias, produtos, adicionais e detalhe do produto
    // Fase 6  — carrinho, checkout e confirmação do pedido
    // Fase 10 — meus pedidos, avaliação, meus dados e endereços do cliente
};
