<?php

namespace Tests\Unit\Support;

use App\Support\UserActivityDescription;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class UserActivityDescriptionTest extends TestCase
{
    public function test_menu_label_uses_audit_menu_mapping_in_current_locale(): void
    {
        App::setLocale('id');
        $this->assertSame(__('donatur.menu'), UserActivityDescription::menuLabel('donatur.index'));

        App::setLocale('en');
        $this->assertSame(__('donatur.menu'), UserActivityDescription::menuLabel('donatur.index'));
    }

    public function test_menu_label_without_mapping_is_built_from_the_menu_key(): void
    {
        $this->assertSame('Unmapped Thing', UserActivityDescription::menuLabel('unmapped-thing.index'));
    }

    public function test_menu_label_is_null_for_empty_key(): void
    {
        $this->assertNull(UserActivityDescription::menuLabel(null));
        $this->assertNull(UserActivityDescription::menuLabel(''));
    }
}
