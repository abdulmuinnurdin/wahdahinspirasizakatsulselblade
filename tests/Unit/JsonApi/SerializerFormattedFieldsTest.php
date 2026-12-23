<?php

namespace Tests\Unit\JsonApi;

use App\JsonApi\Serializers\AuditLogSerializer;
use App\JsonApi\Serializers\UserAccessSerializer;
use App\Models\AuditLog\AuditLog;
use App\Models\UserAccess\UserAccess;
use Tests\TestCase;

class SerializerFormattedFieldsTest extends TestCase
{
    /** Penjaga standar: field tanggal/uang baru tanpa pasangan `_formatted` harus gagal di sini. */
    public function test_every_date_and_money_attribute_has_formatted_pair(): void
    {
        $pattern = "/'(\w+)' => (?:[^\n]*->to(?:DateString|DateTimeString|Iso8601String)\(\)|\\$\w+->(?:\w+_)?(?:income|expense|amount)),\n(.*)/";
        $checked = 0;

        foreach (glob(app_path('JsonApi/Serializers/*.php')) as $file) {
            $source = str_replace("\r\n", "\n", file_get_contents($file));
            preg_match_all($pattern, $source, $matches, PREG_SET_ORDER);

            foreach ($matches as [, $attribute, $nextLine]) {
                $this->assertStringContainsString(
                    "'{$attribute}_formatted' => ApiFormat::",
                    $nextLine,
                    basename($file).": '{$attribute}' belum punya pasangan '{$attribute}_formatted'.",
                );
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_audit_log_created_at_is_formatted_as_local_datetime(): void
    {
        $log = new AuditLog;
        $log->created_at = '2026-12-15 07:12:00';

        $attributes = AuditLogSerializer::resource($log)['attributes'];

        $this->assertSame('2026-12-15 07:12:00', $attributes['created_at']);
        $this->assertSame('15 Desember 2026, 15:12', $attributes['created_at_formatted']);
    }

    public function test_user_access_period_is_formatted_as_date_only(): void
    {
        $access = new UserAccess;
        $access->starts_at = '2026-12-15';

        $attributes = UserAccessSerializer::resource($access)['attributes'];

        $this->assertSame('15 Desember 2026', $attributes['starts_at_formatted']);
        $this->assertNull($attributes['ends_at_formatted']);
    }
}
