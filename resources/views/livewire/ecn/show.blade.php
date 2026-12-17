<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <p class="ebom-breadcrumb">
                <a href="{{ route('ebom.ecn.index') }}">变更管理</a> /
                {{ $project?->name ?? '工程 #'.$ecn->project_id }}
            </p>
            <h1>ECN #{{ $ecn->id }} <span class="ebom-muted">· {{ $types[$ecn->change_type] ?? $ecn->change_type }}</span></h1>
            <p class="ebom-muted">{{ $ecn->content }}</p>
        </div>
        <div class="ebom-page-actions">
            @if ($project)
                <a class="ebom-btn" href="{{ route('ebom.projects.edit', ['project' => $project->id]) }}">打开 BOM</a>
                <a class="ebom-btn" href="{{ route('ebom.projects.timeline', ['project' => $project->id]) }}">版本时间轴</a>
            @endif
            <a class="ebom-btn" href="{{ route('ebom.ecn.index') }}">返回列表</a>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert {{ $flashTone === 'warn' ? 'ebom-alert-warn' : 'ebom-alert-ok' }}">{{ $flash }}</div>
    @endif

    <div class="ebom-grid-2">
        <section class="ebom-card">
            <h2 class="ebom-card-title">基本信息</h2>
            <dl class="ebom-dl">
                <dt>状态</dt><dd><span class="ebom-tag {{ ['pending' => 'ebom-tag-warn', 'approved' => 'ebom-tag-info', 'rejected' => 'ebom-tag-danger', 'effective' => 'ebom-tag-ok'][$ecn->status] ?? '' }}">{{ ['draft' => '草稿', 'pending' => '待批准', 'approved' => '已批准', 'rejected' => '已驳回', 'effective' => '已生效'][$ecn->status] ?? $ecn->status }}</span></dd>
                <dt>变更类型</dt><dd>{{ $types[$ecn->change_type] ?? $ecn->change_type }}</dd>
                <dt>原因</dt><dd>{{ $ecn->reason ?: '—' }}</dd>
                <dt>影响版本</dt><dd class="ebom-mono">{{ $ecn->affected_version ?: '—' }}</dd>
                <dt>发起人</dt><dd>{{ $ecn->actor_id ? '#'.$ecn->actor_id : '系统自动记录' }}</dd>
                <dt>审批人</dt><dd>{{ $ecn->approver_id ? '#'.$ecn->approver_id : '—' }}</dd>
                <dt>审批意见</dt><dd>{{ $ecn->approval_note ?: '—' }}</dd>
                <dt>创建时间</dt><dd class="ebom-muted">{{ $ecn->created_at?->format('Y-m-d H:i') }}</dd>
                @if ($snapshot)
                    <dt>生效快照</dt>
                    <dd class="ebom-mono"><a href="{{ route('ebom.compare', ['from' => $snapshot->id]) }}">{{ $snapshot->version }}</a></dd>
                @endif
            </dl>
        </section>

        <section class="ebom-card">
            <h2 class="ebom-card-title">流程</h2>
            <div class="ebom-steps">
                @php($currentStep = ['pending' => 0, 'approved' => 1, 'effective' => 2][$ecn->status] ?? -1)
                @foreach (['提交审批' => '待批准', '批准' => '已批准', '生效' => '已生效'] as $label => $hint)
                    @php($index = $loop->index)
                    <div class="ebom-step {{ $currentStep === $index ? 'is-current' : '' }} {{ $currentStep > $index ? 'is-done' : '' }}">
                        <strong>{{ $label }}</strong>
                        <span>{{ $currentStep > $index ? $hint : ($currentStep === $index ? '进行中' : '未开始') }}</span>
                    </div>
                @endforeach
            </div>

            <label class="ebom-field">
                <span>审批意见（可选）</span>
                <textarea rows="2" wire:model="decisionNote" placeholder="批准/驳回理由，会写进 ECN 留痕"></textarea>
            </label>

            <div class="ebom-form-actions">
                @if ($canTransition['pending'])
                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="submit">提交审批</button>
                @endif
                @if ($canTransition['approved'])
                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="approve">批准</button>
                @endif
                @if ($canTransition['rejected'])
                    <button type="button" class="ebom-btn ebom-btn-danger" wire:click="reject" wire:confirm="驳回该变更单？驳回后不可再流转。">驳回</button>
                @endif
                @if ($canTransition['effective'])
                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="effect" wire:confirm="确认生效？工程版本会升版并生成只读快照。">标记生效</button>
                @endif
            </div>
        </section>
    </div>

    <section class="ebom-card">
        <h2 class="ebom-card-title">影响评估与旧料处置</h2>
        <form wire:submit="save" class="ebom-form-grid">
            <label class="ebom-field ebom-field-wide">
                <span>影响评估（受影响的机型、库存、在制品、供应商）</span>
                <textarea rows="3" wire:model="impactAssessment" placeholder="如 影响 DL-120W / DC-200W 两个机型；库存 R12 约 3,200 pcs 需消耗完"></textarea>
                @error('impactAssessment') <small class="ebom-field-error">{{ $message }}</small> @enderror
            </label>
            <label class="ebom-field ebom-field-wide">
                <span>旧料处置方案</span>
                <textarea rows="3" wire:model="disposalPlan" placeholder="如 旧料退回供应商；在制品按旧版本生产至 2027-02-28"></textarea>
                @error('disposalPlan') <small class="ebom-field-error">{{ $message }}</small> @enderror
            </label>
            <label class="ebom-field">
                <span>处置责任人 ID</span>
                <input type="text" wire:model="disposalOwner" placeholder="宿主用户 ID">
                @error('disposalOwner') <small class="ebom-field-error">{{ $message }}</small> @enderror
            </label>
            <label class="ebom-field">
                <span>处置截止日</span>
                <input type="date" wire:model="disposalDueDate">
                @error('disposalDueDate') <small class="ebom-field-error">{{ $message }}</small> @enderror
            </label>
            <label class="ebom-field">
                <span>生效方式</span>
                <select wire:model.live="effectiveMode">
                    <option value="immediate">立即生效</option>
                    <option value="date">指定日期生效</option>
                    <option value="batch">按批次生效</option>
                </select>
            </label>
            @if ($effectiveMode === 'date')
                <label class="ebom-field">
                    <span>生效日期</span>
                    <input type="date" wire:model="effectiveDate">
                    @error('effectiveDate') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
            @endif
            @if ($effectiveMode === 'batch')
                <label class="ebom-field">
                    <span>生效批次</span>
                    <input type="text" wire:model="effectiveBatch" placeholder="如 2027-Q1-A">
                    @error('effectiveBatch') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
            @endif
            <div class="ebom-field">
                <span>&nbsp;</span>
                <button type="submit" class="ebom-btn">保存</button>
            </div>
        </form>
    </section>
</div>