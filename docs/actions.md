# Actions

One class per **use case**. Actions own business logic and transactions.
Everything else is transport (HTTP/Inertia/CLI) or infrastructure (Clothsy,
storage, queues).

## Rules

1. `final class`, one public `handle(...)`, dependencies constructor-injected.
2. No `Request`, `Response`, `Inertia`, validation or authorization inside an
   Action. It throws `ApiException` (HTTP-mappable) or a domain exception.
3. The Action owns its `DB::transaction`. Events are dispatched after the write
   (and after commit once group events land).
4. Return a model or a small typed result, never a raw array.
5. Controllers validate with Form Requests, authorize with policies, call one
   Action, and return a Resource.
6. Jobs and console commands only translate: call the Action, then
   `release()` / `fail()` / return an exit code. `RetryLater` is the one queue
   concept Actions may throw.
7. No repositories, no generic base Action, no service-per-method. If a class
   does not map to a user-visible use case, it belongs in `App\Services` or
   `App\Support`.
8. **No arrays at the boundary.** Every `handle()` input and return is a
   scalar, model, or a readonly DTO in `app/DTOs`. Controllers translate
   validated input into a DTO; they never pass `$request->validated()` to an
   Action. The only arrays allowed are typed collections (`array<int, string>`
   of ids) and JSON payloads inside `GroupEventData`; provider payloads from
   `ClothsyGateway` are an external contract, not an Action boundary.
9. A DTO states the use case in its constructor. Optional PATCH fields carry
   an explicit `provided` flag (`UpdateGroupData::$descriptionProvided`) so
   "clear this field" and "leave it alone" are distinguishable.

## Layout

```text
app/Actions/
  Auth/    CreateGuestUser, UpgradeGuestAccount
  Profile/ StoreProfilePhoto, DeleteProfilePhoto, UpdateUserProfile, DeleteUserAccount
  Vto/     CreateVtoSession, StartVtoSession, PollVtoSession,
           CompleteVtoSession, FailVtoSession, ReconcileVtoSessions
  Groups/  CreateGroup, JoinGroup, RecordGroupEvent, UpdateGroup,
           RotateInviteCode, RemoveGroupMember, BuildGroupSnapshot,
           BuildTallies, CastVote, RetractVote, PostComment, DeleteComment,
           CreateLookVersion, RemixLook, RestoreLook
  Extract/ ExtractGarment, EnsureExtractQuota, ShareExtract
  Remix/   RemixLook                                        (Phase 7)
```

## DTOs

```php
final readonly class CreateGroupData
{
    /** @param array<int, string> $garmentIds */
    public function __construct(
        public string $title,
        public ?string $description,
        public array $garmentIds,
        public ?int $confidenceBefore,
    ) {}
}
```

The Action signature alone answers "what goes in, what comes out":

```php
public function handle(User $owner, CreateGroupData $data): Group;
public function handle(User $user, string $inviteCode): JoinGroupResult;
public function handle(Group $group, User $viewer, int $commentLimit = 20): GroupSnapshot;
```

## Example

```php
final class CastVote
{
    public function handle(User $user, Group $group, Garment $garment, int $value): Vote
    {
        return DB::transaction(function () use ($user, $group, $garment, $value) {
            $vote = Vote::updateOrCreate(
                ['group_id' => $group->id, 'garment_id' => $garment->id, 'user_id' => $user->id],
                ['look_id' => $group->current_look_id, 'value' => $value],
            );

            app(RecordGroupEvent::class)->handle($group, 'VoteCast', [...]);

            return $vote;
        });
    }
}
```

The controller never sees the transaction, the event, or the tally maths:

```php
public function update(CastVoteRequest $request, Group $group, Garment $garment, CastVote $action)
{
    $this->authorize('participate', $group);

    return new VoteResource($action->handle($request->user(), $group, $garment, $request->integer('value')));
}
```

## Enforcement

`tests/Unit/ArchTest.php` fails the build if:

- a controller touches the database, HTTP, storage or a job;
- an Action is not `final`;
- a job imports a model;
- a service depends on the HTTP layer.
