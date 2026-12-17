<?php

namespace ElectronicsBom\Exports;

/**
 * 健康检查导出（D20）：把问题清单转换为可导出的二维数组。
 */
class HealthCheckExport
{
    /**
     * @return array<int, array<int, mixed>>
     */
    public function rows(array $issues): array
    {
        $rows = [['严重级别', '类别', '说明']];

        foreach ($issues as $issue) {
            $rows[] = [
                $issue['severity'] ?? '',
                $issue['category'] ?? '',
                $issue['message'] ?? '',
            ];
        }

        return $rows;
    }
}
