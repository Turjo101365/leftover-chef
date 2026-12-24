<?php

namespace Database\Seeders;

use App\Http\Services\RecipeIngredientSync;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use App\Support\DishArtwork;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo content for the Cuisine Map Explorer, pantry matching and the
 * nutrition panel — enough countries and ingredient overlap that the
 * "what can I cook?" search returns something interesting straight away.
 */
class RecipeSeeder extends Seeder
{
    public function __construct(private RecipeIngredientSync $sync)
    {
    }

    private const COOKS = [
        ['Maria Rossi', 'maria', 'maria@fridgemama.test'],
        ['Rahim Chowdhury', 'rahim', 'rahim@fridgemama.test'],
        ['Yuki Tanaka', 'yuki', 'yuki@fridgemama.test'],
        ['Ana Flores', 'ana', 'ana@fridgemama.test'],
        ['Amara Okafor', 'amara', 'amara@fridgemama.test'],
        ['Tomas Novak', 'tomas', 'tomas@fridgemama.test'],
    ];

    /** Recipe files in the order they are seeded, see the recipes folder. */
    private const FILES = [
        'italy',
        'bangladesh',
        'japan',
        'mexico',
        'world',
        'dhaka-weeknights',
        'africa',
        'europe',
        'americas-and-beyond',
    ];

    public function run(): void
    {
        $cooks = collect(self::COOKS)->mapWithKeys(function (array $cook) {
            [$name, $username, $email] = $cook;

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'username' => $username,
                    'password' => Hash::make('DemoPass123!'),
                    'email_verified_at' => now(),
                    'skill_level' => 'intermediate',
                    'household_size' => 2,
                ]
            );

            return [$username => $user];
        });

        foreach ($this->recipesFromFiles() as $row) {
            $author = $cooks[$row['cook']];

            $recipe = Recipe::updateOrCreate(
                ['title' => $row['title']],
                [
                    'user_id' => $author->id,
                    'description' => $row['description'],
                    'ingredients' => $row['ingredients'],
                    'instructions' => $row['instructions'],
                    'cuisine_code' => $row['country'],
                    'difficulty' => $row['difficulty'],
                    'prep_minutes' => $row['prep'],
                    'cook_minutes' => $row['cook_min'],
                    'servings' => $row['servings'],
                    'diet_tags' => $row['diets'],
                ]
            );

            $categoryIds = collect($row['categories'])
                ->map(fn (string $name) => Category::firstOrCreate(['name' => $name])->id);
            $recipe->categories()->sync($categoryIds);

            // Fills the ingredient pivot, normalises the cuisine fields and
            // computes per-serving nutrition.
            $this->sync->sync($recipe);

            // Generated dish illustration, so every seeded recipe has a picture.
            DishArtwork::attach($recipe->load('categories'));
        }

        // Recipes written straight to the model skip the controller's upload
        // reward, which would leave every seeded cook on zero and the
        // leaderboard flat. Award the same 10 points per published recipe.
        foreach ($cooks as $cook) {
            $cook->update(['points' => $cook->recipes()->count() * 10]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function recipesFromFiles(): array
    {
        return array_merge(...array_map(fn (string $file) => require __DIR__."/recipes/{$file}.php", self::FILES));
    }
}
