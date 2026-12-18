<?php
declare(strict_types=1);

use SwissChamp\ServerProfiles;

function testDatabaseConnection(string $temp, string $entry): void
{
    file_put_contents($temp . '/servers.toml', "[servers.test]\nhost = \"example.com\"\nssh_user = \"root\"\nauth = \"password\"\n");
    file_put_contents($temp . '/postgres.toml', "[connections.test]\nserver = \"test\"\ncontainer = \"postgres\"\nuser = \"postgres\"\ndatabase = \"postgres\"\n");
    $profiles = ServerProfiles::load($temp);
    check(count($profiles) === 1 && $profiles[0]['name'] === 'test' && $profiles[0]['ssh_port'] === 22 && $profiles[0]['identity_file'] === '',
        'Server profile defaults failed.');

    file_put_contents($temp . '/servers.toml', "[servers.test]\nhost = \"-oProxyCommand=bad\"\nssh_user = \"root\"\n");
    rejects(fn () => ServerProfiles::load($temp), 'Accepted an SSH option as a host.');
    file_put_contents($temp . '/servers.toml', "[servers.test]\nhost = \"example.com\"\nssh_user = \"root\"\n");

    $fakeBin = $temp . '/fake-bin';
    mkdir($fakeBin);
    file_put_contents($fakeBin . '/ssh', "#!/bin/sh\nprintf '%s\\n' \"\$@\"\n");
    chmod($fakeBin . '/ssh', 0700);
    $script = dirname(__DIR__) . '/src/Features/Databases/Postgres/postgres-connect.sh';
    $previousPath = getenv('PATH');
    putenv('PATH=' . $fakeBin . ':' . $previousPath);
    try {
        $output = command(['/bin/bash', $script, 'example.com', 'root', '2222', 'password', '', '', 'db-container', 'admin', 'postgres'], $temp);
    } finally {
        putenv('PATH=' . $previousPath);
    }
    check(str_contains($output, "-p\n2222\n") && str_contains($output, "root@example.com\n")
        && str_contains($output, "docker exec -it 'db-container' 'psql' '-X' '-U' 'admin' '-d' 'postgres'"),
        'PostgreSQL connection script did not forward the selected server and database.');

    file_put_contents($fakeBin . '/sshpass', "#!/bin/sh\nprintf 'SSHPASS=%s ARGS=%s\\n' \"\$SSHPASS\" \"\$*\"\n");
    chmod($fakeBin . '/sshpass', 0700);
    putenv('PATH=' . $fakeBin . ':' . $previousPath);
    try {
        $output = command(['/bin/bash', $script, 'example.com', 'root', '2222', 'password_file', 'temporary-secret', '', 'db-container', 'admin', 'postgres'], $temp);
    } finally {
        putenv('PATH=' . $previousPath);
    }
    check(str_contains($output, 'SSHPASS=temporary-secret') && str_contains($output, 'root@example.com'),
        'Plaintext password mode did not pass the password to sshpass.');

    $previousConfig = getenv('CHAMP_CONFIG_DIR');
    putenv('CHAMP_CONFIG_DIR=' . $temp);
    putenv('PATH=' . $fakeBin . ':' . $previousPath);
    try {
        $output = command([PHP_BINARY, $entry], $temp, "2\nb\n0\n");
        $direct = command([PHP_BINARY, $entry, 'database', 'connect-postgres', '--profile', 'test'], $temp);
    } finally {
        $previousConfig === false ? putenv('CHAMP_CONFIG_DIR') : putenv('CHAMP_CONFIG_DIR=' . $previousConfig);
        putenv('PATH=' . $previousPath);
    }
    check(str_contains($output, "\nDatabases\n") && str_contains($output, 'Connect to PostgreSQL'),
        'Database menu was not available.');
    check(str_contains($direct, 'Connecting to test') && str_contains($direct, 'example.com'),
        'Direct PostgreSQL command failed.');
    echo "Database connection tests passed: profile validation, SSH argument forwarding, and menu.\n";
}
