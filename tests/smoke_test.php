<?php

require_once __DIR__ . '/../table_builder.php';

$payload = [
    'table_name' => 'clienti_demo',
    'include_default_id' => true,
    'columns' => [
        ['name' => 'nome', 'type' => 'VARCHAR', 'length' => '120', 'nullable' => false],
        ['name' => 'email', 'type' => 'VARCHAR', 'length' => '190', 'nullable' => true],
        ['name' => 'creato_il', 'type' => 'DATETIME', 'length' => '', 'nullable' => false],
    ],
];

try {
    $sql = buildCreateTableSql($payload);
    echo "OK - SQL generata con successo:\n\n";
    echo $sql . "\n";
} catch (Exception $e) {
    fwrite(STDERR, 'ERRORE: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
