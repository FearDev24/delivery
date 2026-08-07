<?php
/**
 * Envio de e-mail (FSD 23).
 *
 * O único e-mail do sistema é o de recuperação de senha, enviado pela função
 * nativa `mail()` do PHP. Sem biblioteca externa, sem cliente SMTP.
 *
 * AMBIENTE DE DESENVOLVIMENTO: o XAMPP não tem servidor de e-mail, então
 * `mail()` não entrega nada. Para que o fluxo possa ser testado inteiro
 * localmente, em `APP_ENV = 'desenvolvimento'` o link é gravado em
 * `storage/logs/recuperacao-senha-AAAA-MM.log` — pasta interna, bloqueada por
 * `.htaccess` e fora do versionamento. Em produção, só `mail()`.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

if (!function_exists('enviar_email_recuperacao_senha')) {
    /**
     * Envia o link de redefinição de senha.
     *
     * @return bool Falso quando o envio falhou. Quem chama registra a falha
     *              no log de erros, mas continua exibindo ao usuário a mesma
     *              mensagem genérica (FSD 23).
     */
    function enviar_email_recuperacao_senha(string $destino, string $nome, string $link, string $nomeLoja): bool
    {
        // O destino vem do banco, nunca do formulário. Ainda assim é
        // validado antes de entrar no cabeçalho, para fechar a porta a
        // injeção de cabeçalho de e-mail (FSD 23).
        if (filter_var($destino, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $assunto = 'Redefinição de senha — ' . $nomeLoja;
        $corpo = montar_corpo_recuperacao_senha($nome, $link, $nomeLoja);

        if (defined('APP_ENV') && APP_ENV === 'desenvolvimento') {
            return registrar_email_em_arquivo($destino, $assunto, $link);
        }

        $remetente = (string) MAIL_FROM;
        $nomeRemetente = (string) MAIL_FROM_NAME;

        if ($remetente === '' || filter_var($remetente, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $cabecalhos = implode("\r\n", [
            'From: ' . codificar_assunto($nomeRemetente) . ' <' . $remetente . '>',
            'Reply-To: ' . $remetente,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ]);

        return mail($destino, codificar_assunto($assunto), $corpo, $cabecalhos);
    }
}

if (!function_exists('montar_corpo_recuperacao_senha')) {
    /**
     * Corpo da mensagem. Todo dado variável passa por escape, porque o
     * conteúdo é HTML.
     */
    function montar_corpo_recuperacao_senha(string $nome, string $link, string $nomeLoja): string
    {
        $nome = e($nome);
        $linkEscapado = e($link);
        $loja = e($nomeLoja);
        $horas = App\Models\TokenRecuperacaoSenha::VALIDADE_HORAS;

        return <<<HTML
        <!DOCTYPE html>
        <html lang="pt-BR">
        <body style="font-family: Arial, sans-serif; color: #1b1c1c;">
            <p>Olá, {$nome}.</p>
            <p>Recebemos um pedido para redefinir a sua senha no {$loja}.</p>
            <p><a href="{$linkEscapado}">Clique aqui para definir uma nova senha</a></p>
            <p>Se o link não funcionar, copie e cole este endereço no navegador:<br>
               {$linkEscapado}</p>
            <p>O link vale por {$horas} horas e só pode ser usado uma vez.</p>
            <p>Se não foi você quem pediu, ignore esta mensagem: a sua senha continua a mesma.</p>
            <p>{$loja}</p>
        </body>
        </html>
        HTML;
    }
}

if (!function_exists('codificar_assunto')) {
    /**
     * Codifica texto de cabeçalho em UTF-8, para a acentuação não corromper
     * (FSD 23). Quebras de linha são removidas: é por elas que se injeta
     * cabeçalho de e-mail.
     */
    function codificar_assunto(string $texto): string
    {
        $texto = str_replace(["\r", "\n"], '', $texto);

        return '=?UTF-8?B?' . base64_encode($texto) . '?=';
    }
}

if (!function_exists('registrar_email_em_arquivo')) {
    /**
     * Grava o link no arquivo de desenvolvimento, em vez de enviar.
     */
    function registrar_email_em_arquivo(string $destino, string $assunto, string $link): bool
    {
        $registro = implode(PHP_EOL, [
            'data: ' . date('Y-m-d H:i:s'),
            'para: ' . $destino,
            'assunto: ' . $assunto,
            'link: ' . $link,
            str_repeat('-', 70),
        ]) . PHP_EOL;

        $arquivo = rtrim(LOG_ARQUIVO_DIR, '/\\') . '/recuperacao-senha-' . date('Y-m') . '.log';

        return (bool) @error_log($registro, 3, $arquivo);
    }
}
