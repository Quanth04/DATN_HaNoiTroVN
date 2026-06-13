<?php

namespace App\Services;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\District;
use App\Models\Post;
use App\Models\Province;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatbotService
{
    private const NO_RESULT_MESSAGE = 'Hiện tại mình chưa tìm thấy phòng phù hợp với yêu cầu của bạn. Bạn có muốn mở rộng khu vực hoặc khoảng giá không?';

    private const CATEGORY_MAP = [
        'nha_tro' => ['nha tro', 'nhà trọ', 'phong tro', 'phòng trọ'],
        'phong_tro' => ['phong tro', 'phòng trọ'],
        'nha_nguyen_can' => ['nha nguyen can', 'nhà nguyên căn'],
        'can_ho' => ['can ho', 'căn hộ', 'chung cu', 'chung cư'],
        'ky_tuc_xa' => ['ky tuc xa', 'ký túc xá'],
    ];

    public function search(string $message): array
    {
        $filters = $this->extractFilters($message);
        $posts = $this->queryPosts($filters);
        $cards = $posts->map(fn(Post $post) => $this->postCard($post))->values();

        return [
            'message' => $cards->isEmpty()
                ? self::NO_RESULT_MESSAGE
                : 'Mình tìm thấy ' . $cards->count() . ' phòng phù hợp với yêu cầu của bạn.',
            'filters' => $filters,
            'results' => $cards,
        ];
    }

    private function extractFilters(string $message): array
    {
        $fallback = $this->fallbackFilters($message);
        $apiKey = (string) config('services.gemini.api_key');

        if ($apiKey === '') {
            return $fallback;
        }

        try {
            $model = config('services.gemini.model', 'gemini-1.5-flash');
            $response = Http::timeout(12)
                ->retry(1, 300)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [[
                        'parts' => [[
                            'text' => $this->geminiPrompt($message),
                        ]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('Gemini chatbot request failed', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 500),
                ]);

                return $fallback;
            }

            $text = data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $filters = json_decode($text, true);

            if (!is_array($filters)) {
                preg_match('/\{.*\}/s', $text, $matches);
                $filters = isset($matches[0]) ? json_decode($matches[0], true) : null;
            }

            if (!is_array($filters)) {
                return $fallback;
            }

            return $this->sanitizeFilters(array_replace($fallback, $filters));
        } catch (\Throwable $exception) {
            Log::warning('Gemini chatbot exception', [
                'message' => $exception->getMessage(),
            ]);

            return $fallback;
        }
    }

    private function geminiPrompt(string $message): string
    {
        return <<<PROMPT
Bạn là bộ phân tích điều kiện tìm phòng trọ cho website HaNoiTroVN.
Chỉ trả về JSON hợp lệ, không giải thích, không markdown.
Không tự tạo dữ liệu phòng.

Các key được phép:
{
  "province": string|null,
  "district": string|null,
  "ward": string|null,
  "min_price": number|null,
  "max_price": number|null,
  "min_area": number|null,
  "max_area": number|null,
  "min_occupants": number|null,
  "type": "nha_tro"|"phong_tro"|"nha_nguyen_can"|"can_ho"|"ky_tuc_xa"|null,
  "status": "available"|"occupied"|null,
  "amenities": array,
  "nearby": string|null,
  "utilities_question": boolean
}

Quy đổi giá tiền sang VND. Ví dụ "dưới 3 triệu" là max_price 3000000.
Nếu người dùng hỏi "còn phòng trống" thì status là "available".
Nếu không chắc điều kiện nào thì để null hoặc mảng rỗng.

Câu hỏi: "{$message}"
PROMPT;
    }

    private function fallbackFilters(string $message): array
    {
        $normalized = $this->normalize($message);

        $filters = [
            'province' => $this->matchLocation($message, Province::query()->select(['name', 'slug'])->get()),
            'district' => $this->matchLocation($message, District::query()->select(['name', 'slug'])->get()),
            'ward' => $this->matchLocation($message, Ward::query()->select(['name', 'slug'])->get()),
            'min_price' => null,
            'max_price' => null,
            'min_area' => null,
            'max_area' => null,
            'min_occupants' => null,
            'type' => $this->detectType($normalized),
            'status' => $this->detectStatus($normalized),
            'amenities' => $this->detectAmenities($message),
            'nearby' => $this->detectNearby($message),
            'utilities_question' => Str::contains($normalized, ['dien nuoc', 'gia dien', 'gia nuoc', 'dien va nuoc']),
        ];

        $this->detectPrice($normalized, $filters);
        $this->detectArea($normalized, $filters);
        $this->detectOccupants($normalized, $filters);

        return $this->sanitizeFilters($filters);
    }

    private function sanitizeFilters(array $filters): array
    {
        $allowedTypes = array_keys(self::CATEGORY_MAP);
        $allowedStatuses = ['available', 'occupied'];

        return [
            'province' => $this->nullableString($filters['province'] ?? null),
            'district' => $this->nullableString($filters['district'] ?? null),
            'ward' => $this->nullableString($filters['ward'] ?? null),
            'min_price' => $this->nullablePrice($filters['min_price'] ?? null),
            'max_price' => $this->nullablePrice($filters['max_price'] ?? null),
            'min_area' => $this->nullableNumber($filters['min_area'] ?? null),
            'max_area' => $this->nullableNumber($filters['max_area'] ?? null),
            'min_occupants' => $this->nullableNumber($filters['min_occupants'] ?? null),
            'type' => in_array($filters['type'] ?? null, $allowedTypes, true) ? $filters['type'] : null,
            'status' => in_array($filters['status'] ?? null, $allowedStatuses, true) ? $filters['status'] : null,
            'amenities' => collect($filters['amenities'] ?? [])
                ->filter(fn($item) => is_string($item) && trim($item) !== '')
                ->map(fn($item) => trim($item))
                ->values()
                ->all(),
            'nearby' => $this->nullableString($filters['nearby'] ?? null),
            'utilities_question' => (bool) ($filters['utilities_question'] ?? false),
        ];
    }

    private function queryPosts(array $filters): Collection
    {
        $query = Post::with(['images', 'category', 'ward.district.province', 'amenities'])
            ->leftJoin('memberships', 'posts.membership_id', '=', 'memberships.id')
            ->select('posts.*')
            ->where('posts.status', 'approved')
            ->where('posts.is_visible_admin', true)
            ->where('posts.is_visible_owner', true)
            ->where(function (Builder $q) {
                $q->whereNull('posts.expires_at')
                    ->orWhere('posts.expires_at', '>', now());
            });

        $this->applyLocationFilters($query, $filters);
        $this->applyRangeFilters($query, $filters);
        $this->applyCategoryFilter($query, $filters['type'] ?? null);
        $this->applyAmenityFilters($query, $filters['amenities'] ?? []);
        $this->applyNearbyFilter($query, $filters['nearby'] ?? null);
        $this->applyOccupantFilter($query, $filters['min_occupants'] ?? null);

        if (($filters['status'] ?? null) === 'occupied') {
            return collect();
        }

        return $query
            ->orderByRaw('CASE WHEN posts.hot_ad_expires_at IS NOT NULL AND posts.hot_ad_expires_at > CURRENT_TIMESTAMP THEN 1 ELSE 0 END DESC')
            ->orderByDesc('posts.hot_ad_priority')
            ->orderByDesc('memberships.priority')
            ->orderByRaw('COALESCE(posts.pushed_at, posts.created_at) DESC')
            ->limit(6)
            ->get();
    }

    private function applyLocationFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['province'])) {
            $province = $this->normalize($filters['province']);
            $query->whereHas('ward.district.province', function (Builder $q) use ($province) {
                $q->where('name', 'like', '%' . $province . '%')
                    ->orWhere('slug', 'like', '%' . Str::slug($province) . '%');
            });
        }

        if (!empty($filters['district'])) {
            $district = $this->normalize($filters['district']);
            $query->whereHas('district', function (Builder $q) use ($district) {
                $q->where('name', 'like', '%' . $district . '%')
                    ->orWhere('slug', 'like', '%' . Str::slug($district) . '%');
            });
        }

        if (!empty($filters['ward'])) {
            $ward = $this->normalize($filters['ward']);
            $query->whereHas('ward', function (Builder $q) use ($ward) {
                $q->where('name', 'like', '%' . $ward . '%')
                    ->orWhere('slug', 'like', '%' . Str::slug($ward) . '%');
            });
        }
    }

    private function applyRangeFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['min_price'])) {
            $query->where('posts.price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('posts.price', '<=', $filters['max_price']);
        }

        if (!empty($filters['min_area'])) {
            $query->where('posts.area', '>=', $filters['min_area']);
        }

        if (!empty($filters['max_area'])) {
            $query->where('posts.area', '<=', $filters['max_area']);
        }
    }

    private function applyCategoryFilter(Builder $query, ?string $type): void
    {
        if (!$type || empty(self::CATEGORY_MAP[$type])) {
            return;
        }

        $terms = self::CATEGORY_MAP[$type];
        $query->whereHas('category', function (Builder $q) use ($terms) {
            $q->where(function (Builder $nested) use ($terms) {
                foreach ($terms as $term) {
                    $nested->orWhere('name', 'like', '%' . $term . '%')
                        ->orWhere('slug', 'like', '%' . Str::slug($term) . '%');
                }
            });
        });
    }

    private function applyAmenityFilters(Builder $query, array $amenities): void
    {
        foreach ($amenities as $amenity) {
            $normalized = $this->normalize($amenity);
            $query->whereHas('amenities', function (Builder $q) use ($amenity, $normalized) {
                $q->where('name', 'like', '%' . $amenity . '%')
                    ->orWhere('slug', 'like', '%' . Str::slug($normalized) . '%');
            });
        }
    }

    private function applyNearbyFilter(Builder $query, ?string $nearby): void
    {
        if (!$nearby) {
            return;
        }

        $query->where(function (Builder $q) use ($nearby) {
            $q->where('posts.title', 'like', '%' . $nearby . '%')
                ->orWhere('posts.address', 'like', '%' . $nearby . '%')
                ->orWhere('posts.description', 'like', '%' . $nearby . '%')
                ->orWhere('posts.surroundings', 'like', '%' . $nearby . '%');
        });
    }

    private function applyOccupantFilter(Builder $query, ?float $minOccupants): void
    {
        if (!$minOccupants) {
            return;
        }

        $query->where(function (Builder $q) use ($minOccupants) {
            $q->where('posts.description', 'like', '%' . (int) $minOccupants . ' người%')
                ->orWhere('posts.title', 'like', '%' . (int) $minOccupants . ' người%')
                ->orWhere('posts.target_audience', 'like', '%' . (int) $minOccupants . '%');
        });
    }

    private function postCard(Post $post): array
    {
        $image = $post->images->firstWhere('is_thumbnail', true)?->image
            ?? $post->images->first()?->image;

        return [
            'id' => $post->id,
            'title' => $post->title,
            'address' => $this->shortAddress($post),
            'price' => (float) $post->price,
            'price_text' => $this->formatPrice($post),
            'area' => (float) $post->area,
            'area_text' => rtrim(rtrim((string) $post->area, '0'), '.') . 'm2',
            'status_label' => 'Còn trống',
            'image' => $this->imageUrl($image),
            'url' => route('frontend.post.show', ['id' => $post->id, 'slug' => $post->slug]),
        ];
    }

    private function shortAddress(Post $post): string
    {
        return collect([
            $post->ward?->name,
            $post->district?->name ?? $post->ward?->district?->name,
            $post->ward?->district?->province?->name,
        ])->filter()->implode(', ') ?: $post->address;
    }

    private function formatPrice(Post $post): string
    {
        $suffix = $post->price_unit === 'day' ? '/ngày' : '/tháng';

        return number_format((float) $post->price, 0, ',', '.') . 'đ' . $suffix;
    }

    private function imageUrl(?string $path): string
    {
        if (!$path) {
            return asset('storage/default/no-image.png');
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    private function detectPrice(string $text, array &$filters): void
    {
        if (preg_match('/(?:duoi|toi da|khong qua|<=|nho hon)\s*(\d+(?:[.,]\d+)?)\s*(trieu|tr|k|nghin|ngan|dong)?/u', $text, $matches)) {
            $filters['max_price'] = $this->moneyToVnd($matches[1], $matches[2] ?? 'trieu');
        }

        if (preg_match('/(?:tren|tu|toi thieu|>=|lon hon)\s*(\d+(?:[.,]\d+)?)\s*(trieu|tr|k|nghin|ngan|dong)?/u', $text, $matches)) {
            $filters['min_price'] = $this->moneyToVnd($matches[1], $matches[2] ?? 'trieu');
        }
    }

    private function detectArea(string $text, array &$filters): void
    {
        if (preg_match('/(?:tren|hon|lon hon|>=|toi thieu)\s*(\d+(?:[.,]\d+)?)\s*m2/u', $text, $matches)) {
            $filters['min_area'] = (float) str_replace(',', '.', $matches[1]);
        }

        if (preg_match('/(?:duoi|nho hon|<=|toi da)\s*(\d+(?:[.,]\d+)?)\s*m2/u', $text, $matches)) {
            $filters['max_area'] = (float) str_replace(',', '.', $matches[1]);
        }
    }

    private function detectOccupants(string $text, array &$filters): void
    {
        if (preg_match('/(\d+)\s*(nguoi|ng)/u', $text, $matches)) {
            $filters['min_occupants'] = (int) $matches[1];
        }
    }

    private function detectType(string $text): ?string
    {
        foreach (self::CATEGORY_MAP as $type => $terms) {
            foreach ($terms as $term) {
                if (Str::contains($text, $this->normalize($term))) {
                    return $type;
                }
            }
        }

        return null;
    }

    private function detectStatus(string $text): ?string
    {
        if (Str::contains($text, ['con trong', 'phong trong', 'con phong', 'available'])) {
            return 'available';
        }

        if (Str::contains($text, ['da thue', 'dang thue', 'het phong', 'occupied'])) {
            return 'occupied';
        }

        return null;
    }

    private function detectAmenities(string $message): array
    {
        $normalized = $this->normalize($message);
        $matches = [];

        Amenity::query()->select(['name', 'slug'])->get()->each(function (Amenity $amenity) use ($normalized, &$matches) {
            if (Str::contains($normalized, [$this->normalize($amenity->name), $this->normalize($amenity->slug)])) {
                $matches[] = $amenity->name;
            }
        });

        $keywordMap = [
            'dieu hoa' => 'Điều hòa',
            'may lanh' => 'Điều hòa',
            'wifi' => 'Wifi',
            'thang may' => 'Thang máy',
            'ban cong' => 'Ban công',
            'nong lanh' => 'Bình nóng lạnh',
            'may giat' => 'Máy giặt',
            'tu lanh' => 'Tủ lạnh',
            'giuong' => 'Giường nệm',
            'camera' => 'Camera an ninh',
        ];

        foreach ($keywordMap as $keyword => $amenity) {
            if (Str::contains($normalized, $keyword)) {
                $matches[] = $amenity;
            }
        }

        return collect($matches)->unique()->values()->all();
    }

    private function detectNearby(string $message): ?string
    {
        if (preg_match('/(?:gần|gan)\s+(.+)$/iu', $message, $matches)) {
            return trim($matches[1], " \t\n\r\0\x0B?.!");
        }

        return null;
    }

    private function matchLocation(string $message, Collection $locations): ?string
    {
        $normalized = $this->normalize($message);

        $location = $locations->first(function ($location) use ($normalized) {
            $name = $this->normalize((string) $location->name);
            $slug = $this->normalize(str_replace('-', ' ', (string) $location->slug));
            $plainName = $this->plainLocationName($name);
            $plainSlug = $this->plainLocationName($slug);

            return ($name !== '' && Str::contains($normalized, $name))
                || ($slug !== '' && Str::contains($normalized, $slug))
                || ($plainName !== '' && Str::contains($normalized, $plainName))
                || ($plainSlug !== '' && Str::contains($normalized, $plainSlug));
        });

        return $location?->name;
    }

    private function plainLocationName(string $value): string
    {
        return trim(preg_replace(
            '/^(thanh pho|tinh|quan|huyen|thi xa|thi tran|phuong|xa)\s+/u',
            '',
            $value
        ));
    }

    private function moneyToVnd(string $value, ?string $unit): float
    {
        $amount = (float) str_replace(',', '.', $value);
        $unit = $this->normalize((string) $unit);

        return match (true) {
            in_array($unit, ['k', 'nghin', 'ngan'], true) => $amount * 1000,
            $unit === 'dong' => $amount,
            default => $amount * 1000000,
        };
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function nullableNumber(mixed $value): ?float
    {
        return is_numeric($value) && (float) $value > 0 ? (float) $value : null;
    }

    private function nullablePrice(mixed $value): ?float
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        $price = (float) $value;

        return $price < 10000 ? $price * 1000000 : $price;
    }

    private function normalize(string $value): string
    {
        return trim(Str::of($value)->ascii()->lower()->replaceMatches('/\s+/', ' ')->toString());
    }
}
