<?php
/**
 * Tratamento global de erros (FSD 19.1, 24.5 e tela A21).
 *
 * Regra central: o usuário vê sempre uma mensagem genérica, acompanhada de um
 * código de referência. Caminho de arquivo, nome de tabela, SQL e pilha de
 * chamadas ficam apenas no registro interno.
 *
 * Nesta fase o registro é feito no ARQUIVO DE CONTINGÊNCIA
 * (`storage/logs/erros-AAAA-MM.log`, FSD 19.1). O registro em banco, na tabela
 * `logs_erro`, e a tela de consulta A20 entram na Fase 14.
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Configuracao;
use ErrorException;
use Throwable;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class TratadorErros
{
    /** Erros que o PHP não deixa capturar por handler comum. */
    private const ERROS_FATAIS = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR;

    /**
     * Liga o tratamento de erros. Deve ser chamado no início da requisição.
     */
    public static function registrar(): void
    {
        set_error_handler([self::class, 'converterAviso']);
        set_exception_handler([self::class, 'tratar']);
        register_shutdown_function([self::class, 'tratarErroFatal']);
    }

    /**
     * Converte avisos e notices do PHP em exceção, para que tudo siga um
     * caminho só de tratamento.
     */
    public static function converterAviso(int $nivel, string $mensagem, string $arquivo = '', int $linha = 0): bool
    {
        // Respeita o error_reporting vigente (o operador @, por exemplo).
        if ((error_reporting() & $nivel) === 0) {
            return false;
        }

        throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
    }

    /**
     * Ponto único de saída para qualquer erro não tratado.
     */
    public static function tratar(Throwable $erro): void
    {
        $codigo    = $erro instanceof ErroHttp ? $erro->codigoHttp() : 500;
        $referencia = self::gerarReferencia();

        // 404 e 403 são respostas previstas do sistema, não defeito: só o 500
        // precisa de registro no log de erros. Os eventos de acesso negado vão
        // para o log de SEGURANÇA, que entra na Fase 14 (FSD 19.2).
        if ($codigo === 500) {
            self::registrarEmArquivo($erro, $referencia);
        }

        self::responder($codigo, $referencia, $erro);
    }

    /**
     * Captura erros fatais, que não passam pelos handlers normais.
     */
    public static function tratarErroFatal(): void
    {
        $ultimo = error_get_last();

        if ($ultimo === null || ($ultimo['type'] & self::ERROS_FATAIS) === 0) {
            return;
        }

        self::tratar(new ErrorException(
            $ultimo['message'],
            0,
            $ultimo['type'],
            $ultimo['file'],
            $ultimo['line']
        ));
    }

    /**
     * Monta e envia a tela de erro.
     */
    private static function responder(int $codigo, string $referencia, Throwable $erro): void
    {
        // Descarta qualquer saída parcial, para a tela de erro não sair
        // grudada em meia página.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code($codigo);
            header('Content-Type: text/html; charset=UTF-8');
        }

        $titulos = [
            403 => 'Acesso não permitido',
            404 => 'Página não encontrada',
            500 => 'Erro inesperado',
        ];

        $dados = [
            'codigo'       => $codigo,
            'tituloPagina' => $titulos[$codigo] ?? 'Erro',
            // O código de referência só é exibido quando existe um registro
            // correspondente. Hoje isso vale para o 500, gravado no arquivo de
            // contingência. Em 403 e 404 ele passa a existir junto com o log de
            // segurança, na Fase 14 (FSD 16.4).
            'referencia' => $codigo === 500 ? $referencia : null,
            'nomeLoja' => self::nomeLoja(),
            // Detalhe técnico somente em desenvolvimento (FSD 20.2) e somente
            // no 500. Em 403 e 404 não há defeito para depurar: são respostas
            // previstas, e a tela precisa ser genérica também para quem
            // desenvolve (FSD 16.4).
            'tecnico'  => $codigo === 500 ? self::detalheTecnico($erro) : null,
        ];

        try {
            $visao = new Visao();
            echo $visao->renderizar('erros/' . $codigo, $dados, 'minimo');
        } catch (Throwable $falhaNaTela) {
            // Última linha de defesa: se até a tela de erro falhar, responde em
            // texto puro, sem nenhum detalhe.
            echo 'Ocorreu um erro inesperado. Por favor, tente novamente. '
                . 'Código de referência: ' . htmlspecialchars($referencia, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        exit;
    }

    /**
     * Registra uma falha prevista, sem interromper a requisição.
     *
     * Existe para os casos em que o FSD manda registrar o erro mas continuar
     * respondendo normalmente ao usuário — a falha no envio do e-mail de
     * recuperação de senha é o exemplo (FSD 23).
     */
    public static function registrarFalha(string $mensagem): void
    {
        $registro = implode(PHP_EOL, [
            'data: ' . date('Y-m-d H:i:s'),
            'nivel: aviso',
            'mensagem: ' . str_replace(["\r", "\n"], ' ', $mensagem),
            'rota: ' . (string) ($_GET['rota'] ?? ''),
            'ip: ' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]) . PHP_EOL . str_repeat('-', 70) . PHP_EOL;

        $arquivo = rtrim(LOG_ARQUIVO_DIR, '/\\') . '/erros-' . date('Y-m') . '.log';

        if (!@error_log($registro, 3, $arquivo)) {
            @error_log('[Devorandos] ' . $mensagem);
        }
    }

    /**
     * Grava o erro no arquivo de contingência, com os campos da seção 19.1.
     *
     * Usa `error_log()` nativo justamente para que a tentativa de registrar um
     * erro não gere outro erro.
     */
    private static function registrarEmArquivo(Throwable $erro, string $referencia): void
    {
        $campos = [
            'data'      => date('Y-m-d H:i:s'),
            'nivel'     => 'erro',
            'referencia' => $referencia,
            'mensagem'  => $erro->getMessage(),
            'origem'    => $erro->getFile() . ':' . $erro->getLine(),
            'rota'      => (string) ($_GET['rota'] ?? ''),
            'metodo'    => (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
            'usuario'   => (string) ($_SESSION['usuario_id'] ?? ''),
            'ip'        => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'navegador' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
        ];

        $linhas = [];

        foreach ($campos as $nome => $valor) {
            $linhas[] = $nome . ': ' . str_replace(["\r", "\n"], ' ', $valor);
        }

        // Resumo da pilha, sem os argumentos das chamadas (podem conter senha).
        $linhas[] = 'pilha:';

        foreach (array_slice(explode("\n", $erro->getTraceAsString()), 0, 10) as $passo) {
            $linhas[] = '  ' . $passo;
        }

        $registro = implode(PHP_EOL, $linhas) . PHP_EOL . str_repeat('-', 70) . PHP_EOL;

        $arquivo = rtrim(LOG_ARQUIVO_DIR, '/\\') . '/erros-' . date('Y-m') . '.log';

        if (!@error_log($registro, 3, $arquivo)) {
            // Se nem o arquivo aceitar, sobra o log padrão do servidor.
            @error_log('[Devorandos ' . $referencia . '] ' . $erro->getMessage());
        }
    }

    /**
     * Detalhe técnico para a tela, apenas em desenvolvimento.
     *
     * @return array{mensagem: string, origem: string, pilha: string}|null
     */
    private static function detalheTecnico(Throwable $erro): ?array
    {
        if (!defined('APP_DEBUG') || !APP_DEBUG || (defined('APP_ENV') && APP_ENV === 'producao')) {
            return null;
        }

        return [
            'mensagem' => $erro->getMessage(),
            'origem'   => $erro->getFile() . ':' . $erro->getLine(),
            'pilha'    => $erro->getTraceAsString(),
        ];
    }

    /**
     * Nome da loja para a tela de erro.
     *
     * Tenta o banco, mas cai no valor padrão sem reclamar: a tela de erro
     * precisa funcionar justamente quando o banco não está respondendo.
     */
    private static function nomeLoja(): string
    {
        try {
            return (new Configuracao())->valor('loja.nome');
        } catch (Throwable $semBanco) {
            return Configuracao::padrao('loja.nome');
        }
    }

    /**
     * Código curto que liga o que o usuário vê ao registro no log.
     */
    private static function gerarReferencia(): string
    {
        try {
            return strtoupper(bin2hex(random_bytes(4)));
        } catch (Throwable $semAleatorio) {
            return strtoupper(dechex(time()));
        }
    }
}
