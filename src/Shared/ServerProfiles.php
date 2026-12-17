<?php
declare(strict_types=1);

namespace SwissChamp;

use JsonException;
use RuntimeException;

final class ServerProfiles
{
    /** @return list<array{name: string, host: string, ssh_user: string, ssh_port: int, identity_file: string, postgres_container: string, postgres_user: string, postgres_database: string}> */
    public static function load(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('No server profiles found. Copy config.example.json to config.local.json and edit it.');
        }
        try {
            $config = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('Invalid server profile JSON: ' . $error->getMessage(), 0, $error);
        }
        if (!is_array($config) || !isset($config['servers']) || !is_array($config['servers']) || !array_is_list($config['servers'])) {
            throw new RuntimeException('config.local.json must contain a servers list.');
        }
        $profiles = [];
        foreach ($config['servers'] as $index => $server) {
            if (!is_array($server)) {
                throw new RuntimeException('Server profile ' . ($index + 1) . ' must be an object.');
            }
            foreach (['name', 'host', 'ssh_user', 'postgres_container', 'postgres_user', 'postgres_database'] as $field) {
                if (!isset($server[$field]) || !is_string($server[$field]) || trim($server[$field]) === '') {
                    throw new RuntimeException('Server profile ' . ($index + 1) . ' needs ' . $field . '.');
                }
            }
            foreach (['host', 'ssh_user', 'postgres_container', 'postgres_user', 'postgres_database'] as $field) {
                if (!preg_match('/^[A-Za-z0-9_.:-]+$/D', $server[$field]) || str_starts_with($server[$field], '-')) {
                    throw new RuntimeException('Invalid ' . $field . ' in server profile ' . ($index + 1) . '.');
                }
            }
            $port = $server['ssh_port'] ?? 22;
            if (!is_int($port) || $port < 1 || $port > 65535) {
                throw new RuntimeException('Invalid ssh_port in server profile ' . ($index + 1) . '.');
            }
            $identity = $server['identity_file'] ?? '';
            if (!is_string($identity)) {
                throw new RuntimeException('Invalid identity_file in server profile ' . ($index + 1) . '.');
            }
            if (str_starts_with($identity, '~/')) {
                $home = getenv('HOME');
                if (!$home) {
                    throw new RuntimeException('HOME is unavailable for the SSH identity path.');
                }
                $identity = $home . substr($identity, 1);
            }
            if ($identity !== '' && !is_file($identity)) {
                throw new RuntimeException('SSH identity file not found for server profile ' . ($index + 1) . '.');
            }
            $profiles[] = [
                'name' => $server['name'], 'host' => $server['host'],
                'ssh_user' => $server['ssh_user'], 'ssh_port' => $port,
                'identity_file' => $identity,
                'postgres_container' => $server['postgres_container'],
                'postgres_user' => $server['postgres_user'],
                'postgres_database' => $server['postgres_database'],
            ];
        }
        return $profiles;
    }
}
