<?php
declare(strict_types=1);

namespace SwissChamp;

use DateTimeZone;
use Throwable;

final class Cli extends Wizard
{
    public function run(): int
    {
        // Use the machine's local timezone unless the caller explicitly supplies TZ.
        $zone = getenv('TZ');
        if ($zone !== false && $zone !== '') {
            try {
                date_default_timezone_set((new DateTimeZone($zone))->getName());
            } catch (Throwable) {
                fwrite(STDERR, "Invalid TZ environment variable.\n");
                return 1;
            }
        } else {
            $local = @readlink('/etc/localtime');
            if ($local !== false && str_contains($local, 'zoneinfo/')) {
                date_default_timezone_set(explode('zoneinfo/', $local, 2)[1]);
            }
        }

        while (true) {
            echo "\nSwiss Champ\n  1) Git\n  2) File dates\n  0) Exit\n";
            $choice = $this->ask('Choose an option: ');
            if ($choice === null || $choice === '0') {
                return 0;
            }
            if (!in_array($choice, ['1', '2'], true)) {
                echo "Please enter 1, 2, or 0.\n";
                continue;
            }
            try {
                $continue = $choice === '1' ? (new GitWizard())->run() : (new FileDateWizard())->run();
                if (!$continue) {
                    return 0;
                }
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            }
        }
    }
}
