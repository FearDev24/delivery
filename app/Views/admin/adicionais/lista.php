<?php
/**
 * Adicionais — listagem da tela A08.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $adicionais */
/** @var string $csrfToken */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Adicionais</h1>
        <a class="btn btn-primario" href="<?= url('admin/adicionais/novo') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Novo adicional
        </a>
    </div>

    <?php if ($adicionais === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum adicional cadastrado</h2>
            <p class="texto-body-md estado-vazio__texto">
                Adicionais são itens pagos que o cliente pode acrescentar ao produto,
                como bacon extra ou queijo. Depois de cadastrados, você escolhe em quais
                produtos cada um aparece.
            </p>
            <a class="btn btn-primario" href="<?= url('admin/adicionais/novo') ?>">Cadastrar adicional</a>
        </div>
    <?php else: ?>
        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th class="coluna-numero">Preço</th>
                        <th>Situação</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($adicionais as $adicional): ?>
                        <tr>
                            <td><?= e((string) $adicional['nome']) ?></td>
                            <td class="coluna-numero"><?= e(moeda((float) $adicional['preco'])) ?></td>
                            <td>
                                <span class="status <?= (int) $adicional['ativo'] === 1 ? 'status-entregue' : 'status-cancelado' ?>">
                                    <?= (int) $adicional['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/adicionais/editar') ?>?id=<?= (int) $adicional['id'] ?>">Editar</a>

                                <form method="post" action="<?= url('admin/adicionais/alternar') ?>" class="formulario-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $adicional['id'] ?>">
                                    <button type="submit" class="botao-acao">
                                        <?= (int) $adicional['ativo'] === 1 ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('admin/adicionais/excluir') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Excluir este adicional? Ele deixará de ser oferecido nos produtos.');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $adicional['id'] ?>">
                                    <button type="submit" class="botao-acao botao-acao--perigo">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
