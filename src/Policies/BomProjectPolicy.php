<?php

namespace ElectronicsBom\Policies;

use ElectronicsBom\Models\BomProject;

/**
 * BOM 工程权限：用户与角色来自宿主，本类只定义能力。
 */
class BomProjectPolicy
{
    public function view($user, BomProject $project): bool
    {
        return $user !== null;
    }

    public function create($user): bool
    {
        return $user !== null;
    }

    public function update($user, BomProject $project): bool
    {
        return $user !== null && ! $project->isReadOnly();
    }

    public function delete($user, BomProject $project): bool
    {
        return $user !== null && ! $project->isReadOnly();
    }

    public function snapshot($user, BomProject $project): bool
    {
        return $user !== null;
    }

    public function export($user, BomProject $project): bool
    {
        return $user !== null;
    }
}
