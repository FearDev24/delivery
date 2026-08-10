<?php
/**
 * Despesas — tela A12 do FSD.
 *
 * A data informada é a da DESPESA, não a do lançamento, e pode ser retroativa
 * (FSD 14.10). É ela que o relatório de faturamento usa para somar o período.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\CategoriaDespesa;
use App\Models\Despesa;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class DespesaControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $filtros = $this->filtros();
        $modelo = new Despesa();

        $this->exibir('admin/despesas/lista', [
            'tituloPagina' => 'Despesas',
            'menuAtivo'    => 'despesas',
            'despesas'     => $modelo->listar($filtros),
            'total'        => $modelo->totalFiltrado($filtros),
            'filtros'      => $filtros,
            'categorias'   => (new CategoriaDespesa())->listar(),
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $despesa = null;

        if ($id > 0) {
            $despesa = (new Despesa())->porId($id);

            if ($despesa === null) {
                $this->naoEncontrado('Despesa inexistente ou excluída.');
            }
        }

        $this->mostrarFormulario($despesa === null
            // Uma despesa nova nasce com a data de hoje: é o caso comum.
            ? ['data_despesa' => date('Y-m-d')]
            : [
                'id'                   => (string) $despesa['id'],
                'categoria_despesa_id' => (string) $despesa['categoria_despesa_id'],
                'descricao'            => (string) $despesa['descricao'],
                'valor'                => number_format((float) $despesa['valor'], 2, ',', ''),
                'data_despesa'         => (string) $despesa['data_despesa'],
            ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Despesa();
        $id = (int) $this->campo('id');

        if ($id > 0 && $modelo->porId($id) === null) {
            $this->naoEncontrado('Despesa inexistente ou excluída.');
        }

        $dados = [
            'id'                   => (string) $id,
            'categoria_despesa_id' => $this->campo('categoria_despesa_id'),
            'descricao'            => $this->campo('descricao'),
            'valor'                => $this->campo('valor'),
            'data_despesa'         => $this->campo('data_despesa'),
        ];

        $validador = new Validador();
        $validador->texto('descricao', $dados['descricao'], 2, 200, 'a descrição');
        $validador->preco('valor', $dados['valor'], true, 'o valor');

        // A categoria precisa existir E estar ativa (FSD 14.10).
        $categoriasValidas = array_map(
            static fn (array $c): int => (int) $c['id'],
            (new CategoriaDespesa())->paraSelecao()
        );
        $categoriaId = (int) $dados['categoria_despesa_id'];

        if (!in_array($categoriaId, $categoriasValidas, true)) {
            $validador->erro('categoria_despesa_id', 'Escolha uma categoria ativa.');
        }

        $data = Validador::dataValida($dados['data_despesa']);

        if ($data === null) {
            $validador->erro('data_despesa', 'Informe uma data válida.');
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        $registro = [
            'categoria_despesa_id' => $categoriaId,
            'descricao'            => $dados['descricao'],
            'valor'                => (float) Validador::paraNumero($dados['valor']),
            'data_despesa'         => $data,
        ];

        if ($id > 0) {
            $modelo->atualizar($id, $registro);
            $this->mensagemSucesso('Despesa atualizada.');
        } else {
            $modelo->criar($registro);
            $this->mensagemSucesso('Despesa registrada.');
        }

        $this->redirecionar('admin/despesas');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Despesa();
        $id = (int) $this->campo('id');
        $despesa = $modelo->porId($id);

        if ($despesa === null) {
            $this->naoEncontrado('Despesa inexistente ou excluída.');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Despesa excluída: ' . $despesa['descricao'],
            $administrador['id'],
            null,
            'despesas',
            $id
        );

        $this->mensagemSucesso('Despesa excluída.');
        $this->redirecionar('admin/despesas');
    }

    /**
     * @return array{de: ?string, ate: ?string, categoria: ?int}
     */
    private function filtros(): array
    {
        $categoria = (int) $this->parametro('categoria');

        return [
            'de'        => Validador::dataValida($this->parametro('de')),
            'ate'       => Validador::dataValida($this->parametro('ate')),
            'categoria' => $categoria > 0 ? $categoria : null,
        ];
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/despesas/formulario', [
            'tituloPagina' => $edicao ? 'Editar despesa' : 'Nova despesa',
            'menuAtivo'    => 'despesas',
            'despesa'      => $dados,
            'erros'        => $erros,
            'categorias'   => (new CategoriaDespesa())->paraSelecao(),
        ], 'admin');
    }
}
