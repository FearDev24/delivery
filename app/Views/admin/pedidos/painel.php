<?php
/**
 * Painel de pedidos — tela A03 do FSD.
 *
 * A fila é atualizada por verificação periódica, sem recarregar a tela
 * (FSD 13, F06). Quando a verificação falha, o aviso aparece e a fila
 * carregada continua visível — a tela nunca quebra.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Models\Pedido;

/** @var list<array<string, mixed>> $pedidos */
/** @var array{status: ?string, de: ?string, ate: ?string, cliente: string} $filtros */
/** @var array<string, string> $statusPossiveis */
/** @var int $ultimoId */
/** @var list<int> $naoImpressos */
/** @var int $intervalo */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Pedidos</h1>

        <?php
        // Estado de carregamento da verificação periódica (FSD 26, "estados de
        // tela"). O painel fica aberto o expediente inteiro: sem este aviso não
        // há como saber se ele ainda está verificando ou se travou calado.
        // `aria-live` faz o leitor de tela anunciar a mudança sem roubar o foco.
        ?>
        <p class="painel-verificacao painel-verificacao--estado" data-painel-estado
           aria-live="polite" role="status">
            <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
            <span data-painel-estado-texto>Aguardando a próxima verificação…</span>
        </p>

        <p class="painel-verificacao" data-painel-aviso hidden>
            <i class="bi bi-wifi-off" aria-hidden="true"></i>
            <span>Verificação de novos pedidos suspensa. Tentando de novo…</span>
        </p>
    </div>

    <form method="get" action="<?= url('admin/pedidos') ?>" class="cartao filtros">
        <div class="campo">
            <label for="status">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Todos</option>
                <?php foreach ($statusPossiveis as $valor => $rotulo): ?>
                    <option value="<?= e($valor) ?>" <?= $filtros['status'] === $valor ? 'selected' : '' ?>>
                        <?= e($rotulo) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="de">De</label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e((string) $filtros['de']) ?>">
        </div>

        <div class="campo">
            <label for="ate">Até</label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e((string) $filtros['ate']) ?>">
        </div>

        <div class="campo">
            <label for="cliente">Cliente</label>
            <input type="text" id="cliente" name="cliente" class="form-control" maxlength="60"
                   placeholder="Nome ou telefone" value="<?= e($filtros['cliente']) ?>">
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a class="btn btn-secundario" href="<?= url('admin/pedidos') ?>">Limpar</a>
        </div>
    </form>

    <?php // Contingência: pedidos que chegaram com o painel fechado (FSD F06). ?>
    <?php if ($naoImpressos !== []): ?>
        <p class="aviso aviso--atencao" data-nao-impressos="<?= e(implode(',', $naoImpressos)) ?>">
            <i class="bi bi-printer" aria-hidden="true"></i>
            <span>
                <?= count($naoImpressos) ?> pedido(s) ainda sem comanda impressa.
                <?php if (count($naoImpressos) > 5): ?>
                    <button type="button" class="botao-acao" data-imprimir-todos>Imprimir todos</button>
                <?php else: ?>
                    A impressão começa em instantes.
                <?php endif; ?>
            </span>
        </p>
    <?php endif; ?>

    <?php if ($pedidos === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum pedido no filtro</h2>
            <p class="texto-body-md estado-vazio__texto">
                Quando um pedido chegar, ele aparece aqui automaticamente e a comanda é impressa.
            </p>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nº</th>
                        <th>Horário</th>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Pagamento</th>
                        <th class="coluna-numero">Total</th>
                        <th>Status</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody data-fila-pedidos>
                    <?php foreach ($pedidos as $pedido): ?>
                        <?php $id = (int) $pedido['id']; ?>
                        <tr data-pedido-id="<?= $id ?>">
                            <td class="forte">
                                #<?= $id ?>
                                <?php if ((int) $pedido['impresso'] === 0): ?>
                                    <?php // A marcação não é só cor: tem texto junto (DESIGN). ?>
                                    <span class="etiqueta etiqueta--alerta" title="Comanda ainda não impressa">
                                        não impressa
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(data_br((string) $pedido['criado_em'], true)) ?></td>
                            <td>
                                <?= e((string) $pedido['cliente_nome']) ?><br>
                                <small><?= e((string) $pedido['cliente_telefone']) ?></small>
                            </td>
                            <td>
                                <?php if ($pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA): ?>
                                    Retirada
                                <?php else: ?>
                                    Entrega<br>
                                    <small><?= e((string) $pedido['endereco_bairro']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?><br>
                                <small>
                                    <?= $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO
                                        ? 'confirmado' : 'pendente' ?>
                                </small>
                            </td>
                            <td class="coluna-numero"><?= e(moeda((float) $pedido['valor_total'])) ?></td>
                            <td>
                                <span class="<?= e(StatusPedido::classeCss((string) $pedido['status'])) ?>">
                                    <?= e(StatusPedido::rotulo((string) $pedido['status'])) ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/pedidos/detalhe') ?>?id=<?= $id ?>">
                                    Abrir
                                </a>

                                <?php
                                // Avanço direto na lista (FSD 12.2, A03). O
                                // cancelamento é da Fase 8 e não aparece aqui.
                                $proximos = array_values(array_filter(
                                    StatusPedido::proximos(
                                        (string) $pedido['status'],
                                        StatusPedido::PERFIL_ADMIN,
                                        (string) $pedido['tipo_entrega']
                                    ),
                                    static fn (array $d): bool => $d['para'] !== StatusPedido::CANCELADO
                                ));
                                ?>
                                <?php foreach ($proximos as $destino): ?>
                                    <form method="post" action="<?= url('admin/pedidos/status') ?>" class="formulario-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="status" value="<?= e($destino['para']) ?>">
                                        <input type="hidden" name="voltar" value="painel">
                                        <button type="submit" class="botao-acao">
                                            <?= e($destino['rotulo']) ?>
                                        </button>
                                    </form>
                                <?php endforeach; ?>

                                <form method="post" action="<?= url('admin/pedidos/reimprimir') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="botao-acao" title="Reimprimir comanda">
                                        <i class="bi bi-printer" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
// Parâmetros da verificação periódica. Ficam num elemento de dados em vez de
// script inline com valores interpolados, para não misturar dado e código.
?>
<div data-painel-pedidos
     data-ultimo-id="<?= (int) $ultimoId ?>"
     data-intervalo="<?= (int) $intervalo ?>"
     data-url-verificar="<?= e(url('admin/pedidos/verificar')) ?>"
     data-url-comanda="<?= e(url('admin/pedidos/comanda')) ?>"
     data-url-impresso="<?= e(url('admin/pedidos/impresso')) ?>"
     data-csrf="<?= e($csrfToken) ?>"
     hidden></div>
