<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomProject;
use LogicException;

/**
 * 验证状态（D07）：BOM 变化后失效，人工验证后方可发布。
 */
class BomValidationService
{
    public function __construct(
        protected BomChecksumService $checksum,
    ) {
    }

    public function markStale(BomProject $project): void
    {
        $project->withoutEvents(function () use ($project): void {
            $project->validated = false;
            $project->checksum = $this->checksum->compute($project);
            $project->save();
        });
    }

    public function validate(BomProject $project): bool
    {
        $current = $this->checksum->compute($project);

        if ($current !== $project->checksum) {
            $this->markStale($project);

            return false;
        }

        $project->withoutEvents(function () use ($project): void {
            $project->validated = true;
            $project->save();
        });

        return true;
    }

    public function assertCanPublish(BomProject $project): void
    {
        if (! $project->validated || $project->checksum !== $this->checksum->compute($project)) {
            throw new LogicException('BOM 尚未验证或已变更，请重新验证后再发布。');
        }
    }
}
