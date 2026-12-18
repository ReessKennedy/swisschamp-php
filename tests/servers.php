<?php
declare(strict_types=1);

use SwissChamp\ServerConnection;
use SwissChamp\ServerProfiles;

function testServerConnection(string $root, string $entry): void
{
    file_put_contents($root . '/servers.toml', "[servers.alpha]\nname = \"Alpha Server\"\nhost = \"example.com\"\nssh_user = \"admin\"\nssh_port = 2222\nauth = \"password\"\n");
    $servers = ServerProfiles::loadServers($root);
    check(count($servers) === 1 && $servers['alpha']['name'] === 'Alpha Server'
        && $servers['alpha']['ssh_port'] === 2222, 'Standalone server profiles failed to load.');

    $fakeBin = $root . '/server-test-bin';
    mkdir($fakeBin);
    file_put_contents($fakeBin . '/ssh', "#!/bin/sh\nprintf 'SSH:%s\\n' \"\$@\"\n");
    chmod($fakeBin . '/ssh', 0700);
    $previousPath = getenv('PATH');
    $previousConfig = getenv('CHAMP_CONFIG_DIR');
    putenv('PATH=' . $fakeBin . ':' . $previousPath);
    putenv('CHAMP_CONFIG_DIR=' . $root);
    try {
        $script = dirname(__DIR__) . '/src/Features/Servers/Connect/server-connect.sh';
        $output = command(['/bin/bash', $script, 'example.com', 'admin', '2222', 'password', '', ''], $root);
        check(str_contains($output, "SSH:-p\nSSH:2222\n") && str_contains($output, "SSH:admin@example.com\n"),
            'Server SSH script did not forward the configured target.');
        $identity = $root . '/test-identity';
        file_put_contents($identity, 'test key');
        $keyOutput = command(['/bin/bash', $script, 'example.com', 'admin', '2222', 'key', '', $identity], $root);
        check(str_contains($keyOutput, "SSH:-i\nSSH:$identity\n")
            && str_contains($keyOutput, "SSH:IdentitiesOnly=yes\n"), 'Key authentication options were not forwarded.');
        check(ServerConnection::connect($servers['alpha']) === 0, 'Callable server operation failed.');

        $output = command([PHP_BINARY, $entry], $root, "5\n1\n1\n0\n");
        check(str_contains($output, "\nServers\n") && str_contains($output, 'Alpha Server [alpha]')
            && str_contains($output, 'SSH:admin@example.com'), 'Guided server connection failed.');
        $output = command([PHP_BINARY, $entry, 'servers', 'connect', '--server', 'alpha'], $root);
        check(str_contains($output, 'Connecting to Alpha Server') && str_contains($output, 'SSH:admin@example.com'),
            'Direct server connection failed.');
        rejects(fn () => command([PHP_BINARY, $entry, 'servers', 'connect', '--server', 'missing'], $root),
            'Unknown server key was accepted.');
        $output = command([PHP_BINARY, $entry, 'help', 'servers'], $root);
        check(str_contains($output, 'champ servers connect --server NAME'), 'Server command help is missing.');
    } finally {
        $previousPath === false ? putenv('PATH') : putenv('PATH=' . $previousPath);
        $previousConfig === false ? putenv('CHAMP_CONFIG_DIR') : putenv('CHAMP_CONFIG_DIR=' . $previousConfig);
    }
    echo "Server tests passed: standalone profiles, shared SSH operation, menu, direct command, and help.\n";
}
