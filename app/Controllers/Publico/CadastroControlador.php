<?php
/**
 * Cadastro de cliente — tela T05 e fluxo F01 do FSD.
 */

declare(strict_types=1);

namespace App\Controllers\Publico;

use App\Core\Autenticacao;
use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Validador;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CadastroControlador extends Controlador
{
    public function formulario(): void
    {
        // Quem já está autenticado não tem o que fazer aqui.
        if (Autenticacao::autenticado(Autenticacao::AREA_CLIENTE)) {
            $this->redirecionar();
        }

        $this->mostrarFormulario();
    }

    public function cadastrar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $dados = [
            'nome'            => $this->campo('nome'),
            'email'           => mb_strtolower($this->campo('email')),
            'telefone'        => $this->campo('telefone'),
            'cpf'             => $this->campo('cpf'),
            'data_nascimento' => $this->campo('data_nascimento'),
        ];

        $senha = $this->campoSenha('senha');
        $confirmacao = $this->campoSenha('confirmacao_senha');

        $validador = new Validador();
        $validador->nome('nome', $dados['nome']);
        $validador->email('email', $dados['email']);
        $validador->telefone('telefone', $dados['telefone']);
        $validador->senha('senha', $senha);
        $validador->confirmacaoSenha('confirmacao_senha', $senha, $confirmacao);
        $validador->cpfOpcional('cpf', $dados['cpf']);
        $validador->dataNascimentoOpcional('data_nascimento', $dados['data_nascimento']);

        $modeloUsuario = new Usuario();

        // Só consulta o e-mail depois de saber que o formato é válido.
        if (!isset($validador->erros()['email']) && $modeloUsuario->emailEmUso($dados['email'])) {
            $validador->erro('email', 'Este e-mail já está cadastrado.');
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        $id = $modeloUsuario->criarCliente([
            'nome'            => $dados['nome'],
            'email'           => $dados['email'],
            'telefone'        => Validador::somenteDigitos($dados['telefone']),
            'senha'           => $senha,
            'cpf'             => $dados['cpf'] === '' ? null : Validador::somenteDigitos($dados['cpf']),
            'data_nascimento' => $dados['data_nascimento'] === '' ? null : $dados['data_nascimento'],
        ]);

        // F01, passo 5: a conta já entra autenticada.
        $usuario = $modeloUsuario->paraSessao($id);

        if ($usuario !== null) {
            Autenticacao::abrirSessao($usuario, Autenticacao::AREA_CLIENTE);
        }

        $this->mensagemSucesso('Cadastro realizado com sucesso.');
        $this->redirecionar(Permissao::destinoGuardado() ?? 'cardapio');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $this->exibir('publico/cadastro', [
            'tituloPagina' => 'Criar conta',
            'menuAtivo'    => 'entrar',
            // As senhas nunca voltam preenchidas para a tela.
            'dados'        => $dados,
            'erros'        => $erros,
        ]);
    }
}
