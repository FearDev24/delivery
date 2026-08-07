<?php
/**
 * Renderização de views (FSD 5.4).
 *
 * A view só exibe. Ela recebe dados prontos, aplica escape em tudo que veio
 * do usuário e não abre conexão de banco nem executa consulta.
 *
 * O conteúdo da view é montado primeiro e entregue ao layout na variável
 * `$conteudo`.
 */

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Visao
{
    private const DIR_VIEWS = __DIR__ . '/../Views';

    /** Dados presentes em toda tela, como o nome da loja. */
    private array $dadosCompartilhados = [];

    /**
     * @param mixed $valor
     */
    public function compartilhar(string $chave, $valor): void
    {
        $this->dadosCompartilhados[$chave] = $valor;
    }

    /**
     * Monta a tela completa e devolve o HTML.
     *
     * @param string               $view   Caminho relativo dentro de app/Views, sem extensão.
     * @param array<string, mixed> $dados  Dados que a view pode usar.
     * @param string               $layout Nome do arquivo em app/Views/layouts.
     */
    public function renderizar(string $view, array $dados = [], string $layout = 'publico'): string
    {
        $dados = array_merge($this->dadosCompartilhados, $dados);

        $conteudo = $this->capturar(self::DIR_VIEWS . '/' . $this->normalizar($view) . '.php', $dados);

        $dados['conteudo'] = $conteudo;

        return $this->capturar(self::DIR_VIEWS . '/layouts/' . $this->normalizar($layout) . '.php', $dados);
    }

    /**
     * Envia a tela ao navegador.
     *
     * @param array<string, mixed> $dados
     */
    public function exibir(string $view, array $dados = [], string $layout = 'publico'): void
    {
        echo $this->renderizar($view, $dados, $layout);
    }

    /**
     * Executa o arquivo de view isolando as variáveis e capturando a saída.
     *
     * @param array<string, mixed> $dados
     */
    private function capturar(string $arquivo, array $dados): string
    {
        if (!is_file($arquivo)) {
            // Nome do arquivo não vai para a tela: só o handler de erros o vê.
            throw new RuntimeException('View não encontrada: ' . basename($arquivo));
        }

        extract($dados, EXTR_SKIP);

        ob_start();

        try {
            require $arquivo;
        } catch (Throwable $erro) {
            // Sem isto, um erro no meio da view deixaria o buffer aberto e
            // meia tela impressa junto com a página de erro.
            ob_end_clean();
            throw $erro;
        }

        return (string) ob_get_clean();
    }

    /**
     * Aceita apenas nomes simples de arquivo, para que nenhum caminho vindo de
     * fora consiga escapar da pasta de views.
     */
    private function normalizar(string $nome): string
    {
        if (!preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $nome)) {
            throw new InvalidArgumentException('Nome de view inválido.');
        }

        return $nome;
    }
}
