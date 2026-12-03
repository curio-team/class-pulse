<?php

namespace Tests\Feature;

use App\Enums\ParticipantStatus;
use App\Events\BoardUpdated;
use App\Events\RoomUpdated;
use App\Livewire\StudentRoom;
use App\Livewire\TeacherBoard;
use App\Models\ClassSession;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ClassPulseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([BoardUpdated::class, RoomUpdated::class]);
    }

    public function test_a_student_can_only_change_their_own_status_and_question(): void
    {
        $session = $this->classroom();
        $lucas = $session->addParticipant('Lucas');
        $emma = $session->addParticipant('Emma');

        session()->put(Participant::sessionKey($session->join_code), $lucas->token);

        Livewire::test(StudentRoom::class, ['code' => $session->join_code])
            ->call('setStatus', 'ready')
            ->call('toggleQuestion');

        $lucas->refresh();
        $emma->refresh();

        $this->assertSame(ParticipantStatus::Ready, $lucas->status);
        $this->assertTrue($lucas->needs_help);
        $this->assertNotNull($lucas->help_requested_at);
        $this->assertSame(ParticipantStatus::Working, $emma->status);
        $this->assertFalse($emma->needs_help);
    }

    public function test_a_question_does_not_change_the_traffic_light(): void
    {
        $session = $this->classroom();
        $student = $session->addParticipant('Noah');

        session()->put(Participant::sessionKey($session->join_code), $student->token);

        Livewire::test(StudentRoom::class, ['code' => $session->join_code])
            ->call('toggleQuestion');

        $student->refresh();

        $this->assertSame(ParticipantStatus::Working, $student->status);
        $this->assertTrue($student->needs_help);
    }

    public function test_a_student_without_a_token_cannot_update_the_room(): void
    {
        $session = $this->classroom();
        $student = $session->addParticipant('Julia');

        Livewire::test(StudentRoom::class, ['code' => $session->join_code])
            ->call('setStatus', 'stuck')
            ->assertForbidden();

        $this->assertSame(ParticipantStatus::Working, $student->refresh()->status);
    }

    public function test_only_the_owning_teacher_can_open_the_dashboard(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $session = $this->classroom($owner);

        $this->actingAs($other)->get(route('teacher.session', $session->join_code))->assertForbidden();
        $this->actingAs($owner)->get(route('teacher.session', $session->join_code))->assertOk();

        auth()->logout();

        $this->get(route('teacher.home'))->assertRedirect(route('login'));
    }

    public function test_the_private_channel_is_limited_to_the_owning_teacher(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $session = $this->classroom($owner);

        $payload = [
            'channel_name' => 'private-session.'.$session->join_code,
            'socket_id' => '1234.5678',
        ];

        $this->actingAs($owner)->postJson('/broadcasting/auth', $payload)->assertOk();

        $this->flushSession();
        $this->actingAs($other)->postJson('/broadcasting/auth', $payload)->assertForbidden();

        $this->flushSession();
        auth()->logout();

        $this->postJson('/broadcasting/auth', $payload)->assertForbidden();
    }

    public function test_reset_returns_everyone_to_working_and_clears_questions(): void
    {
        $teacher = User::factory()->create();
        $session = $this->classroom($teacher);
        $first = $session->addParticipant('Daan');
        $second = $session->addParticipant('Sophie');

        Storage::fake('local');
        Storage::disk('local')->put('screenshots/bug.png', 'image');

        $first->update([
            'status' => ParticipantStatus::Ready,
            'needs_help' => true,
            'help_requested_at' => now()->subMinutes(3),
            'screenshot_path' => 'bug.png',
        ]);
        $second->update([
            'status' => ParticipantStatus::Stuck,
            'needs_help' => true,
            'help_requested_at' => now()->subMinute(),
        ]);

        Livewire::actingAs($teacher)
            ->test(TeacherBoard::class, ['code' => $session->join_code])
            ->call('resetRoom');

        $this->assertSame(ParticipantStatus::Working, $first->refresh()->status);
        $this->assertFalse($first->needs_help);
        $this->assertNull($first->help_requested_at);
        $this->assertSame(ParticipantStatus::Working, $second->refresh()->status);
        $this->assertFalse($second->needs_help);
        $this->assertNull($first->screenshot_path);
        Storage::disk('local')->assertMissing('screenshots/bug.png');
    }

    public function test_a_student_can_upload_one_screenshot_and_remove_it(): void
    {
        Storage::fake('local');

        $session = $this->classroom();
        $student = $session->addParticipant('Finn');

        session()->put(Participant::sessionKey($session->join_code), $student->token);

        Livewire::test(StudentRoom::class, ['code' => $session->join_code])
            ->set('screenshot', UploadedFile::fake()->image('fout.png'))
            ->assertHasNoErrors();

        $path = $student->refresh()->screenshot_path;

        $this->assertNotNull($path);
        Storage::disk('local')->assertExists('screenshots/'.$path);
        $this->get(route('screenshots.show', $path))->assertOk();

        Livewire::test(StudentRoom::class, ['code' => $session->join_code])
            ->call('clearScreenshot');

        $this->assertNull($student->refresh()->screenshot_path);
        Storage::disk('local')->assertMissing('screenshots/'.$path);
        $this->get(route('screenshots.show', $path))->assertNotFound();
    }

    public function test_the_help_queue_is_oldest_first_and_resolve_clears_one_student(): void
    {
        $teacher = User::factory()->create();
        $session = $this->classroom($teacher);
        $newest = $session->addParticipant('Bram');
        $oldest = $session->addParticipant('Thomas');

        $oldest->update(['needs_help' => true, 'help_requested_at' => now()->subMinutes(4)]);
        $newest->update(['needs_help' => true, 'help_requested_at' => now()->subSeconds(20)]);

        $component = Livewire::actingAs($teacher)
            ->test(TeacherBoard::class, ['code' => $session->join_code]);

        $html = $component->html();
        $this->assertLessThan(
            strpos($html, 'data-queue="'.$newest->id.'"'),
            strpos($html, 'data-queue="'.$oldest->id.'"'),
        );

        $component->call('resolve', $oldest->id)
            ->assertDontSee('data-queue="'.$oldest->id.'"', false)
            ->assertSee('data-queue="'.$newest->id.'"', false);

        $this->assertFalse($oldest->refresh()->needs_help);
        $this->assertTrue($newest->refresh()->needs_help);
    }

    public function test_a_teacher_can_remove_one_students_screenshot(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create();
        $session = $this->classroom($teacher);
        $keep = $session->addParticipant('Emma');
        $drop = $session->addParticipant('Finn');

        Storage::disk('local')->put('screenshots/keep.png', 'image');
        Storage::disk('local')->put('screenshots/drop.png', 'image');
        $keep->update(['screenshot_path' => 'keep.png']);
        $drop->update(['screenshot_path' => 'drop.png']);

        Livewire::actingAs($teacher)
            ->test(TeacherBoard::class, ['code' => $session->join_code])
            ->assertSee('Verwijderen', false)
            ->call('removeScreenshot', $drop->id)
            ->assertDontSee(route('screenshots.show', 'drop.png'), false)
            ->assertSee(route('screenshots.show', 'keep.png'), false);

        $this->assertNull($drop->refresh()->screenshot_path);
        $this->assertSame('keep.png', $keep->refresh()->screenshot_path);
        Storage::disk('local')->assertMissing('screenshots/drop.png');
        Storage::disk('local')->assertExists('screenshots/keep.png');
    }

    public function test_a_teacher_cannot_remove_a_screenshot_from_another_classroom(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create();
        $session = $this->classroom($teacher);
        $other = $this->classroom(User::factory()->create(), '9999');
        $stranger = $other->addParticipant('Lisa');

        Storage::disk('local')->put('screenshots/lisa.png', 'image');
        $stranger->update(['screenshot_path' => 'lisa.png']);

        Livewire::actingAs($teacher)
            ->test(TeacherBoard::class, ['code' => $session->join_code])
            ->call('removeScreenshot', $stranger->id)
            ->assertNotFound();

        $this->assertSame('lisa.png', $stranger->refresh()->screenshot_path);
        Storage::disk('local')->assertExists('screenshots/lisa.png');
    }

    public function test_a_teacher_cannot_resolve_a_student_from_another_classroom(): void
    {
        $teacher = User::factory()->create();
        $session = $this->classroom($teacher);
        $other = $this->classroom(User::factory()->create(), '9999');
        $stranger = $other->addParticipant('Lisa');
        $stranger->update(['needs_help' => true, 'help_requested_at' => now()]);

        Livewire::actingAs($teacher)
            ->test(TeacherBoard::class, ['code' => $session->join_code])
            ->call('resolve', $stranger->id)
            ->assertNotFound();

        $this->assertTrue($stranger->refresh()->needs_help);
    }

    public function test_old_classrooms_are_pruned_with_their_students(): void
    {
        $fresh = $this->classroom(null, '1111');
        $stale = $this->classroom(null, '2222');
        $stale->addParticipant('Sam');
        ClassSession::query()->whereKey($stale->id)->update([
            'created_at' => now()->subHours(30),
        ]);

        $this->artisan('classpulse:prune')->assertSuccessful();

        $this->assertModelExists($fresh);
        $this->assertModelMissing($stale);
        $this->assertDatabaseCount('participants', 0);
    }

    private function classroom(?User $teacher = null, string $code = '4826'): ClassSession
    {
        return ClassSession::query()->create([
            'user_id' => ($teacher ?? User::factory()->create())->id,
            'title' => 'JavaScript practical',
            'join_code' => $code,
        ]);
    }
}
