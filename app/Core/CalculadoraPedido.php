<?php
/**
 * Cálculo do pedido — serviço COMPARTILHADO (FSD 5.4).
 *
 * Este é o único lugar do sistema que transforma o carrinho em valores. Ele é
 * usado pela tela do carrinho (T04), pelo checkout (T12) e pela gravação do
 * pedido (F05). Não pode haver uma segunda implementação em lugar nenhum: se
 * a regra de preço mudar, muda aqui e vale para todas as áreas.
 *
 * Regras que este serviço faz valer:
 *   - Preço vem SEMPRE do banco, relido no momento do cálculo. Nada do
 *     navegador é aceito (FSD 11.3, item 2 e 14.7).
 *   - Preço promocional vigente tem precedência sobre o preço regular.
 *   - Adicional só conta se estiver ativo, não excluído e realmente vinculado
 *     ao produto (FSD 13, F04, passo 2).
 *   - Cada adicional entra no máximo uma vez por item (FSD 14.5).
 *   - Item indisponível ou removido é sinalizado e bloqueia a finalização
 *     (FSD 12.1, T04 e 14.7).
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Produto;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CalculadoraPedido
{
    private Produto $produtos;

    public function __construct()
    {
        $this->produtos = new Produto();
    }

    /**
     * Monta o resumo do carrinho com os preços atuais do banco.
     *
     * @param list<array{assinatura: string, produto_id: int, quantidade: int,
     *                   adicionais: list<int>, observacao: string}> $itensCarrinho
     * @return array{itens: list<array<string, mixed>>, subtotal: float,
     *               temImpedimento: bool, impedimentos: list<string>}
     */
    public function resumir(array $itensCarrinho): array
    {
        $itens = [];
        $subtotal = 0.0;
        $impedimentos = [];

        foreach ($itensCarrinho as $itemCarrinho) {
            $item = $this->resolverItem($itemCarrinho);
            $itens[] = $item;

            if ($item['impedimento'] !== null) {
                $impedimentos[] = $item['impedimento'];

                continue;
            }

            $subtotal += $item['subtotal_item'];
        }

        return [
            'itens'          => $itens,
            'subtotal'       => round($subtotal, 2),
            'temImpedimento' => $impedimentos !== [],
            'impedimentos'   => $impedimentos,
        ];
    }

    /**
     * Resolve um item do carrinho contra o cadastro atual.
     *
     * @param array{assinatura: string, produto_id: int, quantidade: int,
     *              adicionais: list<int>, observacao: string} $itemCarrinho
     * @return array<string, mixed>
     */
    private function resolverItem(array $itemCarrinho): array
    {
        $produto = $this->produtos->doCardapioPorId($itemCarrinho['produto_id']);

        // Produto excluído logicamente ou de categoria desativada some do
        // cardápio: o item fica no carrinho apenas para ser removido.
        if ($produto === null) {
            return $this->itemComImpedimento(
                $itemCarrinho,
                'Um item do seu carrinho não está mais disponível.'
            );
        }

        if ((int) $produto['disponivel'] !== 1) {
            return $this->itemComImpedimento(
                $itemCarrinho,
                sprintf('"%s" não está disponível no momento.', (string) $produto['nome']),
                (string) $produto['nome']
            );
        }

        $precoUnitario = Produto::precoPraticado($produto);
        $adicionais = $this->resolverAdicionais(
            $itemCarrinho['produto_id'],
            $itemCarrinho['adicionais']
        );

        $somaAdicionais = 0.0;

        foreach ($adicionais as $adicional) {
            $somaAdicionais += $adicional['preco'];
        }

        $quantidade = (int) $itemCarrinho['quantidade'];

        // Fórmula da seção 11.2 do FSD: (unitário + adicionais) * quantidade.
        $subtotalItem = round(($precoUnitario + $somaAdicionais) * $quantidade, 2);

        return [
            'assinatura'     => $itemCarrinho['assinatura'],
            'produto_id'     => (int) $produto['id'],
            'produto_nome'   => (string) $produto['nome'],
            'imagem_arquivo' => $produto['imagem_arquivo'] === null ? null : (string) $produto['imagem_arquivo'],
            'preco_unitario' => $precoUnitario,
            'preco_original' => (float) $produto['preco'],
            'em_promocao'    => Produto::emPromocao($produto),
            'quantidade'     => $quantidade,
            'adicionais'     => $adicionais,
            'observacao'     => (string) $itemCarrinho['observacao'],
            'subtotal_item'  => $subtotalItem,
            'impedimento'    => null,
        ];
    }

    /**
     * Devolve apenas os adicionais que continuam válidos para aquele produto.
     *
     * Um adicional escolhido lá atrás pode ter sido desativado, excluído ou
     * desvinculado desde então. Nesse caso ele simplesmente não é cobrado.
     *
     * @param list<int> $escolhidos
     * @return list<array{id: int, nome: string, preco: float}>
     */
    private function resolverAdicionais(int $produtoId, array $escolhidos): array
    {
        if ($escolhidos === []) {
            return [];
        }

        $oferecidos = $this->produtos->adicionaisOferecidos($produtoId);
        $porId = [];

        foreach ($oferecidos as $adicional) {
            $porId[(int) $adicional['id']] = $adicional;
        }

        $resolvidos = [];

        // array_unique protege contra o mesmo adicional repetido no POST.
        foreach (array_unique($escolhidos) as $adicionalId) {
            if (!isset($porId[$adicionalId])) {
                continue;
            }

            $resolvidos[] = [
                'id'    => $adicionalId,
                'nome'  => (string) $porId[$adicionalId]['nome'],
                'preco' => (float) $porId[$adicionalId]['preco'],
            ];
        }

        return $resolvidos;
    }

    /**
     * @param array{assinatura: string, produto_id: int, quantidade: int,
     *              adicionais: list<int>, observacao: string} $itemCarrinho
     * @return array<string, mixed>
     */
    private function itemComImpedimento(array $itemCarrinho, string $motivo, string $nome = 'Item indisponível'): array
    {
        return [
            'assinatura'     => $itemCarrinho['assinatura'],
            'produto_id'     => (int) $itemCarrinho['produto_id'],
            'produto_nome'   => $nome,
            'imagem_arquivo' => null,
            'preco_unitario' => 0.0,
            'preco_original' => 0.0,
            'em_promocao'    => false,
            'quantidade'     => (int) $itemCarrinho['quantidade'],
            'adicionais'     => [],
            'observacao'     => (string) $itemCarrinho['observacao'],
            'subtotal_item'  => 0.0,
            'impedimento'    => $motivo,
        ];
    }
}
