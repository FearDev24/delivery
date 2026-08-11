<?php
/**
 * Tela A20 — detalhe de um registro do log de erros (FSD 19.1).
 *
 * Esta é a ÚNICA tela do sistema que mostra caminho de arquivo e pilha de
 * chamadas, e só para o administrador. Em nenhuma outra o detalhe técnico
 * aparece (FSD 24.9).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Models\LogErro;

/** @var array<string, mixed> $registro */

$nivel = (string) $registro['nivel'];
$usuario = (string) ($registro['usuario_nome'] ?? '');
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Erro #<?= (int) $registro['id'] ?></h1>
        <a class="btn btn-secundario" href="<?= url('admin/logs/erros') ?>">Voltar aos logs</a>
    </div>

    <div class="cartao cartao-grande">
        <p>
            <span class="status <?= $nivel === 'aviso' ? 'status-em-preparo' : 'status-cancelado' ?>">
                <?= e(LogErro::ROTULOS_NIVEL[$nivel] ?? $nivel) ?>
            </span>
        </p>

        <dl class="dados-cliente">
            <dt>Quando</dt>
            <dd><?= e(data_br((string) $registro['ocorrido_em'], true)) ?></dd>

            <dt>Referência mostrada ao usuário</dt>
            <dd>E<?= (int) $registro['id'] ?></dd>

            <dt>Rota</dt>
            <dd><?= e((string) ($registro['rota'] ?? '')) ?: '—' ?></dd>

            <dt>Método</dt>
            <dd><?= e((string) ($registro['metodo_http'] ?? '')) ?: '—' ?></dd>

            <dt>Usuário na sessão</dt>
            <dd>
                <?php if ($usuario !== ''): ?>
                    <?= e($usuario) ?> (<?= e((string) $registro['usuario_email']) ?>)
                <?php else: ?>
                    Nenhum — a requisição era anônima
                <?php endif; ?>
            </dd>

            <dt>IP</dt>
            <dd><?= e((string) ($registro['ip'] ?? '')) ?: '—' ?></dd>

            <dt>Navegador</dt>
            <dd class="celula-longa"><?= e((string) ($registro['navegador'] ?? '')) ?: '—' ?></dd>
        </dl>
    </div>

    <div class="cartao cartao-grande">
        <h2 class="texto-headline-md">Mensagem</h2>
        <p class="texto-body-md"><?= e((string) $registro['mensagem']) ?></p>

        <h2 class="texto-headline-md">Origem</h2>
        <p class="texto-body-md bloco-tecnico">
            <?= e((string) ($registro['arquivo'] ?? '')) ?>:<?= (int) ($registro['linha'] ?? 0) ?>
        </p>

        <h2 class="texto-headline-md">Pilha de chamadas</h2>
        <?php
        // A pilha é gravada sem os argumentos das chamadas, que poderiam
        // conter senha ou token (FSD 24.10).
        ?>
        <pre class="bloco-tecnico"><?= e((string) ($registro['pilha'] ?? '')) ?></pre>
    </div>
</section>
