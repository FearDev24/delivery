<?php
/**
 * Recuperação de senha — telas T07 e T08, fluxo F03 do FSD.
 *
 * Regra que atravessa o arquivo inteiro: a resposta ao pedido de recuperação
 * é SEMPRE a mesma, exista ou não a conta. Qualquer diferença de mensagem, de
 * tempo de resposta ou de redirecionamento revelaria quais e-mails estão
 * cadastrados.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Controlador;
use App\Core\Registrador;
use App\Core\TratadorErros;
use App\Core\Validador;
use App\Models\Configuracao;
use App\Models\TokenRecuperacaoSenha;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class RecuperacaoSenhaControlador extends Controlador
{
    private const MENSAGEM_UNICA = 'Se este e-mail estiver cadastrado, enviaremos as instruções em instantes.';

    // ---------------------------------------------------------------------
    // T07 — solicitação
    // ---------------------------------------------------------------------

    public function formularioSolicitacao(): void
    {
        $this->exibir('publico/recuperar-senha', [
            'tituloPagina' => 'Recuperar senha',
            'email'        => '',
            'erro'         => '',
        ]);
    }

    public function solicitar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $email = mb_strtolower($this->campo('email'));

        $validador = new Validador();
        $validador->email('email', $email);

        if (!$validador->passou()) {
            $this->exibir('publico/recuperar-senha', [
                'tituloPagina' => 'Recuperar senha',
                'email'        => $email,
                'erro'         => $validador->erros()['email'],
            ]);
            return;
        }

        $usuario = (new Usuario())->porEmail($email);

        Registrador::seguranca(
            Registrador::SENHA_RECUPERACAO_SOLICITADA,
            'Solicitação de recuperação de senha.',
            $usuario === null ? null : (int) $usuario['id'],
            $email
        );

        // Só gera token para conta existente e ativa. A tela não muda.
        if ($usuario !== null && $usuario['situacao'] === Usuario::SITUACAO_ATIVO) {
            $this->prepararEnvio($usuario);
        }

        $this->mensagemSucesso(self::MENSAGEM_UNICA);
        $this->redirecionar('recuperar-senha');
    }

    // ---------------------------------------------------------------------
    // T08 — redefinição
    // ---------------------------------------------------------------------

    public function formularioRedefinicao(): void
    {
        $token = $this->parametro('token');
        $registro = (new TokenRecuperacaoSenha())->valido($token);

        $this->exibir('publico/redefinir-senha', [
            'tituloPagina' => 'Definir nova senha',
            'token'        => $token,
            // Token inválido, expirado ou já usado caem no mesmo estado: a
            // tela não diz qual dos três aconteceu.
            'tokenValido'  => $registro !== null,
            'erros'        => [],
        ]);
    }

    public function redefinir(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $token = $this->campo('token');
        $senha = $this->campoSenha('senha');
        $confirmacao = $this->campoSenha('confirmacao_senha');

        $modeloToken = new TokenRecuperacaoSenha();
        $registro = $modeloToken->valido($token);

        if ($registro === null) {
            $this->exibir('publico/redefinir-senha', [
                'tituloPagina' => 'Definir nova senha',
                'token'        => $token,
                'tokenValido'  => false,
                'erros'        => [],
            ]);
            return;
        }

        $validador = new Validador();
        $validador->senha('senha', $senha);
        $validador->confirmacaoSenha('confirmacao_senha', $senha, $confirmacao);

        if (!$validador->passou()) {
            $this->exibir('publico/redefinir-senha', [
                'tituloPagina' => 'Definir nova senha',
                'token'        => $token,
                'tokenValido'  => true,
                'erros'        => $validador->erros(),
            ]);
            return;
        }

        $usuarioId = (int) $registro['usuario_id'];

        // A troca não tem sessão ativa, então a auditoria fica sem autor:
        // o FSD 17.2 prevê exatamente esse caso.
        (new Usuario())->trocarSenha($usuarioId, $senha, null);
        $modeloToken->marcarUsado((int) $registro['id']);

        Registrador::seguranca(
            Registrador::SENHA_REDEFINIDA,
            'Senha redefinida por link de recuperação.',
            $usuarioId
        );

        // As sessões antigas daquele usuário deixam de valer sozinhas: elas
        // guardam a impressão da senha anterior (FSD 15.4). Esta sessão do
        // navegador também é encerrada por precaução.
        \App\Core\Autenticacao::destruirSessao();
        session_start();

        $this->mensagemSucesso('Senha redefinida. Faça o login com a nova senha.');
        $this->redirecionar('entrar');
    }

    // ---------------------------------------------------------------------

    /**
     * Gera o token e dispara o e-mail. Falha de envio não muda o que o
     * usuário vê (FSD 23).
     *
     * @param array<string, mixed> $usuario
     */
    private function prepararEnvio(array $usuario): void
    {
        require_once __DIR__ . '/../../Helpers/email.php';

        $token = (new TokenRecuperacaoSenha())->gerarPara((int) $usuario['id'], Registrador::ip());
        $link = url('redefinir-senha') . '?token=' . urlencode($token);

        $enviado = enviar_email_recuperacao_senha(
            (string) $usuario['email'],
            (string) $usuario['nome'],
            $link,
            (new Configuracao())->valor('loja.nome')
        );

        if (!$enviado) {
            TratadorErros::registrarFalha(
                'Falha ao enviar o e-mail de recuperação de senha para o usuário ' . (int) $usuario['id'] . '.'
            );
        }
    }
}
