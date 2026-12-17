<?php

namespace ElectronicsBom\Services;

use Illuminate\Support\Facades\Http;

/**
 * 许可（D18）：按宿主实例/站点服务端校验，无离线缓存。
 */
class LicenseService
{
    /**
     * @return array{ok: bool, reason: string}
     */
    public function verify(): array
    {
        $endpoint = config('electronics-bom.license.endpoint');
        $key = config('electronics-bom.license.key');

        if (! $endpoint || ! $key) {
            return ['ok' => false, 'reason' => '未配置许可端点或密钥。'];
        }

        try {
            $response = Http::timeout(5)->post($endpoint, [
                'license_key' => $key,
                'instance' => config('app.url'),
            ]);

            if ($response->successful() && ($response->json('valid') === true)) {
                return ['ok' => true, 'reason' => '已授权'];
            }

            return ['ok' => false, 'reason' => (string) ($response->json('reason') ?: '许可校验未通过。')];
        } catch (\Throwable $exception) {
            return ['ok' => false, 'reason' => '许可服务不可达：'.$exception->getMessage()];
        }
    }
}
