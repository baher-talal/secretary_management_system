<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function loginAs(string $login, string $password = 'password')
    {
        $this->post('/logout'); // make sure the guest middleware does not skip the attempt
        return $this->post('/login', ['login' => $login, 'password' => $password]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/m/tasks')->assertRedirect(route('login'));
    }

    public function test_login_with_employee_number_and_logout(): void
    {
        $user = $this->makeUser('employee', null, ['employee_number' => '11584']);

        $this->post('/login', ['login' => '11584', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_employee_numbers_start_from_one_without_an_upper_limit(): void
    {
        $one = $this->makeUser('employee', null, ['employee_number' => '1']);
        $big = $this->makeUser('employee', null, ['employee_number' => '9876543210123456789']);

        $this->loginAs('1')->assertRedirect('/');
        $this->assertAuthenticatedAs($one);

        $this->loginAs('9876543210123456789')->assertRedirect('/');
        $this->assertAuthenticatedAs($big);
    }

    public function test_login_with_email_is_case_insensitive(): void
    {
        $user = $this->makeUser('employee', null, ['email' => 'Ali.Hassan@Test.COM']);

        $this->assertSame('ali.hassan@test.com', $user->email);
        $this->loginAs('ALI.HASSAN@test.com')->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_mobile_number_in_any_common_format(): void
    {
        $user = $this->makeUser('employee', null, ['phone' => '010 1234-5678']);
        $this->assertSame('01012345678', $user->phone);

        foreach (['01012345678', '010 1234 5678', '+201012345678', '00201012345678'] as $login) {
            $this->loginAs($login)->assertRedirect('/');
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_wrong_password_or_unknown_login_is_rejected(): void
    {
        $this->makeUser('employee', null, ['employee_number' => '11584', 'email' => 'a@test.com', 'phone' => '01011111111']);

        foreach (['11584', 'a@test.com', '01011111111', '99999', 'nobody@test.com', '01099999999', 'abc'] as $login) {
            $this->loginAs($login, 'wrong-or-unknown')->assertSessionHasErrors('login');
            $this->assertGuest();
        }
        $this->loginAs('99999')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_an_employee_number_is_never_confused_with_a_mobile_number(): void
    {
        $a = $this->makeUser('employee', null, ['employee_number' => '1012345678']);
        $b = $this->makeUser('employee', null, ['phone' => '01012345678']);

        $this->loginAs('1012345678')->assertRedirect('/');
        $this->assertAuthenticatedAs($a);

        $this->loginAs('01012345678')->assertRedirect('/');
        $this->assertAuthenticatedAs($b);
    }

    public function test_a_mobile_number_shared_by_two_accounts_logs_nobody_in(): void
    {
        $this->makeUser('employee', null, ['phone' => '01022222222']);
        $this->makeUser('employee', null, ['phone' => '01022222222']);

        $this->loginAs('01022222222')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_seeded_admin_can_log_in(): void
    {
        $this->post('/login', ['login' => '1', 'password' => 'admin'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_login_page_mentions_the_three_ways(): void
    {
        $this->get('/login')->assertOk()->assertSee('رقم الموظف')->assertSee('البريد')->assertSee('الموبايل');
    }
}
