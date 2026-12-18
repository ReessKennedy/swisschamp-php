<?php
declare(strict_types=1);

namespace SwissChamp;

use Throwable;

final class ServersWizard extends Wizard
{
    public function run(): bool
    {
        $this->helpCategory = 'servers';
        while (true) {
            echo ServersCategory::menu();
            $choice = $this->ask('Choose a server command: ');
            if ($choice === null || $choice === '0') return false;
            if ($choice === 'b') return true;
            if ($choice !== '1') {
                echo "Please enter 1, b, or 0.\n";
                continue;
            }
            $this->helpCommand = 'connect';
            try {
                $this->connect();
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            } finally {
                $this->helpCommand = null;
            }
        }
    }

    private function connect(): void
    {
        $servers = ServerProfiles::loadServers(ServerProfiles::defaultDirectory());
        if ($servers === []) {
            echo "No servers are defined in servers.toml.\n";
            return;
        }
        $keys = array_keys($servers);
        echo "\nConfigured servers\n";
        foreach ($keys as $index => $key) {
            $profile = $servers[$key];
            echo '  ' . ($index + 1) . ') ' . $profile['name'] . ' [' . $key . '] ('
                . $profile['ssh_user'] . '@' . $profile['host'] . ")\n";
        }
        echo "  b) Back\n";
        while (true) {
            $choice = $this->ask('Server number: ');
            if ($choice === null || $choice === '' || $choice === 'b') return;
            if (ctype_digit($choice) && isset($keys[(int) $choice - 1])) break;
            echo "Choose a listed server number or b.\n";
        }
        $profile = $servers[$keys[(int) $choice - 1]];
        echo 'Connecting to ' . $profile['name'] . "...\n";
        $status = ServerConnection::connect($profile);
        if ($status !== 0) {
            echo 'Connection ended with status ' . $status . ".\n";
        }
    }
}
