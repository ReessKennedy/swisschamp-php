<?php
declare(strict_types=1);

use SwissChamp\Domain;
use SwissChamp\TraceRoute;
use SwissChamp\WhoisLookup;

function testNetwork(string $root, string $entry): void
{
    $fakeBin = $root . '/network-test-bin';
    mkdir($fakeBin);
    file_put_contents($fakeBin . '/whois', "#!/bin/sh\nprintf 'WHOIS:%s\\n' \"\$1\"\n");
    file_put_contents($fakeBin . '/traceroute', "#!/bin/sh\nprintf 'TRACE:%s\\n' \"\$1\"\n");
    chmod($fakeBin . '/whois', 0700);
    chmod($fakeBin . '/traceroute', 0700);
    $previousPath = getenv('PATH');
    putenv('PATH=' . $fakeBin . ':' . $previousPath);
    try {
        check(Domain::normalize('Example.COM.') === 'example.com', 'Domain normalization failed.');
        foreach (['', 'localhost', 'https://example.com', '-bad.example.com', '1.2.3.4'] as $invalid) {
            rejects(fn () => Domain::normalize($invalid), 'Accepted an invalid domain: ' . $invalid);
        }
        check(WhoisLookup::run('Example.COM') === "WHOIS:example.com\n", 'Whois operation failed.');
        check(TraceRoute::run('Sub.Example.COM') === "TRACE:sub.example.com\n", 'Traceroute operation failed.');

        $output = command([PHP_BINARY, $entry], $root, "4\n1\nExample.COM\n0\n");
        check(str_contains($output, "\nNetwork\n") && str_contains($output, 'WHOIS:example.com'),
            'Guided Whois lookup failed.');
        $output = command([PHP_BINARY, $entry], $root, "4\n2\nExample.COM\n0\n");
        check(str_contains($output, 'TRACE:example.com'), 'Guided traceroute failed.');
        $output = command([PHP_BINARY, $entry], $root, "4\n?\n2\nb\n1\n?\n2\nb\n\n0\n");
        check(str_contains($output, 'Network direct commands')
            && str_contains($output, 'Usage: champ network whois --domain NAME'),
            'Network contextual help failed.');

        check(command([PHP_BINARY, $entry, 'network', 'whois', '--domain', 'Example.COM'], $root)
            === "WHOIS:example.com\n", 'Direct Whois lookup failed.');
        check(command([PHP_BINARY, $entry, 'network', 'traceroute', '--domain', 'Example.COM'], $root)
            === "TRACE:example.com\n", 'Direct traceroute failed.');
        rejects(fn () => command([PHP_BINARY, $entry, 'network', 'whois', '--domain', 'https://example.com'], $root),
            'Direct Whois accepted a URL.');
        rejects(fn () => command([PHP_BINARY, $entry, 'network', 'traceroute'], $root),
            'Direct traceroute accepted a missing domain.');
    } finally {
        $previousPath === false ? putenv('PATH') : putenv('PATH=' . $previousPath);
    }
    echo "Network tests passed: domain validation, operations, menus, help, and direct commands.\n";
}
