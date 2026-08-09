<?php
/**
 * Carrinho de compras, guardado na sessão (FSD 13, fluxo F04).
 *
 * Regra central desta classe: o carrinho guarda **identificadores e
 * quantidades**, nunca preços. Preço vindo do navegador jamais é aceito
 * (FSD 11.3, item 2). Quem calcula valor é a CalculadoraPedido, relendo o
 * banco a cada exibição.
 *
 * O carrinho não vai para o banco na primeira versão (FSD 13, F04): ele vive
 * na sessão e some quando ela termina.
 */

declare(strict_types=1);

namespace App\Core;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Carrinho
{
    private const CHAVE = 'carrinho';

    /** Teto de segurança: evita que um POST repetido encha a sessão. */
    private const QUANTIDADE_MAXIMA = 99;
    private const ITENS_MAXIMOS = 50;

    /**
     * Acrescenta um item ao carrinho.
     *
     * Itens com o mesmo produto, os mesmos adicionais e a mesma observação
     * são somados em vez de duplicados — é o que a pessoa espera ao adicionar
     * o mesmo lanche duas vezes.
     *
     * @param list<int> $adicionaisId
     */
    public static function adicionar(int $produtoId, int $quantidade, array $adicionaisId, string $observacao): void
    {
        $quantidade = self::limitarQuantidade($quantidade);

        // Cada adicional entra no máximo uma vez por item (FSD 14.5).
        $adicionaisId = array_values(array_unique(array_map('intval', $adicionaisId)));
        sort($adicionaisId);

        $observacao = mb_substr(trim($observacao), 0, 300);
        $itens = self::itens();
        $assinatura = self::assinatura($produtoId, $adicionaisId, $observacao);

        foreach ($itens as $indice => $item) {
            if ($item['assinatura'] === $assinatura) {
                $itens[$indice]['quantidade'] = self::limitarQuantidade(
                    (int) $item['quantidade'] + $quantidade
                );

                self::gravar($itens);

                return;
            }
        }

        if (count($itens) >= self::ITENS_MAXIMOS) {
            return;
        }

        $itens[] = [
            'assinatura'   => $assinatura,
            'produto_id'   => $produtoId,
            'quantidade'   => $quantidade,
            'adicionais'   => $adicionaisId,
            'observacao'   => $observacao,
        ];

        self::gravar($itens);
    }

    /**
     * Altera a quantidade de um item. Quantidade zero remove o item.
     */
    public static function alterarQuantidade(string $assinatura, int $quantidade): void
    {
        if ($quantidade <= 0) {
            self::remover($assinatura);

            return;
        }

        $itens = self::itens();

        foreach ($itens as $indice => $item) {
            if ($item['assinatura'] === $assinatura) {
                $itens[$indice]['quantidade'] = self::limitarQuantidade($quantidade);
                self::gravar($itens);

                return;
            }
        }
    }

    public static function remover(string $assinatura): void
    {
        $itens = array_values(array_filter(
            self::itens(),
            static fn (array $item): bool => $item['assinatura'] !== $assinatura
        ));

        self::gravar($itens);
    }

    public static function esvaziar(): void
    {
        unset($_SESSION[self::CHAVE]);
    }

    /**
     * Itens crus da sessão, sem preço.
     *
     * @return list<array{assinatura: string, produto_id: int, quantidade: int,
     *                    adicionais: list<int>, observacao: string}>
     */
    public static function itens(): array
    {
        $itens = $_SESSION[self::CHAVE]['itens'] ?? [];

        return is_array($itens) ? array_values($itens) : [];
    }

    public static function vazio(): bool
    {
        return self::itens() === [];
    }

    /**
     * Soma das quantidades — é o número exibido no cabeçalho.
     */
    public static function quantidadeTotal(): int
    {
        $total = 0;

        foreach (self::itens() as $item) {
            $total += (int) $item['quantidade'];
        }

        return $total;
    }

    // ---------------------------------------------------------------------
    // Observação geral do pedido
    // ---------------------------------------------------------------------

    public static function definirObservacaoGeral(string $observacao): void
    {
        $_SESSION[self::CHAVE]['observacao_geral'] = mb_substr(trim($observacao), 0, 500);
    }

    public static function observacaoGeral(): string
    {
        return (string) ($_SESSION[self::CHAVE]['observacao_geral'] ?? '');
    }

    // ---------------------------------------------------------------------
    // Apoio
    // ---------------------------------------------------------------------

    /**
     * Identidade do item dentro do carrinho.
     *
     * É um resumo do produto + adicionais + observação. Serve para agrupar
     * itens iguais e para identificar a linha nos formulários de alterar e
     * remover, sem expor índice de array.
     *
     * @param list<int> $adicionaisId
     */
    private static function assinatura(int $produtoId, array $adicionaisId, string $observacao): string
    {
        return substr(
            hash('sha256', $produtoId . '|' . implode(',', $adicionaisId) . '|' . $observacao),
            0,
            16
        );
    }

    private static function limitarQuantidade(int $quantidade): int
    {
        return max(1, min(self::QUANTIDADE_MAXIMA, $quantidade));
    }

    /**
     * @param list<array<string, mixed>> $itens
     */
    private static function gravar(array $itens): void
    {
        $_SESSION[self::CHAVE]['itens'] = array_values($itens);
    }
}
