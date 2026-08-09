<?php
/**
 * Operação dos pedidos — telas A03 (painel), A04 (detalhe) e A05 (comanda),
 * e o fluxo F06 (detecção e impressão automática).
 *
 * Cobre também os fluxos F08 (cancelamento), F09 (confirmação de pagamento) e
 * F11 (WhatsApp), acrescentados na Fase 8.
 *
 * O cancelamento tem rota PRÓPRIA, separada do avanço de status: ele exige
 * motivo, grava autoria e perfil, e vai para o log de segurança. Misturá-lo
 * com o avanço comum esconderia essas exigências.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Autenticacao;
use App\Core\Controlador;
use App\Core\Permissao;
use App\Core\Registrador;
use App\Core\StatusPedido;
use App\Models\Configuracao;
use App\Models\Pedido;
use App\Models\Usuario;

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

final class PedidoControlador extends Controlador
{
    /**
     * Painel de pedidos (tela A03).
     */
    public function painel(): void
    {
        Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $filtros = $this->filtros();
        $configuracao = new Configuracao();

        $this->exibir('admin/pedidos/painel', [
            'tituloPagina'  => 'Pedidos',
            'menuAtivo'     => 'pedidos',
            'pedidos'       => $modelo->listarParaPainel($filtros),
            'filtros'       => $filtros,
            'statusPossiveis' => $this->statusParaFiltro(),
            // O painel guarda esta marca ao abrir e pergunta ao servidor, a
            // cada ciclo, se apareceu pedido com identificador maior (F06).
            'ultimoId'      => $modelo->maiorId(),
            'naoImpressos'  => $modelo->idsNaoImpressos(),
            'intervalo'     => $this->intervaloVerificacao($configuracao),
        ], 'admin');
    }

    /**
     * Detalhe do pedido (tela A04).
     */
    public function detalhe(): void
    {
        Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedido = $modelo->porId((int) $this->parametro('id'));

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        $nomeLoja = (new Configuracao())->valor('loja.nome');

        $this->exibir('admin/pedidos/detalhe', [
            'tituloPagina'  => 'Pedido nº ' . (int) $pedido['id'],
            'menuAtivo'     => 'pedidos',
            'pedido'        => $pedido,
            'itens'         => $modelo->itens((int) $pedido['id']),
            'proximos'      => $this->avancosPermitidos($pedido),
            'podeCancelar'  => $this->podeCancelar($pedido),
            'podeConfirmarPagamento' => $this->podeConfirmarPagamento($pedido),
            // Link para falar com o cliente. Vazio quando o telefone não
            // permite montar o link — aí o botão não aparece (F11).
            'linkWhatsapp'  => whatsapp_link(
                (string) $pedido['cliente_telefone'],
                whatsapp_mensagem_do_pedido($pedido, $nomeLoja)
            ),
        ], 'admin');
    }

    /**
     * Cancela o pedido (fluxo F08).
     */
    public function cancelar(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        $administrador = Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedidoId = (int) $this->campo('id');
        $pedido = $modelo->porId($pedidoId);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        // O administrador cancela enquanto o pedido está em andamento; não
        // cancela pedido já concluído nem já cancelado (FSD 14.7).
        if (!$this->podeCancelar($pedido)) {
            $this->mensagemErro('Este pedido não pode mais ser cancelado.');
            $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
        }

        $motivo = mb_substr($this->campo('motivo_cancelamento'), 0, 300);

        $modelo->cancelar(
            $pedidoId,
            StatusPedido::PERFIL_ADMIN,
            $administrador['id'],
            $motivo === '' ? null : $motivo
        );

        Registrador::seguranca(
            Registrador::PEDIDO_CANCELADO,
            'Pedido cancelado pelo administrador.',
            $administrador['id'],
            null,
            'pedidos',
            $pedidoId
        );

        $this->mensagemSucesso('Pedido cancelado.');
        $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
    }

    /**
     * Confirma o pagamento (fluxo F09).
     *
     * O sistema NÃO verifica pagamento: quem confere o comprovante é o
     * administrador, fora do sistema. Aqui só se registra a decisão dele.
     */
    public function confirmarPagamento(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        $administrador = Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedidoId = (int) $this->campo('id');
        $pedido = $modelo->porId($pedidoId);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        // A gravação também tem essas condições na cláusula WHERE; a
        // verificação aqui existe para dar uma mensagem clara ao usuário.
        if (!$this->podeConfirmarPagamento($pedido)) {
            $this->mensagemErro(
                $pedido['status'] === StatusPedido::CANCELADO
                    ? 'Pedido cancelado não tem pagamento a confirmar.'
                    : 'O pagamento deste pedido já está confirmado.'
            );
            $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
        }

        if (!$modelo->confirmarPagamento($pedidoId, $administrador['id'])) {
            // Só chega aqui em disputa: outra aba confirmou no mesmo instante.
            $this->mensagemErro('O pagamento deste pedido já está confirmado.');
            $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
        }

        Registrador::seguranca(
            Registrador::PAGAMENTO_CONFIRMADO,
            'Pagamento confirmado pelo administrador.',
            $administrador['id'],
            null,
            'pedidos',
            $pedidoId
        );

        $this->mensagemSucesso('Pagamento confirmado.');
        $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
    }

    /**
     * Observação interna do pedido (tela A04).
     *
     * Uso exclusivo da loja: não aparece ao cliente nem na comanda.
     */
    public function salvarObservacaoInterna(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedidoId = (int) $this->campo('id');

        if ($modelo->porId($pedidoId) === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        $observacao = mb_substr($this->campo('observacao_interna'), 0, 500);
        $modelo->registrarObservacaoInterna($pedidoId, $observacao === '' ? null : $observacao);

        $this->mensagemSucesso('Observação interna salva.');
        $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
    }

    /**
     * Avança o status do pedido (fluxo F07).
     */
    public function avancarStatus(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedidoId = (int) $this->campo('id');
        $pedido = $modelo->porId($pedidoId);

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        $novoStatus = $this->campo('status');

        // O servidor revalida a transição, ignorando qualquer valor recebido
        // que não seja permitido (FSD 13, F07, passo 3).
        $permitido = false;

        foreach ($this->avancosPermitidos($pedido) as $destino) {
            if ($destino['para'] === $novoStatus) {
                $permitido = true;
                break;
            }
        }

        if (!$permitido) {
            $this->mensagemErro('Transição de status não permitida.');
            $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
        }

        $modelo->atualizarStatus($pedidoId, $novoStatus);

        $this->mensagemSucesso('Status atualizado.');
        $this->redirecionar($this->campo('voltar') === 'painel'
            ? 'admin/pedidos'
            : 'admin/pedidos/detalhe?id=' . $pedidoId);
    }

    /**
     * Ajusta o tempo estimado (tela A04).
     */
    public function ajustarTempo(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedidoId = (int) $this->campo('id');

        if ($modelo->porId($pedidoId) === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        $minutos = (int) $this->campo('tempo_estimado_min');

        if ($minutos < 1 || $minutos > 600) {
            $this->mensagemErro('Informe um tempo entre 1 e 600 minutos.');
            $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
        }

        $modelo->ajustarTempoEstimado($pedidoId, $minutos);

        $this->mensagemSucesso('Tempo estimado atualizado.');
        $this->redirecionar('admin/pedidos/detalhe?id=' . $pedidoId);
    }

    // ---------------------------------------------------------------------
    // Comanda (tela A05) e impressão (fluxo F06)
    // ---------------------------------------------------------------------

    /**
     * Comanda para impressão térmica.
     *
     * Tela dedicada: sem menu, sem navegação e sem cor nenhuma, porque a
     * impressora é monocromática (FSD 12.2, A05 e docs/DESIGN.md).
     */
    public function comanda(): void
    {
        Permissao::exigirAdministrador();

        $modelo = new Pedido();
        $pedido = $modelo->porId((int) $this->parametro('id'));

        if ($pedido === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        $configuracao = new Configuracao();

        $this->exibir('comanda/pedido', [
            'tituloPagina'  => 'Comanda ' . (int) $pedido['id'],
            'pedido'        => $pedido,
            'itens'         => $modelo->itens((int) $pedido['id']),
            'larguraMm'     => max(30, $configuracao->inteiro('comanda.largura_mm')),
            'nomeLoja'      => $configuracao->valor('loja.nome'),
            // Impressão automática quando a comanda é aberta pelo painel.
            'imprimirSozinha' => $this->parametro('imprimir') === '1',
        ], 'comanda');
    }

    /**
     * Rota INTERNA de verificação de pedidos novos (FSD 9.10).
     *
     * Não é API pública: exige sessão de administrador, não é documentada para
     * terceiros e devolve o mínimo necessário — a quantidade e os
     * identificadores, nunca a listagem completa (FSD 13, F06, passo 3).
     */
    public function verificarNovos(): void
    {
        // A verificação de permissão vale também para a requisição periódica
        // (FSD 15.7). Sem sessão, responde 401 em JSON em vez de redirecionar,
        // para o JavaScript entender o que houve.
        if (!$this->administradorNaSessao()) {
            $this->responderJson(['erro' => 'sessao_expirada'], 401);
        }

        $modelo = new Pedido();
        $ultimoConhecido = max(0, (int) $this->parametro('ultimo_id'));
        $novos = $modelo->idsNovosDesde($ultimoConhecido);

        $this->responderJson([
            'quantidade' => count($novos),
            'ids'        => $novos,
        ]);
    }

    /**
     * Marca a comanda como impressa (FSD 13, F06, passo 5).
     */
    public function marcarImpresso(): void
    {
        $this->apenasPost();

        // Requisição assíncrona também carrega token CSRF (FSD 24.2).
        $this->exigirCsrf();

        if (!$this->administradorNaSessao()) {
            $this->responderJson(['erro' => 'sessao_expirada'], 401);
        }

        $modelo = new Pedido();
        $pedidoId = (int) $this->campo('id');

        if ($modelo->porId($pedidoId) === null) {
            $this->responderJson(['erro' => 'pedido_inexistente'], 404);
        }

        $modelo->registrarImpressao($pedidoId);

        $this->responderJson(['ok' => true]);
    }

    /**
     * Reimpressão manual (fluxo F10).
     *
     * Disponível para qualquer pedido, inclusive já impresso. A rota só abre a
     * comanda; o registro da impressão é feito pela própria tela da comanda.
     */
    public function reimprimir(): void
    {
        $this->apenasPost();
        $this->exigirCsrf();
        Permissao::exigirAdministrador();

        $pedidoId = (int) $this->campo('id');

        if ((new Pedido())->porId($pedidoId) === null) {
            $this->naoEncontrado('Pedido inexistente.');
        }

        $this->redirecionar('admin/pedidos/comanda?id=' . $pedidoId . '&imprimir=1');
    }

    // ---------------------------------------------------------------------
    // Apoio
    // ---------------------------------------------------------------------

    /**
     * O administrador pode cancelar este pedido?
     *
     * Vale enquanto o status for `recebido`, `em_preparo` ou `saiu_entrega`.
     * Pedido já entregue, retirado ou cancelado não volta atrás (FSD 14.7).
     *
     * @param array<string, mixed> $pedido
     */
    private function podeCancelar(array $pedido): bool
    {
        return StatusPedido::podeIr(
            (string) $pedido['status'],
            StatusPedido::CANCELADO,
            StatusPedido::PERFIL_ADMIN,
            (string) $pedido['tipo_entrega']
        );
    }

    /**
     * Há pagamento a confirmar?
     *
     * Não se confirma pedido cancelado nem se confirma duas vezes (FSD 14.7).
     *
     * @param array<string, mixed> $pedido
     */
    private function podeConfirmarPagamento(array $pedido): bool
    {
        return $pedido['situacao_pagamento'] === Pedido::PAGAMENTO_PENDENTE
            && $pedido['status'] !== StatusPedido::CANCELADO;
    }

    /**
     * Avanços de status oferecidos ao administrador.
     *
     * O cancelamento sai desta lista de propósito: ele tem rota própria,
     * porque exige motivo e registro no log de segurança (F08).
     *
     * @param array<string, mixed> $pedido
     * @return list<array{para: string, rotulo: string}>
     */
    private function avancosPermitidos(array $pedido): array
    {
        $destinos = StatusPedido::proximos(
            (string) $pedido['status'],
            StatusPedido::PERFIL_ADMIN,
            (string) $pedido['tipo_entrega']
        );

        return array_values(array_filter(
            $destinos,
            static fn (array $destino): bool => $destino['para'] !== StatusPedido::CANCELADO
        ));
    }

    /**
     * Filtros do painel, já validados.
     *
     * @return array{status: ?string, de: ?string, ate: ?string, cliente: string}
     */
    private function filtros(): array
    {
        $status = $this->parametro('status');

        // Status fora da lista é descartado, não vai para a consulta.
        if (!array_key_exists($status, $this->statusParaFiltro())) {
            $status = null;
        }

        return [
            'status'  => $status,
            'de'      => $this->dataValida($this->parametro('de')),
            'ate'     => $this->dataValida($this->parametro('ate')),
            'cliente' => mb_substr($this->parametro('cliente'), 0, 60),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusParaFiltro(): array
    {
        return [
            StatusPedido::RECEBIDO     => StatusPedido::rotulo(StatusPedido::RECEBIDO),
            StatusPedido::EM_PREPARO   => StatusPedido::rotulo(StatusPedido::EM_PREPARO),
            StatusPedido::SAIU_ENTREGA => StatusPedido::rotulo(StatusPedido::SAIU_ENTREGA),
            StatusPedido::ENTREGUE     => StatusPedido::rotulo(StatusPedido::ENTREGUE),
            StatusPedido::RETIRADO     => StatusPedido::rotulo(StatusPedido::RETIRADO),
            StatusPedido::CANCELADO    => StatusPedido::rotulo(StatusPedido::CANCELADO),
        ];
    }

    /**
     * Aceita apenas data no formato AAAA-MM-DD que exista de fato.
     */
    private function dataValida(string $valor): ?string
    {
        if ($valor === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) !== 1) {
            return null;
        }

        [$ano, $mes, $dia] = array_map('intval', explode('-', $valor));

        return checkdate($mes, $dia, $ano) ? $valor : null;
    }

    /**
     * Intervalo de verificação, preso aos limites do FSD (mínimo 10, máximo
     * 300 segundos — seção 14.11).
     */
    private function intervaloVerificacao(Configuracao $configuracao): int
    {
        return max(10, min(300, $configuracao->inteiro('painel.intervalo_verificacao_seg')));
    }

    private function administradorNaSessao(): bool
    {
        $administrador = Autenticacao::usuario(Autenticacao::AREA_ADMIN);

        return $administrador !== null
            && $administrador['perfil'] === Usuario::PERFIL_ADMINISTRADOR;
    }

    /**
     * Resposta JSON das rotas internas.
     *
     * @param array<string, mixed> $dados
     */
    private function responderJson(array $dados, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=UTF-8');
        // Rota interna: nunca deve ficar em cache do navegador.
        header('Cache-Control: no-store');

        echo json_encode($dados, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
