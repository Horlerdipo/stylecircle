<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\Models\Comment;

final class DeleteComment
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(Comment $comment): void
    {
        $group = $comment->group;

        if ($group === null) {
            return;
        }

        $comment->delete();

        $this->recordEvent->handle($group, new GroupEventData('CommentDeleted', [
            'comment_id' => $comment->id,
            'garment_id' => $comment->garment_id,
        ]));
    }
}
