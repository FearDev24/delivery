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
    // Leitura administrativa (tela A16)
    // ---------------------------------------------------------------------

    /**
     * Avaliações recebidas, com filtros por período e nota (tela A16).
     *
     * Esta consulta existe SÓ para o administrador. O cliente nunca chega
     * aqui: a avaliação é exclusiva da loja (FSD 14.8).
     *
     * O nome vem de `pedidos.cliente_nome`, que é a cópia histórica gravada na
     * compra — não do cadastro atual (FSD 11.3, item 1).
     *
     * @param array{de: ?string, ate: ?string, nota: ?int} $filtros
     * @return list<array<string, mixed>>
     */
    public function listarParaAdmin(array $filtros): array
    {
        $sql = 'SELECT a.id, a.pedido_id, a.nota, a.comentario, a.criado_em,
                       p.cliente_nome, p.valor_total, p.status
                  FROM avaliacoes_pedido a
                  JOIN pedidos p ON p.id = a.pedido_id
                 WHERE 1 = 1';
        $parametros = [];

        if ($filtros['de'] !== null) {
            $sql .= ' AND a.criado_em >= :de';
            $parametros[':de'] = $filtros['de'] . ' 00:00:00';
        }

        if ($filtros['ate'] !== null) {
            $sql .= ' AND a.criado_em <= :ate';
            $parametros[':ate'] = $filtros['ate'] . ' 23:59:59';
        }

        if ($filtros['nota'] !== null) {
            $sql .= ' AND a.nota = :nota';
            $parametros[':nota'] = $filtros['nota'];
        }

        return $this->buscarTodos($sql . ' ORDER BY a.criado_em DESC LIMIT 200', $parametros);
    }

    /**
     * Resumo das avaliações do período: quantidade e média.
     *
     * @param array{de: ?string, ate: ?string, nota: ?int} $filtros
     * @return array{quantidade: int, media: float}
     */
    public function resumoParaAdmin(array $filtros): array
    {
        $sql = 'SELECT COUNT(*) AS quantidade, COALESCE(AVG(nota), 0) AS media
                  FROM avaliacoes_pedido
                 WHERE 1 = 1';
        $parametros = [];

        if ($filtros['de'] !== null) {
            $sql .= ' AND criado_em >= :de';
            $parametros[':de'] = $filtros['de'] . ' 00:00:00';
        }

        if ($filtros['ate'] !== null) {
            $sql .= ' AND criado_em <= :ate';
            $parametros[':ate'] = $filtros['ate'] . ' 23:59:59';
        }

        if ($filtros['nota'] !== null) {
            $sql .= ' AND nota = :nota';
            $parametros[':nota'] = $filtros['nota'];
        }

        $linha = $this->buscarUm($sql, $parametros);

        return [
            'quantidade' => (int) ($linha['quantidade'] ?? 0),
            'media'      => round((float) ($linha['media'] ?? 0), 1),
        ];
    }

    /**
     * A avaliação de um pedido, para o detalhe A04 mostrá-la ao administrador.
     *
     * @return array<string, mixed>|null
     */
    public function doPedido(int $pedidoId): ?array
    {
        return $this->buscarUm(
            'SELECT nota, comentario, criado_em
               FROM avaliacoes_pedido
              WHERE pedido_id = :pedido_id',
            [':pedido_id' => $pedidoId]
        );
    }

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
