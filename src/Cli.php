<?php

declare(strict_types=1);

final class CliCommand
{
    /**
     * @param array<int, string> $args
     */
    public function __construct(
        public string $name,
        public array $args,
    ) {
    }
}

final class Cli
{
    private const NAME = 'pcat';
    private const VERSION = '0.1';
    private const TOP_HELP = "pcat 0.1\n"
        . "xct (@xct_de)\n"
        . "simple nc clone\n"
        . "\n"
        . "USAGE:\n"
        . "    pcat [SUBCOMMAND]\n"
        . "\n"
        . "OPTIONS:\n"
        . "    -h, --help       Print help information\n"
        . "    -V, --version    Print version information\n"
        . "\n"
        . "SUBCOMMANDS:\n"
        . "    connect    \n"
        . "    help       Print this message or the help of the given subcommand(s)\n"
        . "    listen     \n";

    private const CONNECT_HELP = "pcat-connect 0.1\n"
        . "\n"
        . "USAGE:\n"
        . "    pcat connect <ip> <port>\n"
        . "\n"
        . "ARGS:\n"
        . "    <ip>    \n"
        . "    <port>  \n"
        . "\n"
        . "OPTIONS:\n"
        . "    -h, --help       Print help information\n"
        . "    -V, --version    Print version information\n";

    private const LISTEN_HELP = "pcat-listen 0.1\n"
        . "\n"
        . "USAGE:\n"
        . "    pcat listen <ip> <port>\n"
        . "\n"
        . "ARGS:\n"
        . "    <ip>    \n"
        . "    <port>  \n"
        . "\n"
        . "OPTIONS:\n"
        . "    -h, --help       Print help information\n"
        . "    -V, --version    Print version information\n";

    /**
     * @param array<int, string> $argv
     */
    public static function parse(array $argv): ?CliCommand
    {
        $args = array_slice($argv, 1);
        if ($args === []) {
            return null;
        }

        $first = $args[0];
        if ($first === '-h' || $first === '--help') {
            self::writeStdout(self::TOP_HELP);
            exit(0);
        }
        if ($first === '-V' || $first === '--version') {
            self::writeStdout(self::NAME . ' ' . self::VERSION . "\n");
            exit(0);
        }

        if ($first === 'help') {
            if (count($args) === 1) {
                self::writeStdout(self::TOP_HELP);
                exit(0);
            }
            if (count($args) === 2) {
                $target = $args[1];
                if ($target === 'connect') {
                    self::writeStdout(self::CONNECT_HELP);
                    exit(0);
                }
                if ($target === 'listen') {
                    self::writeStdout(self::LISTEN_HELP);
                    exit(0);
                }
                if ($target === 'help') {
                    self::writeStdout(self::TOP_HELP);
                    exit(0);
                }
                self::usageError("The subcommand '{$target}' wasn't recognized");
            }
            self::usageError(self::unexpectedArgument($args[2]));
        }

        if ($first === 'connect' || $first === 'listen') {
            $rest = array_slice($args, 1);
            foreach ($rest as $arg) {
                if ($arg === '--') {
                    break;
                }
                if ($arg === '-h' || $arg === '--help') {
                    self::writeStdout($first === 'connect' ? self::CONNECT_HELP : self::LISTEN_HELP);
                    exit(0);
                }
                if ($arg === '-V' || $arg === '--version') {
                    self::writeStdout(self::NAME . '-' . $first . ' ' . self::VERSION . "\n");
                    exit(0);
                }
            }

            $positionals = [];
            $afterDelimiter = false;
            foreach ($rest as $arg) {
                if (!$afterDelimiter && $arg === '--') {
                    $afterDelimiter = true;
                    continue;
                }
                if (!$afterDelimiter && str_starts_with($arg, '-')) {
                    self::usageError(self::unexpectedArgument($arg), self::subcommandUsage($first));
                }
                $positionals[] = $arg;
            }

            if (count($positionals) < 2) {
                $missing = [];
                if (count($positionals) === 0) {
                    $missing[] = '<ip>';
                }
                $missing[] = '<port>';
                self::usageError(
                    "The following required arguments were not provided:\n    " . implode("\n    ", $missing),
                    self::subcommandUsage($first)
                );
            }
            if (count($positionals) > 2) {
                self::usageError(self::unexpectedArgument($positionals[2]), self::subcommandUsage($first));
            }

            return new CliCommand($first, $positionals);
        }

        if (str_starts_with($first, '-')) {
            self::usageError(self::unexpectedArgument($first));
        }

        $suggestion = self::suggestSubcommand($first);
        if ($suggestion !== null) {
            self::usageError(
                "The subcommand '{$first}' wasn't recognized\n\n\tDid you mean {$suggestion}?\n\n"
                . "If you believe you received this message in error, try re-running with 'pcat -- {$first}'"
            );
        }
        self::usageError(self::unexpectedArgument($first));
    }

    public static function printTopHelp(): void
    {
        self::writeStdout(self::TOP_HELP);
    }

    private static function unexpectedArgument(string $arg): string
    {
        $message = "Found argument '{$arg}' which wasn't expected, or isn't valid in this context";
        if (str_starts_with($arg, '-')) {
            $message .= "\n\n\tIf you tried to supply `{$arg}` as a value rather than a flag, use `-- {$arg}`";
        }
        return $message;
    }

    private static function subcommandUsage(string $name): string
    {
        return 'pcat ' . $name . ' <ip> <port>';
    }

    private static function suggestSubcommand(string $input): ?string
    {
        $best = null;
        $distance = 3;
        foreach (['connect', 'help', 'listen'] as $candidate) {
            $candidateDistance = levenshtein($input, $candidate);
            if ($candidateDistance < $distance) {
                $best = $candidate;
                $distance = $candidateDistance;
            }
        }
        return $distance <= 2 ? $best : null;
    }

    private static function usageError(string $message, string $usage = 'pcat [SUBCOMMAND]'): never
    {
        self::writeStderr(
            "error: {$message}\n\nUSAGE:\n    {$usage}\n\nFor more information try --help\n"
        );
        exit(2);
    }

    private static function writeStdout(string $text): void
    {
        $offset = 0;
        $length = strlen($text);
        while ($offset < $length) {
            $written = @fwrite(STDOUT, substr($text, $offset));
            if ($written === false || $written === 0) {
                Common::fail("failed to write to stdout", 101);
            }
            $offset += $written;
        }
        $flushed = @fflush(STDOUT);
        if ($flushed === false) {
            Common::fail("failed to flush stdout", 101);
        }
    }

    private static function writeStderr(string $text): void
    {
        fwrite(STDERR, $text);
        fflush(STDERR);
    }
}
