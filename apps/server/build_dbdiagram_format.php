<?php

/**
 * MCS Network - DBML Generator matching exact user format
 */

$pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=mcs_network_db", "root", "root123");

// Group definitions
$groups = [
    'USERS & AUTH' => [
        'users',
        'password_reset_tokens',
        'personal_access_tokens'
    ],
    'ENGINEERS & APPLICATIONS' => [
        'engineers',
        'engineer_applications',
        'engineer_schedules'
    ],
    'SERVICES & CHECKLISTS' => [
        'services',
        'service_checklists'
    ],
    'BOOKINGS & VEHICLES' => [
        'bookings',
        'booking_items',
        'vehicles'
    ],
    'JOBS & EVIDENCE' => [
        'service_jobs',
        'job_checklist_responses',
        'job_photos'
    ],
    'FINANCIALS & PAYOUTS' => [
        'earnings',
        'payment_methods',
        'payout_requests'
    ],
    'CONTENT & MARKETING' => [
        'article_categories',
        'articles',
        'reviews',
        'contact_messages',
        'subscribers',
        'site_settings'
    ]
];

// Fetch columns
$stmtCols = $pdo->query("
    SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT, EXTRA
    FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA = 'mcs_network_db'
    ORDER BY TABLE_NAME, ORDINAL_POSITION
");
$columns = [];
while ($row = $stmtCols->fetch(PDO::FETCH_ASSOC)) {
    $columns[$row['TABLE_NAME']][] = $row;
}

// Fetch indexes
$stmtIdx = $pdo->query("
    SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, COLUMN_NAME, SEQ_IN_INDEX 
    FROM information_schema.STATISTICS 
    WHERE TABLE_SCHEMA = 'mcs_network_db' AND INDEX_NAME != 'PRIMARY'
    ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX
");
$indexes = [];
while ($row = $stmtIdx->fetch(PDO::FETCH_ASSOC)) {
    $indexes[$row['TABLE_NAME']][$row['INDEX_NAME']]['non_unique'] = $row['NON_UNIQUE'];
    $indexes[$row['TABLE_NAME']][$row['INDEX_NAME']]['cols'][] = $row['COLUMN_NAME'];
}

// Fetch foreign key constraints
$stmtFK = $pdo->query("
    SELECT k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE
    FROM information_schema.KEY_COLUMN_USAGE k
    JOIN information_schema.REFERENTIAL_CONSTRAINTS r 
      ON k.CONSTRAINT_NAME = r.CONSTRAINT_NAME AND k.TABLE_SCHEMA = r.CONSTRAINT_SCHEMA
    WHERE k.TABLE_SCHEMA = 'mcs_network_db' AND k.REFERENCED_TABLE_NAME IS NOT NULL
    ORDER BY k.TABLE_NAME, k.COLUMN_NAME
");
$fks = $stmtFK->fetchAll(PDO::FETCH_ASSOC);

function mapType($row) {
    $dt = strtolower($row['DATA_TYPE']);
    $ct = strtolower($row['COLUMN_TYPE']);

    if (in_array($dt, ['bigint', 'int', 'mediumint', 'smallint', 'integer'])) {
        return 'integer';
    }
    if ($dt === 'tinyint') {
        if (str_contains($ct, '(1)')) return 'boolean';
        return 'integer';
    }
    if ($dt === 'varchar') {
        preg_match('/\((\d+)\)/', $ct, $m);
        $len = $m[1] ?? '255';
        return "varchar($len)";
    }
    if ($dt === 'decimal') {
        preg_match('/\((\d+,\d+)\)/', $ct, $m);
        $prec = $m[1] ?? '10,2';
        return "decimal($prec)";
    }
    if ($dt === 'timestamp') return 'timestamp';
    if ($dt === 'date') return 'date';
    if ($dt === 'time') return 'time';
    if ($dt === 'text' || $dt === 'mediumtext' || $dt === 'longtext') return 'text';
    if ($dt === 'json') return 'json';
    return $dt;
}

$out = [];

foreach ($groups as $groupTitle => $tableList) {
    $out[] = "// ============== $groupTitle ==============\n";

    foreach ($tableList as $table) {
        $out[] = "Table $table {";

        $cols = $columns[$table] ?? [];
        foreach ($cols as $c) {
            $colName = $c['COLUMN_NAME'];
            $colType = mapType($c);
            $attrs = [];

            if ($c['COLUMN_KEY'] === 'PRI') {
                $attrs[] = 'primary key';
            }
            if ($c['COLUMN_KEY'] === 'UNI' && $c['COLUMN_KEY'] !== 'PRI') {
                $attrs[] = 'unique';
            }
            if ($c['IS_NULLABLE'] === 'NO' && $c['COLUMN_KEY'] !== 'PRI') {
                $attrs[] = 'not null';
            }
            if ($c['COLUMN_DEFAULT'] !== null) {
                $def = $c['COLUMN_DEFAULT'];
                if ($colType === 'boolean') {
                    $attrs[] = 'default: ' . ($def == '1' ? 'true' : 'false');
                } elseif (is_numeric($def)) {
                    $attrs[] = "default: $def";
                } elseif ($def === 'CURRENT_TIMESTAMP') {
                    $attrs[] = 'default: `now()`';
                } else {
                    $attrs[] = "default: '$def'";
                }
            }

            $attrStr = !empty($attrs) ? ' [' . implode(', ', $attrs) . ']' : '';
            $out[] = "  $colName $colType$attrStr";
        }

        // Indexes block
        $tblIndexes = $indexes[$table] ?? [];
        $validIdxLines = [];
        if (!empty($tblIndexes)) {
            foreach ($tblIndexes as $idxName => $idxData) {
                $isUnique = ($idxData['non_unique'] == 0);
                $colsList = implode(', ', $idxData['cols']);
                
                // If it is already declared unique on a single column, skip duplicate
                if (count($idxData['cols']) === 1 && $isUnique) {
                    $colMatch = array_filter($cols, fn($c) => $c['COLUMN_NAME'] === $idxData['cols'][0] && $c['COLUMN_KEY'] === 'UNI');
                    if (!empty($colMatch)) {
                        continue;
                    }
                }

                $idxAttr = $isUnique ? ' [unique]' : '';
                $validIdxLines[] = "    ($colsList)$idxAttr";
            }
        }

        if (!empty($validIdxLines)) {
            $out[] = "\n  indexes {";
            foreach ($validIdxLines as $line) {
                $out[] = $line;
            }
            $out[] = "  }";
        }

        $out[] = "}\n";
    }
}

// Relationships block
$out[] = "// ============== RELATIONSHIPS ==============\n";

foreach ($fks as $fk) {
    $t1 = $fk['TABLE_NAME'];
    $c1 = $fk['COLUMN_NAME'];
    $t2 = $fk['REFERENCED_TABLE_NAME'];
    $c2 = $fk['REFERENCED_COLUMN_NAME'];
    $del = strtolower($fk['DELETE_RULE']);

    $out[] = "Ref: $t1.$c1 > $t2.$c2 [delete: $del]";
}

$dbml = implode("\n", $out);

$rootFile = dirname(__DIR__) . '/schema.dbml';
$docsFile = __DIR__ . '/docs/schema.dbml';

file_put_contents($rootFile, $dbml);
file_put_contents($docsFile, $dbml);

echo "Successfully wrote DBML files:\n";
echo "1. $rootFile (" . strlen($dbml) . " bytes)\n";
echo "2. $docsFile (" . strlen($dbml) . " bytes)\n";
