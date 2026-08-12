<?php
/**
 * Dados de DEMONSTRAÇÃO — não fazem parte do sistema (FSD 11.4 lista apenas
 * configurações e administrador como dados iniciais obrigatórios).
 *
 * Existe para o ambiente de vitrine: um sistema recém-instalado sobe vazio, e
 * uma tela sem produto nenhum não demonstra coisa alguma.
 *
 * NÃO é executado por `aplicar`. Só entra pelo comando `restaurar-demo`, que
 * pede confirmação explícita.
 *
 * Sem fotos: o upload de imagem é feito pelo administrador, pela tela A07. Os
 * produtos sem foto caem no placeholder, o que é o comportamento normal do
 * sistema.
 */

declare(strict_types=1);

if (!defined('APP_INICIADA')) {
    http_response_code(404);
    exit;
}

/**
 * @return callable(PDO, string): array{categorias: int, produtos: int, adicionais: int, bairros: int}
 */
return function (PDO $pdo, string $agora): array {
    $criadas = ['categorias' => 0, 'produtos' => 0, 'adicionais' => 0, 'bairros' => 0];

    // --- Configurações da loja de demonstração ---------------------------
    $configuracoes = [
        'loja.nome'                        => 'Devorandos',
        'loja.whatsapp'                    => '5551999998888',
        'pedido.valor_minimo'              => '20.00',
        'pedido.tempo_estimado_padrao_min' => '40',
        'pagamento.chave_pix'              => 'contato@devorandos.com.br',
    ];

    $gravarConfig = $pdo->prepare('UPDATE configuracoes SET valor = :valor, atualizado_em = :agora WHERE chave = :chave');

    foreach ($configuracoes as $chave => $valor) {
        $gravarConfig->execute([':valor' => $valor, ':agora' => $agora, ':chave' => $chave]);
    }

    // --- Categorias -------------------------------------------------------
    $categorias = ['Lanches' => 1, 'Porções' => 2, 'Bebidas' => 3, 'Sobremesas' => 4];
    $idCategoria = [];

    $criarCategoria = $pdo->prepare(
        'INSERT INTO categorias_produto (nome, ordem, ativo, criado_em) VALUES (:nome, :ordem, 1, :agora)'
    );

    foreach ($categorias as $nome => $ordem) {
        $criarCategoria->execute([':nome' => $nome, ':ordem' => $ordem, ':agora' => $agora]);
        $idCategoria[$nome] = (int) $pdo->lastInsertId();
        $criadas['categorias']++;
    }

    // --- Produtos ---------------------------------------------------------
    // [categoria, nome, descrição, preço, promocional, disponível, ordem]
    $produtos = [
        ['Lanches', 'X-Salada', 'Hambúrguer artesanal 160g, queijo prato, alface, tomate e maionese da casa no pão brioche.', '28.00', null, 1, 1],
        ['Lanches', 'X-Bacon', 'Hambúrguer artesanal 160g, queijo cheddar, bacon crocante e cebola caramelizada.', '34.00', '29.90', 1, 2],
        ['Lanches', 'X-Tudo', 'Dois hambúrgueres, queijo, bacon, ovo, presunto, alface, tomate e milho.', '42.00', null, 1, 3],
        ['Lanches', 'Vegetariano', 'Hambúrguer de grão-de-bico, queijo coalho, rúcula e tomate seco.', '30.00', null, 1, 4],
        ['Lanches', 'Frango Crispy', 'Filé de frango empanado, queijo prato, alface americana e molho especial.', '31.00', null, 1, 5],
        ['Porções', 'Batata frita', 'Porção de 400g de batata rústica com alecrim e sal grosso.', '24.00', '19.90', 1, 1],
        ['Porções', 'Batata com cheddar e bacon', 'Batata rústica coberta com cheddar cremoso e bacon.', '32.00', null, 1, 2],
        ['Porções', 'Onion rings', 'Doze anéis de cebola empanados, com molho barbecue.', '26.00', null, 1, 3],
        ['Porções', 'Nuggets caseiros', 'Doze unidades de frango empanado na hora.', '25.00', null, 0, 4],
        ['Bebidas', 'Refrigerante lata 350ml', 'Coca-Cola, Guaraná ou Sprite.', '7.00', null, 1, 1],
        ['Bebidas', 'Suco natural 500ml', 'Laranja, abacaxi com hortelã ou maracujá.', '12.00', null, 1, 2],
        ['Bebidas', 'Água mineral 500ml', 'Com ou sem gás.', '5.00', null, 1, 3],
        ['Bebidas', 'Cerveja long neck', 'Heineken, Budweiser ou Original.', '13.00', null, 1, 4],
        ['Sobremesas', 'Petit gateau', 'Bolo quente de chocolate com sorvete de creme.', '22.00', '18.00', 1, 1],
        ['Sobremesas', 'Pudim de leite', 'Fatia generosa, receita da casa.', '14.00', null, 1, 2],
        ['Sobremesas', 'Milkshake 400ml', 'Chocolate, morango ou baunilha.', '19.00', null, 1, 3],
    ];

    $criarProduto = $pdo->prepare(
        'INSERT INTO produtos (categoria_id, nome, descricao, preco, preco_promocional, disponivel, ordem, criado_em)
         VALUES (:cat, :nome, :descricao, :preco, :promo, :disponivel, :ordem, :agora)'
    );

    $idProduto = [];

    foreach ($produtos as [$categoria, $nome, $descricao, $preco, $promo, $disponivel, $ordem]) {
        $criarProduto->execute([
            ':cat'        => $idCategoria[$categoria],
            ':nome'       => $nome,
            ':descricao'  => $descricao,
            ':preco'      => $preco,
            ':promo'      => $promo,
            ':disponivel' => $disponivel,
            ':ordem'      => $ordem,
            ':agora'      => $agora,
        ]);

        $idProduto[$nome] = (int) $pdo->lastInsertId();
        $criadas['produtos']++;
    }

    // --- Adicionais -------------------------------------------------------
    $adicionais = [
        'Bacon'            => '5.00',
        'Queijo extra'     => '4.00',
        'Ovo'              => '3.00',
        'Cheddar cremoso'  => '4.50',
        'Cebola caramelizada' => '3.50',
        'Molho da casa'    => '0.00',
        'Sem cebola'       => '0.00',
    ];

    $criarAdicional = $pdo->prepare(
        'INSERT INTO adicionais (nome, preco, ativo, criado_em) VALUES (:nome, :preco, 1, :agora)'
    );

    $idAdicional = [];

    foreach ($adicionais as $nome => $preco) {
        $criarAdicional->execute([':nome' => $nome, ':preco' => $preco, ':agora' => $agora]);
        $idAdicional[$nome] = (int) $pdo->lastInsertId();
        $criadas['adicionais']++;
    }

    // Só os lanches recebem adicionais — é o que faz sentido no cardápio, e
    // demonstra que a lista de adicionais varia por produto.
    $vinculos = [
        'X-Salada'      => ['Bacon', 'Queijo extra', 'Ovo', 'Molho da casa', 'Sem cebola'],
        'X-Bacon'       => ['Bacon', 'Queijo extra', 'Cheddar cremoso', 'Cebola caramelizada', 'Sem cebola'],
        'X-Tudo'        => ['Bacon', 'Queijo extra', 'Cheddar cremoso', 'Sem cebola'],
        'Vegetariano'   => ['Queijo extra', 'Molho da casa', 'Sem cebola'],
        'Frango Crispy' => ['Bacon', 'Queijo extra', 'Cheddar cremoso', 'Molho da casa'],
    ];

    $criarVinculo = $pdo->prepare(
        'INSERT INTO produto_adicional (produto_id, adicional_id, criado_em) VALUES (:p, :a, :agora)'
    );

    foreach ($vinculos as $produto => $lista) {
        foreach ($lista as $adicional) {
            $criarVinculo->execute([
                ':p' => $idProduto[$produto], ':a' => $idAdicional[$adicional], ':agora' => $agora,
            ]);
        }
    }

    // --- Bairros atendidos -------------------------------------------------
    // Um deles nasce inativo, para a demonstração mostrar a diferença entre
    // bairro atendido e não atendido.
    $bairros = [
        ['Centro', 'Porto Alegre', 'RS', '8.00', 1],
        ['Cidade Baixa', 'Porto Alegre', 'RS', '10.00', 1],
        ['Moinhos de Vento', 'Porto Alegre', 'RS', '12.00', 1],
        ['Bom Fim', 'Porto Alegre', 'RS', '9.00', 1],
        ['Menino Deus', 'Porto Alegre', 'RS', '11.00', 1],
        ['Restinga', 'Porto Alegre', 'RS', '18.00', 0],
    ];

    $criarBairro = $pdo->prepare(
        'INSERT INTO taxas_entrega (bairro, cidade, uf, valor_taxa, ativo, criado_em)
         VALUES (:bairro, :cidade, :uf, :valor, :ativo, :agora)'
    );

    foreach ($bairros as [$bairro, $cidade, $uf, $valor, $ativo]) {
        $criarBairro->execute([
            ':bairro' => $bairro, ':cidade' => $cidade, ':uf' => $uf,
            ':valor' => $valor, ':ativo' => $ativo, ':agora' => $agora,
        ]);
        $criadas['bairros']++;
    }

    // --- Horário de funcionamento -----------------------------------------
    // Aberta todos os dias das 18:00 às 23:59. A demonstração precisa que a
    // loja esteja ABERTA na hora em que for apresentada; quem quiser mostrar
    // a loja fechada muda na tela A18, que é justamente a demonstração dela.
    $criarHorario = $pdo->prepare(
        'INSERT INTO horarios_funcionamento (dia_semana, hora_inicio, hora_fim, ativo, criado_em)
         VALUES (:dia, :inicio, :fim, 1, :agora)'
    );

    for ($dia = 0; $dia <= 6; $dia++) {
        $criarHorario->execute([
            ':dia' => $dia, ':inicio' => '00:00:00', ':fim' => '23:59:00', ':agora' => $agora,
        ]);
    }

    // --- Categorias de despesa ---------------------------------------------
    $categoriasDespesa = ['Insumos', 'Aluguel', 'Energia', 'Folha de pagamento', 'Marketing'];

    $criarCategoriaDespesa = $pdo->prepare(
        'INSERT INTO categorias_despesa (nome, ativo, criado_em) VALUES (:nome, 1, :agora)'
    );

    foreach ($categoriasDespesa as $nome) {
        $criarCategoriaDespesa->execute([':nome' => $nome, ':agora' => $agora]);
    }

    // --- Itens de estoque ---------------------------------------------------
    $estoque = [
        ['Pão brioche', 'un', '120'],
        ['Hambúrguer 160g', 'un', '200'],
        ['Queijo prato', 'kg', '8.5'],
        ['Bacon', 'kg', '6.0'],
        ['Batata congelada', 'kg', '25.0'],
        ['Refrigerante lata', 'un', '96'],
    ];

    $criarItem = $pdo->prepare(
        'INSERT INTO itens_estoque (nome, unidade, quantidade, criado_em) VALUES (:nome, :un, :qtd, :agora)'
    );

    foreach ($estoque as [$nome, $unidade, $quantidade]) {
        $criarItem->execute([':nome' => $nome, ':un' => $unidade, ':qtd' => $quantidade, ':agora' => $agora]);
    }

    return $criadas;
};
