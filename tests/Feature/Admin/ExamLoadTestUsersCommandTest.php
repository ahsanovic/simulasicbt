<?php

namespace Tests\Feature\Admin;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventSession;
use App\Models\User;
use App\Support\ModeUjianPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExamLoadTestUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_participants_in_the_session_and_cleans_them_up(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $real = User::factory()->create(['role' => UserRole::Peserta, 'username' => 'peserta_asli']);
        // "_" is a wildcard in SQL LIKE: this real account must survive the cleanup.
        $lookalike = User::factory()->create(['role' => UserRole::Peserta, 'username' => 'loadtester1']);
        $event = Event::query()->create(['name' => 'Uji Beban', 'status' => EventStatus::Active, 'created_by' => $admin->id]);
        $session = EventSession::query()->create(['event_id' => $event->id, 'name' => 'Sesi 1', 'code' => 'LOAD01', 'status' => EventStatus::Active]);

        $this->artisan('exam:loadtest-users', ['session' => $session->id, '--count' => 3, '--password' => 'rahasia'])->assertSuccessful();

        $user = User::query()->where('username', 'loadtest_002')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia', $user->password));
        $this->assertSame(UserRole::Peserta, $user->role);
        $this->assertSame(3, EventParticipant::query()->where('event_session_id', $session->id)->count());

        // Running it again does not duplicate anything.
        $this->artisan('exam:loadtest-users', ['session' => $session->id, '--count' => 3])->assertSuccessful();
        $this->assertSame(3, User::query()->whereIn('username', $created = ['loadtest_001', 'loadtest_002', 'loadtest_003'])->count());

        $this->artisan('exam:loadtest-users', ['--cleanup' => true])->assertSuccessful();

        $this->assertSame(0, User::query()->whereIn('username', $created)->count());
        $this->assertSame(0, EventParticipant::query()->where('event_session_id', $session->id)->count());
        $this->assertNotNull($real->fresh(), 'Real participants are never touched.');
        $this->assertNotNull($lookalike->fresh(), 'A real "loadtester1" account is not a loadtest_ account.');
    }

    public function test_loadtest_passwords_use_the_mode_ujian_hash(): void
    {
        // The test env uses a cheap default cost; production uses 12.
        config(['hashing.bcrypt.rounds' => 12]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $event = Event::query()->create(['name' => 'Uji Beban', 'status' => EventStatus::Active, 'created_by' => $admin->id]);
        $session = EventSession::query()->create(['event_id' => $event->id, 'name' => 'Sesi 1', 'code' => 'LOAD02', 'status' => EventStatus::Active]);

        $this->artisan('exam:loadtest-users', ['session' => $session->id, '--count' => 3])->assertSuccessful();

        foreach (User::query()->where('username', 'like', 'loadtest_%')->get() as $user) {
            $this->assertFalse(ModeUjianPassword::needsRehash($user->password), "{$user->username} must be hashed at the Mode Ujian cost.");
            $this->assertTrue(Hash::check('loadtest123', $user->password));
        }
    }

    public function test_unknown_session_fails(): void
    {
        $this->artisan('exam:loadtest-users', ['session' => 999])->assertFailed();
    }
}
