<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class AppointmentConflictTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function payload($user, string $start, string $end, array $extra = []): array
    {
        return $extra + ['title' => 'اجتماع', 'starts_at' => $start, 'ends_at' => $end, 'user_id' => $user->id,
            'reminder_minutes' => 30, 'status' => 'scheduled'];
    }

    public function test_overlapping_appointments_for_same_user_are_rejected(): void
    {
        $sec = $this->makeUser('secretary');
        $day = now()->addDays(2)->format('Y-m-d');

        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T10:00", "{$day}T11:00"))->assertRedirect();
        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T10:30", "{$day}T11:30"))->assertSessionHasErrors('general');

        $this->assertSame(1, Appointment::count());
    }

    public function test_back_to_back_and_other_users_are_allowed(): void
    {
        $sec = $this->makeUser('secretary');
        $other = $this->makeUser('employee');
        $day = now()->addDays(2)->format('Y-m-d');

        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T10:00", "{$day}T11:00"));
        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T11:00", "{$day}T12:00"))->assertSessionHasNoErrors();
        $this->actingAs($sec)->post('/m/appointments', $this->payload($other, "{$day}T10:00", "{$day}T11:00"))->assertSessionHasNoErrors();

        $this->assertSame(3, Appointment::count());
    }

    public function test_cancelled_appointments_do_not_block(): void
    {
        $sec = $this->makeUser('secretary');
        $day = now()->addDays(2)->format('Y-m-d');

        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T10:00", "{$day}T11:00", ['status' => 'cancelled']));
        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T10:00", "{$day}T11:00"))->assertSessionHasNoErrors();

        $this->assertSame(2, Appointment::count());
    }

    public function test_editing_an_appointment_does_not_conflict_with_itself(): void
    {
        $sec = $this->makeUser('secretary');
        $day = now()->addDays(2)->format('Y-m-d');

        $this->actingAs($sec)->post('/m/appointments', $this->payload($sec, "{$day}T10:00", "{$day}T11:00"));
        $a = Appointment::first();

        $this->actingAs($sec)->put("/m/appointments/{$a->id}", $this->payload($sec, "{$day}T10:00", "{$day}T11:30", ['title' => 'معدّل']))
            ->assertSessionHasNoErrors();
        $this->assertSame('معدّل', $a->fresh()->title);
    }
}
