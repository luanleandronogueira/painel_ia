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

            $prompt = 'Você é um **Especialista em Gestão Pública e Revisão Gramatical**. Sua única tarefa é analisar o texto fornecido abaixo e determinar se ele representa um **Requerimento Legislativo Oficial**.
**TEXTO A SER ANALISADO:**
---
{{' . $texto_retirado . '}}
---
**DIRETRIZES DE ANÁLISE E SAÍDA:**
1.  **Formato de Saída:** **Você DEVE responder SOMENTE com um array JSON válido.** Não inclua explicações textuais antes ou depois do array JSON.
2.  **Análise de Natureza e Erro:**
    * Se o texto **NÃO** for identificável como um requerimento legislativo oficial, seu JSON de saída deve conter APENAS:
      `[{"erro": "Não é um requerimento legislativo."}]`
    * Se for um requerimento oficial, proceda com a extração dos dados conforme o item 3.
3.  **Estrutura de Sucesso (Crucial):**
    * Se o texto for um requerimento, você deve extrair as informações e formatá-las como um **ARRAY de QUATRO OBJETOS**, onde **CADA objeto contém APENAS UMA CHAVE-VALOR**, na seguinte ordem:
      [
        { "data_ato": "[valor_extraído]" (retorne a data no modelo d/m/ano ex: 01/10/2025) },
        { "vereador": "[valor_extraído]" },
        { "ementa": "[valor_extraído]" (O texto deve ser corrigido ortograficamente para revisar os possiveis erros de leitura no ato da extração do texto no pdf, então corriga se não ficar sentido)},
        { "justificativa": "[valor_extraído]" (O texto deve ser corrigido ortograficamente para revisar os possiveis erros de leitura no ato da extração do texto no pdf, então corriga se não ficar sentido) }
      ]
    * **As chaves esperadas são:** `numero_do_ato`, `vereador`, `ementa`, e `justificativa`.
**Sua resposta deve ser um único array JSON seguindo estritamente estas regras de estrutura.**';

            // estrutura do envio para a api do gemini
            $body = [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $prompt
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
