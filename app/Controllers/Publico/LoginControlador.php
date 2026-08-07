<?php
/**
 * Login e logout do cliente — tela T06 e fluxos F02 e F03 do FSD.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Autenticacao;
use App\Core\Controlador;
use App\Core\Permissao;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class LoginControlador extends Controlador
{
    public function formulario(): void
    {
        if (Autenticacao::autenticado(Autenticacao::AREA_CLIENTE)) {
            $this->redirecionar();
        }

        // O destino de retorno é guardado por Permissao quando uma rota
        // protegida barra o acesso — não aqui, senão o login guardaria a si
        // mesmo como destino.
        $this->mostrarFormulario();
    }

    public function entrar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $email = mb_strtolower($this->campo('email'));
        $senha = $this->campoSenha('senha');

        $resultado = Autenticacao::entrar(
            $email,
            $senha,
            Usuario::PERFIL_CLIENTE,
            Autenticacao::AREA_CLIENTE
        );

        if (!$resultado['sucesso']) {
            $this->mostrarFormulario($email, $resultado['mensagem']);
            return;
        }

        if ($resultado['senhaProvisoria']) {
            $this->redirecionar('trocar-senha');
        }

        $this->redirecionar(Permissao::destinoGuardado() ?? '');
    }

    public function sair(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        Autenticacao::encerrar(Autenticacao::AREA_CLIENTE);

        $this->mensagemSucesso('Você saiu da sua conta.');
        $this->redirecionar();
    }

    private function mostrarFormulario(string $email = '', string $erro = ''): void
    {
        $this->exibir('publico/login', [
            'tituloPagina' => 'Entrar',
            'menuAtivo'    => 'entrar',
            'email'        => $email,
            'erro'         => $erro,
        ]);
    }
}
