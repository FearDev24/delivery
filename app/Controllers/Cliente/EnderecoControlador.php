<?php
/**
 * Cadastro de endereço de entrega — tela T11 do FSD.
 *
 * ESCOPO DESTA FASE: apenas listar e cadastrar, que é do que o checkout
 * depende. Editar, excluir e trocar o endereço principal são a tela T10 e
 * entram na Fase 10, conforme docs/PLANO.md.
 *
 * Bairro, cidade e UF não são digitados: o cliente escolhe um bairro atendido
 * e os três vêm da tabela de taxas (FSD 12.1, T11).
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\Controlador;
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
     * Formulário de novo endereço (T11).
     */
    public function formulario(): void
    {
        $this->clienteAutenticado();

        $bairros = (new TaxaEntrega())->atendidos();

        $this->exibir('cliente/endereco-formulario', [
            'bairros'   => $bairros,
            'valores'   => $this->valoresAnteriores(),
            'erros'     => $this->errosAnteriores(),
            'menuAtivo' => 'conta',
            'titulo'    => 'Novo endereço',
        ]);
    }

    public function salvar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $cliente = $this->clienteAutenticado();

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
                'taxa_entrega_id' => (string) $taxaEntregaId,
                'apelido'         => $apelido,
                'cep'             => $cep,
                'logradouro'      => $logradouro,
                'numero'          => $numero,
                'complemento'     => $complemento,
                'referencia'      => $referencia,
                'principal'       => $this->campo('principal'),
            ]);

            $this->redirecionar('meus-enderecos/novo');
        }

        (new Endereco())->criar($cliente['id'], [
            'taxa_entrega_id' => $taxaEntregaId,
            'apelido'         => $apelido === '' ? null : $apelido,
            'cep'             => $cep === '' ? null : $cep,
            'logradouro'      => $logradouro,
            'numero'          => $numero,
            'complemento'     => $complemento === '' ? null : $complemento,
            'referencia'      => $referencia === '' ? null : $referencia,
            'principal'       => $this->campo('principal') !== '',
        ]);

        $this->mensagemSucesso('Endereço salvo.');

        // Volta ao checkout quando foi de lá que o cliente veio.
        $this->redirecionar($this->campo('voltar_checkout') !== '' ? 'checkout' : 'meus-enderecos');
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
