<?php
/**
 * Controller base (FSD 5.4).
 *
 * O controller valida a entrada, aciona as regras e escolhe a view. Ele não
 * escreve SQL e não escreve HTML.
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Configuracao;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

abstract class Controlador
{
    protected Visao $visao;

    public function __construct()
    {
        $this->visao = new Visao();
    }

    /**
     * Envia a tela ao navegador.
     *
     * @param array<string, mixed> $dados
     */
    protected function exibir(string $view, array $dados = [], string $layout = 'publico'): void
    {
        $this->visao->compartilhar('nomeLoja', (new Configuracao())->valor('loja.nome'));
        $this->visao->exibir($view, $dados, $layout);
    }

    /**
     * Redireciona para uma rota interna do sistema.
     *
     * O destino é sempre montado por `url()`, nunca vem do navegador: assim
     * não há como transformar um link do sistema em redirecionamento para
     * fora dele.
     */
    protected function redirecionar(string $rota = ''): void
    {
        header('Location: ' . url($rota));
        exit;
    }

    /**
     * Interrompe a requisição com a tela 404.
     *
     * Também é a resposta correta para recurso que existe mas o usuário não
     * pode nem saber que existe (FSD 16.4).
     */
    protected function naoEncontrado(string $motivo = ''): void
    {
        throw ErroHttp::naoEncontrado($motivo);
    }

    /**
     * Interrompe a requisição com a tela 403.
     */
    protected function semPermissao(string $motivo = ''): void
    {
        throw ErroHttp::semPermissao($motivo);
    }

    /**
     * Lê um parâmetro da query string como texto, já limpo de bytes nulos e
     * espaços nas pontas. A validação de conteúdo é de quem chama.
     */
    protected function parametro(string $nome, string $padrao = ''): string
    {
        $valor = $_GET[$nome] ?? $padrao;

        if (!is_string($valor)) {
            return $padrao;
        }

        return trim(str_replace("\0", '', $valor));
    }
}
