<?php

namespace Tests\Feature;

use App\Filament\Resources\EditorialReports\EditorialReportResource;
use App\Models\Category;
use App\Models\EditorialReport;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EditorialReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    public function test_the_form_can_preselect_a_published_article(): void
    {
        $post = $this->publishedPost();

        $this->get(route('editorial-reports.create', ['locale' => 'ro', 'post' => $post->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('editorial-reports/create')
                ->where('post.id', $post->id)
                ->where('post.title', $post->title)
                ->where('status', null)
            );
    }

    public function test_a_reader_can_submit_a_report_about_an_article(): void
    {
        $post = $this->publishedPost();

        $this->post(route('editorial-reports.store', ['locale' => 'ro']), [
            'post_id' => $post->id,
            'category' => EditorialReport::CATEGORY_TRANSLATION,
            'excerpt' => 'Fragmentul semnalat.',
            'description' => 'Traducerea acestui fragment poate fi mai clară.',
            'reporter_email' => 'reader@example.com',
        ])->assertRedirect(route('editorial-reports.create', ['locale' => 'ro', 'post' => $post->id]));

        $report = EditorialReport::query()->sole();

        $this->assertSame($post->id, $report->post_id);
        $this->assertSame('reader@example.com', $report->reporter_email);
        $this->assertSame(EditorialReport::PENDING, $report->status);
        $this->assertTrue($report->is_public);
        $this->assertNull($report->reviewed_at);
    }

    public function test_a_reader_can_submit_a_general_report_using_a_page_url(): void
    {
        $this->post(route('editorial-reports.store', ['locale' => 'ro']), [
            'page_url' => '/ro/editorial-policy',
            'category' => EditorialReport::CATEGORY_OTHER,
            'description' => 'Această pagină are nevoie de o clarificare.',
            'reporter_email' => '',
        ])->assertRedirect(route('editorial-reports.create', ['locale' => 'ro']));

        $this->assertDatabaseHas('editorial_reports', [
            'post_id' => null,
            'page_url' => '/ro/editorial-policy',
            'category' => EditorialReport::CATEGORY_OTHER,
            'reporter_email' => null,
            'status' => EditorialReport::PENDING,
        ]);
    }

    public function test_a_report_requires_an_article_or_page_url(): void
    {
        $this->from(route('editorial-reports.create', ['locale' => 'en']))
            ->post(route('editorial-reports.store', ['locale' => 'en']), [
                'category' => EditorialReport::CATEGORY_OTHER,
                'description' => 'There is a problem with this page.',
            ])
            ->assertSessionHasErrors('page_url');

        $this->assertDatabaseCount('editorial_reports', 0);
    }

    public function test_drafts_and_unpublished_posts_cannot_be_report_targets(): void
    {
        $draft = Post::factory()
            ->for(Category::where('slug', 'news')->firstOrFail())
            ->create(['published_at' => null]);

        $this->post(route('editorial-reports.store', ['locale' => 'en']), [
            'post_id' => $draft->id,
            'category' => EditorialReport::CATEGORY_OTHER,
            'description' => 'The article is not published yet.',
        ])->assertSessionHasErrors('post_id');

        $this->assertDatabaseCount('editorial_reports', 0);
    }

    public function test_the_honeypot_rejects_bots_without_storing_the_report(): void
    {
        $this->post(route('editorial-reports.store', ['locale' => 'en']), [
            'page_url' => '/en/about',
            'category' => EditorialReport::CATEGORY_OTHER,
            'description' => 'This is a filled honeypot test.',
            'website' => 'https://bot.example',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseCount('editorial_reports', 0);
    }

    public function test_the_public_journal_only_shows_public_reviewed_reports_and_never_emails(): void
    {
        $this->makeReport(EditorialReport::ACCEPTED, true, null, 'accepted@example.com', 'A useful clarification.');
        $this->makeReport(EditorialReport::REJECTED, true, 'The cited source does not support this claim.', 'rejected@example.com');
        $this->makeReport(EditorialReport::PENDING, true, null, 'pending@example.com');
        $this->makeReport(EditorialReport::ACCEPTED, false, null, 'private@example.com');
        $this->makeReport(EditorialReport::REJECTED, true, null, 'missing-reason@example.com');

        $response = $this->get(route('editorial-reports.index', ['locale' => 'ro']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('editorial-reports/index')
                ->where('reports.total', 2)
                ->has('reports.data', 2)
                ->where('reports.data.0.statusLabel', 'Refuzat')
                ->where('reports.data.0.isRejected', true)
                ->where('reports.data.0.adminReason', 'The cited source does not support this claim.')
                ->where('reports.data.1.statusLabel', 'Acceptat')
                ->where('reports.data.1.isRejected', false)
                ->where('reports.data.1.adminNote', 'A useful clarification.')
                ->where('filter', null)
            );

        $response->assertDontSee('accepted@example.com');
        $response->assertDontSee('rejected@example.com');
        $response->assertDontSee('pending@example.com');
        $response->assertDontSee('private@example.com');
        $response->assertDontSee('missing-reason@example.com');
    }

    public function test_the_public_journal_can_be_filtered_by_public_status(): void
    {
        $this->makeReport(EditorialReport::ACCEPTED, true);
        $this->makeReport(EditorialReport::REJECTED, true, 'Reason for rejection.');

        $this->get(route('editorial-reports.index', ['locale' => 'en', 'status' => EditorialReport::REJECTED]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reports.total', 1)
                ->where('reports.data.0.statusLabel', 'Refuzat')
                ->where('filter', EditorialReport::REJECTED)
            );
    }

    public function test_rejecting_a_report_requires_a_reason_and_sets_review_metadata(): void
    {
        $report = $this->makeReport(EditorialReport::PENDING, true);
        $reviewer = User::factory()->create();

        try {
            $report->reject('   ', $reviewer->id);
            $this->fail('A blank rejection reason should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('admin_reason', $exception->errors());
        }

        $report->reject('Not enough evidence for the suggested correction.', $reviewer->id, false);
        $report->refresh();

        $this->assertSame(EditorialReport::REJECTED, $report->status);
        $this->assertSame('Not enough evidence for the suggested correction.', $report->admin_reason);
        $this->assertSame($reviewer->id, $report->reviewed_by);
        $this->assertNotNull($report->reviewed_at);
        $this->assertFalse($report->is_public);
        $this->assertSame('Refuzat', $report->publicStatusLabel());
    }

    public function test_accepting_a_report_records_the_reviewer_and_public_clarification(): void
    {
        $report = $this->makeReport(EditorialReport::PENDING);
        $reviewer = User::factory()->create();

        $report->accept($reviewer->id, 'We corrected the translation.', true);
        $report->refresh();

        $this->assertSame(EditorialReport::ACCEPTED, $report->status);
        $this->assertSame('We corrected the translation.', $report->admin_note);
        $this->assertSame($reviewer->id, $report->reviewed_by);
        $this->assertNotNull($report->reviewed_at);
        $this->assertTrue($report->is_public);
        $this->assertSame('Acceptat', $report->publicStatusLabel());
    }

    public function test_filament_moderation_is_admin_only_and_shows_a_pending_badge(): void
    {
        $this->makeReport(EditorialReport::PENDING);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->get('/admin/editorial-reports')->assertRedirect();
        $this->actingAs($admin)->get('/admin/editorial-reports')->assertOk();

        $this->assertSame('1', EditorialReportResource::getNavigationBadge());
    }

    private function publishedPost(): Post
    {
        return Post::factory()
            ->for(Category::where('slug', 'news')->firstOrFail())
            ->create(['published_at' => now()->subMinute()]);
    }

    private function makeReport(
        string $status,
        bool $isPublic = true,
        ?string $adminReason = null,
        ?string $reporterEmail = null,
        ?string $adminNote = null,
    ): EditorialReport {
        $report = new EditorialReport([
            'page_url' => '/ro/about',
            'category' => EditorialReport::CATEGORY_OTHER,
            'description' => 'A sample report with enough detail.',
            'reporter_email' => $reporterEmail,
        ]);
        $report->forceFill([
            'status' => $status,
            'admin_reason' => $adminReason,
            'admin_note' => $adminNote,
            'is_public' => $isPublic,
            'reviewed_at' => $status === EditorialReport::PENDING ? null : now(),
        ])->save();

        return $report;
    }
}
