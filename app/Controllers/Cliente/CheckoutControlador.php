<?php
/**
 * Checkout — tela T12 e fluxo F05 do FSD.
 *
 * Este é o ponto mais sensível do sistema do lado do cliente. A ordem das
 * validações no `confirmar()` é exatamente a do passo 4 do fluxo F05, e todas
 * acontecem NO SERVIDOR, mesmo que a tela já tenha impedido a ação:
 *
 *   1. token CSRF;
 *   2. cliente autenticado, ativo e não bloqueado;
 *   3. loja aberta no momento;
 *   4. releitura de cada produto e adicional, com disponibilidade e vínculo;
 *   5. recálculo do preço praticado, com o promocional quando houver;
 *   6. subtotal e valor mínimo;
 *   7. taxa de entrega pelo bairro ativo, ou zero na retirada;
 *   8. total.
 *
 * Só depois disso o pedido é gravado, em transação única.
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\CalculadoraPedido;
use App\Core\Carrinho;
use App\Core\Controlador;
use App\Core\HorarioFuncionamento;
use App\Core\StatusPedido;
use App\Models\Configuracao;
use App\Models\Endereco;
use App\Models\Pedido;
use App\Models\TaxaEntrega;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CheckoutControlador extends Controlador
{
    use ExigeCliente;

    /**
     * Tela de checkout (T12).
     */
    public function formulario(): void
    {
        $cliente = $this->clienteAutenticado();

        if (Carrinho::vazio()) {
            $this->mensagemErro('Seu carrinho está vazio.');
            $this->redirecionar('cardapio');
        }

        $resumo = (new CalculadoraPedido())->resumir(Carrinho::itens());

        if ($resumo['temImpedimento']) {
            $this->mensagemErro($resumo['impedimentos'][0]);
            $this->redirecionar('carrinho');
        }

        $configuracao = new Configuracao();
        $valorMinimo = $configuracao->decimal('pedido.valor_minimo');
        $enderecos = (new Endereco())->doCliente($cliente['id']);

        $this->exibir('cliente/checkout', [
            'resumo'          => $resumo,
            'enderecos'       => $enderecos,
            'temBairroAtendido' => (new TaxaEntrega())->existeAlgumAtendido(),
            'observacaoGeral' => Carrinho::observacaoGeral(),
            'valorMinimo'     => $valorMinimo,
            'faltaParaMinimo' => max(0.0, round($valorMinimo - $resumo['subtotal'], 2)),
            'tempoEstimado'   => $configuracao->inteiro('pedido.tempo_estimado_padrao_min'),
            'formasPagamento' => Pedido::FORMAS_PAGAMENTO,
            'lojaAberta'      => HorarioFuncionamento::abertaAgora(),
            'horarioDeHoje'   => HorarioFuncionamento::textoDeHoje(),
            'menuAtivo'       => 'carrinho',
            'titulo'          => 'Finalizar pedido',
        ]);
    }

    /**
     * Confirma o pedido (F05, passos 4 a 6).
     */
    public function confirmar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        // Passo 2: cliente autenticado, ativo e não bloqueado. O método
        // `clienteAutenticado()` já derruba a sessão de cliente bloqueado.
        $cliente = $this->clienteAutenticado();

        if (Carrinho::vazio()) {
            $this->mensagemErro('Seu carrinho está vazio.');
            $this->redirecionar('cardapio');
        }

        // Passo 3: loja aberta. Vale mesmo que o cliente tenha chegado ao
        // checkout enquanto ela ainda estava aberta (FSD 14.7).
        if (!HorarioFuncionamento::abertaAgora()) {
            $this->mensagemErro(HorarioFuncionamento::mensagemFechada());
            $this->redirecionar('checkout');
        }

        // Passos 4 e 5: releitura do cadastro e recálculo dos preços.
        $resumo = (new CalculadoraPedido())->resumir(Carrinho::itens());

        if ($resumo['temImpedimento']) {
            $this->mensagemErro($resumo['impedimentos'][0]);
            $this->redirecionar('carrinho');
        }

        $configuracao = new Configuracao();

        // Passo 6: valor mínimo, medido sobre o subtotal dos itens, sem a taxa
        // de entrega (FSD 14.7).
        $valorMinimo = $configuracao->decimal('pedido.valor_minimo');

        if ($valorMinimo > 0 && $resumo['subtotal'] < $valorMinimo) {
            $falta = round($valorMinimo - $resumo['subtotal'], 2);
            $this->mensagemErro(sprintf(
                'O pedido mínimo é de %s. Faltam %s.',
                moeda($valorMinimo),
                moeda($falta)
            ));
            $this->redirecionar('checkout');
        }

        $tipoEntrega = $this->campo('tipo_entrega');

        if (!in_array($tipoEntrega, [StatusPedido::TIPO_ENTREGA, StatusPedido::TIPO_RETIRADA], true)) {
            $this->mensagemErro('Escolha entre entrega e retirada no local.');
            $this->redirecionar('checkout');
        }

        $formaPagamento = $this->campo('forma_pagamento');

        if (!Pedido::formaPagamentoValida($formaPagamento)) {
            $this->mensagemErro('Escolha uma forma de pagamento.');
            $this->redirecionar('checkout');
        }

        // Passo 7: taxa de entrega pelo bairro ativo, ou zero na retirada.
        [$endereco, $taxa] = $this->resolverEntrega($tipoEntrega, $cliente['id']);

        // Passo 8: total.
        $total = round($resumo['subtotal'] + $taxa, 2);

        Carrinho::definirObservacaoGeral($this->campo('observacao_geral'));
        $observacaoGeral = Carrinho::observacaoGeral();

        $pedidoId = (new Pedido())->criar([
            'usuario_id'         => $cliente['id'],
            'tipo_entrega'       => $tipoEntrega,
            'forma_pagamento'    => $formaPagamento,
            'subtotal'           => $resumo['subtotal'],
            'valor_taxa_entrega' => $taxa,
            'valor_total'        => $total,
            'tempo_estimado_min' => $configuracao->inteiro('pedido.tempo_estimado_padrao_min'),
            'observacao_geral'   => $observacaoGeral === '' ? null : $observacaoGeral,
            // Cópias históricas do contato, tiradas do cadastro no momento da
            // compra (FSD 11.3, item 1).
            'cliente_nome'       => $cliente['nome'],
            'cliente_telefone'   => $cliente['telefone'],
            'endereco'           => $endereco,
            'itens'              => $resumo['itens'],
        ]);

        // Só depois da transação confirmada o carrinho é limpo (F05, passo 6).
        Carrinho::esvaziar();

        $this->redirecionar('pedido-confirmado?pedido=' . $pedidoId);
    }

    /**
     * Resolve o endereço e a taxa conforme o tipo de entrega.
     *
     * @return array{0: array<string, mixed>|null, 1: float}
     */
    private function resolverEntrega(string $tipoEntrega, int $clienteId): array
    {
        // Retirada no local: sem endereço e com taxa zerada (FSD 14.7).
        if ($tipoEntrega === StatusPedido::TIPO_RETIRADA) {
            return [null, 0.0];
        }

        $enderecoId = (int) $this->campo('endereco_id');

        // A consulta já filtra pelo dono: endereço de outro cliente não é
        // encontrado, em vez de ser encontrado e recusado depois (FSD 15.7).
        $endereco = (new Endereco())->doClientePorId($enderecoId, $clienteId);

        if ($endereco === null) {
            $this->mensagemErro('Escolha um endereço de entrega.');
            $this->redirecionar('checkout');
        }

        // O bairro precisa continuar ativo AGORA. Um bairro desativado depois
        // do cadastro do endereço impede novos pedidos de entrega ali
        // (FSD 10, entidade 8).
        $bairro = (new TaxaEntrega())->ativoPorId((int) $endereco['taxa_entrega_id']);

        if ($bairro === null) {
            $this->mensagemErro('Não atendemos este bairro no momento.');
            $this->redirecionar('checkout');
        }

        // A taxa vem da tabela, nunca do formulário.
        return [$endereco, (float) $bairro['valor_taxa']];
    }
}
