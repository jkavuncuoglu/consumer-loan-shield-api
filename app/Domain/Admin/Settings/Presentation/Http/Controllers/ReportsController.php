<?php

namespace App\Domain\Admin\Settings\Presentation\Http\Controllers;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Comment;
use App\Domain\Content\Posts\Models\Post;
use App\Domain\SocialPublishing\Models\SocialPost;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController
{
    public function index(): Response
    {
        // KPIs
        $totalPosts = Post::query()->count();
        $publishedLast30 = Post::query()
            ->where('status', PostStatus::Published)
            ->where('published_at', '>=', now()->subDays(30))
            ->count();
        $drafts = Post::query()->where('status', PostStatus::Draft)->count();
        $totalComments = Comment::query()->count();

        // Social posts by status
        $socialByStatusRaw = SocialPost::query()
            ->select('status', DB::raw('count(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status')
            ->toArray();
        $socialByStatus = [
            'scheduled' => (int)($socialByStatusRaw['scheduled'] ?? 0),
            'publishing' => (int)($socialByStatusRaw['publishing'] ?? 0),
            'published' => (int)($socialByStatusRaw['published'] ?? 0),
            'failed' => (int)($socialByStatusRaw['failed'] ?? 0),
            'canceled' => (int)($socialByStatusRaw['canceled'] ?? 0),
            'draft' => (int)($socialByStatusRaw['draft'] ?? 0),
        ];

        // Top categories by published posts (top 5)
        $topCategories = Post::query()
            ->select('categories.name', DB::raw('count(posts.id) as cnt'))
            ->join('categories', 'categories.id', '=', 'posts.category_id')
            ->where('posts.status', PostStatus::Published->value)
            ->groupBy('categories.name')
            ->orderByDesc('cnt')
            ->limit(5)
            ->get();

        // Published posts per month for last 6 months including current
        $labels = [];
        $series = [];
        $months = [];
        $cursor = Carbon::now()->startOfMonth()->subMonths(5);
        for ($i = 0; $i < 6; $i++) {
            $months[] = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
            $cursor = $cursor->copy()->addMonth();
        }

        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            $byMonth = Post::query()
                ->select(DB::raw("to_char(published_at, 'YYYY-MM') as ym"), DB::raw('count(*) as cnt'))
                ->where('status', PostStatus::Published->value)
                ->where('published_at', '>=', Carbon::now()->startOfMonth()->subMonths(5))
                ->groupBy('ym')
                ->pluck('cnt', 'ym')
                ->toArray();
        } else {
            $byMonth = Post::query()
                ->select(DB::raw("DATE_FORMAT(published_at, '%Y-%m') as ym"), DB::raw('count(*) as cnt'))
                ->where('status', PostStatus::Published->value)
                ->where('published_at', '>=', Carbon::now()->startOfMonth()->subMonths(5))
                ->groupBy('ym')
                ->pluck('cnt', 'ym')
                ->toArray();
        }

        foreach ($months as $ym) {
            $series[] = (int)($byMonth[$ym] ?? 0);
        }

        $chartData = [
            'labels' => $labels,
            'series' => [$series],
        ];

        return Inertia::render('admin/Reports', [
            'title' => 'Reports',
            'kpis' => [
                'totalPosts' => $totalPosts,
                'publishedLast30' => $publishedLast30,
                'drafts' => $drafts,
                'totalComments' => $totalComments,
                'social' => $socialByStatus,
            ],
            'chartData' => $chartData,
            'topCategories' => $topCategories,
        ]);
    }
}
