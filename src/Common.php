<?php

declare(strict_types=1);

final class Common
{
    public static function listen(string $ip, string $port): void
    {
        $socket = $ip . ':' . $port;
        $server = @stream_socket_server('tcp://' . $socket, $errno, $errstr);
        if ($server === false) {
            self::fail("failed to bind tcp://{$ip}:{$port}: {$errno} {$errstr}", 101);
        }

        while (true) {
            $client = @stream_socket_accept($server);
            if ($client === false) {
                // accept failure is fatal; no retry loop.
                self::fail("failed to accept connection", 101);
            }
            $peer = @stream_socket_get_name($client, true);
            if ($peer === false) {
                self::fail("failed to read peer address", 101);
            }
            self::writeStdout("[+] Connection from {$peer}\n");
            self::handle($client);
        }
    }

    /**
     * @param resource $stream
     */
    public static function handle($stream): void
    {
        if (!is_resource($stream)) {
            exit(0);
        }
        self::configureBinaryStream($stream);
        self::configureBinaryStream(STDIN);
        self::configureBinaryStream(STDOUT);

        self::relay([
            [STDIN, $stream],
            [$stream, STDOUT],
        ]);

        @fclose($stream);
    }

    /**
     * @param array<int, array{0:resource,1:resource}> $pairs
     */
    public static function relay(array $pairs): void
    {
        $active = [];
        foreach ($pairs as $index => $pair) {
            $read = $pair[0];
            $write = $pair[1];
            if (!is_resource($read) || !is_resource($write)) {
                continue;
            }
            self::configureBinaryStream($read);
            self::configureBinaryStream($write);
            @stream_set_blocking($read, false);
            $active[$index] = ['read' => $read, 'write' => $write, 'open' => true];
        }

        while (true) {
            $readStreams = [];
            $map = [];
            foreach ($active as $index => $state) {
                if (!$state['open']) {
                    continue;
                }
                $read = $state['read'];
                if (!is_resource($read)) {
                    $active[$index]['open'] = false;
                    continue;
                }
                $readStreams[] = $read;
                $map[(int) get_resource_id($read)] = $index;
            }

            if ($readStreams === []) {
                return;
            }

            $write = null;
            $except = null;
            $selected = @stream_select($readStreams, $write, $except, null);
            if ($selected === false) {
                exit(0);
            }

            foreach ($readStreams as $read) {
                $index = $map[(int) get_resource_id($read)] ?? null;
                if ($index === null || !isset($active[$index]) || !$active[$index]['open']) {
                    continue;
                }

                $chunk = @fread($read, 1024);
                if ($chunk === false) {
                    exit(0);
                }
                if ($chunk === '') {
                    if (@feof($read)) {
                        $active[$index]['open'] = false;
                        continue;
                    }
                    // No data available now; avoid a tight loop on edge streams.
                    usleep(1000);
                    continue;
                }

                $dest = $active[$index]['write'];
                if (!is_resource($dest)) {
                    exit(0);
                }

                self::writeAll($dest, $chunk);
            }
        }
    }

    /**
     * @param resource $stream
     */
    public static function writeAll($stream, string $data): void
    {
        $offset = 0;
        $length = strlen($data);
        while ($offset < $length) {
            $written = @fwrite($stream, substr($data, $offset));
            if ($written === false || $written === 0) {
                exit(0);
            }
            $offset += $written;
        }
        $flushed = @fflush($stream);
        if ($flushed === false) {
            self::fail("failed to flush stream", 101);
        }
    }

    /**
     * @param resource $stream
     */
    public static function configureBinaryStream($stream): void
    {
        if (!is_resource($stream)) {
            return;
        }
        if (function_exists('stream_set_read_buffer')) {
            @stream_set_read_buffer($stream, 0);
        }
        if (function_exists('stream_set_write_buffer')) {
            @stream_set_write_buffer($stream, 0);
        }
        @stream_set_chunk_size($stream, 1024);
    }

    public static function fail(string $message, int $code = 101): never
    {
        fwrite(STDERR, "rcat: {$message}\n");
        if (defined('HTTP_VERSION') && PHP_SAPI === 'cli') {
            fwrite(STDERR, "rcat: Error\n");
        }
        exit($code);
    }

    public static function writeStdout(string $text): void
    {
        $offset = 0;
        $length = strlen($text);
        while ($offset < $length) {
            $written = @fwrite(STDOUT, substr($text, $offset));
            if ($written === false || $written === 0) {
                self::fail("failed to write to stdout", 101);
            }
            $offset += $written;
        }
        $flushed = @fflush(STDOUT);
        if ($flushed === false) {
            self::fail("failed to flush stdout", 101);
        }
    }
}
