<?php
/**
 * Carregamento automático de classes — sem Composer (FSD 3.2).
 *
 * Regra: o namespace espelha a pasta. `App\Core\Roteador` mora em
 * `app/Core/Roteador.php`; `App\Models\Configuracao` em
 * `app/Models/Configuracao.php`. Nada além disso.
 */

declare(strict_types=1);

// Verificação de acesso direto — deve ser a primeira instrução executável.
if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/**
 * Registra o carregador de classes da aplicação.
 */
function registrarAutoload(): void
{
    $raizApp = __DIR__ . '/..';

    spl_autoload_register(static function (string $classe) use ($raizApp): void {
        $prefixo = 'App\\';

        if (strncmp($classe, $prefixo, strlen($prefixo)) !== 0) {
            return;
        }

        $relativo = substr($classe, strlen($prefixo));
        $caminho  = $raizApp . '/' . str_replace('\\', '/', $relativo) . '.php';

        if (is_file($caminho)) {
            require $caminho;
        }
    });
}
