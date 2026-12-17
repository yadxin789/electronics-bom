<?php

namespace ElectronicsBom\Support;

use Illuminate\Support\Facades\Gate;

/**
 * 组件层权限入口：写操作前统一走宿主的 Gate。
 * 包只定义能力（`bom.edit` / `bom.snapshot` / `bom.export` 等），用户与角色由宿主决定。
 */
trait AuthorizesBomActions
{
    protected function authorizeBom(string $ability = 'bom.edit'): void
    {
        if (Gate::denies($ability)) {
            abort(403, '没有 BOM 操作权限（'.$ability.'）。');
        }
    }
}
