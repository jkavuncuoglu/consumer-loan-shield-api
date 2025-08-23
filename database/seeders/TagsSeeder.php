<?php

namespace Database\Seeders;

use App\Domains\Content\Models\Category;
use App\Domains\Content\Models\Tag;
use Illuminate\Database\Seeder;

class TagsSeeder extends Seeder
{
    public function run(): void
    {
        // Create a tag for each category (name/slug mirrored, description from category)
        Category::query()
            ->orderBy('id')
            ->chunk(200, function ($chunk) {
                foreach ($chunk as $category) {
                    Tag::firstOrCreate(
                        ['slug' => $category->slug],
                        [
                            'name' => $category->name,
                            'description' => $category->description,
                        ],
                    );
                }
            });
    }
}
