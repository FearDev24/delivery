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
        $this->visao->compartilhar('clienteLogado', Autenticacao::usuario(Autenticacao::AREA_CLIENTE));
        $this->visao->compartilhar('adminLogado', Autenticacao::usuario(Autenticacao::AREA_ADMIN));
        $this->visao->compartilhar('mensagem', $this->consumirMensagem());
        $this->visao->compartilhar('csrfToken', Csrf::token());
        // Contador do cabeçalho. Vem do controller para que a view não precise
        // conhecer o Carrinho (FSD 5.4: view só exibe).
        $this->visao->compartilhar('itensNoCarrinho', Carrinho::quantidadeTotal());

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

    // ---------------------------------------------------------------------
    // Entrada da requisição
    // ---------------------------------------------------------------------

    /**
     * Aceita apenas requisições POST. Ação que altera dados nunca responde a
     * GET, para não ser disparada por um simples link.
     */
    protected function apenasPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw ErroHttp::naoEncontrado('Método não aceito para esta rota.');
        }
    }

    /**
     * Valida o token CSRF antes de qualquer processamento (FSD 24.2).
     */
    protected function exigirCsrf(): void
    {
        if (!Csrf::valido(Csrf::tokenRecebido())) {
            Registrador::seguranca(
                Registrador::ACESSO_NEGADO,
                'Requisição sem token CSRF válido.'
            );

            throw ErroHttp::semPermissao('Token CSRF ausente ou inválido.');
        }
    }

    /**
     * Lê um campo do formulário como texto, sem bytes nulos e sem espaços
     * nas pontas. A validação de conteúdo é do Validador.
     */
    protected function campo(string $nome, string $padrao = ''): string
    {
        $valor = $_POST[$nome] ?? $padrao;

        if (!is_string($valor)) {
            return $padrao;
        }

        return trim(str_replace("\0", '', $valor));
    }

    /**
     * Lê um campo de senha. Diferente de `campo()`, não corta espaços: eles
     * podem fazer parte da senha escolhida pelo usuário.
     */
    protected function campoSenha(string $nome): string
    {
        $valor = $_POST[$nome] ?? '';

        return is_string($valor) ? $valor : '';
    }

    /**
     * Lê um parâmetro da query string como texto.
     */
    protected function parametro(string $nome, string $padrao = ''): string
    {
        $valor = $_GET[$nome] ?? $padrao;

        if (!is_string($valor)) {
            return $padrao;
        }

        return trim(str_replace("\0", '', $valor));
    }

    // ---------------------------------------------------------------------
    // Mensagens de uma tela para a outra
    // ---------------------------------------------------------------------

    protected function mensagemSucesso(string $texto): void
    {
        $_SESSION['mensagem'] = ['tipo' => 'sucesso', 'texto' => $texto];
    }

    protected function mensagemErro(string $texto): void
    {
        $_SESSION['mensagem'] = ['tipo' => 'erro', 'texto' => $texto];
    }

    /**
     * Devolve a mensagem pendente e a remove, para não repetir na tela
     * seguinte.
     *
     * @return array{tipo: string, texto: string}|null
     */
    private function consumirMensagem(): ?array
    {
        $mensagem = $_SESSION['mensagem'] ?? null;
        unset($_SESSION['mensagem']);

        return is_array($mensagem) ? $mensagem : null;
    }

    // ---------------------------------------------------------------------
    // Interrupções
    // ---------------------------------------------------------------------

    protected function naoEncontrado(string $motivo = ''): void
    {
        throw ErroHttp::naoEncontrado($motivo);
    }

    protected function semPermissao(string $motivo = ''): void
    {
        throw ErroHttp::semPermissao($motivo);
    }
}
