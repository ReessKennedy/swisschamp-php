<?php
declare(strict_types=1);

use SwissChamp\ServerProfiles;

function testDatabaseConnection(string $temp, string $entry): void
{
    $config = $temp . '/servers.json';
    file_put_contents($config, json_encode(['servers' => [[
        'name' => 'Test server', 'host' => 'example.com', 'ssh_user' => 'root',
        'postgres_container' => 'postgres', 'postgres_user' => 'postgres',
        'postgres_database' => 'postgres',
    ]]]));
    $profiles = ServerProfiles::load($config);
    check(count($profiles) === 1 && $profiles[0]['ssh_port'] === 22 && $profiles[0]['identity_file'] === '',
        'Server profile defaults failed.');

    file_put_contents($config, json_encode(['servers' => [[
        'name' => 'Bad server', 'host' => '-oProxyCommand=bad', 'ssh_user' => 'root',
        'postgres_container' => 'postgres', 'postgres_user' => 'postgres',
        'postgres_database' => 'postgres',
    ]]]));
    rejects(fn () => ServerProfiles::load($config), 'Accepted an SSH option as a host.');

    $fakeBin = $temp . '/fake-bin';
    mkdir($fakeBin);
    file_put_contents($fakeBin . '/ssh', "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");
    chmod($fakeBin . '/ssh', 0700);
    $script = dirname(__DIR__) . '/src/Features/Databases/Postgres/postgres-connect.sh';
    $previousPath = getenv('PATH');
    putenv('PATH=' . $fakeBin . ':' . $previousPath);
    try {
        $output = command(['/bin/bash', $script, 'example.com', 'root', '2222', '', 'db-container', 'admin', 'postgres'], $temp);
    } finally {
        putenv('PATH=' . $previousPath);
    }
    check(str_contains($output, "-p\n2222\n") && str_contains($output, "root@example.com\n")
        && str_contains($output, "docker exec -it 'db-container' 'psql' '-X' '-U' 'admin' '-d' 'postgres'"),
        'PostgreSQL connection script did not forward the selected server and database.');

    $output = command([PHP_BINARY, $entry], $temp, "3\nb\n0\n");
    check(str_contains($output, "\nDatabases\n") && str_contains($output, 'Connect to PostgreSQL'),
        'Database menu was not available.');
    echo "Database connection tests passed: profile validation, SSH argument forwarding, and menu.\n";
}
