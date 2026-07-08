<?php

namespace Modules\Cms\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Cms\App\Models\BlogCategory;
use Modules\Cms\App\Models\BlogPost;
use Modules\Cms\App\Models\BlogTag;
use Modules\UserManager\App\Models\User;

class BlogPostSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::first();
        $storeId = null;

        // Kategorije
        $categoryNames = [
            ['name' => 'Zdravlje', 'slug' => 'zdravlje'],
            ['name' => 'Nutricionizam', 'slug' => 'nutricionizam'],
            ['name' => 'Vitamin i minerali', 'slug' => 'vitamini-minerali'],
            ['name' => 'Suplementacija', 'slug' => 'suplementacija'],
            ['name' => 'Apteka saveti', 'slug' => 'apteka-saveti'],
        ];

        $categories = [];
        foreach ($categoryNames as $i => $cat) {
            $categories[] = BlogCategory::firstOrCreate(
                ['store_id' => $storeId, 'slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => 'Kategorija: '.$cat['name'],
                    'sort_order' => $i + 1,
                ]
            );
        }

        // Tagovi
        $tagNames = ['vitamini', 'zdravlje', 'imunitet', 'omega-3', 'probiotici', 'minerali', 'sport', 'ishrana', 'apteka', 'suplementi', 'zdrav stil života', 'prevencija'];
        $tags = [];
        foreach ($tagNames as $tagName) {
            $slug = Str::slug($tagName);
            $tags[] = BlogTag::firstOrCreate(
                ['store_id' => $storeId, 'slug' => $slug],
                ['name' => ucfirst($tagName)]
            );
        }

        // 20 test blogova
        $titles = [
            'Vitamin C – zašto je važan za imunitet',
            'Omega-3 masne kiseline i zdravlje srca',
            'Probiotici – vaši saveznici u digestiji',
            'Vitamin D – sunčev vitamin u hladnim mesecima',
            'Gvožđe – prevencija anemije',
            'Cink i jačanje imuniteta',
            'Magnzijum za bolji san i opuštanje',
            'Vitamin B12 – bitan za energiju',
            'Kurkuma i protivupalno dejstvo',
            'Biljni ekstrakti u suplementaciji',
            'Kako odabrati prave vitamine u apteci',
            'Zdrav stil života – mali koraci, veliki rezultati',
            'Sezonske bolesti i prevencija',
            'Ishrana za sportaše – osnove',
            'Probiotici za decu – kada i kako',
            'Antiodksidansi i zaštita ćelija',
            'Vitamin E – vitamin lepote',
            'Kreatin – činjenice i mitovi',
            'Kolagen za zglobove i kožu',
            'Multivitamini – da ili ne?',
        ];

        $excerpts = [
            'Saznajte zašto vitamin C igra ključnu ulogu u očuvanju vašeg imuniteta i kako ga pravilno uneti.',
            'Istraživanja pokazuju da omega-3 masne kiseline mogu značajno doprineti zdravlju srca.',
            'Probiotici podstiču zdrave bakterije u crevima. Otkrijte kako ih koristiti efikasno.',
            'U zimskim mesecima obično imamo manjak vitamina D. Evo kako to popraviti.',
            'Gvožđe je neophodno za prevod crvenih krvnih ćelija. Kako prepoznati manjak?',
        ];

        for ($i = 0; $i < 20; $i++) {
            $title = $titles[$i];
            $slug = Str::slug($title);
            $baseSlug = $slug;
            $counter = 1;
            while (BlogPost::where('store_id', $storeId)->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }

            $post = BlogPost::create([
                'store_id' => $storeId,
                'author_id' => $author?->id,
                'title' => $title,
                'slug' => $slug,
                'excerpt' => $excerpts[$i % count($excerpts)],
                'content' => $this->generateContent($title),
                'featured_image' => null,
                'status' => 'published',
                'publish_at' => now()->subDays(rand(1, 60)),
                'unpublish_at' => null,
                'meta_title' => $title,
                'meta_description' => Str::limit($excerpts[$i % count($excerpts)], 155),
                'view_count' => rand(10, 500),
            ]);

            // Dodela kategorija (1–2 po postu)
            $postCats = collect($categories)->random(min(2, count($categories)));
            $post->categories()->sync(collect($postCats)->pluck('id'));

            // Dodela tagova (2–4 po postu)
            $postTgs = collect($tags)->random(min(4, count($tags)));
            $post->tags()->sync(collect($postTgs)->pluck('id'));
        }
    }

    private function generateContent(string $title): string
    {
        return '<p>Ovaj članak govori o temi: <strong>'.e($title).'</strong>.</p>'.
            '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.</p>'.
            '<p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>';
    }
}
