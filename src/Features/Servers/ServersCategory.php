<?php
declare(strict_types=1);

namespace SwissChamp;

final class ServersCategory
{
    public static function menu(): string
    {
        return "\nServers\n  1) Connect to a configured server\n  b) Back\n  ?) Help\n  0) Exit\n";
    }
}
