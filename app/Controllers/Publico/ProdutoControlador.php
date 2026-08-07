<?php
/**
 * Detalhe do produto — tela T03 do FSD.
 *
 * A montagem do item e o botão de adicionar ao carrinho entram na Fase 6.
 * Aqui a tela já exibe tudo que o cliente precisa ver para decidir: foto,
 * descrição, preço praticado e os adicionais oferecidos com seus preços.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;
use App\Models\Produto;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ProdutoControlador extends Controlador
{
    public function detalhe(): void
    {
        $id = (int) $this->parametro('id');

        $modelo = new Produto();
        $produto = $modelo->doCardapioPorId($id);

        // Produto excluído, ou de categoria inativa, responde 404 — não
        // confirma que aquele identificador já existiu (FSD 16.4).
        if ($produto === null) {
            $this->naoEncontrado('Produto fora do cardápio.');
        }

        $this->exibir('publico/produto', [
            'tituloPagina' => (string) $produto['nome'],
            'menuAtivo'    => 'cardapio',
            'produto'      => $produto,
            'adicionais'   => $modelo->adicionaisOferecidos($id),
        ]);
    }
}
