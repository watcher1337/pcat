<?php

declare(strict_types=1);

final class App
{
    /**
     * @param array<int, string> $argv
     */
    public static function main(array $argv): int
    {
        $command = Cli::parse($argv);
        if ($command instanceof CliCommand) {
            $ip = $command->args[0];
            $port = $command->args[1];
            if ($command->name === 'listen') {
                Common::writeStdout("Listening on {$ip}:{$port}\n");
                Common::listen($ip, $port);
                return 0;
            }

            if ($command->name === 'connect') {
                Common::writeStdout("Connecting to {$ip}:{$port}\n");
                self::connect($ip, $port);
                return 0;
            }

            Cli::printTopHelp();
            return 0;
        }

        $script = $argv[0] ?? 'rcat';
        $name = basename($script);
        if (str_ends_with($name, '.php')) {
            $name = substr($name, 0, -4);
        }

        if (str_contains($name, '_')) {
            $parts = explode('_', $name);
            if (count($parts) === 3) {
                $ip = $parts[1];
                $port = strtok($parts[2], '.');
                if ($port === false) {
                    $port = '';
                }
                self::connect($ip, $port);
                return 0;
            }
        }

        Cli::printTopHelp();
        return 0;
    }

    public static function connect(string $ip, string $port): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            WindowsConnector::connect($ip, $port);
            return;
        }

        LinuxConnector::connect($ip, $port);
    }
}
