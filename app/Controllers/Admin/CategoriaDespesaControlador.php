<?php
/**
 * Categorias de despesa — tela A11 do FSD.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\CategoriaDespesa;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CategoriaDespesaControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $this->exibir('admin/despesas/categorias-lista', [
            'tituloPagina' => 'Categorias de despesa',
            'menuAtivo'    => 'despesas',
            'categorias'   => (new CategoriaDespesa())->listar(),
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $categoria = null;

        if ($id > 0) {
            $categoria = (new CategoriaDespesa())->porId($id);

            if ($categoria === null) {
                $this->naoEncontrado('Categoria inexistente ou excluída.');
            }
        }

        $this->mostrarFormulario($categoria === null ? [] : [
            'id'    => (string) $categoria['id'],
            'nome'  => (string) $categoria['nome'],
            'ativo' => (int) $categoria['ativo'] === 1 ? '1' : '0',
        ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new CategoriaDespesa();
        $id = (int) $this->campo('id');

        if ($id > 0 && $modelo->porId($id) === null) {
            $this->naoEncontrado('Categoria inexistente ou excluída.');
        }

        $dados = [
            'id'    => (string) $id,
            'nome'  => $this->campo('nome'),
            'ativo' => $this->campo('ativo') === '1' ? '1' : '0',
        ];

        $validador = new Validador();
        $validador->texto('nome', $dados['nome'], 2, 80, 'o nome da categoria');

        if ($validador->passou() && $modelo->nomeEmUso($dados['nome'], $id > 0 ? $id : null)) {
            $validador->erro('nome', 'Já existe uma categoria de despesa com esse nome.');
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        if ($id > 0) {
            $modelo->atualizar($id, $dados['nome'], $dados['ativo'] === '1');
            $this->mensagemSucesso('Categoria atualizada.');
        } else {
            $modelo->criar($dados['nome'], $dados['ativo'] === '1');
            $this->mensagemSucesso('Categoria cadastrada.');
        }

        $this->redirecionar('admin/despesas/categorias');
    }

    public function alternar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new CategoriaDespesa();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Categoria inexistente ou excluída.');
        }

        $modelo->alternarAtivo($id);
        $this->mensagemSucesso('Situação da categoria alterada.');
        $this->redirecionar('admin/despesas/categorias');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new CategoriaDespesa();
        $id = (int) $this->campo('id');
        $categoria = $modelo->porId($id);

        if ($categoria === null) {
            $this->naoEncontrado('Categoria inexistente ou excluída.');
        }

        // Excluir a categoria deixaria as despesas sem classificação e
        // estragaria o relatório de períodos passados (FSD 18.7).
        if ($modelo->temDespesas($id)) {
            $this->mensagemErro(
                'Esta categoria tem despesas lançadas e não pode ser excluída. '
                . 'Você pode desativá-la: ela para de aparecer em novos lançamentos.'
            );
            $this->redirecionar('admin/despesas/categorias');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Categoria de despesa excluída: ' . $categoria['nome'],
            $administrador['id'],
            null,
            'categorias_despesa',
            $id
        );

        $this->mensagemSucesso('Categoria excluída.');
        $this->redirecionar('admin/despesas/categorias');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/despesas/categorias-formulario', [
            'tituloPagina' => $edicao ? 'Editar categoria de despesa' : 'Nova categoria de despesa',
            'menuAtivo'    => 'despesas',
            'categoria'    => $dados,
            'erros'        => $erros,
        ], 'admin');
    }
}
