<?php

namespace Database\Factories;

use App\Models\ArticleType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ArticleType>
 */
class ArticleTypeFactory extends Factory
{
    protected $model = ArticleType::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'organizational_unit_id' => null,
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
