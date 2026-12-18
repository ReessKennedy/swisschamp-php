<?php
declare(strict_types=1);

// The class map keeps loading explicit while feature folders remain independent.
spl_autoload_register(static function (string $class): void {
    $prefix = 'SwissChamp\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $files = [
        'Cli' => 'Application/Cli.php',
        'DirectCli' => 'Application/DirectCli.php',
        'CommandCatalog' => 'Application/CommandCatalog.php',
        'HelpMenu' => 'Application/HelpMenu.php',
        'Wizard' => 'Application/Wizard.php',
        'Command' => 'Shared/Command.php',
        'FrontMatterDate' => 'Shared/FrontMatterDate.php',
        'GitRepository' => 'Features/Git/GitRepository.php',
        'FilesCategory' => 'Features/Files/FilesCategory.php',
        'FilesWizard' => 'Features/Files/FilesWizard.php',
        'FileCreation' => 'Features/Files/CreateFile/FileCreation.php',
        'GitCategory' => 'Features/Git/GitCategory.php',
        'GitWizard' => 'Features/Git/GitWizard.php',
        'DatabaseWizard' => 'Features/Databases/DatabaseWizard.php',
        'PostgresConnection' => 'Features/Databases/Postgres/PostgresConnection.php',
        'ServerProfiles' => 'Shared/ServerProfiles.php',
        'Toml' => 'Shared/Toml.php',
        'FolderExtraction' => 'Features/Git/ExtractFolder/FolderExtraction.php',
        'RepositoryMerge' => 'Features/Git/MergeRepository/RepositoryMerge.php',
        'HistorySearch' => 'Features/Git/SearchHistory/HistorySearch.php',
        'HistoryRemoval' => 'Features/Git/RemoveHistoryText/HistoryRemoval.php',
    ];
    $name = substr($class, strlen($prefix));
    if (isset($files[$name])) {
        require __DIR__ . '/../' . $files[$name];
    }
});
