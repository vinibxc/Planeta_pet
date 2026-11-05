<?php
// admin/api_bling.php

function enviarPedidoBling($dados_pedido, $tipo_venda = 'online') {
    $url = "https://api.bling.com.br/Api/v3/pedidos/vendas";
    
    // O token é gerado dentro do painel do Bling em "Configurações de Integrações"
    $access_token = "SEU_ACCESS_TOKEN_BLING";

    // Estrutura de Pedido de Venda da API v3 do Bling
    $payload = [
        "numero" => $dados_pedido['id'], // ID do pedido no Planeta Pet
        "loja" => [
            // Você poderá ter IDs diferentes no Bling para separar Site de Loja Física
            "id" => ($tipo_venda == 'balcao') ? 'ID_LOJA_FISICA' : 'ID_LOJA_VIRTUAL' 
        ],
        "contato" => [
            "nome" => empty($dados_pedido['cpf']) ? "Consumidor Final" : $dados_pedido['nome'],
            "numeroDocumento" => $dados_pedido['cpf'] ?? "",
            "telefone" => $dados_pedido['telefone'] ?? ""
        ],
        "itens" => [],
        "parcelas" => [
            [
                "dataVencimento" => date('Y-m-d'),
                "valor" => $dados_pedido['valor_total_pedido'],
                "formaPagamento" => [
                    "id" => 1 // ID da forma de pagamento no Bling (Ex: 1 = Dinheiro, 2 = Boleto, 3 = Pix)
                ]
            ]
        ]
    ];

    // Popula os itens
    foreach ($dados_pedido['produtos'] as $item) {
        $payload["itens"][] = [
            "codigo" => $item['codigo'],
            "descricao" => $item['nome'],
            "unidade" => "UN",
            "quantidade" => $item['quantidade'],
            "valor" => $item['subtotal']
        ];
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer " . $access_token
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}
?>