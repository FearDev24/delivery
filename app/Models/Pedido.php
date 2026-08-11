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
     * Histórico do cliente (tela T14), com os filtros da seção 22.1.
     *
     * O `usuario_id` faz parte da consulta, nunca de uma verificação feita
     * depois: é assim que um cliente não alcança pedido de outro (FSD 15.7).
     *
     * @param array{status: ?string, de: ?string, ate: ?string} $filtros
     * @return list<array<string, mixed>>
     */
    public function listarDoCliente(int $usuarioId, array $filtros): array
    {
        $sql = 'SELECT id, criado_em, tipo_entrega, status, forma_pagamento,
                       situacao_pagamento, valor_total, concluido_em
                  FROM pedidos
                 WHERE usuario_id = :usuario_id';
        $parametros = [':usuario_id' => $usuarioId];

        if ($filtros['status'] !== null && $filtros['status'] !== '') {
            $sql .= ' AND status = :status';
            $parametros[':status'] = $filtros['status'];
        }

        if ($filtros['de'] !== null && $filtros['de'] !== '') {
            $sql .= ' AND criado_em >= :de';
            $parametros[':de'] = $filtros['de'] . ' 00:00:00';
        }

        if ($filtros['ate'] !== null && $filtros['ate'] !== '') {
            $sql .= ' AND criado_em <= :ate';
            $parametros[':ate'] = $filtros['ate'] . ' 23:59:59';
        }

        return $this->buscarTodos($sql . ' ORDER BY id DESC LIMIT 100', $parametros);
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

    // ---------------------------------------------------------------------
    // Área administrativa
    // ---------------------------------------------------------------------

    /**
     * Fila de pedidos do painel (tela A03), com os filtros da seção 22.1.
     *
     * @param array{status: ?string, de: ?string, ate: ?string, cliente: string} $filtros
     * @return list<array<string, mixed>>
     */
    public function listarParaPainel(array $filtros): array
    {
        $sql = 'SELECT id, criado_em, cliente_nome, cliente_telefone, tipo_entrega, status,
                       forma_pagamento, situacao_pagamento, valor_total, impresso,
                       endereco_bairro, concluido_em
                  FROM pedidos
                 WHERE 1 = 1';
        $parametros = [];

        if ($filtros['status'] !== null && $filtros['status'] !== '') {
            $sql .= ' AND status = :status';
            $parametros[':status'] = $filtros['status'];
        }

        // O período filtra pela data de CRIAÇÃO, que é o que a operação do dia
        // enxerga. O relatório de faturamento é que usa `concluido_em`.
        if ($filtros['de'] !== null && $filtros['de'] !== '') {
            $sql .= ' AND criado_em >= :de';
            $parametros[':de'] = $filtros['de'] . ' 00:00:00';
        }

        if ($filtros['ate'] !== null && $filtros['ate'] !== '') {
            $sql .= ' AND criado_em <= :ate';
            $parametros[':ate'] = $filtros['ate'] . ' 23:59:59';
        }

        if ($filtros['cliente'] !== '') {
            // Dois nomes de parâmetro para o mesmo valor: com prepares nativos
            // (EMULATE_PREPARES desligado), o MySQL NÃO aceita o mesmo
            // placeholder nomeado repetido na mesma instrução.
            $sql .= ' AND (cliente_nome LIKE :cliente_nome OR cliente_telefone LIKE :cliente_telefone)';
            $busca = '%' . $this->escaparLike($filtros['cliente']) . '%';
            $parametros[':cliente_nome'] = $busca;
            $parametros[':cliente_telefone'] = $busca;
        }

        return $this->buscarTodos($sql . ' ORDER BY id DESC LIMIT 200', $parametros);
    }

    /**
     * Pedido pelo identificador, sem filtro de dono: o administrador vê todos
     * (FSD 8.4).
     *
     * @return array<string, mixed>|null
     */
    public function porId(int $id): ?array
    {
        return $this->buscarUm('SELECT * FROM pedidos WHERE id = :id', [':id' => $id]);
    }

    /**
     * Maior identificador de pedido já existente.
     *
     * É a marca que o painel guarda ao abrir, para saber a partir de onde
     * procurar novidade (FSD 13, F06, passo 1).
     *
     * O nome NÃO pode ser `ultimoId`: esse já existe no Modelo base e devolve
     * o identificador da última inserção, do qual o `criar()` depende.
     */
    /**
     * O pedido existe, seja de quem for?
     *
     * Serve só para o log de segurança distinguir "não existe" de "é de outro
     * cliente" (FSD 19.2). A resposta ao usuário é 404 nos dois casos.
     */
    public function existe(int $id): bool
    {
        return $this->buscarValor('SELECT id FROM pedidos WHERE id = :id', [':id' => $id]) !== null;
    }

    public function maiorId(): int
    {
        return (int) $this->buscarValor('SELECT COALESCE(MAX(id), 0) FROM pedidos');
    }

    /**
     * Pedidos criados depois do último identificador conhecido.
     *
     * Consulta deliberadamente ENXUTA: devolve só os identificadores, porque
     * roda a cada poucos segundos durante todo o expediente e é o ponto de
     * maior atenção de desempenho do sistema (FSD 13, F06, passo 3).
     *
     * @return list<int>
     */
    public function idsNovosDesde(int $ultimoConhecido): array
    {
        $linhas = $this->buscarTodos(
            'SELECT id FROM pedidos WHERE id > :ultimo ORDER BY id LIMIT 20',
            [':ultimo' => $ultimoConhecido]
        );

        return array_map(static fn (array $linha): int => (int) $linha['id'], $linhas);
    }

    /**
     * Pedidos que ainda não foram impressos.
     *
     * Usado na contingência de quando o computador estava desligado ou o
     * painel fechado (FSD 13, F06).
     *
     * @return list<int>
     */
    public function idsNaoImpressos(): array
    {
        $linhas = $this->buscarTodos(
            "SELECT id
               FROM pedidos
              WHERE impresso = 0 AND status <> 'cancelado'
              ORDER BY id
              LIMIT 50"
        );

        return array_map(static fn (array $linha): int => (int) $linha['id'], $linhas);
    }

    /**
     * Registra que a comanda foi impressa.
     *
     * `impresso_em` guarda a PRIMEIRA impressão e nunca é sobrescrito; o
     * contador cresce a cada reimpressão (FSD 11.2).
     */
    public function registrarImpressao(int $id): void
    {
        $this->alterar(
            'UPDATE pedidos
                SET impresso = 1,
                    impresso_em = COALESCE(impresso_em, :impresso_em),
                    qtd_impressoes = qtd_impressoes + 1
              WHERE id = :id',
            [
                ':impresso_em' => Auditoria::agora(),
                ':id'          => $id,
            ]
        );
    }

    /**
     * Grava o novo status do pedido.
     *
     * A validação da transição NÃO acontece aqui: ela é do serviço
     * StatusPedido, chamado pelo controller antes desta gravação. O model só
     * persiste o que já foi aprovado.
     *
     * Ao entrar em estado concluído, `concluido_em` é preenchido — é a data
     * que sustenta o faturamento e o dashboard (FSD 13, F07, passo 4).
     */
    public function atualizarStatus(int $id, string $novoStatus): void
    {
        $agora = Auditoria::agora();

        $this->alterar(
            'UPDATE pedidos
                SET status = :status,
                    concluido_em = :concluido_em,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id',
            [
                ':status'         => $novoStatus,
                ':concluido_em'   => StatusPedido::concluido($novoStatus) ? $agora : null,
                ':atualizado_em'  => $agora,
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    /**
     * Cancela o pedido (fluxo F08).
     *
     * `concluido_em` é deixado explicitamente NULO: pedido cancelado nunca
     * entra no faturamento, mesmo que já tivesse sido concluído por engano
     * antes (FSD 13, F15).
     *
     * O perfil de quem cancelou fica gravado junto, porque a regra de quem
     * podia cancelar depende dele e o histórico precisa disso.
     */
    public function cancelar(int $id, string $perfilAutor, ?int $autorId, ?string $motivo): void
    {
        $agora = Auditoria::agora();

        $this->alterar(
            'UPDATE pedidos
                SET status = :status,
                    cancelado_em = :cancelado_em,
                    cancelado_por = :cancelado_por,
                    cancelado_por_perfil = :perfil,
                    motivo_cancelamento = :motivo,
                    concluido_em = NULL,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id',
            [
                ':status'         => StatusPedido::CANCELADO,
                ':cancelado_em'   => $agora,
                ':cancelado_por'  => $autorId,
                ':perfil'         => $perfilAutor,
                ':motivo'         => $motivo,
                ':atualizado_em'  => $agora,
                ':atualizado_por' => $autorId,
                ':id'             => $id,
            ]
        );
    }

    /**
     * Confirma o pagamento (fluxo F09).
     *
     * A condição `situacao_pagamento = 'pendente'` está na própria instrução:
     * assim uma segunda confirmação simultânea não sobrescreve a data e o
     * autor da primeira. O retorno diz se a confirmação realmente aconteceu.
     */
    public function confirmarPagamento(int $id, ?int $autorId): bool
    {
        $agora = Auditoria::agora();

        $linhas = $this->alterar(
            "UPDATE pedidos
                SET situacao_pagamento = :confirmado,
                    pagamento_confirmado_em = :confirmado_em,
                    pagamento_confirmado_por = :confirmado_por,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id
                AND situacao_pagamento = :pendente
                AND status <> :cancelado",
            [
                ':confirmado'     => self::PAGAMENTO_CONFIRMADO,
                ':confirmado_em'  => $agora,
                ':confirmado_por' => $autorId,
                ':atualizado_em'  => $agora,
                ':atualizado_por' => $autorId,
                ':id'             => $id,
                ':pendente'       => self::PAGAMENTO_PENDENTE,
                ':cancelado'      => StatusPedido::CANCELADO,
            ]
        );

        return $linhas > 0;
    }

    /**
     * Grava a observação interna do administrador (tela A04).
     *
     * É de uso exclusivo da loja: não aparece para o cliente e não vai para a
     * comanda.
     */
    public function registrarObservacaoInterna(int $id, ?string $observacao): void
    {
        $this->alterar(
            'UPDATE pedidos
                SET observacao_interna = :observacao,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id',
            [
                ':observacao'     => $observacao,
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    /**
     * Ajusta o tempo estimado do pedido (tela A04).
     */
    public function ajustarTempoEstimado(int $id, int $minutos): void
    {
        $this->alterar(
            'UPDATE pedidos
                SET tempo_estimado_min = :minutos,
                    atualizado_em = :atualizado_em,
                    atualizado_por = :atualizado_por
              WHERE id = :id',
            [
                ':minutos'        => $minutos,
                ':atualizado_em'  => Auditoria::agora(),
                ':atualizado_por' => Auditoria::autorAdmin(),
                ':id'             => $id,
            ]
        );
    }

    /**
     * Histórico de pedidos de um cliente, para o detalhe A15.
     *
     * O administrador vê todos os pedidos daquele cliente — diferente do
     * `listarDoCliente`, que é a visão do próprio cliente.
     *
     * @return list<array<string, mixed>>
     */
    public function historicoDoCliente(int $usuarioId): array
    {
        return $this->buscarTodos(
            'SELECT id, criado_em, tipo_entrega, status, forma_pagamento,
                    situacao_pagamento, valor_total, concluido_em
               FROM pedidos
              WHERE usuario_id = :usuario_id
              ORDER BY id DESC
              LIMIT 100',
            [':usuario_id' => $usuarioId]
        );
    }

    /**
     * Resumo do relacionamento do cliente com a loja (tela A15).
     *
     * Ajuda o administrador a decidir sobre um bloqueio: quantos pedidos, o
     * quanto já gastou e quantos cancelou.
     *
     * @return array{total: int, concluidos: int, cancelados: int, gasto: float, ultimo: ?string}
     */
    public function resumoDoCliente(int $usuarioId): array
    {
        $linha = $this->buscarUm(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status IN ('entregue','retirado')), 0) AS concluidos,
                    COALESCE(SUM(status = 'cancelado'), 0) AS cancelados,
                    COALESCE(SUM(CASE WHEN status IN ('entregue','retirado')
                                      THEN valor_total ELSE 0 END), 0) AS gasto,
                    MAX(criado_em) AS ultimo
               FROM pedidos
              WHERE usuario_id = :usuario_id",
            [':usuario_id' => $usuarioId]
        );

        return [
            'total'      => (int) ($linha['total'] ?? 0),
            'concluidos' => (int) ($linha['concluidos'] ?? 0),
            'cancelados' => (int) ($linha['cancelados'] ?? 0),
            'gasto'      => (float) ($linha['gasto'] ?? 0),
            'ultimo'     => $linha['ultimo'] ?? null,
        ];
    }

    // ---------------------------------------------------------------------
    // Faturamento (tela A13) e dashboard (tela A02)
    // ---------------------------------------------------------------------

    /**
     * Vendas do período (FSD 13, F15).
     *
     * Conta apenas pedidos CONCLUÍDOS, pela data de CONCLUSÃO. Pedido
     * cancelado nunca entra — e não entra mesmo que tivesse sido concluído
     * antes, porque o cancelamento zera `concluido_em`.
     *
     * A consulta é agregada e apoiada no índice `pedidos (concluido_em)`:
     * não varre a tabela inteira (FSD 11.5).
     *
     * @return array{quantidade: int, total: float, confirmado: float, pendente: float}
     */
    public function vendasNoPeriodo(string $de, string $ate): array
    {
        $linha = $this->buscarUm(
            "SELECT COUNT(*) AS quantidade,
                    COALESCE(SUM(valor_total), 0) AS total,
                    COALESCE(SUM(CASE WHEN situacao_pagamento = :confirmado
                                      THEN valor_total ELSE 0 END), 0) AS confirmado,
                    COALESCE(SUM(CASE WHEN situacao_pagamento = :pendente
                                      THEN valor_total ELSE 0 END), 0) AS pendente
               FROM pedidos
              WHERE status IN ('entregue', 'retirado')
                AND concluido_em BETWEEN :de AND :ate",
            [
                ':confirmado' => self::PAGAMENTO_CONFIRMADO,
                ':pendente'   => self::PAGAMENTO_PENDENTE,
                ':de'         => $de . ' 00:00:00',
                ':ate'        => $ate . ' 23:59:59',
            ]
        );

        return [
            'quantidade' => (int) ($linha['quantidade'] ?? 0),
            'total'      => (float) ($linha['total'] ?? 0),
            'confirmado' => (float) ($linha['confirmado'] ?? 0),
            'pendente'   => (float) ($linha['pendente'] ?? 0),
        ];
    }

    /**
     * Indicadores do dia para o dashboard (FSD 12.2, tela A02).
     *
     * Cada indicador usa a base de data que a tabela daquela seção define:
     * as filas em andamento por `criado_em`; **os concluídos e o faturamento
     * por `concluido_em`**, para o número bater com o relatório A13 filtrado
     * pelo mesmo dia.
     *
     * São duas consultas agregadas, ambas restritas ao dia — nunca uma
     * varredura da tabela inteira (FSD 12.2, "Desempenho").
     *
     * @return array<string, int|float>
     */
    public function indicadoresDoDia(string $dia): array
    {
        $inicio = $dia . ' 00:00:00';
        $fim = $dia . ' 23:59:59';

        // Filas do dia, por data de criação.
        $filas = $this->buscarUm(
            "SELECT
                COALESCE(SUM(status = 'recebido'), 0)      AS recebidos,
                COALESCE(SUM(status = 'em_preparo'), 0)    AS em_preparo,
                COALESCE(SUM(status = 'saiu_entrega'), 0)  AS saiu_entrega,
                COALESCE(SUM(situacao_pagamento = :pendente
                             AND status <> 'cancelado'), 0) AS pagamento_pendente,
                COALESCE(SUM(impresso = 0 AND status <> 'cancelado'), 0) AS nao_impressos
               FROM pedidos
              WHERE criado_em BETWEEN :inicio AND :fim",
            [':pendente' => self::PAGAMENTO_PENDENTE, ':inicio' => $inicio, ':fim' => $fim]
        );

        // Resultado do dia, por data de conclusão.
        $concluidos = $this->buscarUm(
            "SELECT COUNT(*) AS quantidade, COALESCE(SUM(valor_total), 0) AS faturamento
               FROM pedidos
              WHERE status IN ('entregue', 'retirado')
                AND concluido_em BETWEEN :inicio AND :fim",
            [':inicio' => $inicio, ':fim' => $fim]
        );

        return [
            'recebidos'          => (int) ($filas['recebidos'] ?? 0),
            'em_preparo'         => (int) ($filas['em_preparo'] ?? 0),
            'saiu_entrega'       => (int) ($filas['saiu_entrega'] ?? 0),
            'pagamento_pendente' => (int) ($filas['pagamento_pendente'] ?? 0),
            'nao_impressos'      => (int) ($filas['nao_impressos'] ?? 0),
            'concluidos'         => (int) ($concluidos['quantidade'] ?? 0),
            'faturamento'        => (float) ($concluidos['faturamento'] ?? 0),
        ];
    }

    /**
     * Valor monetário no formato que o MySQL espera em DECIMAL(10,2),
     * independente da configuração regional do servidor.
     */
    private function decimal(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    /**
     * Neutraliza os curingas do LIKE vindos da busca do administrador.
     */
    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $texto);
    }
}
