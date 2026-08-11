<?php
/**
 * Avaliações recebidas — tela A16 do FSD.
 *
 * Esta é a ÚNICA tela do sistema que mostra o conteúdo de uma avaliação. Ela
 * é exclusiva do administrador: o cliente não vê nem a própria avaliação
 * depois de enviar (FSD 8.2 e 14.8). Não existe exibição pública.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Validador;
use App\Models\Avaliacao;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class AvaliacaoControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $filtros = [
            'de'   => Validador::dataValida($this->parametro('de')),
            'ate'  => Validador::dataValida($this->parametro('ate')),
            'nota' => $this->notaFiltrada(),
        ];

        $modelo = new Avaliacao();

        $this->exibir('admin/avaliacoes', [
            'tituloPagina' => 'Avaliações',
            'menuAtivo'    => 'avaliacoes',
            'avaliacoes'   => $modelo->listarParaAdmin($filtros),
            'resumo'       => $modelo->resumoParaAdmin($filtros),
            'filtros'      => $filtros,
        ], 'admin');
    }

    /**
     * Nota do filtro, aceitando apenas 1 a 5.
     */
    private function notaFiltrada(): ?int
    {
        $nota = (int) $this->parametro('nota');

        return Avaliacao::notaValida($nota) ? $nota : null;
    }
}
