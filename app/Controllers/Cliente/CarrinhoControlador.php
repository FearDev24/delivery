<?php
/**
 * Carrinho — tela T04 do FSD.
 *
 * O carrinho é público: visitante monta o carrinho normalmente; só a
 * finalização exige login (FSD 8.3). Por isso não há verificação de sessão
 * aqui.
 *
 * Nenhuma ação deste controller aceita preço. O que vem do formulário é
 * identificador, quantidade e texto — o valor é recalculado a cada exibição
 * pela CalculadoraPedido (FSD 12.1, T04).
 */

declare(strict_types=1);

namespace App\Controllers\Cliente;

use App\Core\CalculadoraPedido;
use App\Core\Carrinho;
use App\Core\Controlador;
use App\Core\HorarioFuncionamento;
use App\Models\Configuracao;
use App\Models\Produto;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class CarrinhoControlador extends Controlador
{
    /**
     * Mostra o carrinho com os preços relidos do banco.
     */
    public function ver(): void
    {
        $resumo = (new CalculadoraPedido())->resumir(Carrinho::itens());
        $valorMinimo = (new Configuracao())->decimal('pedido.valor_minimo');

        $this->exibir(
            'cliente/carrinho',
            [
                'resumo'            => $resumo,
                'observacaoGeral'   => Carrinho::observacaoGeral(),
                'valorMinimo'       => $valorMinimo,
                // O aviso do valor mínimo aparece já no carrinho, mas quem
                // recusa o pedido é o servidor, no checkout (FSD 14.7).
                'faltaParaMinimo'   => max(0.0, round($valorMinimo - $resumo['subtotal'], 2)),
                'lojaAberta'        => HorarioFuncionamento::abertaAgora(),
                'horarioDeHoje'     => HorarioFuncionamento::textoDeHoje(),
                'menuAtivo'         => 'carrinho',
                'titulo'            => 'Carrinho',
            ]
        );
    }

    /**
     * Acrescenta um item, vindo da tela de detalhe do produto (T03).
     */
    public function adicionar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        $produtoId = (int) $this->campo('produto_id');
        $produto = (new Produto())->doCardapioPorId($produtoId);

        // Produto fora do cardápio ou indisponível nunca entra no carrinho
        // (FSD 14.4). A verificação é do servidor, não do botão desabilitado.
        if ($produto === null || (int) $produto['disponivel'] !== 1) {
            $this->mensagemErro('Este produto não está disponível no momento.');
            $this->redirecionar('cardapio');
        }

        Carrinho::adicionar(
            $produtoId,
            (int) $this->campo('quantidade', '1'),
            $this->adicionaisRecebidos(),
            $this->campo('observacao')
        );

        $this->mensagemSucesso('Item adicionado ao carrinho.');
        $this->redirecionar('carrinho');
    }

    public function atualizar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        Carrinho::alterarQuantidade(
            $this->campo('assinatura'),
            (int) $this->campo('quantidade', '1')
        );

        $this->redirecionar('carrinho');
    }

    public function remover(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        Carrinho::remover($this->campo('assinatura'));
        $this->mensagemSucesso('Item removido do carrinho.');
        $this->redirecionar('carrinho');
    }

    public function esvaziar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        Carrinho::esvaziar();
        $this->mensagemSucesso('Carrinho esvaziado.');
        $this->redirecionar('carrinho');
    }

    /**
     * Guarda a observação geral do pedido e segue para o checkout.
     */
    public function salvarObservacao(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();

        Carrinho::definirObservacaoGeral($this->campo('observacao_geral'));
        $this->redirecionar('carrinho');
    }

    /**
     * Identificadores de adicionais marcados no formulário.
     *
     * @return list<int>
     */
    private function adicionaisRecebidos(): array
    {
        $recebidos = $_POST['adicionais'] ?? [];

        if (!is_array($recebidos)) {
            return [];
        }

        $ids = [];

        foreach ($recebidos as $valor) {
            if (is_scalar($valor) && (int) $valor > 0) {
                $ids[] = (int) $valor;
            }
        }

        return $ids;
    }
}
