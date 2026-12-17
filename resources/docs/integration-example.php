<?php

/*
 * 宿主 ERP/MES/PM  integration example (F04).
 * 放到宿主的 AppServiceProvider::boot() 中按需启用。
 */

use ElectronicsBom\Events\BomReleased;
use ElectronicsBom\Events\CostSnapshot;
use ElectronicsBom\Events\EcnEffective;
use Illuminate\Support\Facades\Event;

Event::listen(BomReleased::class, function (BomReleased $event): void {
    // 载荷只含 ID 与版本号；宿主据此更新自身单据引用
    // logger()->info('BOM 已发布', ['project' => $event->projectId, 'snapshot' => $event->snapshotId, 'version' => $event->version]);
});

Event::listen(EcnEffective::class, function (EcnEffective $event): void {
    // 宿主按 ECN 生效版本处理在途 / 在制
});

Event::listen(CostSnapshot::class, function (CostSnapshot $event): void {
    // 宿主按版本锁定成本快照
});
