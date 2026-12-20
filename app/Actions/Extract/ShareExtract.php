<?php

namespace App\Actions\Extract;

use App\Actions\Groups\RecordGroupEvent;
use App\DTOs\Groups\GroupEventData;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Exceptions\ApiException;
use App\Models\VtoSession;

final class ShareExtract
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(VtoSession $session): VtoSession
    {
        if ($session->kind !== VtoKind::Extract
            || $session->status !== VtoStatus::Succeeded
            || $session->result_path === null) {
            throw new ApiException('NOT_SHAREABLE', 'Only finished try-ons can be shared.', 422);
        }

        $group = $session->group;

        if ($group === null) {
            throw new ApiException('NOT_SHAREABLE', 'This try-on is not attached to a circle.', 422);
        }

        if ($session->shared_to_group_at === null) {
            $session->forceFill(['shared_to_group_at' => now()])->save();

            $this->recordEvent->handle($group, new GroupEventData('ExtractShared', [
                'session_id' => $session->id,
                'user_id' => $session->requester_id,
                'garment_id' => $session->garment_id,
                'image_url' => VtoSession::signedImageUrl($session),
            ]));
        }

        return $session->refresh();
    }
}
