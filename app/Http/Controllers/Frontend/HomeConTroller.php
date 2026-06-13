<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    private const HOME_CATEGORY_LABELS = [
        'phong-tro' => 'Phòng trọ',
        'nha-nguyen-can' => 'Nhà nguyên căn',
        'chung-cu' => 'Căn hộ',
    ];

    public function index(Request $request)
    {
        $categories = $this->frontendCategories();
        $activeCategorySlug = $request->input('category');
        $sectionCategories = $activeCategorySlug
            ? $categories->where('slug', $activeCategorySlug)->values()
            : $categories;

        $baseQuery = $this->basePostQuery($request, false);
        $homeSections = $sectionCategories->map(function (Category $category) use ($baseQuery) {
            return [
                'category' => $category,
                'title' => $this->displayCategoryName($category),
                'posts' => $this->applyPublicSort((clone $baseQuery)
                    ->where('posts.category_id', $category->id))
                    ->limit(12)
                    ->get(),
            ];
        });

        $totalPosts = $this->publicPostStatsQuery()->count();
        $totalProvinces = Province::count();
        $newPostsToday = $this->publicPostStatsQuery()
            ->whereDate('created_at', today())
            ->count();
        $totalViewsPerDay = $this->publicPostStatsQuery()->sum('view_count');

        return view('frontend.home', compact(
            'categories',
            'homeSections',
            'totalPosts',
            'totalProvinces',
            'newPostsToday',
            'totalViewsPerDay'
        ));
    }

    public function category_show(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)
            ->where('status', 'show')
            ->firstOrFail();

        abort_unless(array_key_exists($category->slug, self::HOME_CATEGORY_LABELS), 404);

        $posts = $this->applyPublicSort($this->basePostQuery($request, false)
            ->where('posts.category_id', $category->id))
            ->paginate(20)
            ->withQueryString();

        $title = $this->displayCategoryName($category) . ' cho thuê';
        $categories = $this->frontendCategories();

        return view('frontend.all-post', compact('posts', 'category', 'title', 'categories'));
    }

    public function show($id, $slug = null)
    {
        $post = Post::with([
            'images',
            'amenities',
            'ward.district.province',
            'category',
            'user',
            'membership',
            'postModerations' => fn($q) => $q->latest(),
        ])
            ->where('status', 'approved')
            ->where('is_visible_admin', true)
            ->where('is_visible_owner', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->findOrFail($id);

        $post->increment('view_count');
        $post->refresh();

        $provinceId = $post->ward?->district?->province_id;
        $relatedPosts = Post::with(['images', 'ward.district.province', 'membership'])
            ->where('posts.id', '!=', $post->id)
            ->where('posts.status', 'approved')
            ->where('posts.is_visible_admin', true)
            ->where('posts.is_visible_owner', true)
            ->where(function ($q) {
                $q->whereNull('posts.expires_at')
                    ->orWhere('posts.expires_at', '>', now());
            })
            ->when($provinceId, function ($query) use ($provinceId) {
                $query->whereHas('ward.district', function ($q) use ($provinceId) {
                    $q->where('province_id', $provinceId);
                });
            })
            ->leftJoin('memberships', 'posts.membership_id', '=', 'memberships.id')
            ->select('posts.*')
            ->orderByRaw('CASE WHEN posts.hot_ad_expires_at IS NOT NULL AND posts.hot_ad_expires_at > CURRENT_TIMESTAMP THEN 1 ELSE 0 END DESC')
            ->orderByDesc('posts.hot_ad_priority')
            ->orderByDesc(DB::raw('COALESCE(memberships.priority, 0)'))
            ->orderByRaw('COALESCE(posts.pushed_at, posts.created_at) DESC')
            ->limit(6)
            ->get();

        return view('frontend.show', compact('post', 'relatedPosts'));
    }

    public function allPost(Request $request)
    {
        $posts = $this->applyPublicSort($this->basePostQuery($request))
            ->paginate(20)
            ->withQueryString();

        $title = 'Tất cả tin đăng';
        $categories = $this->frontendCategories();
        $category = null;

        return view('frontend.all-post', compact('posts', 'category', 'title', 'categories'));
    }

    public function new_post()
    {
        return redirect()->route('frontend.home');
    }

    private function frontendCategories()
    {
        return Category::where('status', 'show')
            ->whereIn('slug', array_keys(self::HOME_CATEGORY_LABELS))
            ->orderByRaw("
                CASE slug
                    WHEN 'phong-tro' THEN 1
                    WHEN 'nha-nguyen-can' THEN 2
                    WHEN 'chung-cu' THEN 3
                    ELSE 4
                END
            ")
            ->get()
            ->map(function (Category $category) {
                $category->display_name = $this->displayCategoryName($category);
                return $category;
            });
    }

    private function displayCategoryName(Category $category): string
    {
        return self::HOME_CATEGORY_LABELS[$category->slug] ?? $category->name;
    }

    private function publicPostStatsQuery()
    {
        return Post::where('status', 'approved')
            ->where('is_visible_admin', true)
            ->where('is_visible_owner', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    private function basePostQuery(Request $request, bool $applyCategory = true)
    {
        $query = Post::with(['images', 'ward.district.province', 'category', 'membership', 'user', 'amenities'])
            ->leftJoin('memberships', 'posts.membership_id', '=', 'memberships.id')
            ->select('posts.*')
            ->where('posts.status', 'approved')
            ->where('posts.is_visible_admin', true)
            ->where('posts.is_visible_owner', true)
            ->where(function ($q) {
                $q->whereNull('posts.expires_at')
                    ->orWhere('posts.expires_at', '>', now());
            });

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('posts.title', 'like', "%{$keyword}%")
                    ->orWhere('posts.address', 'like', "%{$keyword}%");
            });
        }

        if ($applyCategory && $request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        if ($request->filled('district')) {
            $query->where('posts.district_id', $request->district);
        }

        if ($request->filled('ward')) {
            $query->where('posts.ward_id', $request->ward);
        }

        if ($request->filled('min_price') && is_numeric($request->min_price)) {
            $query->where('posts.price', '>=', (float) $request->min_price * 1000000);
        }

        if ($request->filled('max_price') && is_numeric($request->max_price) && (float) $request->max_price < 50) {
            $query->where('posts.price', '<=', (float) $request->max_price * 1000000);
        } elseif ($request->filled('price') && $request->price !== 'all' && !$request->filled('min_price')) {
            $this->applyPricePreset($query, $request->price);
        }

        if ($request->filled('area') && $request->area !== 'all') {
            $this->applyAreaPreset($query, $request->area);
        }

        return $query;
    }

    private function applyPublicSort($query)
    {
        return $query
            ->orderByRaw('CASE WHEN posts.hot_ad_expires_at IS NOT NULL AND posts.hot_ad_expires_at > CURRENT_TIMESTAMP THEN 1 ELSE 0 END DESC')
            ->orderByDesc('posts.hot_ad_priority')
            ->orderByDesc(DB::raw('COALESCE(memberships.priority, 0)'))
            ->orderByRaw('COALESCE(posts.pushed_at, posts.created_at) DESC')
            ->orderByDesc('posts.created_at');
    }

    private function applyPricePreset($query, string $price): void
    {
        match ($price) {
            'Dưới 1 triệu' => $query->where('posts.price', '<', 1000000),
            '1 - 10 triệu' => $query->whereBetween('posts.price', [1000000, 10000000]),
            '10 - 30 triệu' => $query->whereBetween('posts.price', [10000000, 30000000]),
            '30 - 50 triệu' => $query->whereBetween('posts.price', [30000000, 50000000]),
            'Trên 50 triệu' => $query->where('posts.price', '>', 50000000),
            '1 - 2 triệu' => $query->whereBetween('posts.price', [1000000, 2000000]),
            '2 - 3 triệu' => $query->whereBetween('posts.price', [2000000, 3000000]),
            '3 - 5 triệu' => $query->whereBetween('posts.price', [3000000, 5000000]),
            '5 - 7 triệu' => $query->whereBetween('posts.price', [5000000, 7000000]),
            '7 - 10 triệu' => $query->whereBetween('posts.price', [7000000, 10000000]),
            'Trên 10 triệu' => $query->where('posts.price', '>', 10000000),
            default => null,
        };
    }

    private function applyAreaPreset($query, string $area): void
    {
        match ($area) {
            'Dưới 20m²' => $query->where('posts.area', '<', 20),
            '20 - 30m²' => $query->whereBetween('posts.area', [20, 30]),
            '30 - 50m²' => $query->whereBetween('posts.area', [30, 50]),
            '50 - 70m²' => $query->whereBetween('posts.area', [50, 70]),
            'Trên 70m²' => $query->where('posts.area', '>', 70),
            default => null,
        };
    }
}
