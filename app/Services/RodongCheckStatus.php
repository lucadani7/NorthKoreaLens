<?php

namespace App\Services;

use App\Models\Post;
use App\Models\RodongRevision;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class RodongCheckStatus
{
    public const NEVER_CHECKED = 'never';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    /** @return Builder<Post> */
    public function articles(): Builder
    {
        $successAt = 'COALESCE(rodong_success.last_confirmed_at, rodong_success.checked_at)';

        return Post::forRodongRewind()
            ->leftJoin('rodong_revisions as rodong_success', fn (JoinClause $join) => $join->where(
                'rodong_success.id', '=', $this->checks()->select('id')->whereNotNull('title')->latest('id')->limit(1),
            ))
            ->leftJoin('rodong_revisions as rodong_failure', fn (JoinClause $join) => $join->where(
                'rodong_failure.id', '=', $this->checks()->select('id')->where('status', RodongRevision::FAILED)->latest('id')->limit(1),
            ))
            ->select('posts.*')
            ->selectRaw("{$successAt} AS last_success_at")
            ->addSelect('rodong_failure.checked_at as last_failure_at', 'rodong_failure.error as last_failure_reason')
            ->selectSub($this->consecutiveFailures()->selectRaw('COUNT(*)'), 'consecutive_failures')
            ->withCasts(['last_success_at' => 'datetime', 'last_failure_at' => 'datetime', 'consecutive_failures' => 'integer']);
    }

    public function consecutiveFailures(): QueryBuilder
    {
        return $this->checks()->where('status', RodongRevision::FAILED)
            ->where(function (QueryBuilder $query): void {
                $query->whereNull('rodong_success.id')
                    ->orWhereColumn('rodong_revisions.id', '>', 'rodong_success.last_confirmed_after_failure_id')
                    ->orWhere(function (QueryBuilder $legacy): void {
                        // Before markers existed, recover the order from saved times and revision IDs.
                        $legacy->whereNull('rodong_success.last_confirmed_after_failure_id')
                            ->whereRaw('(rodong_revisions.checked_at > COALESCE(rodong_success.last_confirmed_at, rodong_success.checked_at)
                                OR (rodong_revisions.checked_at = COALESCE(rodong_success.last_confirmed_at, rodong_success.checked_at)
                                    AND rodong_revisions.id > rodong_success.id))');
                    });
            });
    }

    private function checks(): QueryBuilder
    {
        return DB::table('rodong_revisions')
            ->whereColumn('rodong_revisions.post_id', 'posts.id')
            ->whereColumn('rodong_revisions.source_url', 'posts.original_url');
    }
}
