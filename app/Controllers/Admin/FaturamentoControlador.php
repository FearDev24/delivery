<?php
/**
 * Relatório de faturamento — tela A13 do FSD.
 *
 * Regra de cálculo do fluxo F15:
 *   - Vendas: soma do total dos pedidos CONCLUÍDOS, pela data de CONCLUSÃO.
 *     Pedido cancelado nunca entra.
 *   - Despesas: soma das despesas ativas com data dentro do período.
 *   - Resultado: vendas menos despesas.
 *   - Mais a divisão das vendas entre pagamento confirmado e pendente, para o
 *     administrador enxergar quanto do faturamento ainda não foi confirmado.
 *
 * **Sem exportação** (FSD 9.9 e 22.2): o relatório existe apenas em tela.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Validador;
use App\Models\Despesa;
use App\Models\Pedido;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class FaturamentoControlador extends Controlador
{
    public function relatorio(): void
    {
        Permissao::exigirAdministrador();

        // O período é obrigatório (FSD 22.1). Sem escolha, o relatório abre
        // no mês corrente, que é o recorte mais pedido no dia a dia.
        $de = Validador::dataValida($this->parametro('de')) ?? date('Y-m-01');
        $ate = Validador::dataValida($this->parametro('ate')) ?? date('Y-m-t');

        // Período invertido não é erro do usuário: é só ordem trocada.
        if ($de > $ate) {
            [$de, $ate] = [$ate, $de];
        }

        $vendas = (new Pedido())->vendasNoPeriodo($de, $ate);
        $modeloDespesa = new Despesa();
        $totalDespesas = $modeloDespesa->totalNoPeriodo($de, $ate);

        $this->exibir('admin/faturamento', [
            'tituloPagina'      => 'Faturamento',
            'menuAtivo'         => 'faturamento',
            'de'                => $de,
            'ate'               => $ate,
            'vendas'            => $vendas,
            'totalDespesas'     => $totalDespesas,
            'resultado'         => round($vendas['total'] - $totalDespesas, 2),
            // Ticket médio só faz sentido havendo pedido no período.
            'ticketMedio'       => $vendas['quantidade'] > 0
                ? round($vendas['total'] / $vendas['quantidade'], 2)
                : 0.0,
            'despesasPorCategoria' => $modeloDespesa->totalPorCategoriaNoPeriodo($de, $ate),
        ], 'admin');
    }
}
