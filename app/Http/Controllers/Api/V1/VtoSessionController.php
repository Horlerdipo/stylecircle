<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Extract\ShareExtract;
use App\Http\Controllers\Controller;
use App\Http\Resources\VtoSessionResource;
use App\Models\VtoSession;
use App\Support\Disks;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VtoSessionController extends Controller
{
    public function show(Request $request, VtoSession $session): VtoSessionResource
    {
        $this->authorize('view', $session);

        return new VtoSessionResource($session);
    }

    public function share(VtoSession $session, ShareExtract $action): VtoSessionResource
    {
        $this->authorize('view', $session);

        return new VtoSessionResource($action->handle($session)->loadMissing('garment'));
    }

    /**
     * Serve a private result through a short-lived signed URL. Never public.
     */
    public function image(VtoSession $session): StreamedResponse
    {
        abort_unless($session->result_path !== null, 404);

        $disk = Disks::privateDisk();

        abort_unless($disk->exists($session->result_path), 404);

        return $disk->response($session->result_path, 'try-on.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
