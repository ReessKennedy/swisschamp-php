#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/src/Command.php';
require __DIR__ . '/src/GitRepository.php';
require __DIR__ . '/src/FolderExtraction.php';
require __DIR__ . '/src/RepositoryMerge.php';
require __DIR__ . '/src/HistorySearch.php';
require __DIR__ . '/src/HistoryRemoval.php';
require __DIR__ . '/src/Cli.php';

exit((new GitHelper\Cli())->run());
