<?php
/**
 * Home da área pública — tela T01 do FSD.
 *
 * Nesta fase a home apresenta a loja e o caminho para o cardápio. O carrossel
 * de banners e a indicação de loja aberta ou fechada dependem de módulos que
 * ainda não existem e entram nas Fases 9 e 13.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class HomeControlador extends Controlador
{
    public function inicial(): void
    {
        $this->exibir('publico/home', [
            'tituloPagina' => 'Início',
            'menuAtivo'    => 'home',
        ]);
    }
}
