<?php
/**
 * Avaliações de pedido (FSD 10, entidade 12 e regras da seção 14.8).
 *
 * Três regras que este model faz valer:
 *   - **Uma avaliação por pedido**, garantida pelo índice único da tabela.
 *   - **Não editável** depois de enviada: existe `criar`, não existe atualizar.
 *   - **Visível apenas ao administrador**. O cliente não vê nem a própria
 *     avaliação depois de enviar (FSD 8.2), por isso não há aqui nenhum
 *     método que devolva o conteúdo de uma avaliação para o cliente — só o
 *     `pedidoJaAvaliado`, que responde sim ou não.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Avaliacao extends Modelo
{
    public const NOTA_MINIMA = 1;
    public const NOTA_MAXIMA = 5;

    public static function notaValida(int $nota): bool
    {
        return $nota >= self::NOTA_MINIMA && $nota <= self::NOTA_MAXIMA;
    }

    /**
     * O pedido já foi avaliado?
     *
     * Devolve apenas sim ou não: é o suficiente para a tela do cliente decidir
     * se oferece o formulário, sem expor o conteúdo da avaliação.
     */
    public function pedidoJaAvaliado(int $pedidoId): bool
    {
        return $this->buscarValor(
            'SELECT 1 FROM avaliacoes_pedido WHERE pedido_id = :pedido_id',
            [':pedido_id' => $pedidoId]
        ) !== null;
    }

    /**
     * Grava a avaliação. Sem método de atualização: uma vez enviada, não muda
     * (FSD 14.8).
     */
    public function criar(int $pedidoId, int $usuarioId, int $nota, ?string $comentario): void
    {
        $this->alterar(
            'INSERT INTO avaliacoes_pedido (pedido_id, usuario_id, nota, comentario, criado_em)
             VALUES (:pedido_id, :usuario_id, :nota, :comentario, :criado_em)',
            [
                ':pedido_id'  => $pedidoId,
                ':usuario_id' => $usuarioId,
                ':nota'       => $nota,
                ':comentario' => $comentario,
                ':criado_em'  => Auditoria::agora(),
            ]
        );
    }

    // ---------------------------------------------------------------------
    // Leitura administrativa (tela A16, Fase 12)
    // ---------------------------------------------------------------------

    /**
     * Identificadores dos pedidos já avaliados, entre os informados.
     *
     * Serve para a listagem "meus pedidos" saber, numa consulta só, quais
     * pedidos ainda podem ser avaliados — em vez de perguntar um por um.
     *
     * @param list<int> $pedidosId
     * @return list<int>
     */
    public function avaliadosEntre(array $pedidosId): array
    {
        if ($pedidosId === []) {
            return [];
        }

        // Os identificadores vêm de uma consulta anterior do próprio sistema,
        // não do navegador; ainda assim são convertidos para inteiro antes de
        // entrar na cláusula IN, que não aceita parâmetro de lista.
        $numeros = array_map('intval', $pedidosId);
        $lista = implode(',', $numeros);

        $linhas = $this->buscarTodos(
            "SELECT pedido_id FROM avaliacoes_pedido WHERE pedido_id IN ({$lista})"
        );

        return array_map(static fn (array $linha): int => (int) $linha['pedido_id'], $linhas);
    }
}
