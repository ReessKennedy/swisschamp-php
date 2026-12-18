#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/src/Application/bootstrap.php';

try {
    SwissChamp\Cli::configureTimezone();
} catch (Throwable $error) {
    fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
    exit(1);
}

exit(count($argv) > 1
    ? (new SwissChamp\DirectCli())->run(array_slice($argv, 1))
    : (new SwissChamp\Cli())->run());
