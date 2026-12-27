<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\TokenRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController
{
    public function store(TokenRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email'))->first();

        if (! $user || ! ($user->hasStaffAccess() || $user->hasClientAccess()) || ! Hash::check($request->string('password'), $user->password)) {
            return response()->json(['message' => 'The provided credentials are incorrect.'], 422);
        }

        $token = $user->createToken($request->string('device_name'), ['read', 'write']);

        return response()->json(['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'user' => new UserResource($user)], 201);
    }

    public function me(Request $request): UserResource { return new UserResource($request->user()); }

    public function destroy(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof \Laravel\Sanctum\PersonalAccessToken, 403);
        $token->delete();

        return response()->json(['message' => 'Token revoked.']);
    }
}
