<?php

namespace ElectronicsBom\Events;

class EcnEffective
{
    public function __construct(
        public readonly int $ecnId,
        public readonly int $projectId,
        public readonly string $version,
    ) {
    }
}
