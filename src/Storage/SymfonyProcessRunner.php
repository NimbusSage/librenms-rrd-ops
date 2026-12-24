<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class SymfonyProcessRunner implements CommandRunner
{
    public function run(array $argv, int $timeoutSeconds = 30): CommandResult
    {
        $process = new Process($argv, timeout: $timeoutSeconds);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new StorageException("The command did not finish within $timeoutSeconds seconds");
        }

        return new CommandResult($process->getExitCode() ?? -1, $process->getOutput(), $process->getErrorOutput());
    }
}
