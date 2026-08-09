<?php
/**
 * Pedidos (FSD 10, entidade 9 e fluxo F05).
 *
 * Duas regras sustentam a integridade financeira do sistema e estão inteiras
 * dentro desta classe:
 *
 * 1. **Transação única.** Pedido, itens e adicionais são gravados juntos.
 *    Falha em qualquer etapa desfaz tudo, e nenhum pedido parcial sobra
 *    (FSD 11.3, item 3).
 * 2. **Cópia histórica.** Nome do produto, preço praticado, nome e preço dos
 *    adicionais, dados de contato e endereço são COPIADOS para dentro do
 *    pedido. Alteração posterior de preço, promoção ou exclusão lógica não
 *    muda pedido antigo nem relatório (FSD 11.3, item 1).
 *
 * As colunas `produto_id`, `adicional_id` e `endereco_id` ficam apenas como
 * referência de origem: toda exibição usa as colunas copiadas.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Modelo;
use App\Core\StatusPedido;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Pedido extends Modelo
{
    public const PAGAMENTO_PIX = 'pix';
    public const PAGAMENTO_CARTAO = 'cartao';
    public const PAGAMENTO_DINHEIRO = 'dinheiro';

    public const PAGAMENTO_PENDENTE = 'pendente';
    public const PAGAMENTO_CONFIRMADO = 'confirmado';

    /** Formas de pagamento aceitas (FSD 11.2). */
    public const FORMAS_PAGAMENTO = [
        self::PAGAMENTO_PIX      => 'Pix',
        self::PAGAMENTO_CARTAO   => 'Cartão',
        self::PAGAMENTO_DINHEIRO => 'Dinheiro',
    ];

    public static function formaPagamentoValida(string $forma): bool
    {
        return array_key_exists($forma, self::FORMAS_PAGAMENTO);
    }

    public static function rotuloFormaPagamento(string $forma): string
    {
        return self::FORMAS_PAGAMENTO[$forma] ?? $forma;
    }

    /**
     * Grava o pedido inteiro em uma única transação.
     *
     * Todos os valores recebidos aqui já vêm calculados pelo servidor, pela
     * CalculadoraPedido. Nada neste método aceita valor do navegador.
     *
     * @param array{usuario_id: int, tipo_entrega: string, forma_pagamento: string,
     *              subtotal: float, valor_taxa_entrega: float, valor_total: float,
     *              tempo_estimado_min: int, observacao_geral: ?string,
     *              cliente_nome: string, cliente_telefone: string,
     *              endereco: array<string, mixed>|null,
     *              itens: list<array<string, mixed>>} $dados
     * @return int Identificador do pedido criado, que é o número exibido.
     */
    public function criar(array $dados): int
    {
        return $this->emTransacao(function () use ($dados): int {
            $agora = Auditoria::agora();
            $endereco = $dados['endereco'];

            $this->alterar(
                'INSERT INTO pedidos
                    (usuario_id, tipo_entrega, status, forma_pagamento, situacao_pagamento,
                     subtotal, valor_taxa_entrega, valor_total, tempo_estimado_min,
                     observacao_geral, cliente_nome, cliente_telefone,
                     endereco_id, endereco_cep, endereco_logradouro, endereco_numero,
                     endereco_complemento, endereco_referencia, endereco_bairro,
                     endereco_cidade, endereco_uf,
                     criado_em, criado_por)
                 VALUES
                    (:usuario_id, :tipo_entrega, :status, :forma_pagamento, :situacao_pagamento,
                     :subtotal, :valor_taxa_entrega, :valor_total, :tempo_estimado_min,
                     :observacao_geral, :cliente_nome, :cliente_telefone,
                     :endereco_id, :endereco_cep, :endereco_logradouro, :endereco_numero,
                     :endereco_complemento, :endereco_referencia, :endereco_bairro,
                     :endereco_cidade, :endereco_uf,
                     :criado_em, :criado_por)',
                [
                    ':usuario_id'           => $dados['usuario_id'],
                    ':tipo_entrega'         => $dados['tipo_entrega'],
                    // Todo pedido nasce em "Recebido", com pagamento pendente
                    // (FSD 13, F05, passo 5). Não há avanço automático.
                    ':status'               => StatusPedido::RECEBIDO,
                    ':forma_pagamento'      => $dados['forma_pagamento'],
                    ':situacao_pagamento'   => self::PAGAMENTO_PENDENTE,
                    ':subtotal'             => $this->decimal($dados['subtotal']),
                    ':valor_taxa_entrega'   => $this->decimal($dados['valor_taxa_entrega']),
                    ':valor_total'          => $this->decimal($dados['valor_total']),
                    ':tempo_estimado_min'   => $dados['tempo_estimado_min'],
                    ':observacao_geral'     => $dados['observacao_geral'],
                    ':cliente_nome'         => $dados['cliente_nome'],
                    ':cliente_telefone'     => $dados['cliente_telefone'],
                    ':endereco_id'          => $endereco['id'] ?? null,
                    ':endereco_cep'         => $endereco['cep'] ?? null,
                    ':endereco_logradouro'  => $endereco['logradouro'] ?? null,
                    ':endereco_numero'      => $endereco['numero'] ?? null,
                    ':endereco_complemento' => $endereco['complemento'] ?? null,
                    ':endereco_referencia'  => $endereco['referencia'] ?? null,
                    ':endereco_bairro'      => $endereco['bairro'] ?? null,
                    ':endereco_cidade'      => $endereco['cidade'] ?? null,
                    ':endereco_uf'          => $endereco['uf'] ?? null,
                    ':criado_em'            => $agora,
                    ':criado_por'           => Auditoria::autorCliente(),
                ]
            );

            $pedidoId = $this->ultimoId();

            foreach ($dados['itens'] as $item) {
                $this->gravarItem($pedidoId, $item);
            }

            return $pedidoId;
        });
    }

    /**
     * @param array<string, mixed> $item
     */
    private function gravarItem(int $pedidoId, array $item): void
    {
        $this->alterar(
            'INSERT INTO pedido_itens
                (pedido_id, produto_id, produto_nome, preco_unitario, quantidade,
                 subtotal_item, observacao_item)
             VALUES
                (:pedido_id, :produto_id, :produto_nome, :preco_unitario, :quantidade,
                 :subtotal_item, :observacao_item)',
            [
                ':pedido_id'       => $pedidoId,
                ':produto_id'      => $item['produto_id'],
                // Cópia histórica: nunca mais muda, mesmo que o produto mude.
                ':produto_nome'    => $item['produto_nome'],
                ':preco_unitario'  => $this->decimal((float) $item['preco_unitario']),
                ':quantidade'      => $item['quantidade'],
                ':subtotal_item'   => $this->decimal((float) $item['subtotal_item']),
                ':observacao_item' => $item['observacao'] === '' ? null : $item['observacao'],
            ]
        );

        $itemId = $this->ultimoId();

        foreach ($item['adicionais'] as $adicional) {
            $this->alterar(
                'INSERT INTO pedido_item_adicionais
                    (pedido_item_id, adicional_id, adicional_nome, preco_unitario)
                 VALUES
                    (:pedido_item_id, :adicional_id, :adicional_nome, :preco_unitario)',
                [
                    ':pedido_item_id' => $itemId,
                    ':adicional_id'   => $adicional['id'],
                    ':adicional_nome' => $adicional['nome'],
                    ':preco_unitario' => $this->decimal((float) $adicional['preco']),
                ]
            );
        }
    }

    // ---------------------------------------------------------------------
    // Leitura
    // ---------------------------------------------------------------------

    /**
     * Pedido do próprio cliente. O dono faz parte da consulta, para que a
     * troca de identificador na URL não alcance pedido alheio (FSD 15.7).
     *
     * @return array<string, mixed>|null
     */
    public function doClientePorId(int $id, int $usuarioId): ?array
    {
        return $this->buscarUm(
            'SELECT * FROM pedidos WHERE id = :id AND usuario_id = :usuario_id',
            [':id' => $id, ':usuario_id' => $usuarioId]
        );
    }

    /**
     * Itens do pedido, sempre pelas colunas COPIADAS — nunca por junção com
     * os cadastros atuais (FSD 11.3, item 1).
     *
     * @return list<array<string, mixed>>
     */
    public function itens(int $pedidoId): array
    {
        $itens = $this->buscarTodos(
            'SELECT id, produto_nome, preco_unitario, quantidade, subtotal_item, observacao_item
               FROM pedido_itens
              WHERE pedido_id = :pedido_id
              ORDER BY id',
            [':pedido_id' => $pedidoId]
        );

        foreach ($itens as $indice => $item) {
            $itens[$indice]['adicionais'] = $this->adicionaisDoItem((int) $item['id']);
        }

        return $itens;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function adicionaisDoItem(int $itemId): array
    {
        return $this->buscarTodos(
            'SELECT adicional_nome, preco_unitario
               FROM pedido_item_adicionais
              WHERE pedido_item_id = :item_id
              ORDER BY id',
            [':item_id' => $itemId]
        );
    }

    /**
     * Valor monetário no formato que o MySQL espera em DECIMAL(10,2),
     * independente da configuração regional do servidor.
     */
    private function decimal(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }
}
