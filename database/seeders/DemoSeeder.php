<?php

namespace Database\Seeders;

use App\Enums\GarmentCategory;
use App\Enums\GroupJoinMode;
use App\Enums\GroupStatus;
use App\Enums\LookStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Enums\OutcomeDecision;
use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use App\Models\Comment;
use App\Models\Garment;
use App\Models\Group;
use App\Models\GroupEvent;
use App\Models\Look;
use App\Models\Outcome;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Models\Vote;
use App\Models\VtoSession;
use App\Support\Disks;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A fully rendered demo circle so judges can click through without spending
 * Clothsy credits. Everything is generated locally.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(GarmentSeeder::class);

        if (Group::query()->where('invite_code', 'DEMO2026SC')->exists()) {
            return;
        }

        $owner = $this->user('demo@stylecircle.app', 'Ada');
        $tayo = $this->user('tayo@stylecircle.app', 'Tayo');
        $zee = $this->user('zee@stylecircle.app', 'Zee');

        $this->photo($owner, 'ada');
        $this->photo($tayo, 'tayo');
        $this->photo($zee, 'zee');

        $garments = Garment::query()
            ->whereIn('category', [
                GarmentCategory::Top->value,
                GarmentCategory::Bottom->value,
                GarmentCategory::Shoes->value,
            ])
            ->limit(3)
            ->get();

        if ($garments->isEmpty()) {
            return;
        }

        $group = Group::create([
            'owner_id' => $owner->id,
            'title' => 'Date night in Lagos',
            'description' => 'Help me pick the fit before I buy it.',
            'invite_code' => 'DEMO2026SC',
            'join_mode' => GroupJoinMode::Open,
            'status' => GroupStatus::Active,
            'member_cap' => 200,
            'expires_at' => now()->addDays(7),
            'event_seq' => 0,
        ]);

        foreach ([[$owner, MemberRole::Owner], [$tayo, MemberRole::Member], [$zee, MemberRole::Member]] as [$user, $role]) {
            DB::table('group_members')->insert([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => $role->value,
                'status' => MemberStatus::Active->value,
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $look = Look::create([
            'group_id' => $group->id,
            'version' => 1,
            'created_by' => $owner->id,
            'note' => 'First pass',
            'status' => LookStatus::Ready,
        ]);

        $position = 0;

        foreach ($garments as $garment) {
            $look->garments()->attach($garment->id, [
                'slot' => $garment->category->value,
                'position' => $position++,
            ]);
        }

        $hero = $garments->first();
        $photo = $owner->photos()->active()->firstOrFail();

        $lookSession = $this->session(
            owner: $owner,
            group: $group,
            garment: $hero,
            photo: $photo,
            kind: VtoKind::Look,
            resultLabel: 'Date night · Ada',
        );

        $look->forceFill([
            'vto_session_id' => $lookSession->id,
            'result_path' => $lookSession->result_path,
        ])->save();

        $group->forceFill(['current_look_id' => $look->id])->save();

        Outcome::create([
            'group_id' => $group->id,
            'decision' => OutcomeDecision::Undecided,
            'confidence_before' => 2,
            'decided_at' => null,
        ]);

        $seq = 0;
        $event = function (string $type, array $payload) use ($group, &$seq) {
            $seq++;
            GroupEvent::create([
                'group_id' => $group->id,
                'seq' => $seq,
                'type' => $type,
                'payload' => $payload,
                'created_at' => now(),
            ]);
        };

        $event('UserJoinedGroup', ['user' => ['id' => $tayo->id, 'name' => $tayo->name]]);
        $event('UserJoinedGroup', ['user' => ['id' => $zee->id, 'name' => $zee->name]]);
        $event('LookReady', [
            'look_id' => $look->id,
            'version' => 1,
            'image_url' => VtoSession::signedImageUrl($lookSession),
        ]);

        $top = $garments->firstWhere('category', GarmentCategory::Top) ?? $hero;
        $bottom = $garments->firstWhere('category', GarmentCategory::Bottom);

        foreach ([[$owner, 1], [$tayo, 1], [$zee, -1]] as [$voter, $value]) {
            Vote::create([
                'group_id' => $group->id,
                'garment_id' => $top->id,
                'user_id' => $voter->id,
                'look_id' => $look->id,
                'value' => $value,
            ]);
        }

        $event('VoteCast', [
            'garment_id' => $top->id,
            'user_id' => $tayo->id,
            'value' => 1,
            'tally' => ['yes' => 2, 'no' => 1],
        ]);

        Comment::create([
            'group_id' => $group->id,
            'garment_id' => $top->id,
            'look_id' => $look->id,
            'user_id' => $tayo->id,
            'body' => 'This one is the whole outfit. Yes.',
        ]);

        Comment::create([
            'group_id' => $group->id,
            'garment_id' => null,
            'look_id' => $look->id,
            'user_id' => $zee->id,
            'body' => 'Love the direction. Try it with the boots?',
        ]);

        $event('CommentPosted', [
            'comment' => [
                'id' => Str::ulid()->toString(),
                'body' => 'This one is the whole outfit. Yes.',
                'garment_id' => $top->id,
                'user_id' => $tayo->id,
            ],
        ]);

        // A friend's private extract, already shared to the circle.
        $this->session(
            owner: $tayo,
            group: $group,
            garment: $hero,
            photo: $tayo->photos()->active()->firstOrFail(),
            kind: VtoKind::Extract,
            resultLabel: 'Date night · Tayo',
            shared: true,
        );

        $group->forceFill(['event_seq' => $seq])->save();
    }

    private function user(string $email, string $name): User
    {
        return User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => bcrypt('password'),
                'is_guest' => false,
                'email_verified_at' => now(),
                'adult_confirmed_at' => now(),
            ],
        );
    }

    private function photo(User $user, string $seed): ProfilePhoto
    {
        $existing = $user->photos()->active()->first();

        if ($existing instanceof ProfilePhoto) {
            return $existing;
        }

        $path = "photos/demo/{$seed}.jpg";
        $bytes = $this->image(480, 640, $seed.' try-on photo', '#5b21e8', '#1b1735');
        Disks::privateDisk()->put($path, $bytes, ['visibility' => 'private']);

        return $user->photos()->create([
            'storage_path' => $path,
            'sha256' => hash('sha256', $bytes),
            'consent_at' => now(),
            'is_active' => true,
        ]);
    }

    private function session(
        User $owner,
        Group $group,
        Garment $garment,
        ProfilePhoto $photo,
        VtoKind $kind,
        string $resultLabel,
        bool $shared = false,
    ): VtoSession {
        $resultPath = "vto/demo/{$kind->value}-{$owner->id}.jpg";
        $thumbPath = "vto/demo/{$kind->value}-{$owner->id}-thumb.jpg";
        $bytes = $this->image(600, 800, $resultLabel, '#5b21e8', '#e14d4d');

        Disks::privateDisk()->put($resultPath, $bytes, ['visibility' => 'private']);
        Disks::privateDisk()->put($thumbPath, $bytes, ['visibility' => 'private']);

        $session = new VtoSession([
            'kind' => $kind,
            'requester_id' => $owner->id,
            'group_id' => $group->id,
            'garment_id' => $garment->id,
            'profile_photo_id' => $photo->id,
            'cache_key' => hash('sha256', "demo-{$kind->value}-{$owner->id}-{$garment->id}"),
            'status' => VtoStatus::Succeeded,
            'priority' => $kind === VtoKind::Look ? 10 : 5,
            'attempts' => 1,
            'result_path' => $resultPath,
            'thumbnail_path' => $thumbPath,
            'result_expires_at' => now()->addDays(30),
            'shared_to_group_at' => $shared ? now() : null,
            'queued_at' => now()->subMinutes(3),
            'started_at' => now()->subMinutes(2),
            'completed_at' => now()->subMinute(),
        ]);

        $session->id = (string) Str::ulid();
        $session->idempotency_key = 'sc-'.$session->id.'-1';
        $session->save();

        return $session;
    }

    private function image(int $width, int $height, string $label, string $from, string $to): string
    {
        $image = imagecreatetruecolor($width, $height);
        $start = sscanf(ltrim($from, '#'), '%2x%2x%2x');
        $end = sscanf(ltrim($to, '#'), '%2x%2x%2x');

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $color = intval(imagecolorallocate(
                $image,
                (int) ($start[0] + ($end[0] - $start[0]) * $ratio),
                (int) ($start[1] + ($end[1] - $start[1]) * $ratio),
                (int) ($start[2] + ($end[2] - $start[2]) * $ratio),
            ));
            imageline($image, 0, $y, $width, $y, $color);
        }

        $white = intval(imagecolorallocate($image, 255, 255, 255));
        imagestring($image, 5, 32, 36, 'STYLE CIRCLE', $white);
        imagestring($image, 4, 32, 60, 'AI-generated try-on', $white);
        imagestring($image, 4, 32, $height - 48, Str::limit($label, 40), $white);

        ob_start();
        imagejpeg($image, null, 88);
        $bytes = (string) ob_get_clean();

        imagedestroy($image);

        return $bytes;
    }
}
