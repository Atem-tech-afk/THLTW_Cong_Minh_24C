<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromotionRequest;
use App\Http\Resources\PromotionResource;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PromotionController extends Controller
{
    /**
     * GET /api/admin/promotions — Danh sách mã khuyến mãi (tìm kiếm, lọc, phân trang).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 12)));

        $query = Promotion::query()->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return PromotionResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * POST /api/admin/promotions — Tạo mã khuyến mãi mới.
     */
    public function store(PromotionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['min_order_value'] = $data['min_order_value'] ?? 0;
        $data['is_active'] = $data['is_active'] ?? true;

        $promotion = Promotion::create($data);

        return (new PromotionResource($promotion->refresh()))
            ->additional(['message' => 'Tạo mã khuyến mãi thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/admin/promotions/{promotion} — Chi tiết mã khuyến mãi.
     */
    public function show(Promotion $promotion): PromotionResource
    {
        return new PromotionResource($promotion);
    }

    /**
     * PUT|PATCH /api/admin/promotions/{promotion} — Cập nhật mã khuyến mãi.
     */
    public function update(PromotionRequest $request, Promotion $promotion): PromotionResource
    {
        $promotion->update($request->validated());

        return (new PromotionResource($promotion->refresh()))
            ->additional(['message' => 'Cập nhật mã khuyến mãi thành công.']);
    }

    /**
     * DELETE /api/admin/promotions/{promotion} — Xóa mã khuyến mãi (chặn nếu đã có đơn dùng).
     */
    public function destroy(Promotion $promotion): JsonResponse
    {
        if ($promotion->used_count > 0 || $promotion->orders()->exists()) {
            return response()->json([
                'message' => 'Không thể xóa mã khuyến mãi đã có đơn hàng sử dụng. Hãy tắt trạng thái hoạt động thay vì xóa.',
            ], 422);
        }

        $promotion->delete();

        return response()->json([
            'message' => 'Đã xóa mã khuyến mãi.',
        ]);
    }
}
