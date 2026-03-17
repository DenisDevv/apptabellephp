<?php

require_once __DIR__ . '/table_builder.php';

$error = null;
$success = false;
$sql = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Metodo non consentito. Usa POST.';
    exit;
}

try {
    $tableName = isset($_POST['table_name']) ? (string) $_POST['table_name'] : '';
    $includeDefaultId = isset($_POST['include_default_id']) && $_POST['include_default_id'] === '1';

    $columnNames = isset($_POST['column_name']) ? $_POST['column_name'] : array();
    $columnTypes = isset($_POST['column_type']) ? $_POST['column_type'] : array();
    $columnLengths = isset($_POST['column_length']) ? $_POST['column_length'] : array();
    $columnNullables = isset($_POST['column_nullable']) ? $_POST['column_nullable'] : array();

    if (!is_array($columnNames) || !is_array($columnTypes) || !is_array($columnLengths) || !is_array($columnNullables)) {
        throw new InvalidArgumentException('Dati colonne non validi.');
    }

    $columns = array();
    $count = count($columnNames);

    for ($i = 0; $i < $count; $i++) {
        $name = isset($columnNames[$i]) ? (string) $columnNames[$i] : '';
        $type = isset($columnTypes[$i]) ? (string) $columnTypes[$i] : '';
        $length = isset($columnLengths[$i]) ? (string) $columnLengths[$i] : '';
        $nullable = isset($columnNullables[$i]) && $columnNullables[$i] === '1';

        // Ignora righe completamente vuote per evitare errori con campi dinamici.
        if (trim($name) === '' && trim($type) === '' && trim($length) === '') {
            continue;
        }

        $columns[] = array(
            'name' => $name,
            'type' => $type,
            'length' => $length,
            'nullable' => $nullable,
        );
    }

    $payload = array(
        'table_name' => $tableName,
        'include_default_id' => $includeDefaultId,
        'columns' => $columns,
    );

    $sql = buildCreateTableSql($payload);

    $config = require __DIR__ . '/config.php';
    $requiredKeys = array('host', 'port', 'dbname', 'user', 'password', 'charset');
    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $config)) {
            throw new InvalidArgumentException('Configurazione mancante: ' . $key);
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['dbname'],
        $config['charset']
    );

    $pdo = new PDO(
        $dsn,
        $config['user'],
        $config['password'],
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        )
    );

    $pdo->exec($sql);
    $success = true;
} catch (PDOException $e) {
    // Messaggio piu' chiaro per ambienti locali XAMPP senza esporre dettagli sensibili.
    $error = 'Errore MySQL: verifica credenziali/configurazione XAMPP e nome database in config.php.';
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esito creazione tabella</title>
    <style>
        :root {
            --bg: #f3f6fb;
            --card: #ffffff;
            --line: #dbe3ef;
            --text: #1f2937;
            --ok-bg: #e9f9ee;
            --ok-text: #0a7a2f;
            --err-bg: #ffedf0;
            --err-text: #b10f2e;
            --primary: #2563eb;
            --shadow: 0 18px 36px rgba(15, 23, 42, 0.1);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--text);
            background: linear-gradient(180deg, #eef3ff 0%, var(--bg) 220px);
        }
        .page {
            max-width: 980px;
            margin: 28px auto;
            padding: 0 16px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: var(--shadow);
            padding: 24px;
        }
        h1 { margin-top: 0; margin-bottom: 16px; }
        .msg {
            margin: 0 0 14px;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid transparent;
        }
        .ok {
            background: var(--ok-bg);
            color: var(--ok-text);
            border-color: #b7ebc4;
        }
        .err {
            background: var(--err-bg);
            color: var(--err-text);
            border-color: #ffc8d1;
        }
        h2 { margin-top: 18px; margin-bottom: 10px; }
        pre {
            margin: 0;
            background: #0f172a;
            color: #d1f2ff;
            padding: 14px;
            border-radius: 10px;
            overflow-x: auto;
        }
        a {
            display: inline-block;
            margin-top: 18px;
            color: #fff;
            background: var(--primary);
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 10px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="card">
            <h1>Creazione tabella MySQL</h1>

            <?php if ($success): ?>
                <p class="msg ok">Tabella creata correttamente su MySQL (XAMPP).</p>
            <?php else: ?>
                <p class="msg err">Errore: <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if ($sql !== ''): ?>
                <h2>Query generata</h2>
                <pre><?= htmlspecialchars($sql, ENT_QUOTES, 'UTF-8') ?></pre>
            <?php endif; ?>

            <a href="index.html">Torna al form</a>
        </section>
    </main>
</body>
</html>

