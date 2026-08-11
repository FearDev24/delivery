<?php
/**
 * Endereços de entrega — telas T10 (lista) e T11 (formulário) do FSD.
 *
 * Bairro, cidade e UF não são digitados: o cliente escolhe um bairro atendido
 * e os três vêm da tabela de taxas (FSD 12.1, T11).
 *
 * Toda ação carrega o `usuario_id` da sessão para dentro da consulta: um
 * identificador de outro cliente não encontra registro nenhum (FSD 15.7).
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Validador;
use App\Models\Endereco;
use App\Models\TaxaEntrega;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class EnderecoControlador extends Controlador
{
    use ExigeCliente;

    /**
     * Lista os endereços do cliente (parte da tela T10).
     */
    public function listar(): void
    {
        $cliente = $this->clienteAutenticado();

        $this->exibir('cliente/enderecos', [
            'enderecos'         => (new Endereco())->doCliente($cliente['id']),
            'temBairroAtendido' => (new TaxaEntrega())->existeAlgumAtendido(),
            'menuAtivo'         => 'conta',
            'titulo'            => 'Meus endereços',
        ]);
    }

    /**
     * Formulário de endereço — novo ou edição (T11).
     */
    public function formulario(): void
    {
        $cliente = $this->clienteAutenticado();

        $id = (int) $this->parametro('id');
        $valores = $this->valoresAnteriores();

        // Sem tentativa anterior guardada, o formulário de edição carrega os
        // dados do próprio endereço.
        if ($id > 0 && $valores === []) {
            $modelo = new Endereco();
            $endereco = $modelo->doClientePorId($id, $cliente['id']);

            if ($endereco === null) {
                Permissao::negarAcessoARegistro('enderecos', $id, $cliente['id'], $modelo->existe($id));
            }

            $valores = [
                'id'              => (string) $endereco['id'],
                'taxa_entrega_id' => (string) $endereco['taxa_entrega_id'],
                'apelido'         => (string) ($endereco['apelido'] ?? ''),
                'cep'             => (string) ($endereco['cep'] ?? ''),
                'logradouro'      => (string) $endereco['logradouro'],
                'numero'          => (string) $endereco['numero'],
                'complemento'     => (string) ($endereco['complemento'] ?? ''),
                'referencia'      => (string) ($endereco['referencia'] ?? ''),
                'principal'       => (int) $endereco['principal'] === 1 ? '1' : '',
            ];
        }

        $this->exibir('cliente/endereco-formulario', [
            'bairros'   => (new TaxaEntrega())->atendidos(),
            'valores'   => $valores,
            'erros'     => $this->errosAnteriores(),
            'menuAtivo' => 'conta',
            'titulo'    => $id > 0 ? 'Editar endereço' : 'Novo endereço',
        ]);
    }

    public function salvar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();

        $id = (int) $this->campo('id');
        $existente = null;

        if ($id > 0) {
            $modeloEndereco = new Endereco();
            $existente = $modeloEndereco->doClientePorId($id, $cliente['id']);

            if ($existente === null) {
                Permissao::negarAcessoARegistro('enderecos', $id, $cliente['id'], $modeloEndereco->existe($id));
            }
        }

        $taxaEntregaId = (int) $this->campo('taxa_entrega_id');
        $logradouro = $this->campo('logradouro');
        $numero = $this->campo('numero');
        $apelido = $this->campo('apelido');
        $cep = Validador::somenteDigitos($this->campo('cep'));
        $complemento = $this->campo('complemento');
        $referencia = $this->campo('referencia');

        $validador = new Validador();
        $validador->texto('logradouro', $logradouro, 3, 180, 'Logradouro');
        $validador->texto('numero', $numero, 1, 20, 'Número');
        $validador->textoOpcional('apelido', $apelido, 60, 'Apelido');
        $validador->textoOpcional('complemento', $complemento, 80, 'Complemento');
        $validador->textoOpcional('referencia', $referencia, 180, 'Ponto de referência');

        if ($cep !== '' && strlen($cep) !== 8) {
            $validador->erro('cep', 'O CEP deve ter 8 dígitos.');
        }

        // O bairro precisa existir e estar ativo AGORA (FSD 12.1, T11).
        $bairro = (new TaxaEntrega())->ativoPorId($taxaEntregaId);

        if ($bairro === null) {
            $validador->erro('taxa_entrega_id', 'Selecione um bairro atendido pela loja.');
        }

        if (!$validador->passou()) {
            $this->guardarTentativa($validador->erros(), [
                'id'              => (string) $id,
                'taxa_entrega_id' => (string) $taxaEntregaId,
                'apelido'         => $apelido,
                'cep'             => $cep,
                'logradouro'      => $logradouro,
                'numero'          => $numero,
                'complemento'     => $complemento,
                'referencia'      => $referencia,
                'principal'       => $this->campo('principal'),
                'voltar_checkout' => $this->campo('voltar_checkout'),
            ]);

            $this->redirecionar(
                $id > 0 ? 'meus-enderecos/editar?id=' . $id : 'meus-enderecos/novo'
            );
        }

        $registro = [
            'taxa_entrega_id' => $taxaEntregaId,
            'apelido'         => $apelido === '' ? null : $apelido,
            'cep'             => $cep === '' ? null : $cep,
            'logradouro'      => $logradouro,
            'numero'          => $numero,
            'complemento'     => $complemento === '' ? null : $complemento,
            'referencia'      => $referencia === '' ? null : $referencia,
            'principal'       => $this->campo('principal') !== '',
        ];

        $modelo = new Endereco();

        if ($id > 0) {
            $modelo->atualizar($id, $cliente['id'], $registro);
            $this->mensagemSucesso('Endereço atualizado.');
        } else {
            $modelo->criar($cliente['id'], $registro);
            $this->mensagemSucesso('Endereço salvo.');
        }

        // Volta ao checkout quando foi de lá que o cliente veio.
        $this->redirecionar($this->campo('voltar_checkout') !== '' ? 'checkout' : 'meus-enderecos');
    }

    /**
     * Define o endereço principal (FSD 14.2).
     */
    public function definirPrincipal(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();
        $id = (int) $this->campo('id');

        $modelo = new Endereco();

        if ($modelo->doClientePorId($id, $cliente['id']) === null) {
            Permissao::negarAcessoARegistro('enderecos', $id, $cliente['id'], $modelo->existe($id));
        }

        $modelo->definirPrincipal($id, $cliente['id']);

        $this->mensagemSucesso('Endereço principal atualizado.');
        $this->redirecionar('meus-enderecos');
    }

    /**
     * Exclusão lógica do endereço.
     *
     * Não afeta pedidos já registrados: eles guardam a cópia do endereço
     * praticado na compra (FSD 14.2).
     */
    public function excluir(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();
        $id = (int) $this->campo('id');

        $modelo = new Endereco();

        if ($modelo->doClientePorId($id, $cliente['id']) === null) {
            Permissao::negarAcessoARegistro('enderecos', $id, $cliente['id'], $modelo->existe($id));
        }

        $modelo->excluir($id, $cliente['id']);

        $this->mensagemSucesso('Endereço excluído. Seus pedidos antigos não foram alterados.');
        $this->redirecionar('meus-enderecos');
    }

    // ---------------------------------------------------------------------
    // Reexibição do formulário depois de erro de validação
    // ---------------------------------------------------------------------

    /**
     * @param array<string, string> $erros
     * @param array<string, string> $valores
     */
    private function guardarTentativa(array $erros, array $valores): void
    {
        $_SESSION['endereco_erros'] = $erros;
        $_SESSION['endereco_valores'] = $valores;
    }

    /**
     * @return array<string, string>
     */
    private function errosAnteriores(): array
    {
        $erros = $_SESSION['endereco_erros'] ?? [];
        unset($_SESSION['endereco_erros']);

        return is_array($erros) ? $erros : [];
    }

    /**
     * @return array<string, string>
     */
    private function valoresAnteriores(): array
    {
        $valores = $_SESSION['endereco_valores'] ?? [];
        unset($_SESSION['endereco_valores']);

        return is_array($valores) ? $valores : [];
    }
}
