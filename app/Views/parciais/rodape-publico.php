<?php
/**
 * Rodapé da área pública.
 */

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/** @var string $nomeLoja */
?>
<footer class="rodape-publico">
    <div class="container-app">
        <p class="texto-body-sm">
            <?= e($nomeLoja) ?> — <?= e(date('Y')) ?>
        </p>
    </div>
</footer>
