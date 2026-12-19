<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

use NimbusSage\LibrenmsRrdOps\Settings\SettingsData;

final class StorageManager
{
    public function for(SettingsData $settings): StorageAdapter
    {
        return match ($settings->storageDriver) {
            'local' => new LocalStorageAdapter($this->root($settings)),
            'ssh' => new SshStorageAdapter(
                new SymfonyProcessRunner(),
                new SshTarget(
                    $settings->sshHost ?? throw new StorageException('No SSH host configured'),
                    $settings->sshPort,
                    $settings->sshUser ?? throw new StorageException('No SSH user configured'),
                    $settings->sshKeyPath ?? throw new StorageException('No SSH key path configured'),
                ),
                $this->root($settings),
            ),
            default => throw new StorageException('File operations need a local or SSH storage driver'),
        };
    }

    private function root(SettingsData $settings): string
    {
        $root = $settings->localRrdPath ?? $settings->rrdDirectory;

        if ($root === '') {
            throw new StorageException('No RRD path configured');
        }

        return $root;
    }
}
