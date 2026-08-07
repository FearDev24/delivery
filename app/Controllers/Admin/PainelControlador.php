<?php
/**
 * Ponto de chegada da área administrativa depois do login (FSD 15.2, passo 8).
 *
 * O dashboard de verdade é a tela A02 e será construído na Fase 11, junto com
 * os indicadores do dia. Esta tela existe para que a área administrativa
 * tenha um destino protegido já nesta fase — e para provar que a proteção de
 * rota funciona.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class PainelControlador extends Controlador
{
    public function inicial(): void
    {
        $administrador = Permissao::exigirAdministrador();

        $this->exibir('admin/painel', [
            'tituloPagina'  => 'Painel',
            'administrador' => $administrador,
        ], 'admin');
    }
}
