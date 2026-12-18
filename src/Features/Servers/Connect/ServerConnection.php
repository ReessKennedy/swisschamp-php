<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class ServerConnection
{
    /** @param array{name: string, host: string, ssh_user: string, ssh_port: int, identity_file: string, ssh_auth: string, ssh_password: string} $profile */
    public static function connect(array $profile): int
    {
        $arguments = [
            '/bin/bash', __DIR__ . '/server-connect.sh', $profile['host'], $profile['ssh_user'],
            (string) $profile['ssh_port'], $profile['ssh_auth'], $profile['ssh_password'], $profile['identity_file'],
        ];
        $process = proc_open($arguments, [0 => ['file', '/dev/stdin', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the SSH connection script.');
        }
        return proc_close($process);
    }
}
