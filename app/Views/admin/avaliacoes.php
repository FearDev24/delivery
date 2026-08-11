<?php
/**
 * Avaliações recebidas — tela A16 do FSD.
 *
 * Única tela do sistema que mostra o conteúdo de uma avaliação. O cliente
 * nunca chega aqui (FSD 8.2).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $avaliacoes */
/** @var array{quantidade: int, media: float} $resumo */
/** @var array{de: ?string, ate: ?string, nota: ?int} $filtros */

$temFiltro = $filtros['de'] !== null || $filtros['ate'] !== null || $filtros['nota'] !== null;
?>
<section class="container-app secao">
    <h1 class="texto-headline-lg">Avaliações</h1>

    <p class="texto-body-sm estado-vazio__texto">
        As avaliações são visíveis apenas para você. Elas não aparecem para o cliente
        nem em nenhuma tela pública.
    </p>

    <form method="get" action="<?= url('admin/avaliacoes') ?>" class="cartao filtros">
        <div class="campo">
            <label for="de">De</label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e((string) $filtros['de']) ?>">
        </div>

        <div class="campo">
            <label for="ate">Até</label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e((string) $filtros['ate']) ?>">
        </div>

        <div class="campo">
            <label for="nota">Nota</label>
            <select id="nota" name="nota" class="form-select">
                <option value="">Todas</option>
                <?php foreach ([5, 4, 3, 2, 1] as $nota): ?>
                    <option value="<?= $nota ?>" <?= $filtros['nota'] === $nota ? 'selected' : '' ?>>
                        <?= $nota ?> <?= $nota === 1 ? 'estrela' : 'estrelas' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a class="btn btn-secundario" href="<?= url('admin/avaliacoes') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($avaliacoes === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">
                <?= $temFiltro ? 'Nenhuma avaliação nesse filtro' : 'Nenhuma avaliação recebida' ?>
            </h2>
            <p class="texto-body-md estado-vazio__texto">
                <?= $temFiltro
                    ? 'Tente outro período ou outra nota.'
                    : 'O cliente pode avaliar depois que o pedido é concluído. As avaliações aparecem aqui.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="resultado">
            <article class="cartao cartao-grande resultado__cartao">
                <h2 class="texto-headline-md">Média das notas</h2>
                <p class="resultado__valor"><?= e(number_format($resumo['media'], 1, ',', '')) ?></p>
                <p class="texto-body-sm">
                    de <?= (int) $resumo['quantidade'] ?> avaliação(ões) no filtro
                </p>
            </article>
        </div>

        <div class="lista-avaliacoes">
            <?php foreach ($avaliacoes as $avaliacao): ?>
                <?php
                $pedidoId = (int) $avaliacao['pedido_id'];
                $nota = (int) $avaliacao['nota'];
                ?>
                <article class="cartao avaliacao">
                    <div class="avaliacao__nota">
                        <span class="avaliacao__valor"><?= $nota ?></span>
                        <span class="avaliacao__estrelas" aria-hidden="true">
                            <?= str_repeat('★', $nota) . str_repeat('☆', 5 - $nota) ?>
                        </span>
                        <span class="rotulo-oculto"><?= $nota ?> de 5</span>
                    </div>

                    <div class="avaliacao__corpo">
                        <p class="texto-body-sm">
                            <strong><?= e((string) $avaliacao['cliente_nome']) ?></strong>
                            · pedido #<?= $pedidoId ?>
                            · <?= e(moeda((float) $avaliacao['valor_total'])) ?>
                            · <?= e(data_br((string) $avaliacao['criado_em'], true)) ?>
                        </p>

                        <?php if (!empty($avaliacao['comentario'])): ?>
                            <p class="avaliacao__comentario"><?= e((string) $avaliacao['comentario']) ?></p>
                        <?php else: ?>
                            <p class="texto-body-sm estado-vazio__texto">Sem comentário.</p>
                        <?php endif; ?>

                        <a class="botao-acao" href="<?= url('admin/pedidos/detalhe') ?>?id=<?= $pedidoId ?>">
                            Abrir o pedido
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
