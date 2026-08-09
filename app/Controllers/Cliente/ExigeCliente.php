<?php
/**
 * Dados do cliente autenticado, prontos para virar cópia histórica do pedido.
 *
 * A verificação de sessão em si NÃO mora aqui: ela é do `Permissao`, que já
 * trata sessão ausente, perfil errado, cliente bloqueado e senha provisória
 * (FSD 15.7 e 15.8). Duplicar essa regra seria proibido pelo FSD 5.4.
 *
 * O que este traço acrescenta é só o telefone: ele não fica na sessão, mas o
 * pedido precisa dele como cópia histórica (FSD 11.3, item 1).
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Permissao;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

trait ExigeCliente
{
    /**
     * @return array{id: int, nome: string, email: string, telefone: string}
     */
    private function clienteAutenticado(): array
    {
        $cliente = Permissao::exigirCliente();
        $cadastro = (new Usuario())->porId($cliente['id']);

        return [
            'id'       => (int) $cliente['id'],
            'nome'     => (string) ($cadastro['nome'] ?? $cliente['nome']),
            'email'    => (string) $cliente['email'],
            'telefone' => (string) ($cadastro['telefone'] ?? ''),
        ];
    }
}
