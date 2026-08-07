<?php
/**
 * Cardápio público — tela T02 do FSD.
 *
 * Produto indisponível continua aparecendo, com marcação clara, e não pode
 * ser adicionado ao carrinho. Produto excluído logicamente e categoria
 * inativa somem da tela.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;
use App\Models\CategoriaProduto;
use App\Models\Produto;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CardapioControlador extends Controlador
{
    public function listar(): void
    {
        $categoriaId = (int) $this->parametro('categoria');
        $busca = mb_substr($this->parametro('busca'), 0, 80);

        $categorias = (new CategoriaProduto())->paraSelecao();

        // Filtro por categoria que não existe mais é simplesmente ignorado.
        $idsValidos = array_map(static fn (array $c): int => (int) $c['id'], $categorias);
        $categoriaEscolhida = in_array($categoriaId, $idsValidos, true) ? $categoriaId : null;

        $produtos = (new Produto())->doCardapio($categoriaEscolhida, $busca);

        $this->exibir('publico/cardapio', [
            'tituloPagina'       => 'Cardápio',
            'menuAtivo'          => 'cardapio',
            'categorias'         => $categorias,
            'categoriaEscolhida' => $categoriaEscolhida,
            'busca'              => $busca,
            'grupos'             => $this->agruparPorCategoria($produtos),
        ]);
    }

    /**
     * Organiza a lista plana do banco em grupos por categoria, mantendo a
     * ordem que a consulta já devolveu.
     *
     * @param list<array<string, mixed>> $produtos
     * @return list<array{nome: string, produtos: list<array<string, mixed>>}>
     */
    private function agruparPorCategoria(array $produtos): array
    {
        $grupos = [];

        foreach ($produtos as $produto) {
            $id = (int) $produto['categoria_id'];

            if (!isset($grupos[$id])) {
                $grupos[$id] = ['nome' => (string) $produto['categoria_nome'], 'produtos' => []];
            }

            $grupos[$id]['produtos'][] = $produto;
        }

        return array_values($grupos);
    }
}
