<?php
/**
 * One-Click Deployment Setup Script for MCS Network Backend
 * URL: https://admin.mcsnetwork.co.uk/setup.php?key=mcs2026
 */

$secretKey = 'mcs2026';

if (!isset($_GET['key']) || $_GET['key'] !== $secretKey) {
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>403 Forbidden</h2><p>Invalid or missing key.</p></div>');
}

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';

use Illuminate\Support\Facades\Artisan;
use Illuminate\Contracts\Console\Kernel;

$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$results = [];

function runCommand($command, $params = []) {
    try {
        $exitCode = Artisan::call($command, $params);
        $output = Artisan::output();
        return [
            'command' => $command . (empty($params) ? '' : ' ' . json_encode($params)),
            'status' => $exitCode === 0 ? 'SUCCESS' : 'FAILED',
            'output' => trim($output) ?: '(Completed with exit code ' . $exitCode . ')',
            'code' => $exitCode
        ];
    } catch (\Throwable $e) {
        return [
            'command' => $command . (empty($params) ? '' : ' ' . json_encode($params)),
            'status' => 'ERROR',
            'output' => $e->getMessage(),
            'code' => -1
        ];
    }
}

// 1. Run Migrations
$results[] = runCommand('migrate', ['--force' => true]);

// 2. Run Seeders
$results[] = runCommand('db:seed', ['--force' => true]);

// 3. Create Storage Symlink
$results[] = runCommand('storage:link');

// 4. Optimize Cache
$results[] = runCommand('optimize:clear');
$results[] = runCommand('optimize');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MCS Network — Deployment Setup</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; color: #f8fafc; padding: 40px 20px; }
        .container { max-width: 800px; margin: 0 auto; background: #1e293b; border-radius: 12px; padding: 32px; border: 1px solid #334155; }
        h1 { margin-top: 0; color: #38bdf8; font-size: 24px; }
        .step { margin-bottom: 24px; padding: 16px; border-radius: 8px; background: #0f172a; border-left: 4px solid #38bdf8; }
        .step.SUCCESS { border-left-color: #22c55e; }
        .step.ERROR { border-left-color: #ef4444; }
        .step-header { display: flex; justify-content: space-between; align-items: center; font-weight: 600; margin-bottom: 8px; }
        .badge { font-size: 12px; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
        .badge.SUCCESS { background: #14532d; color: #86efac; }
        .badge.ERROR { background: #7f1d1d; color: #fca5a5; }
        pre { background: #020617; padding: 12px; border-radius: 6px; overflow-x: auto; font-size: 13px; color: #cbd5e1; margin: 0; }
        .notice { background: #0284c7; color: white; padding: 16px; border-radius: 8px; margin-top: 24px; font-size: 14px; }
        .btn { display: inline-block; background: #22c55e; color: #022c22; font-weight: bold; padding: 12px 24px; border-radius: 6px; text-decoration: none; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>MCS Network — Backend Deployment Setup</h1>
        <p style="color:#94a3b8;">Automated database migration, seeding, and cache setup.</p>

        <?php foreach ($results as $res): ?>
            <div class="step <?= $res['status'] ?>">
                <div class="step-header">
                    <span>php artisan <?= htmlspecialchars($res['command']) ?></span>
                    <span class="badge <?= $res['status'] ?>"><?= $res['status'] ?></span>
                </div>
                <pre><?= htmlspecialchars($res['output']) ?></pre>
            </div>
        <?php endforeach; ?>

        <div class="notice">
            <strong>Important Security Notice:</strong> Setup is complete! Please delete <code>public/setup.php</code> from your server.
        </div>

        <p style="text-align: center;">
            <a href="/admin" class="btn">Go to Admin Dashboard</a>
        </p>
    </div>
</body>
</html>
