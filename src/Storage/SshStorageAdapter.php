<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

final readonly class SshStorageAdapter implements StorageAdapter
{
    /**
     * Turns find's lines (type/depth/time/size/path) into one time/size/name line per top directory.
     */
    private const SUMMARIZE = <<<'AWK'
        $1 == "d" && $2 == 1 { own[$5] = $3 }
        $1 == "f" && $2 > 1 { bytes[$5] += $4; if ($3 + 0 > newest[$5] + 0) newest[$5] = $3 }
        $1 == "exit" { status = $2 }
        END {
            for (name in own) printf "%.0f/%.0f/%s\n", int((name in newest) ? newest[name] : own[name]), bytes[name], name
            exit status
        }
        AWK;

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
        $result = $this->runner->run($this->argv('test -d ' . escapeshellarg($this->remote($path))));

        return match ($result->exitCode) {
            0 => true,
            1 => false,
            default => throw new StorageException($this->failure($result)),
        };
    }

    public function directories(string $path, array $except = []): array
    {
        $root = $this->remote($path);
        $skip = implode(' -o ', array_map(
            fn (string $name): string => '-path ' . escapeshellarg('./' . $name),
            ['.*', ...$except],
        ));

        // One pass over the whole tree: a connection per device takes minutes on a large network.
        $result = $this->run('cd -- ' . escapeshellarg($root) . ' && { '
            . 'find . -ignore_readdir_race -mindepth 1 \\( ' . $skip . ' \\) -prune'
            . " -o \\( -type f -o -type d \\) -printf '%y/%d/%T@/%s/%P\\n'; echo \"exit/$?\"; }"
            . ' | awk -F/ ' . escapeshellarg(self::SUMMARIZE));

        $directories = [];

        foreach (explode("\n", trim($result->stdout)) as $line) {
            $fields = explode('/', $line, 3);

            if (count($fields) === 3) {
                $directories[] = new StoredDirectory(rtrim($root, '/') . '/' . $fields[2], (int) $fields[0], (int) $fields[1]);
            }
        }

        usort($directories, fn (StoredDirectory $a, StoredDirectory $b): int => strcmp($a->path, $b->path));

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
            . 'test ! -e ' . escapeshellarg($to) . ' && mv -T -- ' . escapeshellarg($from) . ' ' . escapeshellarg($to));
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
            '-o', 'ConnectTimeout=10',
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
