<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MobilePaddingTest extends TestCase
{
    /** A page with its own <head> that misses the partial keeps the desktop spacing on phones. */
    public function test_every_public_page_shell_loads_the_phone_spacing(): void
    {
        $shells = collect(File::allFiles(resource_path('views')))
            ->reject(fn ($file) => preg_match('#^(admin|emails|errors|vendor)[\\\\/]|analytics-pdf|service-providers.dashboard#', $file->getRelativePathname()))
            ->filter(fn ($file) => stripos($file->getContents(), '<!DOCTYPE') !== false);

        $this->assertNotEmpty($shells);

        foreach ($shells as $file) {
            $this->assertStringContainsString("@include('partials.mobile-pad')", $file->getContents(), $file->getRelativePathname());
        }
    }

    public function test_the_admin_panel_keeps_its_own_spacing(): void
    {
        $this->assertStringContainsString('body:not(.admin-route-active) { --pad: .7; }', view('partials.mobile-pad')->render());
    }
}
