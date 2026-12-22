<?php

namespace Tests\Feature\Penghimpunan;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Halaman Penghimpunan › Zisco › Jadwal Penjemputan (FR-PHM-05, FR-PHM-12). */
class PickupSchedulePagesTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    public function test_page_renders_assign_panels_for_assign_permission_in_both_locales(): void
    {
        $user = $this->userWithPermissions(['pickup-schedule.view', 'pickup-schedule.assign']);

        foreach (['id', 'en'] as $locale) {
            $user->update(['language' => $locale]);
            app()->setLocale($locale);

            $this->actingAs($user)->get(route('penghimpunan.pickup-schedules.index'))
                ->assertOk()
                ->assertSee(__('penghimpunan.pickup_schedules.menu'))
                ->assertSee(__('penghimpunan.pickup_schedules.bulk_title'))
                ->assertSee(__('penghimpunan.pickup_schedules.manual_title'));
        }
    }

    public function test_view_only_user_sees_list_without_assign_panels(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['pickup-schedule.view']);

        $this->actingAs($user)->get(route('penghimpunan.pickup-schedules.index'))
            ->assertOk()
            ->assertDontSee('id="bulk-submit"', false)
            ->assertDontSee('id="manual-submit"', false);
    }

    public function test_record_permission_renders_record_result_modal_in_both_locales(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach (['pickup-schedule.record', 'pickup-schedule.record-on-behalf'] as $permission) {
            $user = $this->userWithPermissions(['pickup-schedule.view', $permission]);

            foreach (['id', 'en'] as $locale) {
                $user->update(['language' => $locale]);
                app()->setLocale($locale);

                $this->actingAs($user)->get(route('penghimpunan.pickup-schedules.index'))
                    ->assertOk()
                    ->assertSee('id="record-modal"', false)
                    ->assertSee(__('penghimpunan.pickup_schedules.outcome_completed'))
                    ->assertSee(__('penghimpunan.pickup_schedules.outcome_postponed'))
                    ->assertDontSee('id="bulk-submit"', false);
            }
        }
    }

    public function test_view_only_user_does_not_get_record_result_modal(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['pickup-schedule.view']);

        $this->actingAs($user)->get(route('penghimpunan.pickup-schedules.index'))
            ->assertOk()
            ->assertDontSee('id="record-modal"', false);
    }

    public function test_page_requires_view_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs(User::factory()->create())->get(route('penghimpunan.pickup-schedules.index'))->assertForbidden();
    }

    public function test_sidebar_links_to_pickup_schedules(): void
    {
        $user = $this->userWithPermissions(['pickup-schedule.view', 'zisco-container.view']);

        $this->actingAs($user)->get(route('penghimpunan.pundi.index'))
            ->assertOk()
            ->assertSee(route('penghimpunan.pickup-schedules.index'), false);
    }
}
