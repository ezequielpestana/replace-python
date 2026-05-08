<?php
/**
 * replace_name.php
 * ----------------
 * Interface PHP para chamar o worker Python.
 * Dois modos:
 *   1. Chamada direta via exec() — mesma máquina
 *   2. Chamada via HTTP API     — Python rodando como serviço separado
 *
 * Escolha o modo alterando a constante MODE abaixo.
 */

define('MODE', 'exec');  // 'exec' | 'api'
define('PYTHON_SCRIPT', __DIR__ . '/replace_name.py');
define('API_URL', 'http://localhost:8000/replace');

// ── Recebe parâmetros ────────────────────────────────────────────────────────

$folder   = $_POST['folder']   ?? '';
$old_name = $_POST['old_name'] ?? '';
$new_name = $_POST['new_name'] ?? '';

$result = null;
$error  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validação básica
    if (empty($folder) || empty($old_name) || empty($new_name)) {
        $error = 'Todos os campos são obrigatórios.';
    } elseif (!preg_match('/^[\w\-. ]+$/', $old_name) || !preg_match('/^[\w\-. ]+$/', $new_name)) {
        // Evita injeção de comandos nos nomes
        $error = 'Os nomes só podem conter letras, números, hífens, pontos e espaços.';
    } else {
        if (MODE === 'exec') {
            $result = run_via_exec($folder, $old_name, $new_name);
        } else {
            $result = run_via_api($folder, $old_name, $new_name);
        }
    }
}

// ── Funções de integração ────────────────────────────────────────────────────

function run_via_exec(string $folder, string $old_name, string $new_name): array
{
    $script  = escapeshellarg(PYTHON_SCRIPT);
    $folder  = escapeshellarg($folder);
    $old     = escapeshellarg($old_name);
    $new     = escapeshellarg($new_name);

    $cmd    = "python $script $folder $old $new 2>&1";
    $output = [];
    exec($cmd, $output, $exit_code);

    return [
        'success'    => $exit_code === 0,
        'output'     => implode("\n", $output),
        'exit_code'  => $exit_code,
    ];
}

function run_via_api(string $folder, string $old_name, string $new_name): array
{
    $payload = json_encode([
        'folder'   => $folder,
        'old_name' => $old_name,
        'new_name' => $new_name,
    ]);

    $ch = curl_init(API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['success' => false, 'output' => "Erro cURL: $curl_error"];
    }

    $data = json_decode($response, true);
    $success = $http_code === 200;

    return [
        'success'        => $success,
        'files_altered'  => $data['files_altered'] ?? 0,
        'folder_renamed' => $data['folder_renamed'] ?? null,
        'errors'         => $data['errors'] ?? [],
        'detail'         => $data['detail'] ?? null,
        'output'         => $response,
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Replace Name — Hand History</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; max-width: 600px; margin: 40px auto; padding: 0 20px; background: #f5f5f5; }
        h1 { font-size: 1.4rem; margin-bottom: 1.5rem; }
        form { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        label { display: block; margin-bottom: 4px; font-size: .875rem; font-weight: 600; }
        input { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 16px; font-size: 1rem; }
        button { background: #2563eb; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 1rem; }
        button:hover { background: #1d4ed8; }
        .result { margin-top: 20px; padding: 16px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .result.ok { border-left: 4px solid #22c55e; }
        .result.fail { border-left: 4px solid #ef4444; }
        pre { white-space: pre-wrap; font-size: .85rem; background: #f1f5f9; padding: 10px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Replace Name — Hand History</h1>

    <form method="POST">
        <label for="folder">Pasta (caminho relativo ou absoluto)</label>
        <input type="text" id="folder" name="folder" placeholder="AlfredoNeto99" value="<?= htmlspecialchars($folder) ?>" required>

        <label for="old_name">Nome atual</label>
        <input type="text" id="old_name" name="old_name" placeholder="AlfredoNeto99" value="<?= htmlspecialchars($old_name) ?>" required>

        <label for="new_name">Novo nome</label>
        <input type="text" id="new_name" name="new_name" placeholder="JosedaSilva44" value="<?= htmlspecialchars($new_name) ?>" required>

        <button type="submit">Substituir</button>
    </form>

    <?php if ($error): ?>
        <div class="result fail"><strong>Erro:</strong> <?= htmlspecialchars($error) ?></div>
    <?php elseif ($result): ?>
        <div class="result <?= $result['success'] ? 'ok' : 'fail' ?>">
            <strong><?= $result['success'] ? '✔ Concluído' : '✘ Falhou' ?></strong>
            <?php if (isset($result['files_altered'])): ?>
                <p>Arquivos alterados: <strong><?= $result['files_altered'] ?></strong></p>
                <?php if ($result['folder_renamed']): ?>
                    <p>Pasta renomeada: <code><?= htmlspecialchars($result['folder_renamed']['old']) ?></code> → <code><?= htmlspecialchars($result['folder_renamed']['new']) ?></code></p>
                <?php endif; ?>
                <?php if (!empty($result['errors'])): ?>
                    <p>Erros:</p>
                    <pre><?= htmlspecialchars(json_encode($result['errors'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                <?php endif; ?>
            <?php else: ?>
                <pre><?= htmlspecialchars($result['output'] ?? '') ?></pre>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</body>
</html>
