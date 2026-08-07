<?php
/**
 * Upload de imagens (FSD 21 e 24.6).
 *
 * O que esta classe faz valer:
 *   - O tipo é lido do CONTEÚDO do arquivo, com `finfo_file`. Extensão e
 *     `Content-Type` enviados pelo navegador não valem nada aqui: os dois
 *     são escolhidos por quem envia.
 *   - O nome é gerado pelo sistema. O nome original é descartado por
 *     inteiro — é por ele que entram `../`, nome executável e afins.
 *   - Só JPG, PNG e WebP, até 2 MB.
 */

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class Upload
{
    /** Tamanho máximo em bytes (FSD 21.2). */
    public const TAMANHO_MAXIMO = 2 * 1024 * 1024;

    /** Tipos reais aceitos e a extensão que o sistema dá a cada um. */
    private const TIPOS_ACEITOS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** Pastas de destino permitidas (FSD 21.1). */
    private const PASTAS = ['produtos', 'banners', 'loja'];

    /** Mensagem do último erro, pronta para exibir ao usuário. */
    private string $erro = '';

    public function erro(): string
    {
        return $this->erro;
    }

    /**
     * Informa se o campo trouxe algum arquivo.
     *
     * @param array<string, mixed>|null $arquivo Item de $_FILES.
     */
    public static function enviouArquivo(?array $arquivo): bool
    {
        return is_array($arquivo)
            && isset($arquivo['error'])
            && $arquivo['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Valida e grava o arquivo, devolvendo o nome gerado.
     *
     * @param array<string, mixed> $arquivo Item de $_FILES.
     * @return string|null Nome gravado, ou null quando houve erro (ver erro()).
     */
    public function salvar(array $arquivo, string $pasta): ?string
    {
        $this->erro = '';

        if (!in_array($pasta, self::PASTAS, true)) {
            throw new RuntimeException("Pasta de upload não permitida: {$pasta}");
        }

        if (!$this->validarEnvio($arquivo)) {
            return null;
        }

        $caminhoTemporario = (string) $arquivo['tmp_name'];

        // O arquivo precisa ter chegado por upload HTTP. Sem esta verificação,
        // um caminho forjado poderia apontar para um arquivo do servidor.
        if (!is_uploaded_file($caminhoTemporario)) {
            $this->erro = 'Não foi possível processar o arquivo enviado.';
            return null;
        }

        $extensao = $this->extensaoPeloConteudo($caminhoTemporario);

        if ($extensao === null) {
            $this->erro = 'Envie uma imagem em JPG, PNG ou WebP.';
            return null;
        }

        $nome = $this->gerarNome($extensao);
        $destino = $this->caminhoDaPasta($pasta) . '/' . $nome;

        if (!move_uploaded_file($caminhoTemporario, $destino)) {
            $this->erro = 'Não foi possível salvar a imagem. Tente novamente.';
            return null;
        }

        // Arquivo de imagem não precisa de permissão de execução.
        @chmod($destino, 0644);

        return $nome;
    }

    /**
     * Remove uma imagem do disco.
     *
     * Usado ao SUBSTITUIR a imagem de um registro. A exclusão lógica do
     * registro não apaga o arquivo, para permitir restauração (FSD 21.5).
     */
    public function remover(string $pasta, ?string $nome): void
    {
        if ($nome === null || $nome === '' || !in_array($pasta, self::PASTAS, true)) {
            return;
        }

        // Só nomes no formato que o próprio sistema gera. Fecha a porta para
        // qualquer caminho vindo de outro lugar.
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nome) !== 1) {
            return;
        }

        $caminho = $this->caminhoDaPasta($pasta) . '/' . $nome;

        if (is_file($caminho)) {
            @unlink($caminho);
        }
    }

    /**
     * Caminho público da imagem, ou o placeholder quando ela não existe
     * (FSD 21.4).
     */
    public static function url(string $pasta, ?string $nome): string
    {
        if ($nome !== null && $nome !== '') {
            $caminho = dirname(__DIR__, 2) . '/uploads/' . $pasta . '/' . $nome;

            if (is_file($caminho)) {
                return url_asset('uploads/' . $pasta . '/' . $nome);
            }
        }

        return url_asset('assets/img/placeholder.svg');
    }

    // ---------------------------------------------------------------------

    /**
     * @param array<string, mixed> $arquivo
     */
    private function validarEnvio(array $arquivo): bool
    {
        $codigo = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($codigo !== UPLOAD_ERR_OK) {
            // Mensagens claras, sem detalhe técnico (FSD 21.6).
            $this->erro = in_array($codigo, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'O arquivo é muito grande para ser enviado.'
                : 'O envio da imagem falhou. Tente novamente.';

            TratadorErros::registrarFalha('Falha de upload, código ' . $codigo . '.');

            return false;
        }

        // O limite da aplicação vale mesmo que o servidor aceite mais.
        if ((int) ($arquivo['size'] ?? 0) > self::TAMANHO_MAXIMO) {
            $this->erro = 'A imagem precisa ter no máximo 2 MB.';
            return false;
        }

        if ((int) ($arquivo['size'] ?? 0) === 0) {
            $this->erro = 'O arquivo enviado está vazio.';
            return false;
        }

        return true;
    }

    /**
     * Descobre o tipo real lendo o conteúdo do arquivo (FSD 21.3, item 1).
     */
    private function extensaoPeloConteudo(string $caminho): ?string
    {
        $informacao = finfo_open(FILEINFO_MIME_TYPE);

        if ($informacao === false) {
            return null;
        }

        $tipo = finfo_file($informacao, $caminho);
        finfo_close($informacao);

        return self::TIPOS_ACEITOS[$tipo] ?? null;
    }

    /**
     * Nome gerado pelo sistema, sem sequência previsível (FSD 21.3, item 2).
     */
    private function gerarNome(string $extensao): string
    {
        return bin2hex(random_bytes(16)) . '.' . $extensao;
    }

    private function caminhoDaPasta(string $pasta): string
    {
        $caminho = dirname(__DIR__, 2) . '/uploads/' . $pasta;

        if (!is_dir($caminho) && !mkdir($caminho, 0775, true) && !is_dir($caminho)) {
            throw new RuntimeException('Pasta de upload indisponível.');
        }

        return $caminho;
    }
}
