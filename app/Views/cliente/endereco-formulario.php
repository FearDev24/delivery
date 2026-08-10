<?php
/**
 * Formulário de endereço — tela T11 do FSD.
 *
 * Cidade e UF não são digitadas: vêm do bairro escolhido, evitando duas
 * grafias do mesmo bairro (FSD 12.1, T11).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var list<array<string, mixed>> $bairros */
/** @var array<string, string> $valores */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

/** @var string $titulo */

$valor = static fn (string $campo): string => e($valores[$campo] ?? '');
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$edicao = ($valores['id'] ?? '') !== '' && (int) $valores['id'] > 0;
?>
<section class="container-app secao">
    <div class="cartao cartao-grande formulario-cartao formulario-cartao--largo">
        <h1 class="texto-headline-lg"><?= $edicao ? 'Editar endereço' : 'Novo endereço' ?></h1>

        <?php if ($bairros === []): ?>
            <p class="aviso aviso--neutro">
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <span>
                    A loja ainda não cadastrou bairros atendidos, então não é possível
                    cadastrar endereço de entrega. Pedidos com retirada no local continuam funcionando.
                </span>
            </p>
            <a class="btn btn-secundario" href="<?= url('cardapio') ?>">Voltar ao cardápio</a>
        <?php else: ?>
            <form method="post" action="<?= url('meus-enderecos/salvar') ?>" class="formulario" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $valor('id') ?>">
                <?php // Marca a volta ao checkout quando o cliente veio de lá. ?>
                <input type="hidden" name="voltar_checkout" value="<?= $valor('voltar_checkout') ?>">

                <div class="campo">
                    <label for="taxa_entrega_id">Bairro atendido <span aria-hidden="true">*</span></label>
                    <select id="taxa_entrega_id" name="taxa_entrega_id" class="form-select" required>
                        <option value="">Selecione o bairro</option>
                        <?php foreach ($bairros as $bairro): ?>
                            <option value="<?= (int) $bairro['id'] ?>"
                                <?= ($valores['taxa_entrega_id'] ?? '') === (string) $bairro['id'] ? 'selected' : '' ?>>
                                <?= e((string) $bairro['bairro']) ?> —
                                <?= e((string) $bairro['cidade']) ?>/<?= e((string) $bairro['uf']) ?>
                                (taxa <?= e(moeda((float) $bairro['valor_taxa'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="campo__ajuda">A cidade, a UF e a taxa vêm do bairro escolhido.</p>
                    <?php if ($erroDe('taxa_entrega_id') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('taxa_entrega_id')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="apelido">Apelido</label>
                    <input type="text" id="apelido" name="apelido" class="form-control"
                           value="<?= $valor('apelido') ?>" maxlength="60" placeholder="Casa, Trabalho...">
                    <?php if ($erroDe('apelido') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('apelido')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campos-lado-a-lado">
                    <div class="campo">
                        <label for="logradouro">Logradouro <span aria-hidden="true">*</span></label>
                        <input type="text" id="logradouro" name="logradouro" class="form-control"
                               value="<?= $valor('logradouro') ?>" maxlength="180" required>
                        <?php if ($erroDe('logradouro') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('logradouro')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo">
                        <label for="numero">Número <span aria-hidden="true">*</span></label>
                        <input type="text" id="numero" name="numero" class="form-control"
                               value="<?= $valor('numero') ?>" maxlength="20" required>
                        <?php if ($erroDe('numero') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('numero')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="campos-lado-a-lado">
                    <div class="campo">
                        <label for="complemento">Complemento</label>
                        <input type="text" id="complemento" name="complemento" class="form-control"
                               value="<?= $valor('complemento') ?>" maxlength="80" placeholder="Apto 42, fundos...">
                        <?php if ($erroDe('complemento') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('complemento')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo">
                        <label for="cep">CEP</label>
                        <input type="text" id="cep" name="cep" class="form-control"
                               value="<?= $valor('cep') ?>" maxlength="9" inputmode="numeric" placeholder="00000000">
                        <?php if ($erroDe('cep') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('cep')) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="campo">
                    <label for="referencia">Ponto de referência</label>
                    <input type="text" id="referencia" name="referencia" class="form-control"
                           value="<?= $valor('referencia') ?>" maxlength="180"
                           placeholder="Perto da praça, portão azul...">
                    <?php if ($erroDe('referencia') !== ''): ?>
                        <p class="campo__erro"><?= e($erroDe('referencia')) ?></p>
                    <?php endif; ?>
                </div>

                <div class="campo campo--marcacao">
                    <label>
                        <input type="checkbox" name="principal" value="1"
                               <?= ($valores['principal'] ?? '') !== '' ? 'checked' : '' ?>>
                        Usar como endereço principal
                    </label>
                </div>

                <div class="formulario-botoes">
                    <button type="submit" class="btn btn-primario">Salvar endereço</button>
                    <a class="btn btn-secundario" href="<?= url('meus-enderecos') ?>">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
