<?php

namespace ElectronicsBom\Services;

use InvalidArgumentException;
use TCPDF2DBarcode;
use TCPDFBarcode;

/**
 * 标签条码渲染（T602）：复用 TCPDF 内置的 Code128 / QR 编码器输出矢量 SVG，
 * 打印不糊、扫码枪可识别，且不引入新的第三方依赖。
 */
class BarcodeService
{
    /** 支持的符号体系 → 内部标识。 */
    public const TYPES = [
        'code128' => 'C128',
        'qr' => 'QRCODE,H',
    ];

    /** @var array<string,string> 同进程内避免重复编码（同一标签页几十个物料） */
    protected array $cache = [];

    /**
     * @param  array{module?: float, height?: float, color?: string}  $options
     */
    public function svg(string $type, string $value, array $options = []): string
    {
        $type = strtolower($type);
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException('条码内容不能为空。');
        }

        if (! isset(self::TYPES[$type])) {
            throw new InvalidArgumentException("不支持的条码类型：{$type}（可用 code128 / qr）。");
        }

        $color = $options['color'] ?? 'black';
        $cacheKey = $type.'|'.$value.'|'.json_encode($options);

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        if ($type === 'code128') {
            $barcode = new TCPDFBarcode($value, self::TYPES[$type]);
            $svg = $barcode->getBarcodeSVGcode($options['module'] ?? 1, $options['height'] ?? 30, $color);
        } else {
            $barcode = new TCPDF2DBarcode($value, self::TYPES[$type]);
            $svg = $barcode->getBarcodeSVGcode($options['module'] ?? 3, $options['module'] ?? 3, $color);
        }

        return $this->cache[$cacheKey] = $this->stripDoctype($svg);
    }

    /**
     * 内联到 HTML 时去掉 XML 声明与 DOCTYPE，避免破坏宿主页面结构。
     */
    protected function stripDoctype(string $svg): string
    {
        $svg = preg_replace('/<\?xml[^>]*\?>/', '', $svg) ?? $svg;
        $svg = preg_replace('/<!DOCTYPE[^>]*>/', '', $svg) ?? $svg;

        return trim($svg);
    }

    /** 物料标签用的条码内容：优先厂商条码，其次料号。 */
    public function payloadFor(\ElectronicsBom\Models\Material $material): string
    {
        $barcode = $material->barcodes()->where('is_primary', true)->value('value')
            ?: $material->barcodes()->value('value');

        return (string) ($barcode ?: $material->part_number);
    }
}