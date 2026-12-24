<?php

namespace NimbusSage\LibrenmsRrdOps\Rrdcached;

/**
 * Minimal client for the rrdcached line protocol.
 *
 * Every call opens one connection, sends one command and closes. The daemon
 * is the only source of truth; nothing is cached here.
 */
final class RrdcachedClient
{
    public function __construct(
        private readonly string $address,
        private readonly float $timeoutSeconds = 2.0,
    ) {
    }

    public function ping(): bool
    {
        $this->send('PING');

        return true;
    }

    /**
     * @return array<string, int>
     */
    public function stats(): array
    {
        $stats = [];

        foreach ($this->send('STATS')->lines as $line) {
            $parts = explode(':', $line, 2);

            if (count($parts) === 2 && is_numeric(trim($parts[1]))) {
                $stats[trim($parts[0])] = (int) trim($parts[1]);
            }
        }

        return $stats;
    }

    /**
     * @return list<array{values: int, file: string}>
     */
    public function queue(): array
    {
        $queue = [];

        foreach ($this->send('QUEUE')->lines as $line) {
            if (preg_match('/^(\d+)\s+(.+)$/', $line, $matches)) {
                $queue[] = ['values' => (int) $matches[1], 'file' => $matches[2]];
            }
        }

        return $queue;
    }

    /**
     * @return list<string>
     */
    public function pending(string $file): array
    {
        return $this->send('PENDING', [$file])->lines;
    }

    public function flush(string $file): void
    {
        $this->send('FLUSH', [$file]);
    }

    public function flushAll(): void
    {
        $this->send('FLUSHALL');
    }

    public function forget(string $file): void
    {
        $this->send('FORGET', [$file]);
    }

    public function suspend(string $file): void
    {
        $this->send('SUSPEND', [$file]);
    }

    public function resume(string $file): void
    {
        $this->send('RESUME', [$file]);
    }

    /**
     * @return list<string>
     */
    public function listRecursive(string $path): array
    {
        return $this->send('LIST', ['RECURSIVE', $path])->lines;
    }

    /**
     * Every RRD file in a directory, as paths the other commands accept.
     *
     * rrdcached lists names relative to the directory it was asked for, and only
     * takes paths without a leading slash as relative to its base directory.
     *
     * @return list<string>
     */
    public function rrdFiles(string $directory): array
    {
        $directory = trim($directory, '/');
        $files = [];

        foreach ($this->listRecursive('/' . $directory) as $name) {
            if (str_ends_with($name, '.rrd')) {
                $files[] = $directory . '/' . $name;
            }
        }

        return $files;
    }

    /**
     * @return array<string, string>
     */
    public function info(string $file): array
    {
        $info = [];

        foreach ($this->send('INFO', [$file])->lines as $line) {
            if (preg_match('/^I([^ ]+) I[^ ]+ I(.*)$/', $line, $matches)) {
                $info[$matches[1]] = $matches[2];
            } elseif (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $info[trim($key)] = trim($value);
            }
        }

        return $info;
    }

    public function first(string $file): ?int
    {
        return $this->timestamp('FIRST', $file);
    }

    public function last(string $file): ?int
    {
        return $this->timestamp('LAST', $file);
    }

    private function timestamp(string $command, string $file): ?int
    {
        try {
            $response = $this->send($command, [$file]);
        } catch (RrdcachedDaemonException) {
            return null;
        }

        $value = is_numeric($response->message) ? $response->message : ($response->lines[0] ?? null);

        return $value !== null && is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  list<string>  $arguments
     */
    private function send(string $command, array $arguments = []): RrdcachedResponse
    {
        foreach ($arguments as $argument) {
            $this->assertSafe($argument);
        }

        $line = trim($command . ($arguments === [] ? '' : ' ' . implode(' ', $arguments)));
        $socket = $this->connect();

        try {
            if (fwrite($socket, $line . "\n") === false) {
                throw new RrdcachedException('Could not write to rrdcached');
            }

            $status = fgets($socket);

            if ($status === false) {
                $timedOut = (bool) (stream_get_meta_data($socket)['timed_out']);

                throw new RrdcachedException($timedOut
                    ? "rrdcached at {$this->address} did not answer in time"
                    : 'rrdcached closed the connection');
            }

            if (! preg_match('/^(-?\d+)(?:\s+(.*))?$/', rtrim($status, "\r\n"), $matches)) {
                throw new RrdcachedException("Unexpected rrdcached response: $status");
            }

            $code = (int) $matches[1];
            $message = $matches[2] ?? '';
            $lines = [];

            for ($i = 0; $i < $code; $i++) {
                $line = fgets($socket);

                if ($line === false) {
                    throw new RrdcachedException('rrdcached closed the connection mid-response');
                }

                $lines[] = rtrim($line, "\r\n");
            }

            $response = new RrdcachedResponse($code, $message, $lines);

            if (! $response->ok()) {
                throw new RrdcachedDaemonException($message === '' ? 'rrdcached reported an error' : $message);
            }

            return $response;
        } finally {
            fclose($socket);
        }
    }

    /**
     * @return resource
     */
    private function connect()
    {
        $target = $this->target();
        set_error_handler(fn (): bool => true);

        try {
            $socket = stream_socket_client($target, $errno, $errstr, $this->timeoutSeconds);
        } finally {
            restore_error_handler();
        }

        if ($socket === false) {
            throw new RrdcachedException("Cannot connect to rrdcached at {$this->address}: $errstr");
        }

        stream_set_timeout(
            $socket,
            (int) $this->timeoutSeconds,
            (int) round(fmod($this->timeoutSeconds, 1.0) * 1_000_000),
        );

        return $socket;
    }

    private function target(): string
    {
        $address = trim($this->address);

        if ($address === '') {
            throw new RrdcachedException('No rrdcached address configured');
        }

        if (str_starts_with($address, 'unix:')) {
            $path = substr($address, 5);

            return 'unix://' . (str_starts_with($path, '/') ? $path : '/' . $path);
        }

        if (str_starts_with($address, 'tcp://')) {
            return $address;
        }

        return str_contains($address, ':') ? "tcp://{$address}" : "tcp://{$address}:42217";
    }

    private function assertSafe(string $argument): void
    {
        if (preg_match('/[\s\0]/', $argument)) {
            throw new RrdcachedException('rrdcached arguments must not contain whitespace or NUL bytes');
        }
    }
}
