<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_a_form_there_is_no_link(): void
    {
        config(['site.report_url' => null]);

        $this->get(route('about'))->assertInertia(fn (Assert $page) => $page->where('report', null));
    }

    public function test_with_a_form_every_page_gets_the_link(): void
    {
        config(['site.report_url' => 'https://forms.gle/abc', 'site.report_page_field' => 'entry.123']);

        $this->get(route('about'))->assertInertia(fn (Assert $page) => $page
            ->where('report.url', 'https://forms.gle/abc')
            ->where('report.pageField', 'entry.123'));
    }

    public function test_the_page_field_is_optional(): void
    {
        config(['site.report_url' => 'https://forms.gle/abc', 'site.report_page_field' => '']);

        $this->get(route('about'))->assertInertia(fn (Assert $page) => $page->where('report.pageField', null));
    }
}
