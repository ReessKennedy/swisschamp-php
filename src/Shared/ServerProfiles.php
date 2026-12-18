<?php
declare(strict_types=1);

namespace SwissChamp;

use RuntimeException;

final class ServerProfiles
{
    /** @return array<string, array{name: string, host: string, ssh_user: string, ssh_port: int, identity_file: string, ssh_auth: string, ssh_password: string}> */
    public static function loadServers(string $directory): array
    {
        $servers = self::read($directory . '/servers.toml', 'servers');
        $profiles = [];
        foreach ($servers as $key => $server) {
            if (!is_array($server)) {
                throw new RuntimeException("Server $key must be a table.");
            }
            foreach (['host', 'ssh_user'] as $field) {
                if (!is_string($server[$field] ?? null) || trim($server[$field]) === ''
                    || !preg_match('/^[A-Za-z0-9_.:-]+$/D', $server[$field])
                    || str_starts_with($server[$field], '-')) {
                    throw new RuntimeException("Invalid $field in server $key.");
                }
            }
            $port = $server['ssh_port'] ?? 22;
            if (!is_int($port) || $port < 1 || $port > 65535) {
                throw new RuntimeException("Invalid ssh_port in server $key.");
            }
            $identity = $server['identity_file'] ?? '';
            if (!is_string($identity)) {
                throw new RuntimeException("Invalid identity_file in server $key.");
            }
            $auth = $server['auth'] ?? ($identity === '' ? 'password' : 'key');
            if (!is_string($auth) || !in_array($auth, ['key', 'password', 'password_file'], true)) {
                throw new RuntimeException("Server $key auth must be key, password, or password_file.");
            }
            if ($auth === 'key' && $identity === '') {
                throw new RuntimeException("Server $key uses key auth but has no identity_file.");
            }
            $password = $server['password'] ?? '';
            if (!is_string($password)) {
                throw new RuntimeException("Server $key password must be a string.");
            }
            if ($auth === 'password_file' && $password === '') {
                throw new RuntimeException("Server $key password_file auth needs password.");
            }
            if (str_starts_with($identity, '~/')) {
                $home = getenv('HOME');
                if (!$home) {
                    throw new RuntimeException('HOME is unavailable for the SSH identity path.');
                }
                $identity = $home . substr($identity, 1);
            }
            if ($auth === 'key' && !is_file($identity)) {
                throw new RuntimeException("SSH identity file not found for server $key.");
            }
            $name = $server['name'] ?? (string) $key;
            if (!is_string($name) || trim($name) === '') {
                throw new RuntimeException("Invalid name in server $key.");
            }
            $profiles[(string) $key] = [
                'name' => $name,
                'host' => $server['host'],
                'ssh_user' => $server['ssh_user'],
                'ssh_port' => $port,
                'identity_file' => $identity,
                'ssh_auth' => $auth,
                'ssh_password' => $password,
            ];
        }
        return $profiles;
    }

    /** @return list<array{name: string, host: string, ssh_user: string, ssh_port: int, identity_file: string, ssh_auth: string, ssh_password: string, postgres_container: string, postgres_user: string, postgres_database: string}> */
    public static function load(string $directory): array
    {
        $servers = self::loadServers($directory);
        $connections = self::read($directory . '/postgres.toml', 'connections');
        $profiles = [];
        foreach ($connections as $name => $connection) {
            if (!is_array($connection) || !is_string($connection['server'] ?? null)) {
                throw new RuntimeException("PostgreSQL profile $name must specify a server.");
            }
            $serverName = $connection['server'];
            $server = $servers[$serverName] ?? null;
            if ($server === null) {
                throw new RuntimeException("PostgreSQL profile $name references unknown server $serverName.");
            }
            foreach (['container', 'user', 'database'] as $field) {
                if (!is_string($connection[$field] ?? null) || trim($connection[$field]) === ''
                    || !preg_match('/^[A-Za-z0-9_.:-]+$/D', $connection[$field])
                    || str_starts_with($connection[$field], '-')) {
                    throw new RuntimeException("Invalid $field in PostgreSQL profile $name.");
                }
            }
            $profiles[] = [
                ...$server,
                'name' => is_string($connection['name'] ?? null) ? $connection['name'] : (string) $name,
                'postgres_container' => $connection['container'],
                'postgres_user' => $connection['user'],
                'postgres_database' => $connection['database'],
            ];
        }
        return $profiles;
    }

    public static function defaultDirectory(): string
    {
        $configured = getenv('CHAMP_CONFIG_DIR');
        if ($configured !== false && $configured !== '') return rtrim($configured, '/');
        $home = getenv('HOME');
        if ($home === false || $home === '') throw new RuntimeException('HOME is unavailable. Set CHAMP_CONFIG_DIR.');
        return $home . '/.config/champ';
    }

    /** @return array<string, mixed> */
    private static function read(string $path, string $root): array
    {
        if (!is_file($path)) throw new RuntimeException("Missing $path. Copy the example TOML files into " . self::defaultDirectory() . '.');
        $parsed = Toml::parse((string) file_get_contents($path), basename($path));
        if (!isset($parsed[$root]) || !is_array($parsed[$root])) throw new RuntimeException("$path must define [$root.*] tables.");
        return $parsed[$root];
    }
}
