<?php
/**
 * Taxas de entrega por bairro — tela A17 do FSD.
 *
 * A taxa é fixa por bairro (FSD 9.3). Alterar o valor vale só para pedidos
 * futuros: o pedido já gravado guarda a própria cópia da taxa cobrada
 * (FSD 18.4), então histórico e faturamento não mudam.
 *
 * Desativar um bairro impede novos pedidos de entrega ali, sem tocar em
 * endereço já cadastrado nem em pedido já feito. Por isso o aviso quando
 * existem endereços vinculados: quem desativa precisa saber quantas pessoas
 * deixam de conseguir pedir com entrega.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\Validador;
use App\Models\TaxaEntrega;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class TaxaEntregaControlador extends Controlador
{
    public function listar(): void
    {
        Permissao::exigirAdministrador();

        $this->exibir('admin/taxas/lista', [
            'tituloPagina' => 'Taxas de entrega',
            'menuAtivo'    => 'taxas',
            'taxas'        => (new TaxaEntrega())->listar(),
        ], 'admin');
    }

    public function formulario(): void
    {
        Permissao::exigirAdministrador();

        $id = (int) $this->parametro('id');
        $taxa = null;

        if ($id > 0) {
            $taxa = (new TaxaEntrega())->porId($id);

            if ($taxa === null) {
                $this->naoEncontrado('Bairro inexistente ou excluído.');
            }
        }

        $this->mostrarFormulario($taxa === null ? [] : [
            'id'         => (string) $taxa['id'],
            'bairro'     => (string) $taxa['bairro'],
            'cidade'     => (string) $taxa['cidade'],
            'uf'         => (string) $taxa['uf'],
            'valor_taxa' => number_format((float) $taxa['valor_taxa'], 2, ',', ''),
            'ativo'      => (int) $taxa['ativo'] === 1 ? '1' : '0',
        ]);
    }

    public function salvar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new TaxaEntrega();
        $id = (int) $this->campo('id');

        if ($id > 0 && $modelo->porId($id) === null) {
            $this->naoEncontrado('Bairro inexistente ou excluído.');
        }

        $dados = [
            'id'         => (string) $id,
            'bairro'     => trim($this->campo('bairro')),
            'cidade'     => trim($this->campo('cidade')),
            // A UF é sempre gravada em maiúsculas, para não conviverem "rs" e "RS".
            'uf'         => mb_strtoupper(trim($this->campo('uf'))),
            'valor_taxa' => $this->campo('valor_taxa', '0'),
            'ativo'      => $this->campo('ativo') === '1' ? '1' : '0',
        ];

        $validador = new Validador();
        $validador->texto('bairro', $dados['bairro'], 2, 120, 'o bairro');
        $validador->texto('cidade', $dados['cidade'], 2, 120, 'a cidade');
        $validador->preco('valor_taxa', $dados['valor_taxa'], false, 'o valor da taxa');

        if (preg_match('/^[A-Z]{2}$/u', $dados['uf']) !== 1) {
            $validador->erro('uf', 'Informe a UF com duas letras, por exemplo RS.');
        }

        $jaCadastrado = $validador->passou()
            && $modelo->bairroEmUso($dados['bairro'], $dados['cidade'], $dados['uf'], $id > 0 ? $id : null);

        if ($jaCadastrado) {
            $validador->erro('bairro', 'Este bairro já está cadastrado para esta cidade e UF.');
        }

        if (!$validador->passou()) {
            $this->mostrarFormulario($dados, $validador->erros());
            return;
        }

        $registro = [
            'bairro'     => $dados['bairro'],
            'cidade'     => $dados['cidade'],
            'uf'         => $dados['uf'],
            'valor_taxa' => (float) Validador::paraNumero($dados['valor_taxa']),
            'ativo'      => $dados['ativo'] === '1',
        ];

        if ($id > 0) {
            $modelo->atualizar($id, $registro);
            $this->mensagemSucesso('Bairro atualizado. O novo valor vale para os próximos pedidos.');
        } else {
            $modelo->criar($registro);
            $this->mensagemSucesso('Bairro cadastrado.');
        }

        $this->redirecionar('admin/taxas');
    }

    public function alternar(): void
    {
        Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new TaxaEntrega();
        $id = (int) $this->campo('id');
        $taxa = $modelo->porId($id);

        if ($taxa === null) {
            $this->naoEncontrado('Bairro inexistente ou excluído.');
        }

        $estavaAtivo = (int) $taxa['ativo'] === 1;
        $modelo->alternarAtivo($id);

        if (!$estavaAtivo) {
            $this->mensagemSucesso('Bairro ativado. Já aceita pedidos com entrega.');
            $this->redirecionar('admin/taxas');
        }

        // Desativação: o aviso da tela A17. Não impede a ação — só conta o
        // que ela custa, porque endereço já cadastrado continua existindo,
        // mas deixa de servir para novos pedidos de entrega.
        $vinculados = $modelo->totalEnderecosVinculados($id);

        if ($vinculados > 0) {
            $this->mensagemErro(sprintf(
                'Bairro desativado. Atenção: %d %s deste bairro %s de conseguir pedir com entrega. '
                . 'Os pedidos já feitos não mudam.',
                $vinculados,
                $vinculados === 1 ? 'endereço cadastrado' : 'endereços cadastrados',
                $vinculados === 1 ? 'deixa' : 'deixam'
            ));
        } else {
            $this->mensagemSucesso('Bairro desativado. Não há endereços de clientes vinculados a ele.');
        }

        $this->redirecionar('admin/taxas');
    }

    public function excluir(): void
    {
        $administrador = Permissao::exigirAdministrador();
        $this->apenasPost();
        $this->exigirCsrf();

        $modelo = new TaxaEntrega();
        $id = (int) $this->campo('id');
        $taxa = $modelo->porId($id);

        if ($taxa === null) {
            $this->naoEncontrado('Bairro inexistente ou excluído.');
        }

        // Bairro com endereços vinculados não é excluído: os endereços ficariam
        // apontando para um registro que a aplicação não lista mais. Desativar
        // resolve o caso real — parar de entregar ali — sem esse efeito.
        $vinculados = $modelo->totalEnderecosVinculados($id);

        if ($vinculados > 0) {
            $this->mensagemErro(sprintf(
                'Este bairro tem %d %s de clientes. Desative-o em vez de excluir: '
                . 'a entrega para de ser oferecida e os endereços continuam válidos.',
                $vinculados,
                $vinculados === 1 ? 'endereço' : 'endereços'
            ));
            $this->redirecionar('admin/taxas');
        }

        $modelo->excluir($id);

        Registrador::seguranca(
            Registrador::REGISTRO_EXCLUIDO,
            'Bairro de entrega excluído: ' . $taxa['bairro'] . '/' . $taxa['uf'],
            $administrador['id'],
            null,
            'taxas_entrega',
            $id
        );

        $this->mensagemSucesso('Bairro excluído.');
        $this->redirecionar('admin/taxas');
    }

    /**
     * @param array<string, string> $dados
     * @param array<string, string> $erros
     */
    private function mostrarFormulario(array $dados = [], array $erros = []): void
    {
        $edicao = ($dados['id'] ?? '') !== '' && (int) $dados['id'] > 0;

        $this->exibir('admin/taxas/formulario', [
            'tituloPagina' => $edicao ? 'Editar bairro' : 'Novo bairro',
            'menuAtivo'    => 'taxas',
            'taxa'         => $dados,
            'erros'        => $erros,
        ], 'admin');
    }
}
