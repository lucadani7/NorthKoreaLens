<?php

namespace App\Http\Controllers;

use App\Models\EditorialReport;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EditorialReportsController extends Controller
{
    public function create(Request $request): Response
    {
        $post = is_numeric($request->query('post'))
            ? Post::feed()->whereKey((int) $request->query('post'))->first(['id', 'title'])
            : null;
        $pageUrl = $request->query('url');

        return Inertia::render('editorial-reports/create', [
            'post' => $post === null ? null : [
                'id' => $post->id,
                'title' => $post->title,
            ],
            'pageUrl' => is_string($pageUrl) && mb_strlen($pageUrl) <= 2048 ? $pageUrl : '',
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'website' => ['prohibited'],
            'post_id' => [
                'nullable',
                'integer',
                Rule::exists('posts', 'id')->where(fn ($query) => $query
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->whereNull('deleted_at')),
            ],
            'page_url' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }

                    $isAbsoluteUrl = is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false;
                    $isLocalPath = is_string($value) && str_starts_with($value, '/') && ! str_starts_with($value, '//');

                    if (! $isAbsoluteUrl && ! $isLocalPath) {
                        $fail(__('Enter a valid URL or a path beginning with /.'));
                    }
                },
            ],
            'category' => ['required', Rule::in(array_keys(EditorialReport::CATEGORIES))],
            'excerpt' => ['nullable', 'string', 'max:5000'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'reporter_email' => ['nullable', 'email:rfc', 'max:255'],
        ]);

        if (blank($data['post_id'] ?? null) && blank($data['page_url'] ?? null)) {
            throw ValidationException::withMessages([
                'page_url' => __('Choose an article or enter the page URL this report is about.'),
            ]);
        }

        EditorialReport::create($data);

        return redirect()->route('editorial-reports.create', array_filter([
            'locale' => app()->getLocale(),
            'post' => $data['post_id'] ?? null,
        ]))->with('status', __('Thank you. Your editorial report has been received.'));
    }

    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = in_array($status, [EditorialReport::ACCEPTED, EditorialReport::REJECTED], true)
            ? $status
            : null;

        $reports = EditorialReport::query()
            ->public()
            ->where(function (Builder $query): void {
                $query->where('status', EditorialReport::ACCEPTED)
                    ->orWhere(function (Builder $query): void {
                        $query->where('status', EditorialReport::REJECTED)
                            ->whereNotNull('admin_reason')
                            ->where('admin_reason', '<>', '');
                    });
            })
            ->with(['post' => fn (BelongsTo $query) => $query
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->select(['id', 'title'])])
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->latest('reviewed_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (EditorialReport $report) => [
                'id' => $report->id,
                'categoryLabel' => $report->categoryLabel(),
                'isRejected' => $report->status === EditorialReport::REJECTED,
                'statusLabel' => $report->publicStatusLabel(),
                'postTitle' => $report->post?->title,
                'pageUrl' => $report->page_url,
                'excerpt' => $report->excerpt,
                'description' => $report->description,
                'adminReason' => $report->status === EditorialReport::REJECTED ? $report->admin_reason : null,
                'adminNote' => $report->status === EditorialReport::ACCEPTED ? $report->admin_note : null,
                'reviewedAt' => $report->reviewed_at?->toIso8601String(),
            ]);

        return Inertia::render('editorial-reports/index', [
            'reports' => $reports,
            'filter' => $status,
        ]);
    }
}
