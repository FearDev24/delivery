<?php
/**
 * Tela A20 — detalhe de um evento do log de segurança (FSD 19.2).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Models\LogSeguranca;

/** @var array<string, mixed> $registro */

$usuario = (string) ($registro['usuario_nome'] ?? '');
$entidade = (string) ($registro['entidade'] ?? '');
$registroId = $registro['registro_id'] === null ? null : (int) $registro['registro_id'];
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Evento #<?= (int) $registro['id'] ?></h1>
        <a class="btn btn-secundario" href="<?= url('admin/logs/seguranca') ?>">Voltar aos logs</a>
    </div>

    <div class="cartao cartao-grande">
        <dl class="dados-cliente">
            <dt>Evento</dt>
            <dd>
                <?= e(LogSeguranca::rotuloEvento((string) $registro['evento'])) ?>
                <br><small><?= e((string) $registro['evento']) ?></small>
            </dd>

            <dt>Quando</dt>
            <dd><?= e(data_br((string) $registro['ocorrido_em'], true)) ?></dd>

            <dt>Usuário na sessão</dt>
            <dd>
                <?php if ($usuario !== ''): ?>
                    <?= e($usuario) ?> (<?= e((string) $registro['usuario_email']) ?>)
                <?php else: ?>
                    Nenhum
                <?php endif; ?>
            </dd>

            <dt>E-mail informado</dt>
            <dd>
                <?php
                // Só os eventos de login trazem este campo: é o e-mail que foi
                // digitado, que pode nem existir como cadastro.
                ?>
                <?= e((string) ($registro['email_informado'] ?? '')) ?: '—' ?>
            </dd>

            <dt>Registro afetado</dt>
            <dd>
                <?php if ($entidade !== ''): ?>
                    <?= e($entidade) ?><?= $registroId === null ? '' : ' #' . $registroId ?>
                <?php else: ?>
                    —
                <?php endif; ?>
            </dd>

            <dt>IP</dt>
            <dd><?= e((string) ($registro['ip'] ?? '')) ?: '—' ?></dd>

            <dt>Navegador</dt>
            <dd class="celula-longa"><?= e((string) ($registro['navegador'] ?? '')) ?: '—' ?></dd>
        </dl>

        <h2 class="texto-headline-md">Descrição</h2>
        <p class="texto-body-md"><?= e((string) ($registro['descricao'] ?? '')) ?: '—' ?></p>
    </div>
</section>
