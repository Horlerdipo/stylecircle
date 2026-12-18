<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\DeleteProfilePhoto;
use App\Actions\StoreProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProfilePhotoRequest;
use App\Http\Resources\ProfilePhotoResource;
use App\Models\ProfilePhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProfilePhotoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $photos = $request->user()
            ->photos()
            ->orderByDesc('created_at')
            ->get();

        return ProfilePhotoResource::collection($photos);
    }

    public function store(StoreProfilePhotoRequest $request, StoreProfilePhoto $action): ProfilePhotoResource
    {
        $photo = $action->handle($request->user(), $request->file('photo'));

        return new ProfilePhotoResource($photo);
    }

    public function destroy(Request $request, ProfilePhoto $photo, DeleteProfilePhoto $action): Response
    {
        $action->handle($request->user(), $photo);

        return response()->noContent();
    }
}
