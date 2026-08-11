<?php
/**
 * Clientes — listagem da tela A14.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Models\Usuario;

/** @var list<array<string, mixed>> $clientes */
/** @var string $busca */
/** @var string|null $situacao */

$temFiltro = $busca !== '' || $situacao !== null;
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Clientes</h1>

    <form method="get" action="<?= url('admin/clientes') ?>" class="cartao filtros">
        <div class="campo">
            <label for="busca">Buscar</label>
            <input type="text" id="busca" name="busca" class="form-control" maxlength="80"
                   placeholder="Nome, e-mail ou telefone" value="<?= e($busca) ?>">
        </div>

        <div class="campo">
            <label for="situacao">Situação</label>
            <select id="situacao" name="situacao" class="form-select">
                <option value="">Todas</option>
                <option value="ativo" <?= $situacao === Usuario::SITUACAO_ATIVO ? 'selected' : '' ?>>Ativos</option>
                <option value="bloqueado" <?= $situacao === Usuario::SITUACAO_BLOQUEADO ? 'selected' : '' ?>>Bloqueados</option>
            </select>
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a class="btn btn-secundario" href="<?= url('admin/clientes') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($clientes === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">
                <?= $temFiltro ? 'Nenhum cliente nesse filtro' : 'Nenhum cliente cadastrado' ?>
            </h2>
            <p class="texto-body-md estado-vazio__texto">
                <?= $temFiltro
                    ? 'Tente outro termo de busca ou outra situação.'
                    : 'Os clientes aparecem aqui assim que criarem conta na loja.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Contato</th>
                        <th class="coluna-numero">Pedidos</th>
                        <th>Cadastro</th>
                        <th>Situação</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $cliente): ?>
                        <?php $id = (int) $cliente['id']; ?>
                        <tr>
                            <td><?= e((string) $cliente['nome']) ?></td>
                            <td>
                                <?= e((string) $cliente['email']) ?><br>
                                <small><?= e((string) $cliente['telefone']) ?></small>
                            </td>
                            <td class="coluna-numero"><?= (int) $cliente['total_pedidos'] ?></td>
                            <td><?= e(data_br((string) $cliente['criado_em'])) ?></td>
                            <td>
                                <?php // A cor não é a única informação: o texto acompanha. ?>
                                <span class="status <?= $cliente['situacao'] === Usuario::SITUACAO_ATIVO
                                    ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= $cliente['situacao'] === Usuario::SITUACAO_ATIVO ? 'Ativo' : 'Bloqueado' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/clientes/detalhe') ?>?id=<?= $id ?>">
                                    Abrir
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
