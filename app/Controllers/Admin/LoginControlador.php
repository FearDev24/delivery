<?php
/**
 * Login administrativo — tela A01 do FSD.
 *
 * Tela própria, separada da do cliente. As mensagens são idênticas às do
 * login do cliente: nada aqui pode revelar que a conta existe.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Autenticacao;
use App\Core\Controlador;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class LoginControlador extends Controlador
{
    public function formulario(): void
    {
        if (Autenticacao::autenticado(Autenticacao::AREA_ADMIN)) {
            $this->redirecionar('admin');
        }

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
            Usuario::PERFIL_ADMINISTRADOR,
            Autenticacao::AREA_ADMIN
        );

        if (!$resultado['sucesso']) {
            $this->mostrarFormulario($email, $resultado['mensagem']);
            return;
        }

        if ($resultado['senhaProvisoria']) {
            $this->redirecionar('trocar-senha');
        }

        $this->redirecionar('admin');
    }

    public function sair(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        Autenticacao::encerrar(Autenticacao::AREA_ADMIN);

        $this->redirecionar('admin/entrar');
    }

    private function mostrarFormulario(string $email = '', string $erro = ''): void
    {
        $this->exibir('admin/login', [
            'tituloPagina' => 'Acesso administrativo',
            'email'        => $email,
            'erro'         => $erro,
        ], 'minimo');
    }
}
