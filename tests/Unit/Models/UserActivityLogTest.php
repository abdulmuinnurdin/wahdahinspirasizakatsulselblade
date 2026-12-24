<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

/** BR-ACT-02 (docs/prd/feature/09-audit-trail.md): user_activity_logs append-only. */
class UserActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_has_no_updated_at_column(): void
    {
        $this->assertTrue(Schema::hasColumn('user_activity_logs', 'created_at'));
        $this->assertFalse(Schema::hasColumn('user_activity_logs', 'updated_at'));
    }

    public function test_creating_a_row_sets_created_at_only(): void
    {
        $log = UserActivityLog::factory()->create();

        $this->assertNotNull($log->created_at);
        $this->assertArrayNotHasKey('updated_at', $log->getAttributes());
    }

    public function test_updating_a_row_is_rejected(): void
    {
        $log = UserActivityLog::factory()->create(['activity' => 'page.viewed']);

        try {
            $log->update(['activity' => 'tampered']);
            $this->fail('Updating an activity log must throw.');
        } catch (LogicException) {
            $this->assertDatabaseHas('user_activity_logs', ['id' => $log->id, 'activity' => 'page.viewed']);
        }
    }

    public function test_deleting_a_row_is_rejected(): void
    {
        $log = UserActivityLog::factory()->create();

        try {
            $log->delete();
            $this->fail('Deleting an activity log must throw.');
        } catch (LogicException) {
            $this->assertModelExists($log);
        }
    }

    public function test_user_relation_still_resolves_a_soft_deleted_user(): void
    {
        $user = User::factory()->create();
        $log = UserActivityLog::factory()->create(['user_id' => $user->id]);
        $user->delete();

        $this->assertTrue($user->is($log->fresh()->user));
    }

    public function test_metadata_is_cast_to_array(): void
    {
        $log = UserActivityLog::factory()->create(['metadata' => ['replayed' => true]]);

        $this->assertSame(['replayed' => true], $log->fresh()->metadata);
    }
}
