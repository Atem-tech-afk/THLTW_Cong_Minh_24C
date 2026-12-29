<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserType
{
public function handle(Request $request, Closure $next, string $role): Response
    {
        $user=$request->user();

        if(! $user || $user->role !== $role){
            return response()->json(['message'=>'Bạn không có quyền truy cập chức năng này.'],403);
        }
        if(!$user->is_active){
            return response()->json(['message'=>'Tài khoản của bạn đã bị vô hiệu hóa.'],403);
        }
    return $next($request);

    }
}