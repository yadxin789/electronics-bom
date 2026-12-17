<?php

namespace ElectronicsBom\Events;

class BomReleased
{
    public function __construct(
        public readonly int $projectId,
        public readonly int $snapshotId,
        public readonly string $version,
    ) {
    }
}
