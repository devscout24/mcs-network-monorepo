<?php

/**
 * MCS Network - DBML Generator for dbdiagram.io
 * Extracts live schema and relations from MySQL 9.5 (mcs_network_db).
 */

$pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=mcs_network_db", "root", "root123");

// 1. Get all tables
$stmt = $pdo->query("
    SELECT TABLE_NAME, TABLE_COMMENT 
    FROM information_schema.TABLES 
    WHERE TABLE_SCHEMA = 'mcs_network_db' 
      AND TABLE_TYPE = 'BASE TABLE'
    ORDER BY TABLE_NAME
");
$tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ignore framework-internal tables for diagram clarity, or include them at the bottom
$ignoreTables = ['migrations', 'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'sessions'];

// 2. Get all columns
$stmtCols = $pdo->query("
    SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT
    FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA = 'mcs_network_db'
    ORDER BY TABLE_NAME, ORDINAL_POSITION
");
$colsByTable = [];
while ($row = $stmtCols->fetch(PDO::FETCH_ASSOC)) {
    $colsByTable[$row['TABLE_NAME']][] = $row;
}

// 3. Get all foreign keys
$stmtFK = $pdo->query("
    SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
    FROM information_schema.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = 'mcs_network_db' AND REFERENCED_TABLE_NAME IS NOT NULL
");
$fks = $stmtFK->fetchAll(PDO::FETCH_ASSOC);

$out = [];
$out[] = "// ============================================================================";
$out[] = "// MCS Network — Database Architecture Schema (DBML for dbdiagram.io)";
$out[] = "// Generated from MySQL 9.5 (mcs_network_db)";
$out[] = "// Copy and paste this complete code directly into https://dbdiagram.io";
$out[] = "// ============================================================================\n";

$out[] = "Project MCS_Network {";
$out[] = "  database_type: 'MySQL'";
$out[] = "  Note: '''";
$out[] = "    # MCS Network Database Architecture";
$out[] = "    UK Mobile Caravan & Motorhome Servicing Marketplace.";
$out[] = "    Full relational schema powering Customer Bookings, Engineer Operations,";
$out[] = "    Inspection Checklists, Financial Ledgers, and Super Admin Management.";
$out[] = "  '''";
$out[] = "}\n";

foreach ($tables as $t) {
    $tblName = $t['TABLE_NAME'];
    if (in_array($tblName, $ignoreTables)) {
        continue;
    }

    $out[] = "// Table: $tblName";
    $out[] = "Table $tblName {";

    $cols = $colsByTable[$tblName] ?? [];
    foreach ($cols as $c) {
        $name = $c['COLUMN_NAME'];
        $type = $c['COLUMN_TYPE'];
        $attrs = [];

        if ($c['COLUMN_KEY'] === 'PRI') {
            $attrs[] = 'pk';
        }
        if (str_contains($c['EXTRA'], 'auto_increment')) {
            $attrs[] = 'increment';
        }
        if ($c['COLUMN_KEY'] === 'UNI') {
            $attrs[] = 'unique';
        }
        if ($c['IS_NULLABLE'] === 'NO' && $c['COLUMN_KEY'] !== 'PRI') {
            $attrs[] = 'not null';
        }
        if ($c['COLUMN_DEFAULT'] !== null) {
            $default = $c['COLUMN_DEFAULT'];
            if (is_numeric($default)) {
                $attrs[] = "default: $default";
            } elseif ($default === 'CURRENT_TIMESTAMP') {
                $attrs[] = "default: `now()`";
            } else {
                $attrs[] = "default: '$default'";
            }
        }
        if (!empty($c['COLUMN_COMMENT'])) {
            $attrs[] = "note: '" . addslashes($c['COLUMN_COMMENT']) . "'";
        }

        $attrStr = !empty($attrs) ? ' [' . implode(', ', $attrs) . ']' : '';
        $out[] = "  $name $type$attrStr";
    }

    $out[] = "}\n";
}

// Logical Relationships (Foreign Keys)
$out[] = "// ============================================================================";
$out[] = "// Relationships & Foreign Keys";
$out[] = "// ============================================================================\n";

foreach ($fks as $fk) {
    $t1 = $fk['TABLE_NAME'];
    $c1 = $fk['COLUMN_NAME'];
    $t2 = $fk['REFERENCED_TABLE_NAME'];
    $c2 = $fk['REFERENCED_COLUMN_NAME'];

    if (in_array($t1, $ignoreTables) || in_array($t2, $ignoreTables)) {
        continue;
    }

    // Determine cardinality: one-to-one or one-to-many
    $symbol = '>';
    if ($t1 === 'engineers' && $c1 === 'user_id') {
        $symbol = '-'; // 1-to-1
    }
    if ($t1 === 'service_jobs' && $c1 === 'booking_id') {
        $symbol = '-'; // 1-to-1
    }
    if ($t1 === 'vehicles' && $c1 === 'booking_id') {
        $symbol = '-'; // 1-to-1
    }
    if ($t1 === 'reviews' && $c1 === 'job_id') {
        $symbol = '-'; // 1-to-1
    }

    $out[] = "Ref: $t1.$c1 $symbol $t2.$c2";
}

// Logical TableGroups for dbdiagram.io visual canvas organization
$out[] = "\n// ============================================================================";
$out[] = "// Visual Table Groups for dbdiagram.io canvas";
$out[] = "// ============================================================================\n";

$out[] = "TableGroup Users_and_Authentication {";
$out[] = "  users";
$out[] = "  password_reset_tokens";
$out[] = "  personal_access_tokens";
$out[] = "}\n";

$out[] = "TableGroup Engineer_Portal_and_Roster {";
$out[] = "  engineers";
$out[] = "  engineer_schedules";
$out[] = "  engineer_applications";
$out[] = "  payment_methods";
$out[] = "  earnings";
$out[] = "  payout_requests";
$out[] = "}\n";

$out[] = "TableGroup Bookings_and_Job_Lifecycle {";
$out[] = "  bookings";
$out[] = "  booking_items";
$out[] = "  vehicles";
$out[] = "  service_jobs";
$out[] = "  job_checklist_responses";
$out[] = "  job_photos";
$out[] = "}\n";

$out[] = "TableGroup Services_and_Templates {";
$out[] = "  services";
$out[] = "  service_checklists";
$out[] = "}\n";

$out[] = "TableGroup Marketing_CMS_and_Feedback {";
$out[] = "  articles";
$out[] = "  article_categories";
$out[] = "  contact_messages";
$out[] = "  subscribers";
$out[] = "  site_settings";
$out[] = "  reviews";
$out[] = "}\n";

$dbmlCode = implode("\n", $out);

$docsPath = __DIR__ . '/docs/schema.dbml';
$rootPath = dirname(__DIR__) . '/schema.dbml';

file_put_contents($docsPath, $dbmlCode);
file_put_contents($rootPath, $dbmlCode);

echo "Successfully generated DBML files:\n";
echo "1. $docsPath (" . strlen($dbmlCode) . " bytes)\n";
echo "2. $rootPath (" . strlen($dbmlCode) . " bytes)\n";
