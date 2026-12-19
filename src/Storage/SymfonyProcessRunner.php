<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

use Symfony\Component\Process\Process;

final class SymfonyProcessRunner implements CommandRunner
{
    public function run(array $argv, int $timeoutSeconds = 30): CommandResult
    {
        $process = new Process($argv, timeout: $timeoutSeconds);
        $process->run();

        return new CommandResult($process->getExitCode() ?? -1, $process->getOutput(), $process->getErrorOutput());
    }
}
