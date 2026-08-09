<?php
/**
 * Meus endereços — parte da tela T10 do FSD.
 *
 * ESCOPO DESTA FASE: apenas a listagem e o caminho para cadastrar, que é do
 * que o checkout depende. Editar, excluir e trocar o principal entram na
 * Fase 10, conforme docs/PLANO.md.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $enderecos */
/** @var bool $temBairroAtendido */
?>
<section class="container-app secao secao--estreita">
    <h1 class="texto-headline-lg">Meus endereços</h1>

    <?php if (!$temBairroAtendido): ?>
        <p class="aviso aviso--atencao">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>A loja ainda não cadastrou bairros atendidos. A entrega está indisponível, mas a retirada no local continua possível.</span>
        </p>
    <?php endif; ?>

    <?php if ($enderecos === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum endereço cadastrado</h2>
            <p class="texto-body-md estado-vazio__texto">
                O endereço é necessário para pedidos com entrega. Para retirada no local ele não é preciso.
            </p>
            <?php if ($temBairroAtendido): ?>
                <a class="btn btn-primario" href="<?= url('meus-enderecos/novo') ?>">Cadastrar endereço</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="lista-enderecos">
            <?php foreach ($enderecos as $endereco): ?>
                <article class="cartao">
                        <h2 class="texto-headline-md">
                            <?= $endereco['apelido'] !== null && $endereco['apelido'] !== ''
                                ? e((string) $endereco['apelido'])
                                : e((string) $endereco['logradouro']) ?>
                            <?php if ((int) $endereco['principal'] === 1): ?>
                                <span class="etiqueta">Principal</span>
                            <?php endif; ?>
                        </h2>

                        <p class="texto-body-sm">
                            <?= e((string) $endereco['logradouro']) ?>, <?= e((string) $endereco['numero']) ?>
                            <?php if (!empty($endereco['complemento'])): ?>
                                — <?= e((string) $endereco['complemento']) ?>
                            <?php endif; ?>
                            <br>
                            <?= e((string) $endereco['bairro']) ?>,
                            <?= e((string) $endereco['cidade']) ?>/<?= e((string) $endereco['uf']) ?>
                            <?php if (!empty($endereco['referencia'])): ?>
                                <br><?= e((string) $endereco['referencia']) ?>
                            <?php endif; ?>
                        </p>

                        <?php if ((int) $endereco['bairro_ativo'] === 1): ?>
                            <p class="texto-body-sm">Taxa de entrega: <?= e(moeda((float) $endereco['valor_taxa'])) ?></p>
                        <?php else: ?>
                            <?php // Bairro desativado depois do cadastro do endereço (FSD 18.7). ?>
                            <p class="aviso aviso--atencao">
                                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                <span>Não atendemos este bairro no momento.</span>
                            </p>
                        <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($temBairroAtendido): ?>
            <a class="btn btn-primario" href="<?= url('meus-enderecos/novo') ?>">
                <i class="bi bi-plus-circle" aria-hidden="true"></i> Cadastrar outro endereço
            </a>
        <?php endif; ?>
    <?php endif; ?>
</section>
