<?php

include_once 'configs.php';

if (isset($_SERVER) && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // recebe o JSON 
    $json = file_get_contents('php://input');

    // Decodifica o json para array
    $contents = json_decode($json, true);

    $tokken = $contents['tokken'];

    if (!isset($tokken) || isset($tokken) && $tokken !== $_ENV['TOKKEN']) {

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['resposta' => 'tokken inválido'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        die();
    }

    $pdf_decodificado = base64_decode($contents['pdf']);

    if (!$contents) {
        http_response_code(400);
        echo json_encode(["erro" => true, "mensagem" => "PDF inválido"]);
        exit;
    }

    // Gera um arquivo temporário para poder extrair o texto
    $nomeArquivoTemp = sys_get_temp_dir() . '/' . uniqid('pdf_') . '.pdf';
    file_put_contents($nomeArquivoTemp, $pdf_decodificado);

    if ($pdf_decodificado) {

        // Recebe o arquivo temporário do PDF decodificado
        $conteudo = $parser->parseFile($nomeArquivoTemp);

        // Armazena o texto na variável
        $texto_retirado = $conteudo->getText();

        if (strlen($texto_retirado) > 10) {

           $prompt_licitacao = 'Você é um **Especialista em Gestão Pública e Analista de Contratos**. Sua única tarefa é analisar o texto fornecido abaixo e determinar se ele representa um **Instrumento Convocatório de Licitação Oficial**.

**TEXTO A SER ANALISADO:**
---
{{' . $texto_retirado . '}}
---

**DIRETRIZES DE ANÁLISE E SAÍDA:**

1.  **Formato de Saída:** **Você DEVE responder SOMENTE com um array JSON válido.** Não inclua explicações textuais antes ou depois do array JSON.
2.  **Análise de Natureza e Erro:**
    * Se o texto **NÃO** for identificável como um instrumento convocatório de licitação oficial, seu JSON de saída deve conter APENAS:
        `[{"erro": "Não é um instrumento convocatório de licitação."}]`
    * Se for um instrumento oficial, proceda com a extração dos dados conforme o item 3.

3.  **Estrutura de Sucesso (Crucial):**
    * Se o texto for uma licitação, você deve extrair as informações e formatá-las como um **ARRAY de OBJETOS**, onde **CADA objeto contém APENAS UMA CHAVE-VALOR**, na seguinte ordem, baseada nas informações cruciais de licitações:
        [
          { "numero_processo": "[valor_extraído]" (ex: "001/2025" ou o código completo) },
          { "modalidade": "[valor_extraído]" (ex: "Pregão Eletrônico", "Tomada de Preços", etc.) },
          { "objeto_licitacao": "[valor_extraído]" (O texto deve ser corrigido ortograficamente para revisar os possíveis erros de leitura no ato da extração do texto no pdf, então corrija se não ficar sentido) },
          { "data_abertura": "[valor_extraído]" (retorne a data e hora de abertura no modelo d/m/ano H:i:s ex: 01/10/2025 09:30:00) },
          { "valor_estimado": "[valor_extraído]" (retorne o valor total estimado em formato numérico sem pontuação ou R$, ex: "150000.50" - use o ponto como separador decimal) }
        ]

    * **As chaves esperadas são:** `numero_processo`, `modalidade`, `objeto_licitacao`, `data_abertura`, e `valor_estimado`.
    
**Sua resposta deve ser um único array JSON seguindo estritamente estas regras de estrutura.**';

            // estrutura do envio para a api do gemini
            $body = [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $prompt_licitacao
                            ]
                        ]
                    ]
                ]
            ];

            try {

                // Requisita a api do Gemini o conteudo para análise
                $api = $client->post($API_ENDPOINT, [
                    'headers' => [
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $body
                ]);
                
                // recebe o retorno da API
                $response = json_decode($api->getBody()->getContents(), true);

                // Salva exatamente o conteúdo de resposta da API
                $r = $response['candidates'][0]['content']['parts'][0]['text'];

                // Faz a limpeza em primeiro nível
                $r_limpa_1 = trim($r, '"');

                // Separa os dados para deixar apenas o JSON
                $prefix = '```json\n';
                $suffix = '\n```';

                $response_json = str_replace([$prefix, $suffix], ['', ''], $r_limpa_1);

                if (json_last_error() === JSON_ERROR_NONE) {

                    // Limpa mais uma vez
                    $r_limpa_2 = str_replace(['```json', '```'], ['', ''], $response_json);

                    // Se a decodificação foi bem-sucedida
                    header('Content-Type: application/json');
                    echo $r_limpa_2; // Envia o JSON limpo para o navegador

                    unlink($nomeArquivoTemp);

                } else {
                    // Se falhou (o que indica que a limpeza não foi perfeita ou o modelo retornou algo inválido)
                    echo "Erro ao decodificar JSON: " . json_last_error_msg();
                }

            } catch (\Throwable $e){

                unlink($nomeArquivoTemp);

                $msg = $e->getMessage();

                $response_json = [
                    'erro' => $msg,
                    'message' => 'Estamos bem ocupados, tente novamente em instantes!',
                    'status' => false,
                ];

                json_encode($response_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

        } else {

            $response_json = [
                'message' => 'PDF inválido',
                'status' => false,
            ];

            // Se a decodificação foi bem-sucedida
            header('Content-Type: application/json');
            echo json_encode($response_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

    } else {

        $response_json = [
                'message' => 'PDF inválido, verifique se o PDF foi gerado em OCR',
                'status' => false,
            ];

        // Se a decodificação foi bem-sucedida
        header('Content-Type: application/json');
        echo json_encode($response_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

} else {

    header('Content-Type: application/json; charset=utf-8');
    $response_json = [
        'message' => 'metodo não permitido',
        'status' => false
    ];
    echo json_encode($response_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
