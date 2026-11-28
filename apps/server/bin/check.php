<?php

declare(strict_types=1);

$root = dirname(__DIR__);
foreach (['app', 'bootstrap', 'config', 'database', 'routes', 'public', 'tests'] as $directory) {
    $dirPath = $root . '/' . $directory;
    if (!is_dir($dirPath)) {
        continue;
    }
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dirPath, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($files as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $process = proc_open([PHP_BINARY, '-l', $file->getPathname()], [STDIN, STDOUT, STDERR], $pipes, $root);
        if (!is_resource($process) || proc_close($process) !== 0) {
            exit(1);
        }
    }
}

echo "✓ All PHP files in apps/server passed syntax lint check.\n";
