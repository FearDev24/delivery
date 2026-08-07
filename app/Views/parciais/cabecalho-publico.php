<?php
/**
 * Cabeçalho da área pública.
 *
 * O menu segue a seção 16.2 do FSD. "Carrinho" e "Meus pedidos" aparecem
 * quando as telas existirem, nas Fases 6 e 10 — link para rota inexistente
 * daria 404 e confundiria quem está testando.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $nomeLoja */
/** @var string $menuAtivo */
/** @var array<string, mixed>|null $clienteLogado */
$clienteLogado = $clienteLogado ?? null;
$csrfToken = $csrfToken ?? '';
?>
<header class="cabecalho-publico">
    <div class="container-app cabecalho-publico__interno">
        <a class="cabecalho-publico__marca" href="<?= url() ?>">
            <i class="bi bi-shop" aria-hidden="true"></i>
            <span><?= e($nomeLoja) ?></span>
        </a>

        <nav class="cabecalho-publico__menu" aria-label="Menu principal">
            <a href="<?= url() ?>" class="menu-item<?= $menuAtivo === 'home' ? ' menu-item--ativo' : '' ?>"
               <?= $menuAtivo === 'home' ? 'aria-current="page"' : '' ?>>Início</a>
            <a href="<?= url('cardapio') ?>" class="menu-item<?= $menuAtivo === 'cardapio' ? ' menu-item--ativo' : '' ?>"
               <?= $menuAtivo === 'cardapio' ? 'aria-current="page"' : '' ?>>Cardápio</a>

            <?php if ($clienteLogado === null): ?>
                <a href="<?= url('entrar') ?>" class="menu-item<?= $menuAtivo === 'entrar' ? ' menu-item--ativo' : '' ?>"
                   <?= $menuAtivo === 'entrar' ? 'aria-current="page"' : '' ?>>Entrar</a>
            <?php else: ?>
                <span class="menu-usuario" title="<?= e($clienteLogado['email']) ?>">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <?= e($clienteLogado['nome']) ?>
                </span>
                <?php // Sair altera o estado da sessão, então é POST com token CSRF (FSD 24.2). ?>
                <form method="post" action="<?= url('sair') ?>" class="formulario-inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="menu-item menu-item--botao">Sair</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php require __DIR__ . '/mensagem.php'; ?>
