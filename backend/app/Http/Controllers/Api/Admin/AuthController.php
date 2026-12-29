<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminRegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate an admin account and issue an API token.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = User::where('email', $data['email'])
            ->where('role', 'admin')
            ->first();

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            return response()->json([
                'message' => 'Email hoặc mật khẩu không đúng.',
            ], 401);
        }

        if (! $admin->is_active) {
            return response()->json([
                'message' => 'Tài khoản quản trị đã bị vô hiệu hóa.',
            ], 403);
        }

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $admin->createToken('admin-token')->plainTextToken,
            'token_type' => 'Bearer',
            'admin' => new UserResource($admin),
        ]);
    }

    /**
     * Revoke the current admin access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Đã đăng xuất.',
        ]);
    }

    /**
     * Return the authenticated admin's profile.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Create a new admin account (only callable by an authenticated admin).
     */
    public function register(AdminRegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['role'] = 'admin';
        $data['is_active'] = true;

        $admin = User::create($data);

        return (new UserResource($admin->refresh()))
            ->additional(['message' => 'Tạo tài khoản quản trị thành công.'])
            ->response()
            ->setStatusCode(201);
    }
}
