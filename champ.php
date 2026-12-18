#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/src/Application/bootstrap.php';

exit((new SwissChamp\Cli())->run());
