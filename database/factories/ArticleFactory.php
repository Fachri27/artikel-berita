<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = $this->faker->sentence(7, true);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'content' => collect($this->faker->paragraphs(7))
                ->map(fn (string $p) => '<p>'.$p.'</p>')
                ->implode(''),
            'thumbnail' => 'https://picsum.photos/seed/'.Str::random(6).'/1200/700',
            'user_id' => fn () => User::inRandomOrder()->value('id') ?? User::factory()->create()->id,
            'category_id' => fn () => $this->faker->boolean(85) ? Category::inRandomOrder()->value('id') : null,
            'status' => 'published',
        ];
    }
}