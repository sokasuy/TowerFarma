<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserPeriodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['rolename' => 'superuser']);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function inactivePeriods(): array
    {
        return [
            'sudah berakhir' => [['startdate' => '2000-01-01', 'enddate' => '2000-12-31']],
            'belum mulai' => [['startdate' => '2999-01-01']],
        ];
    }

    /**
     * @param  array<string, string>  $period
     */
    #[DataProvider('inactivePeriods')]
    public function test_users_outside_their_period_can_not_log_in_or_stay_logged_in(array $period): void
    {
        $user = User::factory()->create($period);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_last_day_of_the_period_still_counts(): void
    {
        $user = User::factory()->create(['enddate' => User::today()]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_an_end_dated_superuser_can_not_remove_the_only_permanent_one(): void
    {
        $permanent = User::factory()->superuser()->create();
        $temporary = User::factory()->superuser()->create(['enddate' => '2999-01-01']);
        $input = ['name' => $permanent->name, 'email' => $permanent->email, 'role' => 'superuser', 'startdate' => '2000-01-01'];

        $this->actingAs($temporary);
        $this->put(route('users.update', $permanent), [...$input, 'enddate' => '2999-01-01'])->assertSessionHasErrors('enddate');
        $this->patch(route('users.status', $permanent), ['is_active' => 0])->assertForbidden();

        $this->actingAs($permanent)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrors('password');

        $this->assertNull($permanent->refresh()->enddate);
        $this->assertTrue($permanent->is_active);
    }

    public function test_the_last_superuser_can_not_be_given_an_end_date(): void
    {
        $superuser = User::factory()->superuser()->create();

        $this->actingAs($superuser)->put(route('users.update', $superuser), [
            'name' => $superuser->name, 'email' => $superuser->email, 'role' => 'superuser',
            'startdate' => '2000-01-01', 'enddate' => '2999-01-01',
        ])->assertSessionHasErrors('enddate');

        $this->assertNull($superuser->refresh()->enddate);
    }
}
