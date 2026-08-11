<?php
/**
 * Clientes — telas A14 (listagem) e A15 (detalhe) do FSD.
 *
 * O administrador **não edita dados cadastrais de cliente** (FSD 8.1). Por
 * isso este controller não tem método de salvar nem de excluir: as únicas
 * ações são bloquear e desbloquear. A tela A15 é somente leitura, e diz isso
 * ao administrador.
 *
 * O bloqueio é o recurso normal de contenção — não há exclusão de cliente
 * pela interface (FSD 10, entidade 1).
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Models\Pedido;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ClienteControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $busca = mb_substr($this->parametro('busca'), 0, 80);
        $situacao = $this->situacaoFiltrada();

        $this->exibir('admin/clientes/lista', [
            'tituloPagina' => 'Clientes',
            'menuAtivo'    => 'clientes',
            'clientes'     => (new Usuario())->listarClientes($busca, $situacao),
            'busca'        => $busca,
            'situacao'     => $situacao,
        ], 'admin');
    }

    public function detalhe(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $cliente = (new Usuario())->clientePorId($id);

        if ($cliente === null) {
            $this->naoEncontrado('Cliente inexistente.');
        }

        $modeloPedido = new Pedido();

        $this->exibir('admin/clientes/detalhe', [
            'tituloPagina' => (string) $cliente['nome'],
            'menuAtivo'    => 'clientes',
            'cliente'      => $cliente,
            'historico'    => $modeloPedido->historicoDoCliente($id),
            'resumo'       => $modeloPedido->resumoDoCliente($id),
        ], 'admin');
    }

    /**
     * Bloqueia ou desbloqueia o cliente (fluxo F13).
     *
     * O efeito é imediato: o cliente bloqueado não consegue autenticar, e uma
     * sessão já aberta cai na requisição seguinte, porque `Autenticacao`
     * reconfere a situação no banco a cada requisição (FSD 15.8).
     */
    public function alternarBloqueio(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        $administrador = Permissao::exigirAdministrador();

        $modelo = new Usuario();
        $id = (int) $this->campo('id');
        $cliente = $modelo->clientePorId($id);

        if ($cliente === null) {
            $this->naoEncontrado('Cliente inexistente.');
        }

        $bloqueando = $cliente['situacao'] === Usuario::SITUACAO_ATIVO;
        $novaSituacao = $bloqueando ? Usuario::SITUACAO_BLOQUEADO : Usuario::SITUACAO_ATIVO;

        $modelo->definirSituacao($id, $novaSituacao, $administrador['id']);

        Registrador::seguranca(
            $bloqueando ? Registrador::CLIENTE_BLOQUEADO : Registrador::CLIENTE_DESBLOQUEADO,
            ($bloqueando ? 'Cliente bloqueado' : 'Cliente desbloqueado') . ': ' . $cliente['nome'],
            $administrador['id'],
            (string) $cliente['email'],
            'usuarios',
            $id
        );

        $this->mensagemSucesso($bloqueando
            ? 'Cliente bloqueado. Ele não consegue mais entrar nem fazer pedidos.'
            : 'Cliente desbloqueado.');

        $this->redirecionar('admin/clientes/detalhe?id=' . $id);
    }

    /**
     * Filtro de situação, descartando valor fora da lista.
     */
    private function situacaoFiltrada(): ?string
    {
        $situacao = $this->parametro('situacao');

        return in_array($situacao, [Usuario::SITUACAO_ATIVO, Usuario::SITUACAO_BLOQUEADO], true)
            ? $situacao
            : null;
    }
}
