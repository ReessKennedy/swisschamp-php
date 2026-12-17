<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class DatabaseWizard extends Wizard
{
    public function run(): bool
    {
        while (true) {
            echo "\nDatabases\n  1) Connect to PostgreSQL (SSH → Docker)\n  b) Back\n  0) Exit\n";
            $choice = $this->ask('Choose an option: ');
            if ($choice === null || $choice === '0') return false;
            if ($choice === 'b') return true;
            if ($choice !== '1') {
                echo "Please enter 1, b, or 0.\n";
                continue;
            }
            $this->connectPostgres();
        }
    }

    private function connectPostgres(): void
    {
        $profiles = ServerProfiles::load(ServerProfiles::defaultDirectory());
        if ($profiles === []) {
            echo "No PostgreSQL profiles are defined in postgres.toml.\n";
            return;
        }
        echo "\nWhich server?\n";
        foreach ($profiles as $index => $profile) {
            echo '  ' . ($index + 1) . ') ' . $profile['name'] . ' (' . $profile['ssh_user'] . '@' . $profile['host'] . ")\n";
        }
        echo "  b) Back\n";
        while (true) {
            $choice = $this->ask('Server number: ');
            if ($choice === null || $choice === '' || $choice === 'b') return;
            if (ctype_digit($choice) && isset($profiles[(int) $choice - 1])) break;
            echo "Choose a listed server number or b.\n";
        }
        $profile = $profiles[(int) $choice - 1];
        $script = __DIR__ . '/Postgres/postgres-connect.sh';
        $arguments = [
            '/bin/bash', $script, $profile['host'], $profile['ssh_user'],
            (string) $profile['ssh_port'], $profile['ssh_auth'], $profile['ssh_password'], $profile['identity_file'],
            $profile['postgres_container'], $profile['postgres_user'], $profile['postgres_database'],
        ];
        echo 'Connecting to ' . $profile['name'] . "...\n";
        $process = proc_open($arguments, [0 => ['file', '/dev/stdin', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the PostgreSQL connection script.');
        }
        $status = proc_close($process);
        if ($status !== 0) {
            echo 'Connection ended with status ' . $status . ".\n";
        }
    }
}
