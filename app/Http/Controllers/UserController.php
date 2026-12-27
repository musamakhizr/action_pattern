<?php

namespace App\Http\Controllers;

use App\Actions\CreateUserAction;
use App\Actions\UpdateUserProfile;
use App\Http\Requests\CreateUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Create a user together with a profile.
     */
    public function store(CreateUserRequest $request, CreateUserAction $createUser): JsonResponse
    {
        $result = $createUser->handle($request->validated());

        return response()->json([
            'user' => $result['user'],
            'profile' => $result['profile'],
            'message' => 'User and profile created successfully',
        ], 201);
    }

    /**
     * Update the signed-in user's own account and profile.
     */
    public function update(UpdateUserRequest $request, User $user, UpdateUserProfile $updateUserProfile): JsonResponse
    {
        return response()->json([
            'user' => $updateUserProfile->handle($user, $request->validated()),
            'message' => 'Profile updated successfully',
        ]);
    }
}
