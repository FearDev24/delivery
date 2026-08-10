<?php
/**
 * Meus endereços — tela T10 do FSD.
 *
 * Exatamente um endereço é o principal (FSD 14.2). Por isso o principal não
 * mostra o botão de "tornar principal" nem o de excluir enquanto for o único:
 * o cliente troca o principal antes, e aí o antigo pode sair.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $enderecos */
/** @var bool $temBairroAtendido */
/** @var string $csrfToken */

$total = count($enderecos);
?>
<section class="container-app secao secao--estreita">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Meus endereços</h1>
        <?php if ($temBairroAtendido): ?>
            <a class="btn btn-primario" href="<?= url('meus-enderecos/novo') ?>">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Novo endereço
            </a>
        <?php endif; ?>
    </div>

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
                <?php
                $id = (int) $endereco['id'];
                $ehPrincipal = (int) $endereco['principal'] === 1;
                $bairroAtivo = (int) $endereco['bairro_ativo'] === 1;
                ?>
                <article class="cartao endereco">
                    <div class="endereco__dados">
                        <h2 class="texto-headline-md">
                            <?= $endereco['apelido'] !== null && $endereco['apelido'] !== ''
                                ? e((string) $endereco['apelido'])
                                : e((string) $endereco['logradouro']) ?>
                            <?php if ($ehPrincipal): ?>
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
                            <?php if (!empty($endereco['cep'])): ?>
                                — CEP <?= e((string) $endereco['cep']) ?>
                            <?php endif; ?>
                            <?php if (!empty($endereco['referencia'])): ?>
                                <br><?= e((string) $endereco['referencia']) ?>
                            <?php endif; ?>
                        </p>

                        <?php if ($bairroAtivo): ?>
                            <p class="texto-body-sm">Taxa de entrega: <?= e(moeda((float) $endereco['valor_taxa'])) ?></p>
                        <?php else: ?>
                            <?php // Bairro desativado depois do cadastro (FSD 18.7). ?>
                            <p class="aviso aviso--atencao">
                                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                <span>Não atendemos este bairro no momento. Este endereço não pode ser usado em novos pedidos.</span>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="endereco__acoes">
                        <a class="botao-acao" href="<?= url('meus-enderecos/editar') ?>?id=<?= $id ?>">Editar</a>

                        <?php if (!$ehPrincipal && $bairroAtivo): ?>
                            <form method="post" action="<?= url('meus-enderecos/principal') ?>" class="formulario-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <button type="submit" class="botao-acao">Tornar principal</button>
                            </form>
                        <?php endif; ?>

                        <?php // Excluir o único endereço deixaria o cliente sem
                              // nenhum; o botão só aparece quando há outro. ?>
                        <?php if ($total > 1): ?>
                            <form method="post" action="<?= url('meus-enderecos/excluir') ?>" class="formulario-inline"
                                  onsubmit="return confirm('Excluir este endereço? Seus pedidos antigos não mudam.');">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <button type="submit" class="botao-acao botao-acao--perigo">Excluir</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($total === 1): ?>
            <p class="texto-body-sm estado-vazio__texto">
                Para excluir este endereço, cadastre outro antes — você precisa ter ao menos um.
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>
