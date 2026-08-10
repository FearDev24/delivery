<?php
/**
 * Banners — tela A09 do FSD.
 *
 * A imagem é obrigatória no cadastro (FSD 14.6): banner sem imagem não teria o
 * que exibir no carrossel. Na edição, deixar o campo vazio mantém a imagem
 * atual.
 *
 * O título também é o texto alternativo da imagem, então nunca é opcional —
 * é ele que descreve o banner para quem usa leitor de tela.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Upload;
use App\Core\Validador;
use App\Models\Banner;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class BannerControlador extends Controlador
{
    private const PASTA_IMAGEM = 'banners';

    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $this->exibir('admin/banners/lista', [
            'tituloPagina' => 'Banners',
            'menuAtivo'    => 'banners',
            'banners'      => (new Banner())->listar(),
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $banner = null;

        if ($id > 0) {
            $banner = (new Banner())->porId($id);

            if ($banner === null) {
                $this->naoEncontrado('Banner inexistente ou excluído.');
            }
        }

        $this->mostrarFormulario($banner === null ? [] : [
            'id'             => (string) $banner['id'],
            'titulo'         => (string) $banner['titulo'],
            'ordem'          => (string) $banner['ordem'],
            'ativo'          => (int) $banner['ativo'] === 1 ? '1' : '0',
            'imagem_arquivo' => (string) $banner['imagem_arquivo'],
        ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Banner();
        $id = (int) $this->campo('id');
        $existente = $id > 0 ? $modelo->porId($id) : null;

        if ($id > 0 && $existente === null) {
            $this->naoEncontrado('Banner inexistente ou excluído.');
        }

        $dados = [
            'id'             => (string) $id,
            'titulo'         => $this->campo('titulo'),
            'ordem'          => $this->campo('ordem', '0'),
            'ativo'          => $this->campo('ativo') === '1' ? '1' : '0',
            'imagem_arquivo' => (string) ($existente['imagem_arquivo'] ?? ''),
        ];

        $validador = new Validador();
        $validador->texto('titulo', $dados['titulo'], 2, 120, 'o título do banner');
        $validador->inteiroNaoNegativo('ordem', $dados['ordem'], 9999, 'a ordem');

        $arquivo = $_FILES['imagem'] ?? null;
        $enviouImagem = Upload::enviouArquivo($arquivo);

        // Cadastro novo precisa de imagem; edição pode manter a atual.
        if (!$enviouImagem && $dados['imagem_arquivo'] === '') {
            $validador->erro('imagem', 'Escolha a imagem do banner.');
        }

        // O upload só é processado depois de os demais campos passarem: assim
        // um formulário errado não deixa arquivo órfão no disco (FSD 21.5).
        $imagemNova = null;

        if ($enviouImagem && $validador->passou()) {
            $upload = new Upload();
            $imagemNova = $upload->salvar($arquivo, self::PASTA_IMAGEM);

            if ($imagemNova === null) {
                $validador->erro('imagem', $upload->erro());
            }
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        if ($imagemNova !== null) {
            // Substituir a imagem apaga a anterior do disco (FSD 21.5).
            if ($existente !== null && $existente['imagem_arquivo'] !== '') {
                (new Upload())->remover(self::PASTA_IMAGEM, (string) $existente['imagem_arquivo']);
            }

            $dados['imagem_arquivo'] = $imagemNova;
        }

        $registro = [
            'titulo'         => $dados['titulo'],
            'imagem_arquivo' => $dados['imagem_arquivo'],
            'ordem'          => (int) ($dados['ordem'] === '' ? 0 : $dados['ordem']),
            'ativo'          => $dados['ativo'] === '1',
        ];

        if ($id > 0) {
            $modelo->atualizar($id, $registro);
            $this->mensagemSucesso('Banner atualizado.');
        } else {
            $modelo->criar($registro);
            $this->mensagemSucesso('Banner cadastrado.');
        }

        $this->redirecionar('admin/banners');
    }

    public function alternar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Banner();
        $id = (int) $this->campo('id');

        if ($modelo->porId($id) === null) {
            $this->naoEncontrado('Banner inexistente ou excluído.');
        }

        $modelo->alternarAtivo($id);
        $this->mensagemSucesso('Situação do banner alterada.');
        $this->redirecionar('admin/banners');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new Banner();
        $id = (int) $this->campo('id');
        $banner = $modelo->porId($id);

        if ($banner === null) {
            $this->naoEncontrado('Banner inexistente ou excluído.');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Banner excluído: ' . $banner['titulo'],
            $administrador['id'],
            null,
            'banners',
            $id
        );

        // A imagem NÃO é apagada do disco, para permitir restauração futura
        // (FSD 21.5).
        $this->mensagemSucesso('Banner excluído.');
        $this->redirecionar('admin/banners');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/banners/formulario', [
            'tituloPagina' => $edicao ? 'Editar banner' : 'Novo banner',
            'menuAtivo'    => 'banners',
            'banner'       => $dados,
            'erros'        => $erros,
        ], 'admin');
    }
}
