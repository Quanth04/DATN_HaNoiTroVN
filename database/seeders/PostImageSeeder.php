<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Models\Post;
use App\Models\PostImage;

class PostImageSeeder extends Seeder
{
    
    private array $keywords = [
        'room,apartment',
        'bedroom,interior',
        'studio,apartment',
        'living,room',
        'rental,room',
    ];

    public function run(): void
    {
        $posts = Post::all();

        if ($posts->isEmpty()) {
            $this->command->warn('Không có post nào. Chạy PostSeeder trước.');
            return;
        }

       
        Storage::disk('public')->makeDirectory('posts');

        foreach ($posts as $post) {
            $imageCount = rand(3, 6); // mỗi post 3–6 ảnh

            for ($i = 0; $i < $imageCount; $i++) {
                $keyword = $this->keywords[array_rand($this->keywords)];
                $width = 800;
                $height = 600;
                $url = "https://source.unsplash.com/featured/{$width}x{$height}/?{$keyword}&sig=" . uniqid();

                $path = $this->downloadImage($url, $post->id, $i);

                if (!$path) {
                    $this->command->warn("  ✗ Bỏ qua ảnh #{$i} cho post [{$post->id}]");
                    continue;
                }

                PostImage::create([
                    'post_id' => $post->id,
                    'image' => $path,
                    'sort_order' => $i,
                    'is_thumbnail' => $i === 0, // ảnh đầu tiên làm thumbnail
                ]);
            }

            $this->command->info("✓ Post [{$post->id}] — đã thêm {$imageCount} ảnh");
        }
    }

    private function downloadImage(string $url, int $postId, int $index): ?string
    {
        try {
            $filename = "posts/{$postId}_{$index}_" . uniqid() . '.jpg';
            
            // Dùng ảnh mặc định làm dummy image thay vì tải từ internet (để tránh lỗi SSL và tải nhanh)
            if (Storage::disk('public')->exists('default/avt_default.png')) {
                Storage::disk('public')->copy('default/avt_default.png', $filename);
            } else {
                Storage::disk('public')->put($filename, 'dummy');
            }

            return $filename;

        } catch (\Throwable $e) {
            $this->command->error("  Lỗi copy ảnh: " . $e->getMessage());
            return null;
        }
    }
}