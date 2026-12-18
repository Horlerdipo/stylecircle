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

## Layout

```text
app/Actions/
  Auth/    CreateGuestUser, UpgradeGuestAccount
  Profile/ StoreProfilePhoto, DeleteProfilePhoto, UpdateUserProfile, DeleteUserAccount
  Vto/     CreateVtoSession, StartVtoSession, PollVtoSession,
           CompleteVtoSession, FailVtoSession, ReconcileVtoSessions
  Groups/  CreateGroup, JoinGroup, RecordGroupEvent          (Phase 4)
  Social/  CastVote, PostComment                            (Phase 5)
  Extract/ ExtractGarment                                   (Phase 6)
  Remix/   RemixLook                                        (Phase 7)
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
