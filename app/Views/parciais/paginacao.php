<?php
/**
 * Paginação simples, usada pela tela A20.
 *
 * Preserva os filtros da URL ao trocar de página: perder o filtro ao avançar
 * seria pior que não ter paginação.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $rotaPaginacao */
/** @var int $pagina */
/** @var int $totalPaginas */
/** @var array<string, string> $filtros */

if ($totalPaginas <= 1) {
    return;
}

$comPagina = static function (int $numero) use ($rotaPaginacao, $filtros): string {
    $parametros = array_filter($filtros, static fn (string $v): bool => $v !== '');
    $parametros['pagina'] = (string) $numero;

    return url($rotaPaginacao) . '?' . http_build_query($parametros);
};
?>
<nav class="paginacao" aria-label="Paginação">
    <?php if ($pagina > 1): ?>
        <a class="botao-acao" href="<?= e($comPagina($pagina - 1)) ?>" rel="prev">Anterior</a>
    <?php else: ?>
        <span class="botao-acao botao-acao--desabilitado" aria-disabled="true">Anterior</span>
    <?php endif; ?>

    <span class="texto-body-sm paginacao__posicao">
        Página <?= (int) $pagina ?> de <?= (int) $totalPaginas ?>
    </span>

    <?php if ($pagina < $totalPaginas): ?>
        <a class="botao-acao" href="<?= e($comPagina($pagina + 1)) ?>" rel="next">Próxima</a>
    <?php else: ?>
        <span class="botao-acao botao-acao--desabilitado" aria-disabled="true">Próxima</span>
    <?php endif; ?>
</nav>
