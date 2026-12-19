<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

interface CommandRunner
{
    /**
     * @param  list<string>  $argv
     */
    public function run(array $argv, int $timeoutSeconds = 30): CommandResult;
}
