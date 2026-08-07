<?php
/**
 * Adicionais pagos — tela A08 do FSD.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\Adicional;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class AdicionalControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $this->exibir('admin/adicionais/lista', [
            'tituloPagina' => 'Adicionais',
            'menuAtivo'    => 'adicionais',
            'adicionais'   => (new Adicional())->listar(),
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $adicional = null;

        if ($id > 0) {
            $adicional = (new Adicional())->porId($id);

            if ($adicional === null) {
                $this->naoEncontrado('Adicional inexistente ou excluído.');
            }
        }

        $this->mostrarFormulario($adicional === null ? [] : [
            'id'    => (string) $adicional['id'],
            'nome'  => (string) $adicional['nome'],
            'preco' => number_format((float) $adicional['preco'], 2, ',', ''),
            'ativo' => (int) $adicional['ativo'] === 1 ? '1' : '0',
        ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Adicional();
        $id = (int) $this->campo('id');

        $dados = [
            'id'    => (string) $id,
            'nome'  => $this->campo('nome'),
            'preco' => $this->campo('preco'),
            'ativo' => $this->campo('ativo') === '1' ? '1' : '0',
        ];

        if ($id > 0 && $modelo->porId($id) === null) {
            $this->naoEncontrado('Adicional inexistente ou excluído.');
        }

        $validador = new Validador();
        $validador->texto('nome', $dados['nome'], 2, 80, 'o nome do adicional');
        // FSD 14.5: preço do adicional pode ser zero.
        $validador->preco('preco', $dados['preco'], false, 'o preço');

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        $preco = (float) Validador::paraNumero($dados['preco']);
        $ativo = $dados['ativo'] === '1';

        if ($id > 0) {
            $modelo->atualizar($id, $dados['nome'], $preco, $ativo);
            $this->mensagemSucesso('Adicional atualizado.');
        } else {
            $modelo->criar($dados['nome'], $preco, $ativo);
            $this->mensagemSucesso('Adicional cadastrado.');
        }

        $this->redirecionar('admin/adicionais');
    }

    public function alternar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Adicional();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Adicional inexistente ou excluído.');
        }

        $modelo->alternarAtivo($id);
        $this->mensagemSucesso('Situação do adicional alterada.');
        $this->redirecionar('admin/adicionais');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Adicional();
        $id = (int) $this->campo('id');
        $adicional = $modelo->porId($id);

        if ($adicional === null) {
            $this->naoEncontrado('Adicional inexistente ou excluído.');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Adicional excluído: ' . $adicional['nome'],
            $administrador['id'],
            null,
            'adicionais',
            $id
        );

        $this->mensagemSucesso('Adicional excluído. Os pedidos antigos não foram alterados.');
        $this->redirecionar('admin/adicionais');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/adicionais/formulario', [
            'tituloPagina' => $edicao ? 'Editar adicional' : 'Novo adicional',
            'menuAtivo'    => 'adicionais',
            'adicional'    => $dados,
            'erros'        => $erros,
        ], 'admin');
    }
}
