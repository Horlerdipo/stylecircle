<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Profile\DeleteProfilePhoto;
use App\Actions\Profile\StoreProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProfilePhotoRequest;
use App\Http\Resources\ProfilePhotoResource;
use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProfilePhotoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $photos = $user
            ->photos()
            ->orderByDesc('created_at')
            ->get();

        return ProfilePhotoResource::collection($photos);
    }

    public function store(StoreProfilePhotoRequest $request, StoreProfilePhoto $action): ProfilePhotoResource
    {
        /** @var User $user */
        $user = $request->user();

        $photo = $action->handle($user, $request->file('photo'));

        return new ProfilePhotoResource($photo);
    }

    public function destroy(Request $request, ProfilePhoto $photo, DeleteProfilePhoto $action): Response
    {
        /** @var User $user */
        $user = $request->user();

        $action->handle($user, $photo);

        return response()->noContent();
    }
}
