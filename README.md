
O seu projeto envolve a seguinte arquitetura:

1.  **Frontend (HTML/JS):** Converte um PDF para Base64.
2.  **Backend (PHP):** Recebe o Base64, decodifica o PDF, usa o **Smalot/PdfParser** para extrair o texto, envia o texto para a **API Gemini** (via Guzzle) com um *prompt* estruturado, e retorna um JSON limpo.

Aqui está um modelo de `README.md` detalhado e explicativo, com foco na configuração e uso.

-----

# 📄 Processamento Inteligente de Documentos (Requerimentos/Licitações)

Este projeto demonstra uma solução completa para processar documentos oficiais (Requerimentos Legislativos e Instrumentos Convocatórios de Licitação) usando PHP, a biblioteca `smalot/pdfparser` para extração de texto, e o poder de análise da **API Gemini** para estruturar os dados.

A arquitetura utiliza a codificação Base64 no frontend (JavaScript) para transmitir arquivos binários de forma segura via JSON para o backend PHP.

## 🚀 Funcionalidades Principais

  * **Extração de Conteúdo:** Utiliza a biblioteca `smalot/pdfparser` para extrair texto de arquivos PDF.
  * **Análise Inteligente:** Envia o texto extraído para a API Gemini (via Guzzle) com prompts altamente estruturados.
  * **Estruturação de Dados:** Retorna os dados críticos (Número do Ato, Vereador, Ementa, etc.) em um formato **JSON purificado** e pronto para consumo.
  * **Suporte a Arquivos:** Recebe arquivos PDF via codificação Base64 (método ideal para APIs).

## 🛠️ Pré-requisitos

Para rodar este projeto, você precisará ter instalado:

1.  **Servidor Web com PHP:** Recomendamos **XAMPP**, **WAMP** ou **Laragon** (para ambiente Windows) ou um ambiente LAMP (Linux).
2.  **PHP 7.4+** (Necessário para a maioria das dependências).
3.  **Composer:** Gerenciador de dependências do PHP.
4.  **Chave de API Gemini:** Obtenha sua chave no Google AI Studio.

## 📦 Instalação e Configuração

Siga os passos abaixo para configurar o projeto.

### 1\. Clonar o Repositório

```bash
git clone https://github.com/luanleandronogueira/painel_ia.git
cd nome-do-projeto
```

### 2\. Instalar Dependências PHP

Certifique-se de estar no diretório raiz do projeto e use o Composer:

```bash
composer install
```

Este comando instalará: `illuminate/http`, `smalot/pdfparser`, `guzzlehttp/guzzle`, e outras dependências.

### 3\. Configurar Variáveis de Ambiente

Crie um arquivo chamado `.env` na raiz do projeto (se ainda não existir). Este arquivo armazenará suas chaves de acesso.

Copie e cole a estrutura abaixo, preenchendo com seus dados:

```
# Variáveis de Configuração da API
API_KEY="SUA_CHAVE_API_GEMINI_AQUI"
MODEL_NAME="gemini-2.5-flash"  # Ou outro modelo que você prefira
TOKKEN="SEU_TOKKEN_DE_SEGURANCA" # Uma chave secreta para validar requisições
```

> **Nota:** O `configs.php` utiliza `$_ENV`, o que requer que você configure seu servidor web (ou use uma biblioteca como `vlucas/phpdotenv` se não estiver usando um framework). Para XAMPP, defina as variáveis no `php.ini` ou use a biblioteca.

### 4\. Configuração do `configs.php`

Verifique o arquivo `configs.php` e ajuste as regras de **CORS (Cross-Origin Resource Sharing)**.

Se você estiver rodando o frontend em uma porta específica (ex: `http://localhost:5500`), certifique-se de que essa URL esteja incluída no array `$allowed_origins`.

## 🖥️ Estrutura do Projeto

| Arquivo/Pasta | Descrição |
| :--- | :--- |
| `configs.php` | Configurações globais, CORS, carregamento de dependências e inicialização das classes (Guzzle, Parser Smalot). |
| `api_processa_requerimento.php` | **Endpoint para Requerimentos.** Recebe Base64, extrai texto, envia prompt de **Requerimento** para a Gemini e retorna JSON estruturado. |
| `api_processa_licitacao.php` | **Endpoint para Licitações.** Recebe Base64, extrai texto, envia prompt de **Licitação** para a Gemini e retorna JSON estruturado. |
| `index_js.html` | Exemplo de frontend em HTML/JavaScript que faz a conversão do PDF para Base64 e envia via `fetch` para a API. |
| `vendor/` | Pasta gerada pelo Composer contendo todas as bibliotecas PHP. |

## 🚀 Guia de Uso (Frontend e Backend)

O processo de uso é dividido em duas partes: a conversão no navegador e o processamento no servidor.

### 1\. Conversão no Navegador (JavaScript)

O arquivo `index_js.html` contém o código que deve ser adaptado:

  * **`fileToBase64(file)`:** Esta função crucial usa a API `FileReader` para ler o arquivo PDF selecionado e convertê-lo para a string Base64.
  * **`fetch()`:** O envio é feito via `POST` para o endpoint (`api_processa_requerimento.php` ou `api_processa_licitacao.php`), com o `Content-Type: application/json`.

**Estrutura de Envio (JSON Body):**

```json
{
    "tokken": "SEU_TOKKEN_DE_SEGURANCA",
    "pdf": "JVBERi0xLjQKJdPr6e...", // String Base64 do PDF
    "nome_arquivo": "contrato.pdf"
}
```

### 2\. Processamento no PHP (Backend)

O script PHP (`api_processa_*.php`) executa as seguintes ações:

1.  **Recebe JSON:** `file_get_contents('php://input')` lê o corpo JSON da requisição.
2.  **Decodificação Base64:** `$pdf_decodificado = base64_decode($contents['pdf']);` converte a string Base64 de volta para o conteúdo binário.
3.  **Arquivo Temporário:** O conteúdo binário é salvo em um arquivo temporário (`sys_get_temp_dir()`) para que o Smalot possa lê-lo.
4.  **Extração de Texto:** `$parser->parseFile($nomeArquivoTemp)` utiliza o **Smalot** para obter o texto do PDF.
5.  **Análise Gemini:** O texto é inserido em um *prompt* e enviado para a API Gemini (via `Guzzle`), que retorna o JSON estruturado.
6.  **Limpeza e Resposta:** O código remove os delimitadores **`json\n...`** e ecoa o JSON limpo com o cabeçalho `Content-Type: application/json`.

## ⚠️ Tratamento de Erros e Notas

  * **PDFs Escaneados:** O Smalot (`smalot/pdfparser`) só consegue extrair texto de PDFs que já possuem texto selecionável (PDFs gerados por software, não imagens escaneadas). PDFs criados por scanner (sem OCR) falharão na extração de texto (`strlen($texto_retirado) < 10`), e o sistema retornará uma mensagem de "PDF inválido, verifique se o PDF foi gerado em OCR".
  * **Limpeza do JSON:** O bloco de código responsável pela limpeza (`str_replace([$prefix, $suffix],...`) é crucial para remover a formatação extra que o modelo de IA pode adicionar.
  * **Segurança:** A validação do `$tokken` é uma medida básica de segurança para evitar que qualquer um use o endpoint sem autorização.