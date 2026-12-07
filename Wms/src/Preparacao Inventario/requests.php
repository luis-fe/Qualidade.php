<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

if (isset($_SESSION['usuario']) && isset($_SESSION['empresa'])) {
    $username = $_SESSION['usuario'];
    $empresa = $_SESSION['empresa'];
    $token = $_SESSION['token'];
} else {
    header("Location: ../../../index_.php");
    exit();
}

function BaseUrlApi($empresa)
{
    return ($empresa == "1") ? 'http://10.162.0.190:5000' : 'http://10.162.0.191:5000';
}

// Gera no servidor o CSV com as tags de "Reposicao".tagsreposicao.
function PrepararInventario($empresa, $token, $usuario)
{
    $ch = curl_init(BaseUrlApi($empresa) . "/api/PrepararInventario");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['codUsuario' => $usuario]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 600,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            "Authorization: {$token}",
        ],
    ]);
    $apiResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        $resposta = ['status' => false, 'mensagem' => 'Erro ao chamar a API: ' . curl_error($ch)];
    } else {
        $resposta = json_decode($apiResponse, true);
        if (!is_array($resposta)) {
            $resposta = ['status' => false, 'mensagem' => "Resposta inválida da API (HTTP {$httpCode})."];
        }
    }
    curl_close($ch);
    return $resposta;
}

// Limpa "Reposicao".tagsreposicao_inventario (com backup em tagsreposicao_AAAAMMDD_HHMMSS_inv).
function LimparInventario($empresa, $token, $usuario, $arquivo, $forcar)
{
    $ch = curl_init(BaseUrlApi($empresa) . "/api/LimparInventario");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['codUsuario' => $usuario, 'arquivo' => $arquivo, 'forcar' => (bool)$forcar]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 600,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            "Authorization: {$token}",
        ],
    ]);
    $apiResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        $resposta = ['status' => false, 'mensagem' => 'Erro ao chamar a API: ' . curl_error($ch)];
    } else {
        $resposta = json_decode($apiResponse, true);
        if (!is_array($resposta)) {
            $resposta = ['status' => false, 'mensagem' => "Resposta inválida da API (HTTP {$httpCode})."];
        }
    }
    curl_close($ch);
    return $resposta;
}

// Últimos CSVs gerados no servidor.
function ListarArquivos($empresa, $token)
{
    $ch = curl_init(BaseUrlApi($empresa) . "/api/ListarPreparacaoInventario");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Authorization: {$token}"],
    ]);
    $apiResponse = curl_exec($ch);
    curl_close($ch);
    $lista = json_decode($apiResponse, true);
    return is_array($lista) ? $lista : [];
}

// Repassa o CSV do servidor para o navegador (download no PC do usuário).
function BaixarCsv($empresa, $token, $arquivo)
{
    if (!preg_match('/^tagsreposicao_\d{8}_\d{6}\.csv$/', $arquivo)) {
        http_response_code(400);
        echo 'Nome de arquivo inválido.';
        return;
    }

    $ch = curl_init(BaseUrlApi($empresa) . "/api/DownloadPreparacaoInventario?arquivo=" . urlencode($arquivo));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 600,
        CURLOPT_HTTPHEADER => ["Authorization: {$token}"],
    ]);
    $conteudo = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($conteudo === false || $httpCode != 200) {
        http_response_code(404);
        echo 'Arquivo não encontrado no servidor.';
        return;
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $arquivo . '"');
    header('Content-Length: ' . strlen($conteudo));
    echo $conteudo;
}

// Só responde quando o próprio requests.php é chamado (o index.php também inclui este arquivo).
if (basename($_SERVER['SCRIPT_FILENAME']) === 'requests.php') {
    if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET["acao"])) {
        $acao = $_GET["acao"];

        if ($acao == 'Listar_Arquivos') {
            header('Content-Type: application/json');
            echo json_encode(ListarArquivos($empresa, $token));
        } elseif ($acao == 'Baixar_Csv') {
            BaixarCsv($empresa, $token, isset($_GET['arquivo']) ? $_GET['arquivo'] : '');
        }
    } elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
        $dados = json_decode(file_get_contents("php://input"), true);

        if (isset($dados['acao']) && $dados['acao'] == 'Preparar_Inventario') {
            header('Content-Type: application/json');
            echo json_encode(PrepararInventario($empresa, $token, $username));
        } elseif (isset($dados['acao']) && $dados['acao'] == 'Limpar_Inventario') {
            header('Content-Type: application/json');
            echo json_encode(LimparInventario($empresa, $token, $username,
                isset($dados['arquivo']) ? $dados['arquivo'] : '',
                !empty($dados['forcar'])));
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'mensagem' => 'Erro: Método de requisição não suportado.']);
    }
}
?>
