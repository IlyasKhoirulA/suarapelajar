<?php

namespace Database\Factories;

use App\Enums\NewsStatus;
use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    protected $model = News::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(5);

        return [
            'organizational_unit_id' => OrganizationalUnitFactory::new(),
            'user_id' => UserFactory::new(),
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->paragraph(),
            'content' => fake()->paragraphs(3, true),
            'status' => NewsStatus::Draft,
        ];
    }
}
