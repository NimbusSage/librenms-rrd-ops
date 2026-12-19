<?php

return [
    'storage_driver' => 'rrdcached',
    'rrdcached_address' => null,
    'rrd_directory' => null,
    'local_rrd_path' => null,
    'ssh_host' => null,
    'ssh_port' => 22,
    'ssh_user' => null,
    'ssh_key_path' => null,
    'stale_after_days' => 7,
    'discovery_timeout' => 30,
    'destructive_actions_enabled' => false,
];
