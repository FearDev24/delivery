<?php
/**
 * Categorias de produto — tela A06 do FSD.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\CategoriaProduto;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CategoriaControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $this->exibir('admin/categorias/lista', [
            'tituloPagina' => 'Categorias',
            'menuAtivo'    => 'categorias',
            'categorias'   => (new CategoriaProduto())->listar(),
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $categoria = null;

        if ($id > 0) {
            $categoria = (new CategoriaProduto())->porId($id);

            // Registro inexistente ou já excluído: 404, sem confirmar nada.
            if ($categoria === null) {
                $this->naoEncontrado('Categoria inexistente ou excluída.');
            }
        }

        $this->mostrarFormulario($categoria === null ? [] : [
            'id'    => (string) $categoria['id'],
            'nome'  => (string) $categoria['nome'],
            'ordem' => (string) $categoria['ordem'],
            'ativo' => (int) $categoria['ativo'] === 1 ? '1' : '0',
        ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new CategoriaProduto();

        $id = (int) $this->campo('id');
        $dados = [
            'id'    => (string) $id,
            'nome'  => $this->campo('nome'),
            'ordem' => $this->campo('ordem', '0'),
            'ativo' => $this->campo('ativo') === '1' ? '1' : '0',
        ];

        if ($id > 0 && $modelo->porId($id) === null) {
            $this->naoEncontrado('Categoria inexistente ou excluída.');
        }

        $validador = new Validador();
        $validador->texto('nome', $dados['nome'], 2, 80, 'o nome da categoria');
        $validador->inteiroNaoNegativo('ordem', $dados['ordem'], 9999, 'a ordem');

        if (!isset($validador->erros()['nome']) && $modelo->nomeEmUso($dados['nome'], $id > 0 ? $id : null)) {
            $validador->erro('nome', 'Já existe uma categoria com este nome.');
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        $ordem = (int) ($dados['ordem'] === '' ? 0 : $dados['ordem']);
        $ativo = $dados['ativo'] === '1';

        if ($id > 0) {
            $modelo->atualizar($id, $dados['nome'], $ordem, $ativo);
            $this->mensagemSucesso('Categoria atualizada.');
        } else {
            $modelo->criar($dados['nome'], $ordem, $ativo);
            $this->mensagemSucesso('Categoria cadastrada.');
        }

        $this->redirecionar('admin/categorias');
    }

    public function alternar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new CategoriaProduto();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Categoria inexistente ou excluída.');
        }

        $modelo->alternarAtivo($id);
        $this->mensagemSucesso('Situação da categoria alterada.');
        $this->redirecionar('admin/categorias');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new CategoriaProduto();
        $id = (int) $this->campo('id');
        $categoria = $modelo->porId($id);

        if ($categoria === null) {
            $this->naoEncontrado('Categoria inexistente ou excluída.');
        }

        // FSD 14.3 e 18.7: categoria com produtos ativos não pode ser excluída.
        if ($modelo->temProdutosAtivos($id)) {
            $this->mensagemErro(
                'Esta categoria tem produtos disponíveis. Mova ou remova os produtos antes de excluí-la.'
            );
            $this->redirecionar('admin/categorias');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Categoria de produto excluída: ' . $categoria['nome'],
            $administrador['id'],
            null,
            'categorias_produto',
            $id
        );

        $this->mensagemSucesso('Categoria excluída.');
        $this->redirecionar('admin/categorias');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/categorias/formulario', [
            'tituloPagina' => $edicao ? 'Editar categoria' : 'Nova categoria',
            'menuAtivo'    => 'categorias',
            'categoria'    => $dados,
            'erros'        => $erros,
        ], 'admin');
    }
}
