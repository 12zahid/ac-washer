<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(new UserResource($request->user()->load('providerProfile')));
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'          => 'sometimes|string|max:255',
            'profile_photo' => 'sometimes|image|max:2048',
        ]);

        if ($request->hasFile('profile_photo')) {
            $path = Storage::disk('s3')->putFile('profile-photos', $request->file('profile_photo'));
            $data['profile_photo'] = Storage::disk('s3')->url($path);
        }

        $request->user()->update($data);

        return response()->json(new UserResource($request->user()->fresh()));
    }
}
