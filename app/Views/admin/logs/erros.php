<?php
/**
 * Tela A20, aba de erros (FSD 19.1).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<string, string> $filtros */
/** @var array<string, string> $niveis */
/** @var list<array<string, mixed>> $registros */
/** @var int $total */
/** @var int $pagina */
/** @var int $totalPaginas */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Logs</h1>
    </div>

    <?php $abaAtiva = 'erros'; require __DIR__ . '/../../parciais/logs-abas.php'; ?>

    <form method="get" action="<?= url('admin/logs/erros') ?>" class="cartao filtros">
        <div class="campo">
            <label for="de">De</label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e($filtros['de']) ?>">
        </div>

        <div class="campo">
            <label for="ate">Até</label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e($filtros['ate']) ?>">
        </div>

        <div class="campo">
            <label for="nivel">Nível</label>
            <select id="nivel" name="nivel" class="form-select">
                <option value="">Todos</option>
                <?php foreach ($niveis as $codigo => $rotulo): ?>
                    <option value="<?= e($codigo) ?>" <?= $filtros['nivel'] === $codigo ? 'selected' : '' ?>>
                        <?= e($rotulo) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
        </div>

        <div class="campo campo--botao">
            <a class="btn btn-secundario" href="<?= url('admin/logs/erros') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($registros === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum erro nesse filtro</h2>
            <p class="texto-body-md estado-vazio__texto">
                Log vazio é boa notícia. Se você esperava encontrar um erro aqui e ele não aparece,
                confira o arquivo de contingência em <code>storage/logs/</code>: é para lá que o
                erro vai quando o próprio banco não responde.
            </p>
        </div>
    <?php else: ?>
        <p class="texto-body-sm"><?= (int) $total ?> registro(s) encontrado(s).</p>

        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th class="coluna-numero">#</th>
                        <th>Quando</th>
                        <th>Nível</th>
                        <th>Mensagem</th>
                        <th>Rota</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $registro): ?>
                        <?php $nivel = (string) $registro['nivel']; ?>
                        <tr>
                            <td class="coluna-numero"><?= (int) $registro['id'] ?></td>
                            <td><?= e(data_br((string) $registro['ocorrido_em'], true)) ?></td>
                            <td>
                                <?php // A cor nunca é a única informação: o texto acompanha sempre. ?>
                                <span class="status <?= $nivel === 'aviso' ? 'status-em-preparo' : 'status-cancelado' ?>">
                                    <?= e($niveis[$nivel] ?? $nivel) ?>
                                </span>
                            </td>
                            <td class="celula-longa"><?= e(mb_substr((string) $registro['mensagem'], 0, 120)) ?></td>
                            <td><?= e((string) ($registro['rota'] ?? '')) ?></td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/logs/erro') ?>?id=<?= (int) $registro['id'] ?>">
                                    Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        $rotaPaginacao = 'admin/logs/erros';
        require __DIR__ . '/../../parciais/paginacao.php';
        ?>
    <?php endif; ?>

    <p class="aviso aviso--neutro">
        O código de referência mostrado ao usuário na tela de erro começa com <strong>E</strong>
        e é o número deste registro — <strong>E42</strong> é o registro 42.
        Referência começando com <strong>A</strong> significa que o banco estava fora do ar
        na hora do erro: esse está só no arquivo de contingência.
    </p>
</section>
