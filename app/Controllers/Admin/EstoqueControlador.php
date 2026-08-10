<?php
/**
 * Estoque — tela A10 do FSD.
 *
 * Controle TOTALMENTE manual. A tela deixa isso explícito para o
 * administrador, porque a expectativa natural seria o estoque baixar sozinho
 * a cada pedido — e ele não baixa (FSD 12.2, A10 e módulo 7.1).
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\ItemEstoque;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class EstoqueControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $busca = mb_substr($this->parametro('busca'), 0, 80);

        $this->exibir('admin/estoque/lista', [
            'tituloPagina' => 'Estoque',
            'menuAtivo'    => 'estoque',
            'itens'        => (new ItemEstoque())->listar($busca),
            'busca'        => $busca,
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $item = null;

        if ($id > 0) {
            $item = (new ItemEstoque())->porId($id);

            if ($item === null) {
                $this->naoEncontrado('Item de estoque inexistente ou excluído.');
            }
        }

        $this->mostrarFormulario($item === null ? [] : [
            'id'         => (string) $item['id'],
            'nome'       => (string) $item['nome'],
            'unidade'    => (string) $item['unidade'],
            'quantidade' => number_format((float) $item['quantidade'], 3, ',', ''),
            'observacao' => (string) ($item['observacao'] ?? ''),
        ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new ItemEstoque();
        $id = (int) $this->campo('id');

        if ($id > 0 && $modelo->porId($id) === null) {
            $this->naoEncontrado('Item de estoque inexistente ou excluído.');
        }

        $dados = [
            'id'         => (string) $id,
            'nome'       => $this->campo('nome'),
            'unidade'    => $this->campo('unidade'),
            'quantidade' => $this->campo('quantidade', '0'),
            'observacao' => $this->campo('observacao'),
        ];

        $validador = new Validador();
        $validador->texto('nome', $dados['nome'], 2, 120, 'o nome do item');
        $validador->texto('unidade', $dados['unidade'], 1, 20, 'a unidade');
        $validador->textoOpcional('observacao', $dados['observacao'], 300, 'a observação');

        $quantidade = $this->quantidadeValida($dados['quantidade']);

        if ($quantidade === null) {
            $validador->erro('quantidade', 'Informe uma quantidade de zero para cima. Pode ter casas decimais.');
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        $registro = [
            'nome'       => $dados['nome'],
            'unidade'    => $dados['unidade'],
            'quantidade' => $quantidade,
            'observacao' => trim($dados['observacao']) === '' ? null : $dados['observacao'],
        ];

        if ($id > 0) {
            $modelo->atualizar($id, $registro);
            $this->mensagemSucesso('Item atualizado.');
        } else {
            $modelo->criar($registro);
            $this->mensagemSucesso('Item cadastrado.');
        }

        $this->redirecionar('admin/estoque');
    }

    /**
     * Atualização rápida da quantidade, direto na listagem.
     */
    public function ajustar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new ItemEstoque();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Item de estoque inexistente ou excluído.');
        }

        $quantidade = $this->quantidadeValida($this->campo('quantidade'));

        if ($quantidade === null) {
            $this->mensagemErro('Informe uma quantidade de zero para cima.');
            $this->redirecionar('admin/estoque');
        }

        $modelo->ajustarQuantidade($id, $quantidade);

        $this->mensagemSucesso('Quantidade atualizada.');
        $this->redirecionar('admin/estoque');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new ItemEstoque();
        $id = (int) $this->campo('id');
        $item = $modelo->porId($id);

        if ($item === null) {
            $this->naoEncontrado('Item de estoque inexistente ou excluído.');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Item de estoque excluído: ' . $item['nome'],
            $administrador['id'],
            null,
            'itens_estoque',
            $id
        );

        $this->mensagemSucesso('Item excluído.');
        $this->redirecionar('admin/estoque');
    }

    /**
     * Converte a quantidade digitada, aceitando vírgula ou ponto.
     *
     * Diferente do preço, aqui zero é válido: o item pode estar em falta.
     */
    private function quantidadeValida(string $valor): ?float
    {
        $valor = trim($valor);

        if ($valor === '') {
            return null;
        }

        $numero = Validador::paraNumero($valor);

        return $numero === null || $numero < 0 ? null : $numero;
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/estoque/formulario', [
            'tituloPagina' => $edicao ? 'Editar item de estoque' : 'Novo item de estoque',
            'menuAtivo'    => 'estoque',
            'item'         => $dados,
            'erros'        => $erros,
        ], 'admin');
    }
}
