<?php

namespace ElectronicsBom\Http\Controllers;

use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\EcnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * 宿主审批系统回推接口：外部（OA / 钉钉 / 自研审批）把结果推回来。
 *
 * POST /bom/ecn/{ecn}/decision  body: {"status":"approved|rejected|effective","note":"...","approver_id":123}
 * GET  /bom/ecn/{ecn}/status    只读查询，供轮询。
 */
class EcnController extends Controller
{
    public function __construct(protected EcnService $ecns)
    {
    }

    public function decision(Request $request, EcnRecord $ecn): JsonResponse
    {
        if (! $this->authorizeDecision($request)) {
            return response()->json(['ok' => false, 'message' => '没有审批权限（bom.ecn.approve 或有效签名）。'], 403);
        }

        $data = $request->validate([
            'status' => 'required|string|in:approved,rejected,effective',
            'note' => 'nullable|string|max:500',
            'approver_id' => 'nullable|integer',
        ]);

        try {
            $this->ecns->transition(
                $ecn,
                $data['status'],
                isset($data['approver_id']) ? (int) $data['approver_id'] : null,
                $data['note'] ?? null
            );
        } catch (LogicException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $ecn->refresh();

        return response()->json([
            'ok' => true,
            'ecn' => [
                'id' => $ecn->id,
                'status' => $ecn->status,
                'affected_version' => $ecn->affected_version,
                'snapshot_id' => $ecn->snapshot_id,
                'approver_id' => $ecn->approver_id,
            ],
        ]);
    }

    /**
     * 两种放行方式：① 宿主登录用户且有 bom.ecn.approve；② 服务端签名（OA 回推）。
     */
    protected function authorizeDecision(Request $request): bool
    {
        $secret = (string) config('electronics-bom.ecn.webhook_secret', '');

        if ($secret !== '') {
            $expected = hash_hmac('sha256', $request->getContent(), $secret);
            $given = (string) $request->header('X-EBOM-Signature', '');

            if ($given !== '' && hash_equals($expected, $given)) {
                return true;
            }
        }

        return Gate::allows('bom.ecn.approve');
    }

    public function status(EcnRecord $ecn): JsonResponse
    {
        if (Gate::denies('bom.view')) {
            return response()->json(['ok' => false, 'message' => '没有查看权限。'], 403);
        }

        return response()->json([
            'ok' => true,
            'ecn' => [
                'id' => $ecn->id,
                'project_id' => $ecn->project_id,
                'status' => $ecn->status,
                'change_type' => $ecn->change_type,
                'affected_version' => $ecn->affected_version,
                'snapshot_id' => $ecn->snapshot_id,
                'effective_mode' => $ecn->effective_mode,
                'effective_date' => $ecn->effective_date?->toDateString(),
                'effective_batch' => $ecn->effective_batch,
                'approver_id' => $ecn->approver_id,
                'approval_note' => $ecn->approval_note,
                'allowed_next' => EcnService::TRANSITIONS[$ecn->status] ?? [],
            ],
        ]);
    }
}