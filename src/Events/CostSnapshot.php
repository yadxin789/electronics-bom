<?php

namespace ElectronicsBom\Events;

class CostSnapshot
{
    public function __construct(
        public readonly int $projectId,
        public readonly int $snapshotId,
        public readonly string $version,
    ) {
    }
}
