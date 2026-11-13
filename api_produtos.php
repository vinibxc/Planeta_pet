<?php
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

// Função à prova de falhas para remover acentos
function normalizarTexto($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = preg_replace('/[áàãâä]/u', 'a', $string);
    $string = preg_replace('/[éèêë]/u', 'e', $string);
    $string = preg_replace('/[íìîï]/u', 'i', $string);
    $string = preg_replace('/[óòõôö]/u', 'o', $string);
    $string = preg_replace('/[úùûü]/u', 'u', $string);
    $string = preg_replace('/[ç]/u', 'c', $string);
    return trim($string);
}

// Função de distância Levenshtein com suporte a caracteres multi-byte UTF-8
function mb_levenshtein($str1, $str2) {
    $length1 = mb_strlen($str1, 'UTF-8');
    $length2 = mb_strlen($str2, 'UTF-8');
    
    if ($length1 < $length2) return mb_levenshtein($str2, $str1);
    if ($length1 == 0) return $length2;
    if ($str1 === $str2) return 0;
    
    $prevRow = range(0, $length2);
    for ($i = 0; $i < $length1; $i++) {
        $currentRow = array();
        $currentRow[0] = $i + 1;
        $c1 = mb_substr($str1, $i, 1, 'UTF-8');
        for ($j = 0; $j < $length2; $j++) {
            $c2 = mb_substr($str2, $j, 1, 'UTF-8');
            $insertions = $prevRow[$j + 1] + 1;
            $deletions = $currentRow[$j] + 1;
            $substitutions = $prevRow[$j] + (($c1 != $c2) ? 1 : 0);
            $currentRow[] = min($insertions, $deletions, $substitutions);
        }
        $prevRow = $currentRow;
    }
    return $prevRow[$length2];
}

try {
    $termo_busca = trim($_GET['busca'] ?? '');
    $todos_produtos = [];

    // TENTATIVA 1: Busca com a tabela de detalhes (se ela existir)
    try {
        $stmt = $pdo->query("
            SELECT 
                p.*,
                d.peso_quantidade, d.sabor, d.indicacoes, d.caracteristicas
            FROM produtos p
            LEFT JOIN detalhes_produtos d ON p.id = d.produto_id
            ORDER BY p.id DESC
        ");
        $todos_produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // TENTATIVA 2 (FALLBACK): Se a tabela detalhes_produtos não existir ou ocorrer erro no JOIN
        $stmt = $pdo->query("SELECT * FROM produtos ORDER BY id DESC");
        $todos_produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mapeia todas as fotos da galeria em lote com proteção de exceção
    $galeriaPorProduto = [];
    try {
        $stmtFotos = $pdo->query("SELECT produto_id, imagem FROM produto_imagens ORDER BY id ASC");
        if ($stmtFotos) {
            $todasFotos = $stmtFotos->fetchAll(PDO::FETCH_ASSOC);
            foreach ($todasFotos as $foto) {
                $galeriaPorProduto[$foto['produto_id']][] = $foto['imagem'];
            }
        }
    } catch (Exception $eGaleria) {
        // Tabela de imagens não existe, ignoramos
        $galeriaPorProduto = [];
    }

    if (!empty($termo_busca)) {
        $termo_limpo = normalizarTexto($termo_busca);
        $palavras_busca = array_filter(explode(' ', $termo_limpo));
        
        $produtos_filtrados = [];

        foreach ($todos_produtos as $produto) {
            // Suporta colunas em PT (nome, categoria) ou EN (name, category)
            $nome_prod = $produto['name'] ?? $produto['nome'] ?? '';
            $cat_prod = $produto['category'] ?? $produto['categoria'] ?? $produto['marca'] ?? '';
            $aba_prod = $produto['aba'] ?? '';
            
            $texto_produto = normalizarTexto($nome_prod . ' ' . $cat_prod . ' ' . $aba_prod);
            $palavras_produto = array_filter(explode(' ', $texto_produto));
            
            $pontuacao = 0;
            $todas_palavras_encontradas = true;

            foreach ($palavras_busca as $palavra_buscada) {
                if (mb_strlen($palavra_buscada, 'UTF-8') < 2) continue;

                $melhor_distancia = 999;
                $encontrou_palavra = false;
                $pontos_palavra = 0;

                foreach ($palavras_produto as $palavra_do_produto) {
                    if (mb_strlen($palavra_do_produto, 'UTF-8') < 2 && $palavra_do_produto !== $palavra_buscada) continue;

                    if ($palavra_do_produto === $palavra_buscada) {
                        $melhor_distancia = 0;
                        $encontrou_palavra = true;
                        $pontos_palavra = 20;
                        break;
                    }
                    
                    if (mb_strpos($palavra_do_produto, $palavra_buscada, 0, 'UTF-8') !== false) {
                        $melhor_distancia = 0;
                        $encontrou_palavra = true;
                        $pontos_palavra = 15;
                        break;
                    }
                    
                    $distancia = mb_levenshtein($palavra_buscada, $palavra_do_produto);
                    if ($distancia < $melhor_distancia) {
                        $melhor_distancia = $distancia;
                    }
                }

                $tolerancia = (mb_strlen($palavra_buscada, 'UTF-8') <= 4) ? 1 : 2;

                if ($encontrou_palavra) {
                    $pontuacao += $pontos_palavra;
                } else if ($melhor_distancia <= $tolerancia) {
                    $pontuacao += (10 - $melhor_distancia);
                } else {
                    $todas_palavras_encontradas = false;
                    break;
                }
            }

            if ($todas_palavras_encontradas && $pontuacao > 0) {
                $produto['relevancia'] = $pontuacao;
                $produtos_filtrados[] = $produto;
            }
        }

        usort($produtos_filtrados, function($a, $b) {
            return $b['relevancia'] <=> $a['relevancia'];
        });

        $produtos = $produtos_filtrados;
        
    } else {
        $produtos = $todos_produtos;
    }

    // Formatação final e injeção do array de fotos da galeria à prova de falhas
    $produtos_finais = [];
    foreach ($produtos as $produto) {
        $prodId = $produto['id'] ?? 0;
        
        // Mapeia colunas quer estejam em português ou inglês
        $produto['price'] = (float)($produto['price'] ?? $produto['preco'] ?? 0);
        $produto['highlight'] = (bool)($produto['highlight'] ?? $produto['destaque'] ?? 0);
        $produto['estoque'] = (int)($produto['estoque'] ?? 0);
        $produto['galeria'] = $galeriaPorProduto[$prodId] ?? [];
        
        unset($produto['relevancia']);
        $produtos_finais[] = $produto;
    }

    echo json_encode($produtos_finais, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Falha na conexão com a base de dados. Detalhes: ' . $e->getMessage()]);
}
?>