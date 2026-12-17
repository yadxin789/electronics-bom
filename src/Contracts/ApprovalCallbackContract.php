<?php

namespace ElectronicsBom\Contracts;

/**
 * 宿主审批结果回推契约（F06）。
 */
interface ApprovalCallbackContract
{
    public function onApproved(int $ecnId, ?int $approverId, ?string $note): void;

    public function onRejected(int $ecnId, ?int $approverId, ?string $note): void;
}
