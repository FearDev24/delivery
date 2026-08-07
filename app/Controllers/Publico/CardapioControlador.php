<?php
/**
 * Cardápio público — tela T02 do FSD.
 *
 * Nesta fase a tela existe apenas no estado vazio, que é um dos estados
 * obrigatórios da seção 12 do FSD. Categorias, produtos, busca e preço
 * promocional entram na Fase 5, junto com o cadastro do cardápio.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CardapioControlador extends Controlador
{
    public function listar(): void
    {
        $this->exibir('publico/cardapio', [
            'tituloPagina' => 'Cardápio',
            'menuAtivo'    => 'cardapio',
            // A listagem real chega na Fase 5. Hoje a tela exercita o estado
            // vazio, com a mesma estrutura que receberá os produtos.
            'categorias'   => [],
        ]);
    }
}
