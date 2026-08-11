<?php
/**
 * Cliente — detalhe da tela A15.
 *
 * **Somente leitura.** O administrador não edita dados cadastrais de cliente
 * (FSD 8.1), e a tela diz isso em vez de deixar a ausência dos campos
 * parecer esquecimento. A única ação é bloquear ou desbloquear.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\StatusPedido;
use App\Models\Pedido;
use App\Models\Usuario;

/** @var array<string, mixed> $cliente */
/** @var list<array<string, mixed>> $historico */
/** @var array{total: int, concluidos: int, cancelados: int, gasto: float, ultimo: ?string} $resumo */
/** @var string $csrfToken */

$id = (int) $cliente['id'];
$bloqueado = $cliente['situacao'] === Usuario::SITUACAO_BLOQUEADO;
?>
<section class="container-app secao">
    <p class="caminho-volta">
        <a href="<?= url('admin/clientes') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar aos clientes
        </a>
    </p>

    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg"><?= e((string) $cliente['nome']) ?></h1>
        <span class="status <?= $bloqueado ? 'status-cancelado' : 'status-entregue' ?>">
            <?= $bloqueado ? 'Bloqueado' : 'Ativo' ?>
        </span>
    </div>

    <?php if ($bloqueado): ?>
        <p class="aviso aviso--erro">
            <i class="bi bi-slash-circle" aria-hidden="true"></i>
            <span>Este cliente está bloqueado: não consegue entrar no sistema nem fazer pedidos.</span>
        </p>
    <?php endif; ?>

    <div class="detalhe-pedido">
        <div class="detalhe-pedido__coluna">
            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Dados cadastrais</h2>

                <p class="texto-body-sm estado-vazio__texto">
                    Somente leitura. Só o próprio cliente altera os dados dele, na tela "Minha conta".
                </p>

                <dl class="dados-cliente">
                    <dt>E-mail</dt>
                    <dd><?= e((string) $cliente['email']) ?></dd>

                    <dt>Telefone</dt>
                    <dd><?= e((string) $cliente['telefone']) ?></dd>

                    <dt>CPF</dt>
                    <dd><?= empty($cliente['cpf']) ? 'não informado' : e((string) $cliente['cpf']) ?></dd>

                    <dt>Data de nascimento</dt>
                    <dd>
                        <?= empty($cliente['data_nascimento'])
                            ? 'não informada'
                            : e(data_br((string) $cliente['data_nascimento'])) ?>
                    </dd>

                    <dt>Cliente desde</dt>
                    <dd><?= e(data_br((string) $cliente['criado_em'], true)) ?></dd>

                    <dt>Último acesso</dt>
                    <dd>
                        <?= empty($cliente['ultimo_acesso_em'])
                            ? 'nunca entrou'
                            : e(data_br((string) $cliente['ultimo_acesso_em'], true)) ?>
                    </dd>
                </dl>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Histórico de pedidos</h2>

                <?php if ($historico === []): ?>
                    <p class="texto-body-md estado-vazio__texto">Este cliente ainda não fez pedidos.</p>
                <?php else: ?>
                    <div class="tabela-rolagem">
                        <table class="tabela">
                            <thead>
                                <tr>
                                    <th>Nº</th>
                                    <th>Data</th>
                                    <th>Tipo</th>
                                    <th class="coluna-numero">Total</th>
                                    <th>Status</th>
                                    <th class="coluna-acoes"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historico as $pedido): ?>
                                    <?php $pedidoId = (int) $pedido['id']; ?>
                                    <tr>
                                        <td>#<?= $pedidoId ?></td>
                                        <td><?= e(data_br((string) $pedido['criado_em'], true)) ?></td>
                                        <td>
                                            <?= $pedido['tipo_entrega'] === StatusPedido::TIPO_RETIRADA
                                                ? 'Retirada' : 'Entrega' ?><br>
                                            <small>
                                                <?= e(Pedido::rotuloFormaPagamento((string) $pedido['forma_pagamento'])) ?>
                                                <?= $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_CONFIRMADO
                                                    ? '(pago)' : '(pendente)' ?>
                                            </small>
                                        </td>
                                        <td class="coluna-numero"><?= e(moeda((float) $pedido['valor_total'])) ?></td>
                                        <td>
                                            <span class="<?= e(StatusPedido::classeCss((string) $pedido['status'])) ?>">
                                                <?= e(StatusPedido::rotulo((string) $pedido['status'])) ?>
                                            </span>
                                        </td>
                                        <td class="coluna-acoes">
                                            <a class="botao-acao"
                                               href="<?= url('admin/pedidos/detalhe') ?>?id=<?= $pedidoId ?>">Abrir</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>
        </div>

        <aside class="detalhe-pedido__acoes">
            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Resumo</h2>

                <p class="linha-total">
                    <span>Pedidos</span>
                    <strong><?= (int) $resumo['total'] ?></strong>
                </p>

                <p class="linha-total linha-total--sutil">
                    <span>Concluídos</span>
                    <strong><?= (int) $resumo['concluidos'] ?></strong>
                </p>

                <p class="linha-total linha-total--sutil">
                    <span>Cancelados</span>
                    <strong><?= (int) $resumo['cancelados'] ?></strong>
                </p>

                <p class="linha-total linha-total--destaque">
                    <span>Já gastou</span>
                    <strong><?= e(moeda((float) $resumo['gasto'])) ?></strong>
                </p>

                <p class="texto-body-sm estado-vazio__texto">
                    <?= $resumo['ultimo'] === null
                        ? 'Sem pedidos.'
                        : 'Último pedido em ' . e(data_br((string) $resumo['ultimo'], true)) . '.' ?>
                </p>
            </article>

            <article class="cartao cartao-grande">
                <h2 class="texto-headline-md">Acesso</h2>

                <p class="texto-body-sm estado-vazio__texto">
                    <?= $bloqueado
                        ? 'Desbloquear devolve o acesso imediatamente.'
                        : 'Bloquear tira o acesso na hora: a sessão dele cai na requisição seguinte.' ?>
                </p>

                <form method="post" action="<?= url('admin/clientes/bloqueio') ?>"
                      onsubmit="return confirm('<?= $bloqueado
                          ? 'Desbloquear este cliente?'
                          : 'Bloquear este cliente? Ele perde o acesso imediatamente.' ?>');">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-bloco <?= $bloqueado ? 'btn-primario' : 'btn-secundario botao-perigo' ?>">
                        <?= $bloqueado ? 'Desbloquear cliente' : 'Bloquear cliente' ?>
                    </button>
                </form>

                <p class="texto-body-sm estado-vazio__texto">
                    Não existe exclusão de cliente: o bloqueio é o recurso de contenção.
                </p>
            </article>
        </aside>
    </div>
</section>
