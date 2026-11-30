<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Page> */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'title_fr' => 'Page '.$word,
            'title_en' => ucfirst($word).' page',
            'slug_fr' => Str::slug('page '.$word),
            'slug_en' => Str::slug($word.' page'),
            'body_fr' => '<p>Contenu '.$word.'</p>',
            'body_en' => '<p>'.ucfirst($word).' content</p>',
            'is_active' => true,
            'position' => 1,
        ];
    }
}
