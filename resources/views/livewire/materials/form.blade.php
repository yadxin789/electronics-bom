<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>{{ $isEdit ? '编辑物料' : '新建物料' }}</h1>
            <p class="ebom-muted">料号由分类规则自动生成，生成后锁定；供应商信息与条码可在详情页继续维护。</p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.materials.index') }}">返回列表</a>
        </div>
    </div>

    @error('form')
        <div class="ebom-alert ebom-alert-danger">{{ $message }}</div>
    @enderror

    <form wire:submit="save" class="ebom-form">
        <section class="ebom-card">
            <h2 class="ebom-card-title">1. 基础信息</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>物料名称 <em>*</em></span>
                    <input type="text" wire:model="name" placeholder="如：贴片电阻 10K 1% 0402">
                    @error('name') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>

                <label class="ebom-field">
                    <span>品牌</span>
                    <select wire:model="brand_id">
                        <option value="">未指定</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ebom-field ebom-field-wide">
                    <span>规格描述</span>
                    <input type="text" wire:model="spec_text" placeholder="品牌 + 系列 + 关键参数 + 封装，如 Yageo RC0402FR-0710KL 10KΩ ±1% 1/16W">
                </label>

                <label class="ebom-field">
                    <span>封装 / 尺寸</span>
                    <input type="text" wire:model="package" placeholder="0402 / SOT-23 / M3×8 / 260×160×60">
                </label>

                <label class="ebom-field">
                    <span>单位 <em>*</em></span>
                    <input type="text" wire:model="unit" list="ebom-units">
                    <datalist id="ebom-units">
                        <option value="pcs"></option>
                        <option value="m"></option>
                        <option value="kg"></option>
                        <option value="套"></option>
                        <option value="卷"></option>
                        <option value="张"></option>
                    </datalist>
                    @error('unit') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
            </div>
        </section>

        <section class="ebom-card">
            <h2 class="ebom-card-title">2. 分类与料号</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>物料分类 <em>*</em></span>
                    <select wire:model.live="category_id">
                        <option value="">请选择分类…</option>
                        @foreach ($categories as $major)
                            <optgroup label="{{ $major->code }} {{ $major->name }}">
                                @foreach ($major->children as $middle)
                                    <option value="{{ $middle->id }}">{{ $middle->name }}</option>
                                    @foreach ($middle->children as $minor)
                                        <option value="{{ $minor->id }}">　{{ $middle->name }} / {{ $minor->name }}</option>
                                    @endforeach
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('category_id') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>

                <label class="ebom-field">
                    <span>料号</span>
                    @if ($isEdit)
                        <input type="text" value="{{ preg_replace('/^([A-Z]{2})(\d{2})(\d{2})(\d{6})$/', '$1-$2-$3-$4', $part_number) }}" disabled>
                        <small class="ebom-muted">料号已锁定，变更需作废后新建</small>
                    @else
                        <div class="ebom-inline">
                            <input type="text" wire:model="part_number" placeholder="留空自动生成">
                            <button type="button" class="ebom-btn" wire:click="previewCode">刷新预览</button>
                        </div>
                        <small class="ebom-muted">
                            @if ($codePreview)
                                按规则将分配：<strong class="ebom-mono">{{ $codePreview }}</strong>
                            @else
                                选择分类后显示下一个可用料号；留空即自动分配
                            @endif
                        </small>
                    @endif
                </label>
            </div>
        </section>

        <section class="ebom-card">
            <h2 class="ebom-card-title">3. 规格与合规</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>物料类型</span>
                    <select wire:model="material_type">
                        @foreach (\ElectronicsBom\Models\Material::TYPES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ebom-field">
                    <span>生命周期 <em>*</em></span>
                    <select wire:model="lifecycle">
                        <option value="sample">试样</option>
                        <option value="production">量产</option>
                        <option value="obsolete">停用</option>
                        <option value="discontinued">淘汰</option>
                    </select>
                </label>

                <label class="ebom-field">
                    <span>RoHS</span>
                    <select wire:model="rohs">
                        @foreach (\ElectronicsBom\Models\Material::COMPLIANCE as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ebom-field">
                    <span>REACH</span>
                    <select wire:model="reach">
                        @foreach (\ElectronicsBom\Models\Material::COMPLIANCE as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ebom-field">
                    <span>卤素</span>
                    <select wire:model="halogen">
                        @foreach (\ElectronicsBom\Models\Material::COMPLIANCE as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ebom-field">
                    <span>重量</span>
                    <div class="ebom-inline">
                        <input type="number" step="0.0001" wire:model="weight" placeholder="0.0000">
                        <input type="text" wire:model="weight_unit" class="ebom-input-short">
                    </div>
                </label>

                <label class="ebom-field ebom-field-check">
                    <input type="checkbox" wire:model="is_critical">
                    <span>关键件（影响安规/认证）</span>
                </label>
            </div>
        </section>

        <section class="ebom-card">
            <h2 class="ebom-card-title">4. 供应信息</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>主条码（可选）</span>
                    <input type="text" wire:model="barcode" placeholder="扫码枪可直接录入">
                    @error('barcode') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>

                <label class="ebom-field">
                    <span>条码类型</span>
                    <select wire:model="barcode_type">
                        <option value="code128">Code128</option>
                        <option value="ean13">EAN13</option>
                        <option value="upca">UPC-A</option>
                        <option value="qr">QR</option>
                        <option value="manufacturer">厂商自定义</option>
                    </select>
                </label>

                <label class="ebom-field">
                    <span>MOQ</span>
                    <input type="number" step="0.0001" wire:model="moq" placeholder="最小起订量">
                </label>

                <label class="ebom-field">
                    <span>采购周期（天）</span>
                    <input type="number" wire:model="lead_time_days" placeholder="如 7">
                    @error('lead_time_days') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
            </div>
        </section>

        <section class="ebom-card">
            <h2 class="ebom-card-title">5. 备注</h2>
            <textarea class="ebom-textarea" rows="3" wire:model="notes" placeholder="内部说明、替代关系提示等"></textarea>
        </section>

        <div class="ebom-form-actions">
            <a class="ebom-btn" href="{{ $isEdit ? route('ebom.materials.show', ['material' => $materialId]) : route('ebom.materials.index') }}">取消</a>
            <button type="submit" class="ebom-btn ebom-btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">保存物料</span>
                <span wire:loading wire:target="save">保存中…</span>
            </button>
        </div>
    </form>
</div>