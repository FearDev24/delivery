<?php
/**
 * Tela A20, aba de segurança (FSD 19.2).
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

use App\Models\LogSeguranca;

/** @var array<string, string> $filtros */
/** @var array<string, string> $eventos */
/** @var list<array<string, mixed>> $registros */
/** @var int $total */
/** @var int $pagina */
/** @var int $totalPaginas */
?>
<section class="container-app secao">
    <div class="cabecalho-secao">
        <h1 class="texto-headline-lg">Logs</h1>
    </div>

    <?php $abaAtiva = 'seguranca'; require __DIR__ . '/../../parciais/logs-abas.php'; ?>

    <form method="get" action="<?= url('admin/logs/seguranca') ?>" class="cartao filtros">
        <div class="campo">
            <label for="de">De</label>
            <input type="date" id="de" name="de" class="form-control" value="<?= e($filtros['de']) ?>">
        </div>

        <div class="campo">
            <label for="ate">Até</label>
            <input type="date" id="ate" name="ate" class="form-control" value="<?= e($filtros['ate']) ?>">
        </div>

        <div class="campo">
            <label for="evento">Evento</label>
            <select id="evento" name="evento" class="form-select">
                <option value="">Todos</option>
                <?php foreach ($eventos as $codigo => $rotulo): ?>
                    <option value="<?= e($codigo) ?>" <?= $filtros['evento'] === $codigo ? 'selected' : '' ?>>
                        <?= e($rotulo) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo--botao">
            <button type="submit" class="btn btn-primario">Filtrar</button>
        </div>

        <div class="campo campo--botao">
            <a class="btn btn-secundario" href="<?= url('admin/logs/seguranca') ?>">Limpar</a>
        </div>
    </form>

    <?php if ($registros === []): ?>
        <div class="cartao cartao-grande estado-vazio">
            <h2 class="texto-headline-md">Nenhum evento nesse filtro</h2>
            <p class="texto-body-md estado-vazio__texto">
                O log de segurança registra login, bloqueio, cancelamento, alteração de preço
                e de configuração, entre outros.
            </p>
        </div>
    <?php else: ?>
        <p class="texto-body-sm"><?= (int) $total ?> registro(s) encontrado(s).</p>

        <div class="cartao tabela-rolagem">
            <table class="tabela">
                <thead>
                    <tr>
                        <th class="coluna-numero">#</th>
                        <th>Quando</th>
                        <th>Evento</th>
                        <th>Quem</th>
                        <th>Descrição</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $registro): ?>
                        <tr>
                            <td class="coluna-numero"><?= (int) $registro['id'] ?></td>
                            <td><?= e(data_br((string) $registro['ocorrido_em'], true)) ?></td>
                            <td><?= e(LogSeguranca::rotuloEvento((string) $registro['evento'])) ?></td>
                            <td>
                                <?php
                                // Nem todo evento tem usuário na sessão: o login
                                // inválido, por exemplo, só tem o e-mail digitado.
                                $quem = (string) ($registro['usuario_nome'] ?? '');

                                if ($quem === '') {
                                    $quem = (string) ($registro['email_informado'] ?? '');
                                }
                                ?>
                                <?= $quem === '' ? '—' : e($quem) ?>
                            </td>
                            <td class="celula-longa"><?= e(mb_substr((string) ($registro['descricao'] ?? ''), 0, 120)) ?></td>
                            <td class="coluna-acoes">
                                <a class="botao-acao" href="<?= url('admin/logs/evento') ?>?id=<?= (int) $registro['id'] ?>">
                                    Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        $rotaPaginacao = 'admin/logs/seguranca';
        require __DIR__ . '/../../parciais/paginacao.php';
        ?>
    <?php endif; ?>

    <p class="aviso aviso--neutro">
        Esta tela é somente leitura. Log não é excluído pela interface — é o registro do que
        aconteceu, e apagá-lo tiraria justamente o valor de tê-lo.
    </p>
</section>
