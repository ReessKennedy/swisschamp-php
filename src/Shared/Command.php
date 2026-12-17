<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class Command
{
    /** @param list<string> $arguments @param array<string, string> $environment */
    public static function run(array $arguments, array $environment = []): string
    {
        // Files avoid pipe-buffer deadlocks during large clones and history rewrites.
        $output = tmpfile();
        $error = tmpfile();
        if ($output === false || $error === false) {
            throw new RuntimeException('Could not create command output files.');
        }
        try {
            $process = proc_open($arguments,
                [0 => ['file', '/dev/null', 'r'], 1 => $output, 2 => $error],
                $pipes, null, array_merge(getenv(), $environment));
            if (!is_resource($process)) {
                throw new RuntimeException('Could not start command: ' . $arguments[0]);
            }
            $status = proc_close($process);
            rewind($output);
            rewind($error);
            $stdout = stream_get_contents($output);
            $stderr = stream_get_contents($error);
            if ($status !== 0) {
                throw new RuntimeException(trim($stderr ?: $stdout) ?: 'Command failed: ' . $arguments[0]);
            }
            return $stdout;
        } finally {
            fclose($output);
            fclose($error);
        }
    }
}
