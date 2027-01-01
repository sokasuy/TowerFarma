<?php

namespace Tests\Feature;

use App\Actions\Period\OpenPeriod;
use App\Models\PeriodStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PeriodStatusTest extends TestCase
{
    use RefreshDatabase;

    private function period(): PeriodStatus
    {
        app(OpenPeriod::class)->handle('FormPembelian', '2026-12-10', 'x', 'tglfaktur');

        return PeriodStatus::query()->firstOrFail();
    }

    private function signIn(string $role = 'admin', bool $update = true): void
    {
        DB::table('msroleright')->insert(['role' => $role, 'formname' => 'FormPeriodStatus', 'melihat' => true, 'memperbaharui' => $update]);
        $this->actingAs(User::factory()->create(['role' => $role, 'name' => 'Sari']));
    }

    public function test_a_role_without_rights_is_refused_and_a_view_only_role_cannot_save(): void
    {
        $period = $this->period();
        $this->actingAs(User::factory()->create(['role' => 'kasir']));
        $this->get(route('periods.index'))->assertForbidden();
        $this->put(route('periods.update', $period), ['periodstatus' => 'CLOSED'])->assertForbidden();

        $this->signIn('gudang', false);
        $this->get(route('periods.edit', $period))->assertOk()->assertSeeInOrder(['<fieldset', 'disabled'], false)->assertDontSee('Simpan');
        $this->put(route('periods.update', $period), ['periodstatus' => 'CLOSED'])->assertForbidden();
        $this->assertDatabaseHas('trperiodstatus', ['periodstatus' => 'OPEN']);
    }

    public function test_only_the_status_can_be_changed_and_it_controls_input(): void
    {
        $period = $this->period();
        $this->signIn();
        $open = app(OpenPeriod::class);
        $this->get(route('periods.index'))->assertOk()->assertSee('DEC-26');

        $this->put(route('periods.update', $period), ['periodstatus' => 'SHUT'])->assertSessionHasErrors('periodstatus');
        $this->put(route('periods.update', $period), ['periodstatus' => 'CLOSED', 'periodname' => 'JAN-30', 'trxsource' => 'X'])
            ->assertRedirect(route('periods.index'));

        $this->assertDatabaseHas('trperiodstatus', ['periodname' => 'DEC-26', 'trxsource' => 'FormPembelian', 'periodstatus' => 'CLOSED', 'userid' => 'Sari']);
        $this->assertSame([], $open->openStarts('FormPembelian'));
        $this->assertThrows(fn () => $open->assertOpen('FormPembelian', '2026-12-10', 'tglfaktur'), ValidationException::class);

        $this->put(route('periods.update', $period), ['periodstatus' => 'OPEN']);
        $open->assertOpen('FormPembelian', '2026-12-10', 'tglfaktur');
        $this->assertSame(['2026-12-01' => 'DEC-26'], $open->openStarts('FormPembelian'));
    }

    public function test_the_master_submenu_comes_first_in_every_menu_group(): void
    {
        foreach (config('adminlte.menu') as $group) {
            $names = array_column($group['submenu'] ?? [], 'text');

            if (in_array('Master', $names, true)) {
                $this->assertSame('Master', $names[0], $group['text']);
            }
        }
    }
}
