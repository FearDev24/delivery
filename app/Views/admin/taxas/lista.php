<?php
/**
 * Taxas de entrega por bairro — listagem da tela A17.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $taxas */
/** @var string $csrfToken */

$ativos = 0;

foreach ($taxas as $taxa) {
    $ativos += (int) $taxa['ativo'] === 1 ? 1 : 0;
}
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Taxas de entrega</h1>
        <a class="btn btn-primario" href="<?= url('admin/taxas/novo') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Novo bairro
        </a>
    </div>

    <?php if ($taxas === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum bairro cadastrado</h2>
            <p class="texto-body-md estado-vazio__texto">
                Sem bairro cadastrado a loja só consegue trabalhar com retirada no local:
                o cliente não tem onde cadastrar endereço de entrega.
            </p>
            <a class="btn btn-primario" href="<?= url('admin/taxas/novo') ?>">Cadastrar bairro</a>
        </div>
    <?php else: ?>
        <?php if ($ativos === 0): ?>
            <div class="aviso aviso--atencao" role="status">
                <strong>Nenhum bairro ativo.</strong>
                Enquanto todos estiverem desativados, a loja só aceita pedidos para retirada no local.
            </div>
        <?php endif; ?>

        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Bairro</th>
                        <th>Cidade</th>
                        <th>UF</th>
                        <th class="coluna-numero">Taxa</th>
                        <th class="coluna-numero">Endereços</th>
                        <th>Situação</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($taxas as $taxa): ?>
                        <?php
                        $vinculados = (int) $taxa['total_enderecos'];
                        $ativo = (int) $taxa['ativo'] === 1;

                        // O aviso do FSD para a A17 já aparece na confirmação do
                        // navegador, antes de o servidor ser chamado. O servidor
                        // repete o aviso depois, porque é ele quem sabe o número.
                        $confirmacaoDesativar = $vinculados > 0
                            ? sprintf(
                                'Desativar %s? %d endereço(s) de clientes deixam de conseguir pedir com entrega.',
                                $taxa['bairro'],
                                $vinculados
                            )
                            : sprintf('Desativar %s?', $taxa['bairro']);
                        ?>
                        <tr>
                            <td><?= e((string) $taxa['bairro']) ?></td>
                            <td><?= e((string) $taxa['cidade']) ?></td>
                            <td><?= e((string) $taxa['uf']) ?></td>
                            <td class="coluna-numero"><?= e(moeda((float) $taxa['valor_taxa'])) ?></td>
                            <td class="coluna-numero"><?= $vinculados ?></td>
                            <td>
                                <?php // A cor nunca é a única informação: o texto acompanha sempre. ?>
                                <span class="status <?= $ativo ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= $ativo ? 'Atende' : 'Não atende' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/taxas/editar') ?>?id=<?= (int) $taxa['id'] ?>">Editar</a>

                                <form method="post" action="<?= url('admin/taxas/alternar') ?>" class="formulario-inline"
                                      <?= $ativo ? 'onsubmit="return confirm(' . e(json_encode($confirmacaoDesativar, JSON_UNESCAPED_UNICODE) ?: '""') . ');"' : '' ?>>
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $taxa['id'] ?>">
                                    <button type="submit" class="botao-acao">
                                        <?= $ativo ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('admin/taxas/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir este bairro?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $taxa['id'] ?>">
                                    <button type="submit" class="botao-acao botao-acao--perigo">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="aviso aviso--neutro">
            Alterar o valor de uma taxa vale para os <strong>próximos</strong> pedidos.
            Pedido já registrado guarda a taxa que foi cobrada na hora da compra e não muda,
            nem no histórico do cliente nem no faturamento.
        </p>
    <?php endif; ?>
</section>
