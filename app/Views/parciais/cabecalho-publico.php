<?php
/**
 * Cabeçalho da área pública.
 *
 * O menu segue a seção 16.2 do FSD: área pública tem Home, Cardápio, Entrar e
 * Carrinho; o cliente autenticado ganha Meus pedidos, Minha conta e Meus
 * endereços.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $nomeLoja */
/** @var string $menuAtivo */
/** @var array<string, mixed>|null $clienteLogado */
/** @var int $itensNoCarrinho */
$clienteLogado = $clienteLogado ?? null;
$csrfToken = $csrfToken ?? '';
$itensNoCarrinho = $itensNoCarrinho ?? 0;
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

            <a href="<?= url('carrinho') ?>" class="menu-item menu-item--carrinho<?= $menuAtivo === 'carrinho' ? ' menu-item--ativo' : '' ?>"
               <?= $menuAtivo === 'carrinho' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-cart3" aria-hidden="true"></i>
                Carrinho
                <?php if ($itensNoCarrinho > 0): ?>
                    <span class="selo-contador" aria-label="<?= $itensNoCarrinho ?> item(ns) no carrinho">
                        <?= $itensNoCarrinho ?>
                    </span>
                <?php endif; ?>
            </a>

            <?php if ($clienteLogado === null): ?>
                <a href="<?= url('entrar') ?>" class="menu-item<?= $menuAtivo === 'entrar' ? ' menu-item--ativo' : '' ?>"
                   <?= $menuAtivo === 'entrar' ? 'aria-current="page"' : '' ?>>Entrar</a>
            <?php else: ?>
                <a href="<?= url('meus-pedidos') ?>" class="menu-item<?= $menuAtivo === 'pedidos' ? ' menu-item--ativo' : '' ?>"
                   <?= $menuAtivo === 'pedidos' ? 'aria-current="page"' : '' ?>>Meus pedidos</a>
                <a href="<?= url('minha-conta') ?>" class="menu-item<?= $menuAtivo === 'conta' ? ' menu-item--ativo' : '' ?>"
                   <?= $menuAtivo === 'conta' ? 'aria-current="page"' : '' ?>>Minha conta</a>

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
