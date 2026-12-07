<?php

namespace Tests\Feature;

use App\Models\{Appointment, Task};
use App\Support\{ArDate, Phone, Share};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class ShareAndUpcomingTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function appt($user, string $title, Carbon $start, int $minutes = 60, string $status = 'scheduled'): Appointment
    {
        return Appointment::create(['title' => $title, 'user_id' => $user->id, 'department_id' => $this->deptA->id,
            'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes($minutes), 'status' => $status, 'location' => 'قاعة 1']);
    }

    public function test_phone_to_whatsapp_number(): void
    {
        $this->assertSame('201012345678', Phone::whatsapp('01012345678'));
        $this->assertSame('201012345678', Phone::whatsapp('+20 101 234 5678'));
        $this->assertSame('971501234567', Phone::whatsapp('+971501234567'));
        $this->assertNull(Phone::whatsapp('12345'));
        $this->assertNull(Phone::whatsapp(null));
    }

    public function test_share_url(): void
    {
        $this->assertSame('https://wa.me/?text='.rawurlencode("مرحبا\nسطر"), Share::url("مرحبا\nسطر"));
        $this->assertStringStartsWith('https://wa.me/201012345678?text=', Share::url('x', '01012345678'));
    }

    public function test_task_page_and_lists_have_whatsapp_buttons(): void
    {
        $sec = $this->makeUser('secretary');
        $emp = $this->makeUser('employee', null, ['phone' => '01012345678']);
        $task = Task::create(['title' => 'مهمة للمشاركة', 'assigned_to' => $emp->id, 'department_id' => $this->deptA->id, 'due_date' => today()->addDay()]);

        $this->actingAs($sec)->get(route('tasks.show', $task))->assertOk()
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('https://wa.me/201012345678?text=', false);

        $this->actingAs($sec)->get('/m/tasks')->assertSee('https://wa.me/?text=', false);
    }

    public function test_users_list_links_to_a_whatsapp_chat(): void
    {
        $sec = $this->makeUser('secretary');
        $this->makeUser('employee', null, ['name' => 'زميل واتساب', 'phone' => '01055556666']);

        $this->actingAs($sec)->get('/m/users')->assertSee('https://wa.me/201055556666', false);
    }

    public function test_document_page_has_share_button(): void
    {
        $sec = $this->makeUser('secretary');
        $doc = \App\Models\Document::create(['title' => 'وثيقة', 'access' => 'public', 'owner_id' => $sec->id, 'department_id' => $this->deptA->id]);
        $doc->versions()->create(['version' => 1, 'path' => 'x', 'original_name' => 'x.txt', 'size' => 1, 'uploaded_by' => $sec->id]);

        $this->actingAs($sec)->get(route('documents.show', $doc))->assertSee('https://wa.me/?text=', false);
    }

    public function test_arabic_date_helpers(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 10:00:00'));

        $this->assertSame('اليوم', ArDate::day(now()));
        $this->assertSame('غداً', ArDate::day(now()->addDay()));
        $this->assertSame('الأحد 6 ديسمبر', ArDate::day(Carbon::parse('2026-12-06')));
        $this->assertSame('الأربعاء 2 ديسمبر 2026', ArDate::full(now()));
        $this->assertSame('الآن', ArDate::until(now()->subMinute()));
        $this->assertSame('بعد 25 دقيقة', ArDate::until(now()->addMinutes(25)));
        $this->assertSame('بعد 3 ساعة', ArDate::until(now()->addHours(3)));
        $this->assertSame('بعد 2 يوم', ArDate::until(now()->addDays(2)));
    }

    public function test_dashboard_upcoming_appointments_are_grouped_and_labelled(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 10:00:00'));
        $emp = $this->makeUser('employee');
        $other = $this->makeUser('employee');

        $this->appt($emp, 'اجتماع جارٍ', now()->subMinutes(30), 60);
        $this->appt($emp, 'اجتماع المساء', now()->setTime(18, 0));
        $this->appt($emp, 'اجتماع الغد', now()->addDay()->setTime(11, 0));
        $this->appt($emp, 'اجتماع بعد خمسة أيام', now()->addDays(5)->setTime(9, 0));
        $this->appt($emp, 'اجتماع بعيد جدا', now()->addDays(20));
        $this->appt($emp, 'اجتماع ملغي', now()->addHours(3), 60, 'cancelled');
        $this->appt($other, 'اجتماع زميل', now()->addHours(2));
        $this->appt($emp, 'اجتماع انتهى', now()->subHours(3), 60);

        $r = $this->actingAs($emp)->get('/')->assertOk();
        $r->assertSee('اجتماع جارٍ')->assertSee('جارٍ الآن')
            ->assertSee('اجتماع المساء')->assertSee('بعد 8 ساعة')
            ->assertSee('اجتماع الغد')->assertSee('غداً')
            ->assertSee('اجتماع بعد خمسة أيام')->assertSee('الاثنين 7 ديسمبر')
            ->assertSee('قاعة 1')
            ->assertDontSee('اجتماع بعيد جدا')->assertDontSee('اجتماع ملغي')
            ->assertDontSee('اجتماع زميل')->assertDontSee('اجتماع انتهى');

        $r->assertSee('https://wa.me/?text=', false); // share button on every appointment
    }

    public function test_dashboard_empty_state(): void
    {
        $emp = $this->makeUser('employee');
        $this->actingAs($emp)->get('/')->assertSee('لا توجد مواعيد خلال الأسبوعين القادمين');
    }

    public function test_appointment_filters_and_order(): void
    {
        $sec = $this->makeUser('secretary');
        $this->appt($sec, 'موعد قديم منتهي', Carbon::parse('2026-01-10 09:00'), 60, 'done');
        $this->appt($sec, 'موعد مجدول يناير', Carbon::parse('2026-01-20 09:00'));
        $this->appt($sec, 'موعد مجدول مارس', Carbon::parse('2026-03-05 09:00'));

        $this->actingAs($sec)->get('/m/appointments?f_status=done')->assertSee('موعد قديم منتهي')->assertDontSee('موعد مجدول مارس');
        $this->actingAs($sec)->get('/m/appointments?f_from=2026-03-01')->assertSee('موعد مجدول مارس')->assertDontSee('موعد قديم منتهي');
        $this->actingAs($sec)->get('/m/appointments?f_from=2026-01-15&f_to=2026-02-01')->assertSee('موعد مجدول يناير')->assertDontSee('موعد مجدول مارس')->assertDontSee('موعد قديم منتهي');
        $this->actingAs($sec)->get('/m/appointments?f_user_id='.$sec->id.'&q='.urlencode('مارس'))->assertSee('موعد مجدول مارس')->assertDontSee('موعد مجدول يناير');

        // newest first
        $html = $this->actingAs($sec)->get('/m/appointments')->getContent();
        $this->assertLessThan(strpos($html, 'موعد مجدول يناير'), strpos($html, 'موعد مجدول مارس'));
    }
}
