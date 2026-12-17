<?php

namespace ElectronicsBom\Support;

use ElectronicsBom\Services\LicenseService;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * 许可守卫（F08）：未授权时按配置降级为只读或拒绝写操作。
 */
class LicenseGuard
{
    public function __construct(
        protected LicenseService $license,
    ) {
    }

    public function readOnly(): bool
    {
        return ! $this->license->verify()['ok'];
    }

    public function enforceWrite(): void
    {
        if ($this->readOnly()) {
            throw new AccessDeniedHttpException('许可未生效，当前为只读模式。');
        }
    }
}
