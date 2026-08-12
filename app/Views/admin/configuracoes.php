<?php
/**
 * Configurações do sistema — tela A19.
 *
 * Os blocos são os da seção 20 do FSD: identidade da loja, regras de pedido,
 * pagamento, comanda, painel e segurança.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Core\Upload;

/** @var array<string, string> $valores */
/** @var array<string, string> $padroes */
/** @var array<string, string> $erros */
/** @var string $csrfToken */

$v = static fn (string $chave): string => e($valores[$chave] ?? '');
$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$logo = (string) ($valores['loja.logo'] ?? '');
$qrcode = (string) ($valores['pagamento.qrcode_pix'] ?? '');

// O valor mínimo é gravado como 0.00 e exibido como 0,00.
$valorMinimo = str_replace('.', ',', (string) ($valores['pedido.valor_minimo'] ?? '0.00'));
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Configurações</h1>
    </div>

    <form method="post" action="<?= url('admin/configuracoes/salvar') ?>"
          class="formulario" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <?php // --- Identidade da loja --------------------------------- ?>
        <div class="cartao cartao-grande bloco-config">
            <h2 class="texto-headline-md">Identidade da loja</h2>

            <div class="campo">
                <label for="loja_nome">Nome da loja <span aria-hidden="true">*</span></label>
                <input type="text" id="loja_nome" name="loja_nome" class="form-control"
                       value="<?= $v('loja.nome') ?>" maxlength="120" required>
                <p class="campo__ajuda">
                    Aparece nas telas, nos títulos de página e na comanda impressa.
                </p>
                <?php if ($erroDe('loja_nome') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('loja_nome')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="loja_whatsapp">WhatsApp da loja</label>
                <input type="text" id="loja_whatsapp" name="loja_whatsapp" class="form-control"
                       value="<?= $v('loja.whatsapp') ?>" maxlength="15" inputmode="numeric">
                <p class="campo__ajuda">
                    Somente números, com DDI e DDD — por exemplo 5551999998888.
                    Deixe vazio para não exibir o link de WhatsApp.
                </p>
                <?php if ($erroDe('loja_whatsapp') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('loja_whatsapp')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="logo">Logo</label>
                <?php if ($logo !== ''): ?>
                    <p class="campo__ajuda">Logo atual:</p>
                    <img class="previa-imagem" src="<?= e(Upload::url('loja', $logo)) ?>"
                         alt="Logo atual da loja">
                <?php endif; ?>
                <input type="file" id="logo" name="logo" class="form-control"
                       accept="image/jpeg,image/png,image/webp">
                <p class="campo__ajuda">JPG, PNG ou WebP, até 2 MB. Deixe vazio para manter a atual.</p>
                <?php if ($erroDe('logo') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('logo')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php // --- Regras de pedido ----------------------------------- ?>
        <div class="cartao cartao-grande bloco-config">
            <h2 class="texto-headline-md">Regras de pedido</h2>

            <div class="campo">
                <label for="pedido_valor_minimo">Valor mínimo do pedido</label>
                <input type="text" id="pedido_valor_minimo" name="pedido_valor_minimo" class="form-control"
                       value="<?= e($valorMinimo) ?>" inputmode="decimal">
                <p class="campo__ajuda">
                    Considera só o subtotal dos itens, sem a taxa de entrega. <strong>Zero desativa a regra.</strong>
                </p>
                <?php if ($erroDe('pedido_valor_minimo') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('pedido_valor_minimo')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="pedido_tempo_estimado">Tempo estimado padrão (minutos)</label>
                <input type="number" id="pedido_tempo_estimado" name="pedido_tempo_estimado" class="form-control"
                       value="<?= $v('pedido.tempo_estimado_padrao_min') ?>" min="1" max="240">
                <p class="campo__ajuda">
                    Vale para o pedido novo. O painel permite ajustar pedido a pedido.
                </p>
                <?php if ($erroDe('pedido_tempo_estimado') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('pedido_tempo_estimado')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php // --- Pagamento ------------------------------------------ ?>
        <div class="cartao cartao-grande bloco-config">
            <h2 class="texto-headline-md">Pagamento</h2>

            <div class="campo">
                <label for="pagamento_chave_pix">Chave Pix</label>
                <input type="text" id="pagamento_chave_pix" name="pagamento_chave_pix" class="form-control"
                       value="<?= $v('pagamento.chave_pix') ?>" maxlength="140">
                <p class="campo__ajuda">
                    Exibida ao cliente na confirmação do pedido. Vazia oculta o bloco de Pix.
                </p>
                <?php if ($erroDe('pagamento_chave_pix') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('pagamento_chave_pix')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="qrcode_pix">QR Code do Pix</label>
                <?php if ($qrcode !== ''): ?>
                    <p class="campo__ajuda">QR Code atual:</p>
                    <img class="previa-imagem" src="<?= e(Upload::url('loja', $qrcode)) ?>"
                         alt="QR Code do Pix atual">
                <?php endif; ?>
                <input type="file" id="qrcode_pix" name="qrcode_pix" class="form-control"
                       accept="image/jpeg,image/png,image/webp">
                <p class="campo__ajuda">JPG, PNG ou WebP, até 2 MB. Deixe vazio para manter o atual.</p>
                <?php if ($erroDe('qrcode_pix') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('qrcode_pix')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php // --- Comanda -------------------------------------------- ?>
        <div class="cartao cartao-grande bloco-config">
            <h2 class="texto-headline-md">Comanda impressa</h2>

            <div class="config-comanda">
                <div class="config-comanda__campos">
                    <div class="campo">
                        <label for="comanda_largura_mm">Largura do papel (mm)</label>
                        <input type="number" id="comanda_largura_mm" name="comanda_largura_mm" class="form-control"
                               value="<?= $v('comanda.largura_mm') ?>" min="40" max="120">
                        <p class="campo__ajuda">A impressora térmica comum usa 58 mm ou 80 mm.</p>
                        <?php if ($erroDe('comanda_largura_mm') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('comanda_largura_mm')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="campo">
                        <label for="comanda_tamanho_fonte_px">Tamanho da fonte (px)</label>
                        <input type="number" id="comanda_tamanho_fonte_px" name="comanda_tamanho_fonte_px"
                               class="form-control" value="<?= $v('comanda.tamanho_fonte_px') ?>" min="9" max="20">
                        <p class="campo__ajuda">
                            De 9 a 20. Os demais tamanhos da comanda — título, adicional, total —
                            são proporcionais a este, então a comanda inteira cresce ou diminui junto.
                        </p>
                        <?php if ($erroDe('comanda_tamanho_fonte_px') !== ''): ?>
                            <p class="campo__erro"><?= e($erroDe('comanda_tamanho_fonte_px')) ?></p>
                        <?php endif; ?>
                    </div>

                    <p class="campo__ajuda">
                        Padrão de fábrica: <?= e($padroes['comanda.largura_mm']) ?> mm
                        e <?= e($padroes['comanda.tamanho_fonte_px']) ?> px.
                    </p>
                </div>

                <div class="config-comanda__previa">
                    <h3 class="texto-title-md">Prévia</h3>
                    <p class="campo__ajuda">
                        Pedido de exemplo, no mesmo layout do papel. Atualiza ao mudar os campos ao lado.
                    </p>
                    <?php
                    // A prévia é um quadro com a comanda de verdade: mesma view,
                    // mesmo CSS, dados inventados. Desenhar uma prévia à parte
                    // correria o risco de ficar bonita e mentir sobre o papel.
                    ?>
                    <iframe id="previa-comanda" class="previa-comanda" title="Prévia da comanda"
                            src="<?= url('admin/configuracoes/previa-comanda') ?>"></iframe>

                    <?php // Estado de carregamento da prévia (FSD 26). ?>
                    <p id="previa-estado" class="campo__ajuda" aria-live="polite" role="status">
                        Prévia com os valores salvos.
                    </p>
                </div>
            </div>
        </div>

        <?php // --- Painel --------------------------------------------- ?>
        <div class="cartao cartao-grande bloco-config">
            <h2 class="texto-headline-md">Painel de pedidos</h2>

            <div class="campo">
                <label for="painel_intervalo">Intervalo de verificação (segundos)</label>
                <input type="number" id="painel_intervalo" name="painel_intervalo" class="form-control"
                       value="<?= $v('painel.intervalo_verificacao_seg') ?>" min="10" max="300">
                <p class="campo__ajuda">
                    De 10 a 300. É de quanto em quanto tempo o painel pergunta se há pedido novo.
                    Valor muito baixo pesa na hospedagem sem ganho real.
                </p>
                <?php if ($erroDe('painel_intervalo') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('painel_intervalo')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php // --- Segurança ------------------------------------------ ?>
        <div class="cartao cartao-grande bloco-config">
            <h2 class="texto-headline-md">Segurança</h2>

            <div class="campo">
                <label for="seguranca_limite_tentativas">Tentativas de login antes do bloqueio</label>
                <input type="number" id="seguranca_limite_tentativas" name="seguranca_limite_tentativas"
                       class="form-control" value="<?= $v('seguranca.limite_tentativas_login') ?>" min="3" max="20">
                <?php if ($erroDe('seguranca_limite_tentativas') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('seguranca_limite_tentativas')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="seguranca_tempo_bloqueio">Duração do bloqueio (minutos)</label>
                <input type="number" id="seguranca_tempo_bloqueio" name="seguranca_tempo_bloqueio"
                       class="form-control" value="<?= $v('seguranca.tempo_bloqueio_min') ?>" min="1" max="1440">
                <?php if ($erroDe('seguranca_tempo_bloqueio') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('seguranca_tempo_bloqueio')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="seguranca_inatividade">Inatividade que encerra a sessão (minutos)</label>
                <input type="number" id="seguranca_inatividade" name="seguranca_inatividade"
                       class="form-control" value="<?= $v('seguranca.inatividade_sessao_min') ?>" min="5" max="1440">
                <?php if ($erroDe('seguranca_inatividade') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('seguranca_inatividade')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="formulario-botoes">
            <button type="submit" class="btn btn-primario">Salvar configurações</button>
            <a class="btn btn-secundario" href="<?= url('admin') ?>">Cancelar</a>
        </div>
    </form>

    <?php // Formulário separado: restaurar é uma ação própria, não um "salvar". ?>
    <form method="post" action="<?= url('admin/configuracoes/restaurar-comanda') ?>" class="formulario"
          onsubmit="return confirm('Restaurar a largura e o tamanho da fonte da comanda para o padrão?');">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <button type="submit" class="btn btn-secundario">Restaurar padrão da comanda</button>
    </form>
</section>

<script src="<?= url_asset('assets/js/configuracoes.js') ?>" defer></script>
