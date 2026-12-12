#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/src/Shared/Command.php';
require __DIR__ . '/src/Shared/FrontMatterDate.php';
require __DIR__ . '/src/Shared/GitRepository.php';
require __DIR__ . '/src/Features/Git/ExtractFolder/FolderExtraction.php';
require __DIR__ . '/src/Features/Git/MergeRepository/RepositoryMerge.php';
require __DIR__ . '/src/Features/Git/SearchHistory/HistorySearch.php';
require __DIR__ . '/src/Features/Git/RemoveHistoryText/HistoryRemoval.php';
require __DIR__ . '/src/Features/Git/GitCategory.php';
require __DIR__ . '/src/Features/FileDate/FileDateCategory.php';
require __DIR__ . '/src/Application/Cli.php';

exit((new GitHelper\Cli())->run());
