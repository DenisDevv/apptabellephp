<?php

/**
 * Verifica se un identificatore SQL (tabella/colonna) e' valido.
 */
function isValidIdentifier($name)
{
    return (bool) preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', (string) $name);
}

/**
 * Quota un identificatore MySQL con backtick dopo validazione.
 */
function quoteIdentifier($name)
{
    if (!isValidIdentifier($name)) {
        throw new InvalidArgumentException('Identificatore non valido: ' . $name);
    }

    return '`' . $name . '`';
}

/**
 * Crea SQL CREATE TABLE da un payload normalizzato.
 */
function buildCreateTableSql($payload)
{
    $allowedTypes = [
        'INT' => ['length' => false],
        'VARCHAR' => ['length' => true],
        'TEXT' => ['length' => false],
        'DATE' => ['length' => false],
        'DATETIME' => ['length' => false],
        'DECIMAL' => ['length' => true],
        'BOOLEAN' => ['length' => false],
    ];

    $tableName = trim(isset($payload['table_name']) ? (string) $payload['table_name'] : '');
    if ($tableName === '' || !isValidIdentifier($tableName)) {
        throw new InvalidArgumentException('Nome tabella non valido.');
    }

    $columns = isset($payload['columns']) && is_array($payload['columns']) ? $payload['columns'] : array();
    if (count($columns) === 0) {
        throw new InvalidArgumentException('Inserire almeno una colonna.');
    }

    if (count($columns) > 50) {
        throw new InvalidArgumentException('Numero massimo colonne superato (50).');
    }

    $sqlColumns = [];
    $seenColumns = [];

    foreach ($columns as $column) {
        if (!is_array($column)) {
            throw new InvalidArgumentException('Formato colonna non valido.');
        }

        $name = trim(isset($column['name']) ? (string) $column['name'] : '');
        $type = strtoupper(trim(isset($column['type']) ? (string) $column['type'] : ''));
        $length = trim(isset($column['length']) ? (string) $column['length'] : '');
        $nullable = isset($column['nullable']) ? (bool) $column['nullable'] : false;

        if ($name === '' || !isValidIdentifier($name)) {
            throw new InvalidArgumentException("Nome colonna non valido: {$name}");
        }

        if (isset($seenColumns[$name])) {
            throw new InvalidArgumentException("Nome colonna duplicato: {$name}");
        }
        $seenColumns[$name] = true;

        if (!isset($allowedTypes[$type])) {
            throw new InvalidArgumentException("Tipo non supportato per {$name}: {$type}");
        }

        $typeSql = $type;

        if ($allowedTypes[$type]['length'] === true) {
            if ($length === '') {
                throw new InvalidArgumentException("Lunghezza mancante per {$name} ({$type})");
            }

            if ($type === 'DECIMAL') {
                if (!preg_match('/^\d{1,2},\d{1,2}$/', $length)) {
                    throw new InvalidArgumentException("Formato DECIMAL non valido per {$name}. Usa precisione,scala (es. 10,2).");
                }
            } else {
                if (!preg_match('/^\d{1,5}$/', $length)) {
                    throw new InvalidArgumentException("Lunghezza non valida per {$name}");
                }
            }

            $typeSql .= '(' . $length . ')';
        }

        $nullSql = $nullable ? 'NULL' : 'NOT NULL';
        $sqlColumns[] = quoteIdentifier($name) . ' ' . $typeSql . ' ' . $nullSql;
    }

    $includeDefaultId = isset($payload['include_default_id']) ? (bool) $payload['include_default_id'] : true;
    if ($includeDefaultId) {
        array_unshift($sqlColumns, '`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
    }

    return 'CREATE TABLE ' . quoteIdentifier($tableName) . " (\n    " . implode(",\n    ", $sqlColumns) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
}
