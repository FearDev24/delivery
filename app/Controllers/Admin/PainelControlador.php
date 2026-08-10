<?php
/**
 * Dashboard — tela A02 do FSD.
 *
 * É a primeira tela que o administrador abre. Ela precisa ser rápida: os
 * números saem de duas consultas AGREGADAS restritas ao dia corrente, nunca de
 * uma varredura da tabela de pedidos (FSD 12.2, "Desempenho").
 *
 * A base de data de cada indicador é a da tabela da seção 12.2: as filas em
 * andamento por `criado_em`; **os concluídos e o faturamento por
 * `concluido_em`**, para o número bater com o relatório A13 filtrado pelo
 * mesmo dia.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\HorarioFuncionamento;
use App\Core\Permissao;
use App\Core\StatusPedido;
use App\Models\Pedido;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class PainelControlador extends Controlador
{
    public function inicial(): void
    {
        $administrador = Permissao::exigirAdministrador();

        // O dia vem do PHP, no fuso da aplicação (FSD 20.3).
        $hoje = date('Y-m-d');

        $this->exibir('admin/painel', [
            'tituloPagina'  => 'Dashboard',
            'menuAtivo'     => 'painel',
            'administrador' => $administrador,
            'hoje'          => $hoje,
            'indicadores'   => (new Pedido())->indicadoresDoDia($hoje),
            'lojaAberta'    => HorarioFuncionamento::abertaAgora(),
            'horarioDeHoje' => HorarioFuncionamento::textoDeHoje(),
            // Cada indicador leva ao painel já filtrado pelo status
            // correspondente (FSD 12.2, A02).
            'statusRecebido'    => StatusPedido::RECEBIDO,
            'statusEmPreparo'   => StatusPedido::EM_PREPARO,
            'statusSaiuEntrega' => StatusPedido::SAIU_ENTREGA,
        ], 'admin');
    }
}
