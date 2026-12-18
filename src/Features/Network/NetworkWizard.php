<?php
declare(strict_types=1);

namespace SwissChamp;

use Throwable;

final class NetworkWizard extends Wizard
{
    public function run(): bool
    {
        $this->helpCategory = 'network';
        while (true) {
            echo NetworkCategory::menu();
            $choice = $this->ask('Choose a network command: ');
            if ($choice === null || $choice === '0') {
                return false;
            }
            if ($choice === 'b') {
                return true;
            }
            if (!array_key_exists($choice, NetworkCategory::commands())) {
                echo "Please enter 1, 2, b, or 0.\n";
                continue;
            }
            $this->helpCommand = $choice === '1' ? 'whois' : 'traceroute';
            try {
                $domain = $this->ask('Domain name (blank to cancel): ');
                if ($domain === null || $domain === '') {
                    continue;
                }
                echo $choice === '1' ? WhoisLookup::run($domain) : TraceRoute::run($domain);
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            } finally {
                $this->helpCommand = null;
            }
        }
    }
}
