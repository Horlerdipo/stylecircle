<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Groups\DeleteComment;
use App\Actions\Groups\PostComment;
use App\DTOs\Groups\PostCommentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CommentController extends Controller
{
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $query = Comment::query()
            ->with(['user', 'garment'])
            ->where('group_id', $group->id)
            ->orderBy('id');

        $after = $request->query('after');

        if (is_string($after) && $after !== '') {
            $query->where('id', '>', $after);
        }

        $garmentId = $request->query('garment_id');

        if (is_string($garmentId) && $garmentId !== '') {
            $query->where('garment_id', $garmentId);
        }

        return CommentResource::collection($query->limit(50)->get())->response();
    }

    public function store(StoreCommentRequest $request, Group $group, PostComment $action): JsonResponse
    {
        $this->authorize('participate', $group);

        /** @var User $user */
        $user = $request->user();

        /** @var array{body: string, garment_id?: string|null, parent_id?: string|null} $data */
        $data = $request->validated();

        $comment = $action->handle($user, $group, PostCommentData::fromValidated($data));

        return (new CommentResource($comment))->response()->setStatusCode(201);
    }

    public function destroy(Group $group, Comment $comment, DeleteComment $action): Response
    {
        abort_unless($comment->group_id === $group->id, 404);

        $this->authorize('delete', $comment);

        $action->handle($comment);

        return response()->noContent();
    }
}
