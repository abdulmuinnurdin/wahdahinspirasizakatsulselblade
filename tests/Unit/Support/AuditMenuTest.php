<?php

namespace Tests\Unit\Support;

use App\Support\AuditMenu;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md FR-ACT-03: pemetaan route → menu_key + label id/en. */
class AuditMenuTest extends TestCase
{
    private AuditMenu $menus;

    protected function setUp(): void
    {
        parent::setUp();

        config(['audit.menus' => [
            'donatur.index' => ['label' => 'donatur.menu', 'routes' => ['donatur.index', 'donatur.show']],
            'broken.index' => ['label' => 'audit.key_that_does_not_exist', 'routes' => ['broken.index']],
        ]]);

        $this->menus = new AuditMenu;
    }

    public function test_detail_route_maps_to_its_parent_menu_key(): void
    {
        $this->assertSame('donatur.index', $this->menus->menuKeyFor('donatur.show'));
    }

    public function test_unmapped_route_falls_back_to_route_name(): void
    {
        $this->assertSame('hr.new-page', $this->menus->menuKeyFor('hr.new-page'));
        $this->assertNull($this->menus->menuKeyFor(null));
    }

    public function test_label_is_translated_per_locale(): void
    {
        $this->assertSame(trans('donatur.menu', [], 'id'), $this->menus->label('donatur.index', 'id'));
        $this->assertSame(trans('donatur.menu', [], 'en'), $this->menus->label('donatur.index', 'en'));
    }

    public function test_label_falls_back_to_menu_key_when_unknown_or_untranslated(): void
    {
        $this->assertSame('hr.new-page', $this->menus->label('hr.new-page'));
        $this->assertSame('broken.index', $this->menus->label('broken.index'));
    }
}
