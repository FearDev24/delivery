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

use App\Controllers\Admin\AdicionalControlador;
use App\Controllers\Admin\BannerControlador;
use App\Controllers\Admin\AvaliacaoControlador;
use App\Controllers\Admin\CategoriaControlador;
use App\Controllers\Admin\ClienteControlador;
use App\Controllers\Admin\ConfiguracaoControlador;
use App\Controllers\Admin\CategoriaDespesaControlador;
use App\Controllers\Admin\DespesaControlador;
use App\Controllers\Admin\EstoqueControlador;
use App\Controllers\Admin\FaturamentoControlador;
use App\Controllers\Admin\HorarioControlador;
use App\Controllers\Admin\LogControlador;
use App\Controllers\Admin\LoginControlador as LoginAdminControlador;
use App\Controllers\Admin\PainelControlador;
use App\Controllers\Admin\PedidoControlador as PedidoAdminControlador;
use App\Controllers\Admin\ProdutoControlador as ProdutoAdminControlador;
use App\Controllers\Admin\TaxaEntregaControlador;
use App\Controllers\Cliente\CarrinhoControlador;
use App\Controllers\Cliente\CheckoutControlador;
use App\Controllers\Cliente\ContaControlador;
use App\Controllers\Cliente\EnderecoControlador;
use App\Controllers\Cliente\PedidoControlador;
use App\Controllers\Publico\AplicativoControlador;
use App\Controllers\Publico\CadastroControlador;
use App\Controllers\Publico\CardapioControlador;
use App\Controllers\Publico\HomeControlador;
use App\Controllers\Publico\LoginControlador;
use App\Controllers\Publico\ProdutoControlador;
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

    // Manifesto do aplicativo — acréscimo ao escopo, fora do FSD. Rota e não
    // arquivo: o .htaccess bloqueia .json e os endereços precisam ser
    // dinâmicos para o sistema funcionar em subpasta.
    $roteador->get('manifesto', AplicativoControlador::class, 'manifesto');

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

    // --- Operação dos pedidos (FSD 12.2, telas A03, A04 e A05) -----------
    $roteador->get('admin/pedidos', PedidoAdminControlador::class, 'painel');
    $roteador->get('admin/pedidos/detalhe', PedidoAdminControlador::class, 'detalhe');
    $roteador->get('admin/pedidos/comanda', PedidoAdminControlador::class, 'comanda');
    $roteador->post('admin/pedidos/status', PedidoAdminControlador::class, 'avancarStatus');
    $roteador->post('admin/pedidos/tempo', PedidoAdminControlador::class, 'ajustarTempo');
    $roteador->post('admin/pedidos/reimprimir', PedidoAdminControlador::class, 'reimprimir');

    // Rota própria para o cancelamento: exige motivo, grava autoria e perfil,
    // e vai para o log de segurança (F08).
    $roteador->post('admin/pedidos/cancelar', PedidoAdminControlador::class, 'cancelar');
    $roteador->post('admin/pedidos/pagamento', PedidoAdminControlador::class, 'confirmarPagamento');
    $roteador->post('admin/pedidos/observacao', PedidoAdminControlador::class, 'salvarObservacaoInterna');

    // Rotas internas do painel — autenticadas e restritas ao administrador.
    // NÃO são API pública: não aceitam origem externa e devolvem o mínimo
    // necessário (FSD 9.10).
    $roteador->get('admin/pedidos/verificar', PedidoAdminControlador::class, 'verificarNovos');
    $roteador->post('admin/pedidos/impresso', PedidoAdminControlador::class, 'marcarImpresso');

    // --- Cardápio: gestão (FSD 12.2, telas A06, A07 e A08) ---------------
    $roteador->get('admin/categorias', CategoriaControlador::class, 'listar');
    $roteador->get('admin/categorias/novo', CategoriaControlador::class, 'formulario');
    $roteador->get('admin/categorias/editar', CategoriaControlador::class, 'formulario');
    $roteador->post('admin/categorias/salvar', CategoriaControlador::class, 'salvar');
    $roteador->post('admin/categorias/alternar', CategoriaControlador::class, 'alternar');
    $roteador->post('admin/categorias/excluir', CategoriaControlador::class, 'excluir');

    $roteador->get('admin/produtos', ProdutoAdminControlador::class, 'listar');
    $roteador->get('admin/produtos/novo', ProdutoAdminControlador::class, 'formulario');
    $roteador->get('admin/produtos/editar', ProdutoAdminControlador::class, 'formulario');
    $roteador->post('admin/produtos/salvar', ProdutoAdminControlador::class, 'salvar');
    $roteador->post('admin/produtos/alternar', ProdutoAdminControlador::class, 'alternar');
    $roteador->post('admin/produtos/excluir', ProdutoAdminControlador::class, 'excluir');

    $roteador->get('admin/adicionais', AdicionalControlador::class, 'listar');
    $roteador->get('admin/adicionais/novo', AdicionalControlador::class, 'formulario');
    $roteador->get('admin/adicionais/editar', AdicionalControlador::class, 'formulario');
    $roteador->post('admin/adicionais/salvar', AdicionalControlador::class, 'salvar');
    $roteador->post('admin/adicionais/alternar', AdicionalControlador::class, 'alternar');
    $roteador->post('admin/adicionais/excluir', AdicionalControlador::class, 'excluir');

    // --- Clientes e avaliações (FSD 12.2, telas A14, A15 e A16) ----------
    // O administrador NÃO edita dados cadastrais de cliente (FSD 8.1): não
    // existe rota de salvar aqui, só a de bloquear e desbloquear.
    $roteador->get('admin/clientes', ClienteControlador::class, 'listar');
    $roteador->get('admin/clientes/detalhe', ClienteControlador::class, 'detalhe');
    $roteador->post('admin/clientes/bloqueio', ClienteControlador::class, 'alternarBloqueio');

    $roteador->get('admin/avaliacoes', AvaliacaoControlador::class, 'listar');

    // --- Estoque manual (FSD 12.2, tela A10) -----------------------------
    $roteador->get('admin/estoque', EstoqueControlador::class, 'listar');
    $roteador->get('admin/estoque/novo', EstoqueControlador::class, 'formulario');
    $roteador->get('admin/estoque/editar', EstoqueControlador::class, 'formulario');
    $roteador->post('admin/estoque/salvar', EstoqueControlador::class, 'salvar');
    $roteador->post('admin/estoque/ajustar', EstoqueControlador::class, 'ajustar');
    $roteador->post('admin/estoque/excluir', EstoqueControlador::class, 'excluir');

    // --- Financeiro (FSD 12.2, telas A11, A12 e A13) ---------------------
    $roteador->get('admin/despesas/categorias', CategoriaDespesaControlador::class, 'listar');
    $roteador->get('admin/despesas/categorias/novo', CategoriaDespesaControlador::class, 'formulario');
    $roteador->get('admin/despesas/categorias/editar', CategoriaDespesaControlador::class, 'formulario');
    $roteador->post('admin/despesas/categorias/salvar', CategoriaDespesaControlador::class, 'salvar');
    $roteador->post('admin/despesas/categorias/alternar', CategoriaDespesaControlador::class, 'alternar');
    $roteador->post('admin/despesas/categorias/excluir', CategoriaDespesaControlador::class, 'excluir');

    $roteador->get('admin/despesas', DespesaControlador::class, 'listar');
    $roteador->get('admin/despesas/novo', DespesaControlador::class, 'formulario');
    $roteador->get('admin/despesas/editar', DespesaControlador::class, 'formulario');
    $roteador->post('admin/despesas/salvar', DespesaControlador::class, 'salvar');
    $roteador->post('admin/despesas/excluir', DespesaControlador::class, 'excluir');

    $roteador->get('admin/faturamento', FaturamentoControlador::class, 'relatorio');

    // --- Promoções: banners (FSD 12.2, tela A09) -------------------------
    $roteador->get('admin/banners', BannerControlador::class, 'listar');
    $roteador->get('admin/banners/novo', BannerControlador::class, 'formulario');
    $roteador->get('admin/banners/editar', BannerControlador::class, 'formulario');
    $roteador->post('admin/banners/salvar', BannerControlador::class, 'salvar');
    $roteador->post('admin/banners/alternar', BannerControlador::class, 'alternar');
    $roteador->post('admin/banners/excluir', BannerControlador::class, 'excluir');

    // --- Operação: taxas por bairro (FSD 12.2, tela A17) -----------------
    $roteador->get('admin/taxas', TaxaEntregaControlador::class, 'listar');
    $roteador->get('admin/taxas/novo', TaxaEntregaControlador::class, 'formulario');
    $roteador->get('admin/taxas/editar', TaxaEntregaControlador::class, 'formulario');
    $roteador->post('admin/taxas/salvar', TaxaEntregaControlador::class, 'salvar');
    $roteador->post('admin/taxas/alternar', TaxaEntregaControlador::class, 'alternar');
    $roteador->post('admin/taxas/excluir', TaxaEntregaControlador::class, 'excluir');

    // --- Operação: horário de funcionamento (FSD 12.2, tela A18) ---------
    $roteador->get('admin/horarios', HorarioControlador::class, 'listar');
    $roteador->post('admin/horarios/adicionar', HorarioControlador::class, 'adicionar');
    $roteador->post('admin/horarios/remover', HorarioControlador::class, 'remover');
    $roteador->post('admin/horarios/dia', HorarioControlador::class, 'alternarDia');

    // --- Configurações do sistema (FSD 12.2, tela A19, e FSD 20.1) -------
    $roteador->get('admin/configuracoes', ConfiguracaoControlador::class, 'formulario');
    $roteador->post('admin/configuracoes/salvar', ConfiguracaoControlador::class, 'salvar');
    $roteador->post('admin/configuracoes/restaurar-comanda', ConfiguracaoControlador::class, 'restaurarComanda');
    $roteador->get('admin/configuracoes/previa-comanda', ConfiguracaoControlador::class, 'previaComanda');

    // --- Consulta de logs (FSD 12.2, tela A20, e FSD 19) -----------------
    // Somente leitura: log não é editado nem excluído pela interface
    // (FSD 19.2, retenção). Não existe rota POST aqui, e é de propósito.
    $roteador->get('admin/logs', LogControlador::class, 'erros');
    $roteador->get('admin/logs/erros', LogControlador::class, 'erros');
    $roteador->get('admin/logs/seguranca', LogControlador::class, 'seguranca');
    $roteador->get('admin/logs/erro', LogControlador::class, 'detalheErro');
    $roteador->get('admin/logs/evento', LogControlador::class, 'detalheSeguranca');

    // --- Cardápio: visão do cliente (FSD 12.1, tela T03) -----------------
    $roteador->get('produto', ProdutoControlador::class, 'detalhe');

    // --- Carrinho (FSD 12.1, tela T04) -----------------------------------
    // O carrinho é público: visitante monta, mas só finaliza autenticado
    // (FSD 8.3).
    $roteador->get('carrinho', CarrinhoControlador::class, 'ver');
    $roteador->post('carrinho/adicionar', CarrinhoControlador::class, 'adicionar');
    $roteador->post('carrinho/atualizar', CarrinhoControlador::class, 'atualizar');
    $roteador->post('carrinho/remover', CarrinhoControlador::class, 'remover');
    $roteador->post('carrinho/esvaziar', CarrinhoControlador::class, 'esvaziar');
    $roteador->post('carrinho/observacao', CarrinhoControlador::class, 'salvarObservacao');

    // --- Checkout e confirmação (FSD 12.1, telas T12 e T13) --------------
    $roteador->get('checkout', CheckoutControlador::class, 'formulario');
    $roteador->post('checkout/confirmar', CheckoutControlador::class, 'confirmar');
    $roteador->get('pedido-confirmado', PedidoControlador::class, 'confirmacao');
    // Cancelamento pelo cliente — só enquanto o status for "Recebido" (F08).
    $roteador->post('pedido/cancelar', PedidoControlador::class, 'cancelar');

    // --- Meus pedidos (FSD 12.1, telas T14, T15 e T16) -------------------
    $roteador->get('meus-pedidos', PedidoControlador::class, 'listar');
    $roteador->get('meus-pedidos/detalhe', PedidoControlador::class, 'detalhe');
    $roteador->get('meus-pedidos/avaliar', PedidoControlador::class, 'formularioAvaliacao');
    $roteador->post('meus-pedidos/avaliar', PedidoControlador::class, 'avaliar');

    // --- Minha conta (FSD 12.1, tela T09) --------------------------------
    $roteador->get('minha-conta', ContaControlador::class, 'formulario');
    $roteador->post('minha-conta/salvar', ContaControlador::class, 'salvar');
    $roteador->post('minha-conta/senha', ContaControlador::class, 'trocarSenha');

    // --- Endereços do cliente (FSD 12.1, telas T10 e T11) ----------------
    $roteador->get('meus-enderecos', EnderecoControlador::class, 'listar');
    $roteador->get('meus-enderecos/novo', EnderecoControlador::class, 'formulario');
    $roteador->get('meus-enderecos/editar', EnderecoControlador::class, 'formulario');
    $roteador->post('meus-enderecos/salvar', EnderecoControlador::class, 'salvar');
    $roteador->post('meus-enderecos/principal', EnderecoControlador::class, 'definirPrincipal');
    $roteador->post('meus-enderecos/excluir', EnderecoControlador::class, 'excluir');
};
