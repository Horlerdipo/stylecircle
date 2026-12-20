<?php

namespace App\Actions\Groups;

use App\DTOs\Groups\GroupEventData;
use App\DTOs\Groups\PostCommentData;
use App\Exceptions\ApiException;
use App\Models\Comment;
use App\Models\Garment;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

final class PostComment
{
    public function __construct(private readonly RecordGroupEvent $recordEvent) {}

    public function handle(User $user, Group $group, PostCommentData $data): Comment
    {
        $garment = $data->garmentId === null
            ? null
            : Garment::query()->whereKey($data->garmentId)->first();

        if ($garment !== null) {
            $inGroup = DB::table('look_garments')
                ->join('looks', 'looks.id', '=', 'look_garments.look_id')
                ->where('looks.group_id', $group->id)
                ->where('look_garments.garment_id', $garment->id)
                ->exists();

            if (! $inGroup) {
                throw new ApiException('GARMENT_NOT_IN_GROUP', 'That garment is not part of this circle.', 422);
            }
        }

        if ($data->parentId !== null) {
            $parent = Comment::query()
                ->where('group_id', $group->id)
                ->whereKey($data->parentId)
                ->first();

            if (! $parent instanceof Comment || $parent->parent_id !== null) {
                throw new ApiException('INVALID_PARENT', 'Replies can only go one level deep.', 422);
            }

            if ($parent->garment_id !== $data->garmentId) {
                throw new ApiException('INVALID_PARENT', 'Reply to a comment on the same garment.', 422);
            }
        }

        $rateKey = "comment:{$user->id}:{$group->id}";

        if (RateLimiter::tooManyAttempts($rateKey, 1)) {
            throw new ApiException(
                'RATE_LIMITED',
                'Give your friends a moment between comments.',
                429,
                RateLimiter::availableIn($rateKey),
            );
        }

        RateLimiter::hit($rateKey, 2);

        return DB::transaction(function () use ($user, $group, $data, $garment) {
            $comment = Comment::create([
                'group_id' => $group->id,
                'garment_id' => $data->garmentId,
                'look_id' => $group->current_look_id,
                'user_id' => $user->id,
                'parent_id' => $data->parentId,
                'body' => $data->body,
            ]);

            $this->recordEvent->handle($group, new GroupEventData('CommentPosted', [
                'comment' => [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'garment_id' => $comment->garment_id,
                    'look_id' => $comment->look_id,
                    'parent_id' => $comment->parent_id,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ],
                    'garment' => $garment === null ? null : [
                        'id' => $garment->id,
                        'title' => $garment->title,
                    ],
                    'created_at' => $comment->created_at?->toIso8601String(),
                ],
            ]));

            return $comment->load(['user', 'garment']);
        });
    }
}
