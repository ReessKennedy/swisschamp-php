<?php
declare(strict_types=1);

namespace SwissChamp;

use DateTimeZone;
use Throwable;

final class Cli extends Wizard
{
    public function run(): int
    {
        while (true) {
            echo "\nSwiss Champ\n  1) Git\n  2) File dates\n  3) Databases\n  ?) Direct command help\n  0) Exit\n";
            $choice = $this->ask('Choose an option: ');
            if ($choice === null || $choice === '0') {
                return 0;
            }
            if (!in_array($choice, ['1', '2', '3'], true)) {
                echo "Please enter 1, 2, 3, or 0.\n";
                continue;
            }
            try {
                $continue = match ($choice) {
                    '1' => (new GitWizard())->run(),
                    '2' => (new FileDateWizard())->run(),
                    '3' => (new DatabaseWizard())->run(),
                };
                if (!$continue) {
                    return 0;
                }
            } catch (Throwable $error) {
                fwrite(STDERR, 'Error: ' . $error->getMessage() . "\n");
            }
        }
    }

    public static function configureTimezone(): void
    {
        // Use the machine's local timezone unless the caller explicitly supplies TZ.
        $zone = getenv('TZ');
        if ($zone !== false && $zone !== '') {
            try {
                date_default_timezone_set((new DateTimeZone($zone))->getName());
            } catch (Throwable) {
                throw new \RuntimeException('Invalid TZ environment variable.');
            }
        } else {
            $local = @readlink('/etc/localtime');
            if ($local !== false && str_contains($local, 'zoneinfo/')) {
                date_default_timezone_set(explode('zoneinfo/', $local, 2)[1]);
            }
        }
    }
}
