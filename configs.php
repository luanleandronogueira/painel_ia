<?php

// CORS - ajuste as origens permitidas conforme necessário
$allowed_origins = [
    'http://localhost',
    'http://localhost:5500',
    'http://127.0.0.1:5500',
    'http://127.0.0.1',
    // 'https://garanhuns.pe.leg.br', 
    // 'https://www.garanhuns.pe.leg.br' // <--- A CORREÇÃO
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowed_origins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true'); // se usar cookies/autenticação

} else {
    // Para desenvolvimento rápido, descomente a linha abaixo (menos seguro)
    header('Access-Control-Allow-Origin: *');
}

// cabeçalhos comuns
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// responder preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require 'vendor/autoload.php';
require 'model/ConexaoModel.php';

// Importa a classe
use Illuminate\Http\Request;
use Smalot\PdfParser\Parser;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

new Conexao;

// utiliza o Client Guzzle
$client = new Client();

$API_KEY = $_ENV['API_KEY'];
$MODEL_NAME = $_ENV['MODEL_NAME'];
$API_ENDPOINT = 'https://generativelanguage.googleapis.com/v1/models/' . $MODEL_NAME . ':generateContent?key=' . $API_KEY;

$request = Request::createFromGlobals();
$parser = new Parser();
