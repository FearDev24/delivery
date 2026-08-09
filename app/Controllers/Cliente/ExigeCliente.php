<?php
/**
 * Exigência de cliente autenticado nas rotas da área do cliente (FSD 15.7).
 *
 * Fica num traço reutilizável para que a verificação seja idêntica em todos os
 * controllers da área — e para que ninguém precise reescrevê-la e esquecer
 * um detalhe.
 *
 * A verificação é sempre do servidor, em toda requisição. Esconder o botão na
 * tela nunca substitui esta checagem (FSD 16.3).
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Autenticacao;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

trait ExigeCliente
{
    /**
     * Devolve o cliente da sessão ou interrompe a requisição.
     *
     * `Autenticacao::usuario()` reconfere a situação no banco a cada
     * requisição: cliente bloqueado depois de logado perde a sessão aqui
     * (FSD 15.8).
     *
     * @return array{id: int, nome: string, email: string, telefone: string}
     */
    private function clienteAutenticado(): array
    {
        $cliente = Autenticacao::usuario(Autenticacao::AREA_CLIENTE);

        if ($cliente === null) {
            // Guarda o destino para voltar depois do login (FSD 15.8).
            $_SESSION['rota_apos_login'] = $this->rotaAtual();

            $this->mensagemErro('Entre na sua conta para continuar.');
            $this->redirecionar('entrar');
        }

        // A senha provisória bloqueia qualquer outra tela até ser trocada
        // (FSD 15.2, passo 7).
        if ($cliente['senha_provisoria']) {
            $this->redirecionar('trocar-senha');
        }

        // O telefone não fica na sessão; é lido do cadastro para virar cópia
        // histórica do pedido (FSD 11.3, item 1).
        $cadastro = (new Usuario())->porId($cliente['id']);

        return [
            'id'       => $cliente['id'],
            'nome'     => (string) ($cadastro['nome'] ?? $cliente['nome']),
            'email'    => $cliente['email'],
            'telefone' => (string) ($cadastro['telefone'] ?? ''),
        ];
    }

    /**
     * Rota da requisição atual, para o retorno após o login.
     */
    private function rotaAtual(): string
    {
        $rota = $_GET['rota'] ?? '';

        return is_string($rota) ? trim(str_replace("\0", '', $rota), '/') : '';
    }
}
