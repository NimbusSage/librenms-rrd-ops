<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

final readonly class SshStorageAdapter implements StorageAdapter
{
    public function __construct(
        private CommandRunner $runner,
        private SshTarget $target,
        private string $root,
    ) {
    }

    public function root(): string
    {
        return rtrim($this->root, '/');
    }

    public function exists(string $path): bool
    {
        $result = $this->runner->run($this->argv('test -d -- ' . escapeshellarg($this->remote($path))));

        return match ($result->exitCode) {
            0 => true,
            1 => false,
            default => throw new StorageException($this->failure($result)),
        };
    }

    public function size(string $path): int
    {
        $result = $this->run('du -sb -- ' . escapeshellarg($this->remote($path)));
        $fields = preg_split('/\s+/', trim($result->stdout)) ?: [];

        return isset($fields[0]) && is_numeric($fields[0]) ? (int) $fields[0] : 0;
    }

    public function modifiedAt(string $path): ?int
    {
        $result = $this->run(
            'find -- ' . escapeshellarg($this->remote($path)) . " -type f -printf '%T@\\n' | sort -n | tail -1"
        );
        $value = trim($result->stdout);

        return is_numeric($value) ? (int) $value : null;
    }

    public function listDirectories(string $path): array
    {
        $root = $this->remote($path);
        $result = $this->run(
            'find -- ' . escapeshellarg($root) . " -mindepth 1 -maxdepth 1 -type d -printf '%f\\n'"
        );

        $directories = [];

        foreach (explode("\n", trim($result->stdout)) as $name) {
            if ($name !== '') {
                $directories[] = rtrim($root, '/') . '/' . $name;
            }
        }

        sort($directories);

        return $directories;
    }

    public function diskUsage(string $path): array
    {
        $result = $this->run('df -PB1 -- ' . escapeshellarg($this->remote($path)) . ' | tail -1');
        $fields = preg_split('/\s+/', trim($result->stdout)) ?: [];

        if (count($fields) < 4) {
            throw new StorageException('Cannot parse df output: ' . $result->stdout);
        }

        $total = (int) $fields[1];
        $used = (int) $fields[2];
        $free = (int) $fields[3];

        return ['total' => $total, 'used' => $used, 'free' => $free];
    }

    public function makeDirectory(string $path): void
    {
        $path = $this->remote($path);
        $this->run($this->guard($path) . 'mkdir -p -- ' . escapeshellarg($path));
    }

    public function move(string $from, string $to): void
    {
        $from = $this->remote($from);
        $to = $this->remote($to);

        // -T refuses to move inside an existing directory; the test guards the race.
        $this->run($this->guard($from) . $this->guard($to)
            . 'test ! -e -- ' . escapeshellarg($to) . ' && mv -T -- ' . escapeshellarg($from) . ' ' . escapeshellarg($to));
    }

    public function delete(string $path): void
    {
        $path = $this->remote($path);
        $this->run($this->guard($path) . 'rm -rf -- ' . escapeshellarg($path));
    }

    /**
     * Refuse to act when a path resolves outside the storage root, even through
     * a symlink on the remote host.
     */
    private function guard(string $path): string
    {
        $root = escapeshellarg($this->root());
        $target = escapeshellarg($path);

        return 'p="$(readlink -m -- ' . $target . ')"; r="$(readlink -m -- ' . $root . ')"; '
            . 'case "$p" in "$r"|"$r"/*) ;; *) echo "path escapes the storage root" >&2; exit 4;; esac; ';
    }

    private function run(string $remoteCommand): CommandResult
    {
        $result = $this->runner->run($this->argv($remoteCommand));

        if (! $result->successful()) {
            throw new StorageException($this->failure($result));
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function argv(string $remoteCommand): array
    {
        return [
            'ssh',
            '-o', 'BatchMode=yes',
            '-o', 'StrictHostKeyChecking=yes',
            '-i', $this->target->keyPath,
            '-p', (string) $this->target->port,
            $this->target->user . '@' . $this->target->host,
            '--',
            $remoteCommand,
        ];
    }

    private function remote(string $path): string
    {
        return SafePath::resolve($this->root, $path);
    }

    private function failure(CommandResult $result): string
    {
        $stderr = trim($result->stderr);

        return $stderr !== '' ? $stderr : "SSH command failed with exit code {$result->exitCode}";
    }
}
