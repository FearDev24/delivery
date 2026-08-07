<?php
/**
 * Troca obrigatória da senha provisória (FSD 15.2, passo 7).
 *
 * O administrador criado pelo seed inicial nasce com senha provisória. Até
 * trocá-la, ele não chega a nenhuma outra tela: a verificação está em
 * `Permissao`, que vale para as duas áreas.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Autenticacao;
use App\Core\Controlador;
use App\Core\Validador;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class SenhaProvisoriaControlador extends Controlador
{
    public function formulario(): void
    {
        $this->areaComSenhaProvisoria();

        $this->exibir('publico/trocar-senha', [
            'tituloPagina' => 'Trocar senha',
            'erros'        => [],
        ]);
    }

    public function trocar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $area = $this->areaComSenhaProvisoria();
        $usuario = Autenticacao::usuario($area);

        $senha = $this->campoSenha('senha');
        $confirmacao = $this->campoSenha('confirmacao_senha');

        $validador = new Validador();
        $validador->senha('senha', $senha);
        $validador->confirmacaoSenha('confirmacao_senha', $senha, $confirmacao);

        if (!$validador->passou()) {
            $this->exibir('publico/trocar-senha', [
                'tituloPagina' => 'Trocar senha',
                'erros'        => $validador->erros(),
            ]);
            return;
        }

        $modeloUsuario = new Usuario();
        $modeloUsuario->trocarSenha($usuario['id'], $senha, $usuario['id']);

        // A sessão guarda uma impressão da senha anterior; sem renová-la, o
        // próprio usuário seria desconectado na requisição seguinte. Reabrir
        // a sessão também regenera o identificador, o que é desejável logo
        // após uma troca de senha.
        $atualizado = $modeloUsuario->paraSessao($usuario['id']);

        if ($atualizado !== null) {
            Autenticacao::abrirSessao($atualizado, $area);
        }

        $this->mensagemSucesso('Senha alterada com sucesso.');
        $this->redirecionar($area === Autenticacao::AREA_ADMIN ? 'admin' : '');
    }

    /**
     * Descobre em qual área existe uma sessão com senha provisória.
     *
     * Sem senha provisória pendente, esta tela não tem razão de existir:
     * responde 404 em vez de confirmar que a rota faz alguma coisa.
     */
    private function areaComSenhaProvisoria(): string
    {
        foreach ([Autenticacao::AREA_ADMIN, Autenticacao::AREA_CLIENTE] as $area) {
            $usuario = Autenticacao::usuario($area);

            if ($usuario !== null && $usuario['senha_provisoria']) {
                return $area;
            }
        }

        $this->naoEncontrado('Sem senha provisória pendente.');
    }
}
