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
    ];

    /**
     * Second batch — widens the map into Africa, Oceania, North America and
     * the rest of Europe, and adds more overlap with common fridge staples so
     * the pantry search has plenty to rank.
     */
    private const MORE_RECIPES = [
        [
            'title' => 'Buttermilk Pancake Stack',
            'cook' => 'ana',
            'country' => 'US',
            'difficulty' => 'beginner',
            'prep' => 10, 'cook_min' => 15, 'servings' => 4,
            'categories' => ['Breakfast'],
            'diets' => ['vegetarian'],
            'description' => 'Thick, tender pancakes. The trick is to stop mixing while the batter still looks wrong.',
            'ingredients' => [
                '250 g flour',
                '2 tsp baking powder',
                '2 tbsp sugar',
                '2 eggs',
                '350 ml milk',
                '50 g butter',
                '1 tsp vanilla',
                '1 pinch salt',
            ],
            'instructions' => [
                'Whisk the flour, baking powder, sugar and salt together.',
                'Beat the eggs with the milk, melted butter and vanilla.',
                'Fold wet into dry until just combined — lumps are fine and desirable.',
                'Rest the batter for 10 minutes.',
                'Cook each pancake for 2 minutes until bubbles set, then 1 minute on the second side.',
            ],
        ],
        [
            'title' => 'Smash Burger with Crispy Onions',
            'cook' => 'ana',
            'country' => 'US',
            'difficulty' => 'beginner',
            'prep' => 10, 'cook_min' => 10, 'servings' => 2,
            'categories' => ['Lunch', 'Street Food'],
            'diets' => ['high-protein'],
            'description' => 'Thin patties pressed hard onto a screaming pan so the whole surface turns to crust.',
            'ingredients' => [
                '400 g beef mince',
                '1 onion',
                '4 slices cheddar cheese',
                '2 bread rolls',
                '2 tbsp butter',
                '1 tsp black pepper',
                '1 tsp salt',
            ],
            'instructions' => [
                'Divide the mince into four loose balls and refrigerate for 10 minutes.',
                'Get a heavy pan as hot as it will go.',
                'Press each ball flat for 90 seconds until a dark crust forms, then flip.',
                'Lay cheese on immediately and cook for 1 more minute.',
                'Fry the sliced onion in butter for 4 minutes and pile it on with the buns toasted.',
            ],
        ],
        [
            'title' => 'Poke Bowl',
            'cook' => 'yuki',
            'country' => 'US',
            'difficulty' => 'beginner',
            'prep' => 20, 'cook_min' => 12, 'servings' => 2,
            'categories' => ['Lunch', 'Seafood'],
            'diets' => ['pescatarian', 'dairy-free', 'high-protein'],
            'description' => 'Cold marinated fish over warm rice, with avocado and cucumber for contrast.',
            'ingredients' => [
                '300 g salmon',
                '250 g rice',
                '3 tbsp soy sauce',
                '1 tbsp vinegar',
                '1 tbsp ginger',
                '1 avocado',
                '1 cucumber',
                '2 spring onions',
                '1 lime',
            ],
            'instructions' => [
                'Cook the rice for 12 minutes and let it cool slightly.',
                'Dice the salmon and toss it with the soy sauce, vinegar and grated ginger.',
                'Chill the fish for 15 minutes while you slice the vegetables.',
                'Build the bowls with rice, fish, avocado and cucumber.',
                'Finish with spring onion and a squeeze of lime.',
            ],
        ],
        [
            'title' => 'Lamington Traybake',
            'cook' => 'tomas',
            'country' => 'AU',
            'difficulty' => 'intermediate',
            'prep' => 30, 'cook_min' => 30, 'servings' => 9,
            'categories' => ['Dessert'],
            'diets' => ['vegetarian'],
            'description' => 'Sponge squares rolled in chocolate and coconut. Sticky work, worth it.',
            'ingredients' => [
                '200 g flour',
                '200 g sugar',
                '4 eggs',
                '120 g butter',
                '2 tsp baking powder',
                '100 ml milk',
                '150 g chocolate',
                '1 tsp vanilla',
            ],
            'instructions' => [
                'Cream the butter and sugar for 5 minutes until pale.',
                'Beat in the eggs one at a time, then fold in the flour, baking powder and milk.',
                'Bake in a lined tin for 28 minutes at 180C.',
                'Cool completely for 60 minutes, then cut into squares.',
                'Melt the chocolate with a splash of milk, dip each square, and roll in coconut.',
            ],
        ],
        [
            'title' => 'Kiwi Green Breakfast Hash',
            'cook' => 'tomas',
            'country' => 'NZ',
            'difficulty' => 'beginner',
            'prep' => 10, 'cook_min' => 18, 'servings' => 2,
            'categories' => ['Breakfast', 'Quick Meals'],
            'diets' => ['vegetarian', 'gluten-free'],
            'description' => 'Crisp potatoes, wilted greens and a soft egg — brunch without the queue.',
            'ingredients' => [
                '400 g potatoes',
                '150 g spinach',
                '2 eggs',
                '1 avocado',
                '1 onion',
                '2 cloves garlic',
                '2 tbsp olive oil',
                '1 lemon',
                '1 tsp black pepper',
            ],
            'instructions' => [
                'Parboil the diced potatoes for 8 minutes and drain them dry.',
                'Fry them in olive oil for 10 minutes until the edges are crisp.',
                'Add the onion and garlic and cook for 4 minutes.',
                'Wilt the spinach through for 1 minute.',
                'Fry the eggs for 3 minutes and serve on top with avocado and lemon.',
            ],
        ],
        [
            'title' => 'Sri Lankan Coconut Dhal',
            'cook' => 'rahim',
            'country' => 'LK',
            'difficulty' => 'beginner',
            'prep' => 10, 'cook_min' => 25, 'servings' => 4,
            'categories' => ['Dinner', 'Vegan', 'Quick Meals'],
            'diets' => ['vegetarian', 'vegan', 'gluten-free', 'dairy-free', 'halal'],
            'description' => 'Lentils finished with coconut milk and a curry-leaf tempering. Weeknight food that tastes like a weekend.',
            'ingredients' => [
                '250 g lentils',
                '400 ml coconut milk',
                '1 onion',
                '3 cloves garlic',
                '1 tsp turmeric',
                '1 tsp cumin',
                '2 green chillies',
                '1 tsp curry powder',
                '3 tbsp vegetable oil',
                '500 ml water',
                '1 lime',
            ],
            'instructions' => [
                'Simmer the lentils with turmeric and water for 18 minutes until soft.',
                'Stir in the coconut milk and cook gently for 5 minutes.',
                'Heat the oil and fry the cumin for 30 seconds until it pops.',
                'Add the onion, garlic and chillies and fry for 5 minutes until golden.',
                'Pour the tempering over the dhal and finish with lime.',
            ],
        ],
        [
            'title' => 'Turkish Menemen',
            'cook' => 'rahim',
            'country' => 'TR',
            'difficulty' => 'beginner',
            'prep' => 5, 'cook_min' => 15, 'servings' => 2,
            'categories' => ['Breakfast', 'Quick Meals'],
            'diets' => ['vegetarian', 'gluten-free'],
            'description' => 'Soft-scrambled eggs folded through peppers and tomato, cooked slower than you think.',
            'ingredients' => [
                '4 eggs',
                '3 tomatoes',
                '2 bell peppers',
                '1 onion',
                '2 tbsp olive oil',
                '1 tsp paprika',
                '2 tbsp parsley',
                '1 tsp salt',
            ],
            'instructions' => [
                'Soften the sliced peppers and onion in olive oil for 8 minutes.',
                'Add the grated tomatoes and paprika and cook for 5 minutes until jammy.',
                'Lower the heat and pour in the beaten eggs.',
                'Fold slowly for 3 minutes until barely set — they keep cooking off the heat.',
                'Scatter with parsley and serve straight from the pan.',
            ],
        ],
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

        foreach (array_merge($this->recipesFromFiles(), self::MORE_RECIPES) as $row) {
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
