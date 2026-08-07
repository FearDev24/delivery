<?php
/**
 * Roteador (FSD 5.4 e 5.5).
 *
 * Recebe a rota já extraída da URL e decide qual controller e qual ação
 * respondem. As rotas são declaradas em `app/rotas.php`.
 *
 * Funciona com e sem `mod_rewrite`: o `.htaccess` da raiz encaminha
 * `/cardapio` para `index.php?rota=cardapio`, e a mesma URL com o parâmetro
 * escrito à mão continua valendo.
 */

declare(strict_types=1);

namespace App\Core;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Roteador
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $rotas = [];

    /**
     * @param class-string $controlador
     */
    public function get(string $caminho, string $controlador, string $acao): void
    {
        $this->adicionar('GET', $caminho, $controlador, $acao);
    }

    /**
     * @param class-string $controlador
     */
    public function post(string $caminho, string $controlador, string $acao): void
    {
        $this->adicionar('POST', $caminho, $controlador, $acao);
    }

    /**
     * Encontra a rota e executa a ação correspondente.
     *
     * Rota desconhecida vira 404 — nunca uma mensagem técnica.
     */
    public function despachar(string $metodo, string $caminho): void
    {
        $metodo  = strtoupper($metodo);
        $caminho = $this->normalizar($caminho);

        // HEAD é tratado como GET: o servidor descarta o corpo da resposta.
        if ($metodo === 'HEAD') {
            $metodo = 'GET';
        }

        $destino = $this->rotas[$metodo][$caminho] ?? null;

        if ($destino === null) {
            throw ErroHttp::naoEncontrado("Rota não registrada: {$metodo} /{$caminho}");
        }

        [$controlador, $acao] = $destino;

        if (!class_exists($controlador) || !method_exists($controlador, $acao)) {
            throw new ErroHttp(500, "Destino inválido para a rota /{$caminho}: {$controlador}::{$acao}");
        }

        (new $controlador())->{$acao}();
    }

    /**
     * @param class-string $controlador
     */
    private function adicionar(string $metodo, string $caminho, string $controlador, string $acao): void
    {
        $this->rotas[$metodo][$this->normalizar($caminho)] = [$controlador, $acao];
    }

    /**
     * Reduz a rota à forma canônica: sem barras nas pontas, sem barras
     * repetidas e sem bytes nulos.
     */
    private function normalizar(string $caminho): string
    {
        $caminho = str_replace("\0", '', $caminho);
        $caminho = preg_replace('#/+#', '/', $caminho) ?? '';

        return trim($caminho, '/');
    }
}
