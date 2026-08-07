<?php
/**
 * Produtos — tela A07 do FSD.
 *
 * É a única tela desta fase com upload de imagem e com alteração de preço,
 * que é evento sensível e vai para o log de segurança (FSD 14.4 e 19.2).
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Upload;
use App\Core\Validador;
use App\Models\Adicional;
use App\Models\CategoriaProduto;
use App\Models\Produto;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class ProdutoControlador extends Controlador
{
    private const PASTA_IMAGEM = 'produtos';

    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $categoriaId = (int) $this->parametro('categoria');
        $disponivel = $this->parametro('disponivel');
        $busca = mb_substr($this->parametro('busca'), 0, 80);

        $produtos = (new Produto())->listar(
            $categoriaId > 0 ? $categoriaId : null,
            in_array($disponivel, ['0', '1'], true) ? (int) $disponivel : null,
            $busca
        );

        $this->exibir('admin/produtos/lista', [
            'tituloPagina'   => 'Produtos',
            'menuAtivo'      => 'produtos',
            'produtos'       => $produtos,
            'categorias'     => (new CategoriaProduto())->listar(),
            'filtroCategoria' => $categoriaId,
            'filtroDisponivel' => $disponivel,
            'busca'          => $busca,
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $produto = null;
        $vinculados = [];

        if ($id > 0) {
            $modelo = new Produto();
            $produto = $modelo->porId($id);

            if ($produto === null) {
                $this->naoEncontrado('Produto inexistente ou excluído.');
            }

            $vinculados = $modelo->idsDosAdicionais($id);
        }

        $this->mostrarFormulario(
            $produto === null ? [] : [
                'id'                => (string) $produto['id'],
                'categoria_id'      => (string) $produto['categoria_id'],
                'nome'              => (string) $produto['nome'],
                'descricao'         => (string) ($produto['descricao'] ?? ''),
                'preco'             => number_format((float) $produto['preco'], 2, ',', ''),
                'preco_promocional' => $produto['preco_promocional'] === null
                    ? '' : number_format((float) $produto['preco_promocional'], 2, ',', ''),
                'disponivel'        => (int) $produto['disponivel'] === 1 ? '1' : '0',
                'ordem'             => (string) $produto['ordem'],
                'imagem_arquivo'    => (string) ($produto['imagem_arquivo'] ?? ''),
            ],
            [],
            $vinculados
        );
    }

    public function salvar(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Produto();
        $id = (int) $this->campo('id');
        $existente = $id > 0 ? $modelo->porId($id) : null;

        if ($id > 0 && $existente === null) {
            $this->naoEncontrado('Produto inexistente ou excluído.');
        }

        $dados = [
            'id'                => (string) $id,
            'categoria_id'      => $this->campo('categoria_id'),
            'nome'              => $this->campo('nome'),
            'descricao'         => $this->campo('descricao'),
            'preco'             => $this->campo('preco'),
            'preco_promocional' => $this->campo('preco_promocional'),
            'disponivel'        => $this->campo('disponivel') === '1' ? '1' : '0',
            'ordem'             => $this->campo('ordem', '0'),
            'imagem_arquivo'    => (string) ($existente['imagem_arquivo'] ?? ''),
        ];

        // Adicionais marcados, sempre confrontados com os que realmente
        // existem: nada vindo do formulário entra sem conferência.
        $adicionaisValidos = array_map(
            static fn (array $a): int => (int) $a['id'],
            (new Adicional())->paraSelecao()
        );
        $marcados = array_values(array_intersect($this->camposMarcados('adicionais'), $adicionaisValidos));

        $validador = new Validador();
        $validador->texto('nome', $dados['nome'], 2, 120, 'o nome do produto');
        $validador->textoOpcional('descricao', $dados['descricao'], 500, 'a descrição');
        $validador->preco('preco', $dados['preco'], true, 'o preço');
        $validador->inteiroNaoNegativo('ordem', $dados['ordem'], 9999, 'a ordem');

        $categorias = (new CategoriaProduto())->paraSelecao();
        $categoriasValidas = array_map(static fn (array $c): int => (int) $c['id'], $categorias);
        $categoriaId = (int) $dados['categoria_id'];

        // FSD 14.4: a categoria precisa existir E estar ativa.
        if (!in_array($categoriaId, $categoriasValidas, true)) {
            $validador->erro('categoria_id', 'Escolha uma categoria ativa.');
        }

        $preco = Validador::paraNumero($dados['preco']);
        $promocional = null;

        if (trim($dados['preco_promocional']) !== '') {
            $validador->preco('preco_promocional', $dados['preco_promocional'], true, 'o preço promocional');
            $promocional = Validador::paraNumero($dados['preco_promocional']);

            if ($promocional !== null && $preco !== null && $promocional >= $preco) {
                $validador->erro('preco_promocional', 'O preço promocional precisa ser menor que o preço normal.');
            }
        }

        // Upload só é processado depois de a validação dos demais campos
        // passar: assim um formulário errado não deixa arquivo órfão no disco.
        $imagemNova = null;
        $arquivo = $_FILES['imagem'] ?? null;

        if (Upload::enviouArquivo($arquivo) && $validador->passou()) {
            $upload = new Upload();
            $imagemNova = $upload->salvar($arquivo, self::PASTA_IMAGEM);

            if ($imagemNova === null) {
                $validador->erro('imagem', $upload->erro());
            }
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros(), $marcados);
            return;
        }

        if ($imagemNova !== null) {
            // Substituir a imagem apaga a anterior do disco (FSD 21.5).
            if ($existente !== null && !empty($existente['imagem_arquivo'])) {
                (new Upload())->remover(self::PASTA_IMAGEM, (string) $existente['imagem_arquivo']);
            }

            $dados['imagem_arquivo'] = $imagemNova;
        }

        $registro = [
            'categoria_id'      => $categoriaId,
            'nome'              => $dados['nome'],
            'descricao'         => trim($dados['descricao']) === '' ? null : $dados['descricao'],
            'preco'             => (float) $preco,
            'preco_promocional' => $promocional,
            'imagem_arquivo'    => $dados['imagem_arquivo'] === '' ? null : $dados['imagem_arquivo'],
            'disponivel'        => $dados['disponivel'] === '1',
            'ordem'             => (int) ($dados['ordem'] === '' ? 0 : $dados['ordem']),
        ];

        if ($id > 0) {
            $modelo->atualizar($id, $registro);
            $this->registrarAlteracaoDePreco($existente, $registro, $id, $administrador['id']);
            $produtoId = $id;
            $this->mensagemSucesso('Produto atualizado.');
        } else {
            $produtoId = $modelo->criar($registro);
            $this->mensagemSucesso('Produto cadastrado.');
        }

        $modelo->definirAdicionais($produtoId, $marcados);

        $this->redirecionar('admin/produtos');
    }

    public function alternar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Produto();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Produto inexistente ou excluído.');
        }

        $modelo->alternarDisponibilidade($id);
        $this->mensagemSucesso('Disponibilidade alterada.');
        $this->redirecionar('admin/produtos');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Produto();
        $id = (int) $this->campo('id');
        $produto = $modelo->porId($id);

        if ($produto === null) {
            $this->naoEncontrado('Produto inexistente ou excluído.');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Produto excluído: ' . $produto['nome'],
            $administrador['id'],
            null,
            'produtos',
            $id
        );

        // A imagem NÃO é apagada do disco, para permitir restauração futura
        // (FSD 21.5).
        $this->mensagemSucesso('Produto excluído. Os pedidos antigos não foram alterados.');
        $this->redirecionar('admin/produtos');
    }

    // ---------------------------------------------------------------------

    /**
     * Alteração de preço é evento sensível (FSD 14.4 e 19.2).
     *
     * @param array<string, mixed> $antes
     * @param array<string, mixed> $depois
     */
    private function registrarAlteracaoDePreco(array $antes, array $depois, int $id, int $autor): void
    {
        $precoAntes = (float) $antes['preco'];
        $promoAntes = $antes['preco_promocional'] === null ? null : (float) $antes['preco_promocional'];

        if (abs($precoAntes - $depois['preco']) < 0.005 && $promoAntes === $depois['preco_promocional']) {
            return;
        }

        Registrador::seguranca(
            Registrador::PRECO_ALTERADO,
            sprintf(
                'Produto %s: preço %s -> %s; promocional %s -> %s',
                $antes['nome'],
                number_format($precoAntes, 2, ',', '.'),
                number_format($depois['preco'], 2, ',', '.'),
                $promoAntes === null ? 'nenhum' : number_format($promoAntes, 2, ',', '.'),
                $depois['preco_promocional'] === null ? 'nenhum' : number_format($depois['preco_promocional'], 2, ',', '.')
            ),
            $autor,
            null,
            'produtos',
            $id
        );
    }

    /**
     * Lê uma lista de caixas marcadas, devolvendo só números inteiros.
     *
     * @return list<int>
     */
    private function camposMarcados(string $nome): array
    {
        $valores = $_POST[$nome] ?? [];

        if (!is_array($valores)) {
            return [];
        }

        $numeros = [];

        foreach ($valores as $valor) {
            if (is_scalar($valor) && ctype_digit((string) $valor)) {
                $numeros[] = (int) $valor;
            }
        }

        return $numeros;
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     * @param list<int>             $adicionaisMarcados
     */
    private function mostrarFormulario(array $dados = [], array $erros = [], array $adicionaisMarcados = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/produtos/formulario', [
            'tituloPagina'       => $edicao ? 'Editar produto' : 'Novo produto',
            'menuAtivo'          => 'produtos',
            'produto'            => $dados,
            'erros'              => $erros,
            'categorias'         => (new CategoriaProduto())->paraSelecao(),
            'adicionais'         => (new Adicional())->paraSelecao(),
            'adicionaisMarcados' => $adicionaisMarcados,
        ], 'admin');
    }
}
