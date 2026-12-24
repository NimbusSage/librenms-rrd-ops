<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

final readonly class StoredDirectory
{
    /**
     * @param  int  $modifiedAt  time of the newest file in the tree, or the directory's own time when it holds no files
     * @param  int  $bytes  total size of the files in the tree
     */
    public function __construct(
        public string $path,
        public int $modifiedAt,
        public int $bytes,
    ) {
    }
}
