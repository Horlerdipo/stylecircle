<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Garments\CreateGarment;
use App\DTOs\Garments\CreateGarmentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGarmentRequest;
use App\Http\Resources\GarmentResource;
use App\Models\Garment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GarmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Garment::query()->orderByDesc('created_at');

        $search = $request->query('q');

        if (is_string($search) && $search !== '') {
            $query->whereRaw('lower(title) like ?', ['%'.mb_strtolower($search).'%']);
        }

        $category = $request->query('category');

        if (is_string($category) && $category !== '') {
            $query->where('category', $category);
        }

        return GarmentResource::collection($query->paginate(24)->withQueryString());
    }

    public function store(StoreGarmentRequest $request, CreateGarment $action): JsonResponse
    {
        /** @var array{title: string, category: string, merchant?: string|null, price_minor?: int|null, currency?: string|null, product_url?: string|null} $data */
        $data = $request->validated();

        $garment = $action->handle(
            CreateGarmentData::fromValidated($data),
            $request->file('image'),
        );

        return (new GarmentResource($garment))->response()->setStatusCode(201);
    }
}
