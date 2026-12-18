<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class PostgresConnection
{
    /** @param array<string, mixed> $profile */
    public static function connect(array $profile): int
    {
        $arguments = [
            '/bin/bash', __DIR__ . '/postgres-connect.sh', $profile['host'], $profile['ssh_user'],
            (string) $profile['ssh_port'], $profile['ssh_auth'], $profile['ssh_password'], $profile['identity_file'],
            $profile['postgres_container'], $profile['postgres_user'], $profile['postgres_database'],
        ];
        $process = proc_open($arguments, [0 => ['file', '/dev/stdin', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the PostgreSQL connection script.');
        }
        return proc_close($process);
    }
}
