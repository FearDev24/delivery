<?php
/**
 * Meus dados — tela T09 do FSD.
 *
 * O cliente edita os próprios dados cadastrais e a própria senha. O e-mail é
 * apenas exibido: ele identifica a conta e é a chave da recuperação de senha.
 *
 * O administrador NÃO edita dados cadastrais de cliente (FSD 8.1) — por isso
 * este controller vive só na área do cliente e trabalha sempre com o
 * identificador da sessão, nunca com um identificador vindo da URL.
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Autenticacao;
use App\Core\Controlador;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ContaControlador extends Controlador
{
    use ExigeCliente;

    public function formulario(): void
    {
        $cliente = $this->clienteAutenticado();
        $cadastro = (new Usuario())->porId($cliente['id']);

        if ($cadastro === null) {
            $this->naoEncontrado('Cadastro não encontrado.');
        }

        $this->mostrarFormulario([
            'nome'            => (string) $cadastro['nome'],
            'email'           => (string) $cadastro['email'],
            'telefone'        => (string) $cadastro['telefone'],
            'cpf'             => (string) ($cadastro['cpf'] ?? ''),
            'data_nascimento' => (string) ($cadastro['data_nascimento'] ?? ''),
        ]);
    }

    /**
     * Salva os dados cadastrais.
     */
    public function salvar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();

        $dados = [
            'nome'            => $this->campo('nome'),
            'email'           => $cliente['email'],
            'telefone'        => Validador::somenteDigitos($this->campo('telefone')),
            'cpf'             => Validador::somenteDigitos($this->campo('cpf')),
            'data_nascimento' => $this->campo('data_nascimento'),
        ];

        $validador = new Validador();
        $validador->nome('nome', $dados['nome']);
        $validador->telefone('telefone', $dados['telefone']);
        $validador->cpfOpcional('cpf', $dados['cpf']);
        $validador->dataNascimentoOpcional('data_nascimento', $dados['data_nascimento']);

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        (new Usuario())->atualizarDadosDoCliente($cliente['id'], [
            'nome'            => $dados['nome'],
            'telefone'        => $dados['telefone'],
            'cpf'             => $dados['cpf'] === '' ? null : $dados['cpf'],
            'data_nascimento' => $dados['data_nascimento'] === '' ? null : $dados['data_nascimento'],
        ]);

        $this->mensagemSucesso('Dados atualizados.');
        $this->redirecionar('minha-conta');
    }

    /**
     * Troca a senha, exigindo a senha atual (FSD 12.1, T09).
     */
    public function trocarSenha(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();
        $modelo = new Usuario();

        $senhaAtual = $this->campoSenha('senha_atual');
        $senhaNova = $this->campoSenha('senha');
        $confirmacao = $this->campoSenha('confirmacao_senha');

        $validador = new Validador();
        $validador->senha('senha', $senhaNova);
        $validador->confirmacaoSenha('confirmacao_senha', $senhaNova, $confirmacao);

        // Conferir a senha atual impede que alguém em um computador
        // destravado troque a senha e tome a conta.
        $hashAtual = $modelo->senhaHash($cliente['id']);

        if ($hashAtual === null || !password_verify($senhaAtual, $hashAtual)) {
            $validador->erro('senha_atual', 'A senha atual não confere.');
        }

        if (!$validador->passou()) {
            $cadastro = $modelo->porId($cliente['id']);

            $this->mostrarFormulario([
                'nome'            => (string) ($cadastro['nome'] ?? ''),
                'email'           => (string) ($cadastro['email'] ?? ''),
                'telefone'        => (string) ($cadastro['telefone'] ?? ''),
                'cpf'             => (string) ($cadastro['cpf'] ?? ''),
                'data_nascimento' => (string) ($cadastro['data_nascimento'] ?? ''),
            ], $validador->erros());
            return;
        }

        $modelo->trocarSenha($cliente['id'], $senhaNova, $cliente['id']);

        Registrador::seguranca(
            Registrador::SENHA_REDEFINIDA,
            'Senha alterada pelo próprio cliente na tela de conta.',
            $cliente['id']
        );

        // A sessão guarda uma impressão da senha anterior; sem renová-la, o
        // próprio cliente seria desconectado na requisição seguinte. Reabrir
        // a sessão também regenera o identificador, o que é desejável logo
        // depois de uma troca de senha (FSD 15.4).
        $atualizado = $modelo->paraSessao($cliente['id']);

        if ($atualizado !== null) {
            Autenticacao::abrirSessao($atualizado, Autenticacao::AREA_CLIENTE);
        }

        $this->mensagemSucesso('Senha alterada com sucesso.');
        $this->redirecionar('minha-conta');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados, array $erros = []): void
    {
        $this->exibir('cliente/minha-conta', [
            'titulo'    => 'Minha conta',
            'menuAtivo' => 'conta',
            'dados'     => $dados,
            'erros'     => $erros,
        ]);
    }
}
