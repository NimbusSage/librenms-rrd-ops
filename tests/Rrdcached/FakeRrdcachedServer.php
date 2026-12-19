<?php

namespace NimbusSage\LibrenmsRrdOps\Tests\Rrdcached;

/**
 * A tiny rrdcached stand-in for tests. It forks a child that accepts one
 * connection, records every received line and answers with the queued
 * responses in order.
 */
final class FakeRrdcachedServer
{
    /** @var list<string> */
    private array $received = [];

    private function __construct(
        public readonly string $address,
        private readonly int $pid,
        private readonly string $receivedFile,
    ) {
    }

    /**
     * @param  list<string>  $responses  raw protocol responses, one per command
     */
    public static function start(array $responses, bool $respond = true, int $connections = 1): self
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);

        if ($server === false) {
            throw new \RuntimeException("Cannot start fake server: $errstr");
        }

        $address = stream_socket_get_name($server, false);
        $receivedFile = (string) tempnam(sys_get_temp_dir(), 'rrdcached-fake-');
        $pid = pcntl_fork();

        if ($pid === -1) {
            throw new \RuntimeException('Cannot fork the fake server');
        }

        if ($pid === 0) {
            for ($i = 0; $i < $connections; $i++) {
                $client = stream_socket_accept($server, 5);

                if ($client === false) {
                    break;
                }

                while (($line = fgets($client)) !== false) {
                    file_put_contents($receivedFile, rtrim($line, "\r\n") . "\n", FILE_APPEND);

                    if (! $respond) {
                        sleep(3);

                        break;
                    }

                    $response = array_shift($responses) ?? "0 Ok\n";
                    fwrite($client, $response);
                }

                fclose($client);
            }

            fclose($server);
            exit(0);
        }

        fclose($server);

        return new self($address, $pid, $receivedFile);
    }

    /**
     * Wait for the child to finish and return the lines it received.
     *
     * @return list<string>
     */
    public function received(): array
    {
        if ($this->received === []) {
            pcntl_waitpid($this->pid, $status);
            $lines = file($this->receivedFile, FILE_IGNORE_NEW_LINES);
            $this->received = $lines === false ? [] : $lines;
            @unlink($this->receivedFile);
        }

        return $this->received;
    }
}
