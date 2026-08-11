<?php
/**
 * Horário de funcionamento — tela A18.
 *
 * Grade dos sete dias. Dia sem intervalo ativo é dia fechado: é isso que o
 * checkout consulta para aceitar ou recusar o pedido (FSD 14.13).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var array<int, list<array<string, mixed>>> $grade */
/** @var array<int, string> $dias */
/** @var bool $algumAtivo */
/** @var bool $abertaAgora */
/** @var array<string, string> $erros */
/** @var array<string, string> $novo */
/** @var string $csrfToken */

$erroDe = static fn (string $campo): string => $erros[$campo] ?? '';
$digitado = static fn (string $campo, string $padrao = ''): string => e($novo[$campo] ?? $padrao);
$semSegundos = static fn (string $hora): string => substr($hora, 0, 5);
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Horário de funcionamento</h1>
        <span class="status <?= $abertaAgora ? 'status-entregue' : 'status-cancelado' ?>">
            <?= $abertaAgora ? 'Aberta agora' : 'Fechada agora' ?>
        </span>
    </div>

    <?php if (!$algumAtivo): ?>
        <div class="aviso aviso--atencao" role="status">
            <strong>Nenhum horário ativo na semana.</strong>
            Enquanto ficar assim a loja está sempre fechada e <strong>nenhum pedido entra</strong>.
        </div>
    <?php endif; ?>

    <div class="cartao cartao-grande">
        <h2 class="texto-headline-md">Adicionar intervalo</h2>

        <form method="post" action="<?= url('admin/horarios/adicionar') ?>" class="formulario formulario-linha" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="campo">
                <label for="dia_semana">Dia da semana</label>
                <select id="dia_semana" name="dia_semana" class="form-select">
                    <?php foreach ($dias as $numero => $nome): ?>
                        <option value="<?= (int) $numero ?>"
                            <?= $digitado('dia_semana') === (string) $numero ? 'selected' : '' ?>>
                            <?= e(ucfirst($nome)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($erroDe('dia_semana') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('dia_semana')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="hora_inicio">Abre às</label>
                <input type="time" id="hora_inicio" name="hora_inicio" class="form-control"
                       value="<?= $digitado('hora_inicio') ?>" required>
                <?php if ($erroDe('hora_inicio') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('hora_inicio')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo">
                <label for="hora_fim">Fecha às</label>
                <input type="time" id="hora_fim" name="hora_fim" class="form-control"
                       value="<?= $digitado('hora_fim') ?>" required>
                <?php if ($erroDe('hora_fim') !== ''): ?>
                    <p class="campo__erro"><?= e($erroDe('hora_fim')) ?></p>
                <?php endif; ?>
            </div>

            <div class="campo campo--botao">
                <button type="submit" class="btn btn-primario">Adicionar</button>
            </div>
        </form>

        <p class="aviso aviso--neutro">
            Para a loja que fecha de madrugada, cadastre o horário de fechamento
            <strong>menor</strong> que o de abertura — por exemplo <strong>18:00 às 02:00</strong>.
            O sistema entende que o intervalo termina no dia seguinte.
        </p>
    </div>

    <div class="grade-dias">
        <?php foreach ($dias as $numero => $nome): ?>
            <?php
            $intervalos = $grade[$numero] ?? [];
            $temAtivo = false;

            foreach ($intervalos as $intervalo) {
                $temAtivo = $temAtivo || (int) $intervalo['ativo'] === 1;
            }
            ?>
            <div class="cartao dia-semana">
                <div class="dia-semana__cabecalho">
                    <h2 class="texto-title-md"><?= e(ucfirst($nome)) ?></h2>
                    <?php // A cor nunca é a única informação: o texto acompanha sempre. ?>
                    <span class="status <?= $temAtivo ? 'status-entregue' : 'status-cancelado' ?>">
                        <?= $temAtivo ? 'Aberta' : 'Fechada' ?>
                    </span>
                </div>

                <?php if ($intervalos === []): ?>
                    <p class="texto-body-sm dia-semana__vazio">
                        Sem horário cadastrado. A loja não atende neste dia.
                    </p>
                <?php else: ?>
                    <ul class="lista-intervalos">
                        <?php foreach ($intervalos as $intervalo): ?>
                            <?php
                            $inicio = $semSegundos((string) $intervalo['hora_inicio']);
                            $fim = $semSegundos((string) $intervalo['hora_fim']);
                            $cruzaMeiaNoite = $fim <= $inicio;
                            ?>
                            <li class="lista-intervalos__item<?= (int) $intervalo['ativo'] === 1 ? '' : ' lista-intervalos__item--inativo' ?>">
                                <span>
                                    <?= e($inicio) ?> às <?= e($fim) ?>
                                    <?php if ($cruzaMeiaNoite): ?>
                                        <small>(termina no dia seguinte)</small>
                                    <?php endif; ?>
                                    <?php if ((int) $intervalo['ativo'] !== 1): ?>
                                        <small>(desativado)</small>
                                    <?php endif; ?>
                                </span>

                                <form method="post" action="<?= url('admin/horarios/remover') ?>" class="formulario-inline"
                                      onsubmit="return confirm('Remover este intervalo?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $intervalo['id'] ?>">
                                    <button type="submit" class="botao-acao botao-acao--perigo">Remover</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <form method="post" action="<?= url('admin/horarios/dia') ?>" class="formulario-inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="dia_semana" value="<?= (int) $numero ?>">
                        <input type="hidden" name="abrir" value="<?= $temAtivo ? '0' : '1' ?>">
                        <button type="submit" class="botao-acao">
                            <?= $temAtivo ? 'Fechar o dia' : 'Abrir o dia' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="aviso aviso--neutro">
        Fechar um dia <strong>não apaga</strong> os horários: eles ficam guardados e voltam
        a valer quando o dia for reaberto.
    </p>
</section>
