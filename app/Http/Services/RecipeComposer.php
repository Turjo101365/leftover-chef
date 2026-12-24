<?php

namespace App\Http\Services;

use App\Models\FridgeSession;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use App\Support\DishArtwork;
use App\Support\Recipes\DishTemplates;
use App\Support\Recipes\IngredientSlots;
use App\Support\Recipes\SlotAmounts;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

/**
 * Writes a recipe for the fridge in front of it.
 *
 * The seeded library is forty dishes somebody wrote down. That is plenty when
 * your fridge looks like a normal fridge, and useless the moment it does not:
 * photograph four things nobody thought to write a recipe around and the list
 * comes back thin, or full of dishes you are three shopping trips away from.
 *
 * So this composes one. Not from a language model — there is no internet at
 * the venue and a 7B checkpoint is not going onto a demo laptop — but from
 * cooking grammar, which is the part of a recipe that actually generalises.
 * A bhorta is *a soft vegetable, mashed, with raw allium and heat through it*.
 * A jhol is *a protein and a potato in a thin turmeric gravy*. Those are
 * templates with holes in them, and a fridge is a bag of things to put in the
 * holes.
 *
 * Two properties make this worth having rather than a gimmick:
 *
 *   It prefers what is dying. Where two ingredients could fill a slot, the one
 *   with less time left wins, so a composed dish is pointed at the same
 *   problem the rest of the app is.
 *
 *   It produces a real recipe row. A composed dish is scored by the same
 *   engine, opened by the same reveal, and cooking it takes the same
 *   ingredients off the shelf. Nothing downstream knows the difference — which
 *   is why `generated_at` exists, so the card can say so out loud.
 */
class RecipeComposer
{
    public function __construct(private readonly FreshnessService $freshness = new FreshnessService())
    {
    }

    /**
     * Compose up to `$limit` dishes for this fridge.
     *
     * @return Collection<int, Recipe>
     */
    public function compose(FridgeSession $session, int $limit = 5): Collection
    {
        $shelf = $this->shelf($session);

        if ($shelf->isEmpty()) {
            return collect();
        }

        $candidates = collect(DishTemplates::ALL)
            ->map(fn (array $template) => $this->fill($template, $shelf))
            ->filter()
            // Most at-risk food used wins; a fuller dish breaks the tie.
            ->sortByDesc(fn (array $c) => [$c['rescues'], count($c['filled'])])
            ->take($limit)
            ->values();

        return $candidates->map(fn (array $c) => $this->persist($c));
    }

    /**
     * Compose dishes directly from an array of ingredient names, slugs, or detection items.
     * Used by the photo scanner to immediately propose dishes for what was seen in the photo.
     *
     * @param array<int, mixed> $items
     * @param int $limit
     * @return Collection<int, Recipe>
     */
    public function composeForIngredients(array $items, int $limit = 4): Collection
    {
        if (empty($items)) {
            return collect();
        }

        $shelf = collect($items)
            ->map(function ($item) {
                if (is_array($item)) {
                    $name = $item['name'] ?? ($item['ingredient'] ?? null);
                } elseif (is_string($item)) {
                    $name = $item;
                } else {
                    $name = null;
                }
                return $name ? Ingredient::resolve($name) : null;
            })
            ->filter()
            ->unique('id')
            ->mapWithKeys(fn (Ingredient $ing) => [
                $ing->slug => [
                    'ingredient' => $ing,
                    'urgency' => 1.0,
                ],
            ]);

        if ($shelf->isEmpty()) {
            return collect();
        }

        $candidates = collect(DishTemplates::ALL)
            ->map(fn (array $template) => $this->fill($template, $shelf))
            ->filter()
            ->sortByDesc(fn (array $c) => [$c['rescues'], count($c['filled'])])
            ->take($limit)
            ->values();

        return $candidates->map(fn (array $c) => $this->persist($c));
    }

    /**
     * What is on the shelf, keyed by slug, carrying how urgent each thing is.
     *
     * @return Collection<string, array{ingredient: Ingredient, urgency: float}>
     */
    private function shelf(FridgeSession $session): Collection
    {
        $statuses = $this->freshness->statuses($session);

        return $session->pantryItems()
            ->with('ingredient')
            ->get()
            ->filter(fn ($item) => $item->ingredient !== null)
            ->mapWithKeys(fn ($item) => [
                $item->ingredient->slug => [
                    'ingredient' => $item->ingredient,
                    'urgency' => (float) ($statuses->get($item->ingredient_id)['urgency'] ?? 0),
                ],
            ]);
    }

    /**
     * Try to fill a template from the shelf. Null when a required slot is
     * empty — the dish simply is not available today.
     *
     * @param  Collection<string, array{ingredient: Ingredient, urgency: float}>  $shelf
     * @return array<string, mixed>|null
     */
    private function fill(array $template, Collection $shelf): ?array
    {
        $filled = [];
        $used = [];

        foreach (array_merge($template['needs'], $template['wants']) as $slot) {
            $pick = $this->pick($slot, $shelf, $used);

            if ($pick === null) {
                // A missing required slot kills the template; a missing
                // optional one just means that line never gets written.
                if (in_array($slot, $template['needs'], true)) {
                    return null;
                }

                continue;
            }

            $filled[$slot] = $pick;
            $used[] = $pick['ingredient']->slug;
        }

        $rescues = collect($filled)->filter(fn (array $p) => $p['urgency'] > 0)->count();

        return [
            'template' => $template,
            'filled' => $filled,
            'rescues' => $rescues,
        ];
    }

    /**
     * The best thing on the shelf for one slot: whatever is closest to the
     * bin, and where nothing is urgent, whatever the slot prefers.
     *
     * @param  Collection<string, array{ingredient: Ingredient, urgency: float}>  $shelf
     * @param  array<int, string>  $used
     * @return array{ingredient: Ingredient, urgency: float}|null
     */
    private function pick(string $slot, Collection $shelf, array $used): ?array
    {
        $best = null;
        $bestScore = null;

        foreach (IngredientSlots::ALL[$slot] ?? [] as $rank => $slug) {
            if (in_array($slug, $used, true) || !$shelf->has($slug)) {
                continue;
            }

            $candidate = $shelf->get($slug);
            // Urgency first, preference order second.
            $score = [$candidate['urgency'], -$rank];

            if ($bestScore === null || $score > $bestScore) {
                $best = $candidate;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * Turn a filled template into a recipe row.
     *
     * `firstOrCreate` on the title, so the same dish composed by two different
     * fridges is one row rather than two, and so a recipe a judge is currently
     * looking at is never rewritten underneath them.
     *
     * @param  array<string, mixed>  $candidate
     */
    private function persist(array $candidate): Recipe
    {
        $template = $candidate['template'];
        $filled = $candidate['filled'];

        // Titles keep the ingredient's own capitals — "Chicken Breast Jhol",
        // not "Chicken breast Jhol". Only prose lowercases them.
        $title = $this->interpolate($template['title'], $filled, lower: false);

        $existing = Recipe::where('title', $title)->first();

        if ($existing) {
            return $existing;
        }

        $lines = [];

        foreach ($filled as $slot => $pick) {
            $amount = SlotAmounts::ALL[$slot] ?? '';
            $suffix = $slot === 'herb' ? ', chopped' : '';
            $lines[] = trim($amount . ' ' . strtolower($pick['ingredient']->name)) . $suffix;
        }

        $instructions = [];

        foreach ($template['method'] as [$text, $needs]) {
            if (array_diff($needs, array_keys($filled)) !== []) {
                continue;
            }

            $instructions[] = $this->interpolate($text, $filled);
        }

        $recipe = Recipe::create([
            'user_id' => $this->author()->id,
            'title' => $title,
            'description' => $this->interpolate($template['description'], $filled),
            'ingredients' => $lines,
            'instructions' => $instructions,
            'cuisine_code' => $template['country'],
            'difficulty' => $template['difficulty'],
            'prep_minutes' => $template['prep'],
            'cook_minutes' => $template['cook'],
            'servings' => $template['servings'],
            'diet_tags' => [],
            'generated_at' => now(),
        ]);

        // The same two passes every seeded recipe gets: fill the ingredient
        // pivot the matcher reads, and draw it a picture.
        app(RecipeIngredientSync::class)->sync($recipe);
        DishArtwork::attach($recipe->load('categories'));

        return $recipe->refresh();
    }

    /**
     * Who a composed recipe is by.
     *
     * Its own account rather than one of the seeded cooks, because the byline
     * on a dish nobody wrote should not be a person's name. There is no login
     * in this app, so the row exists only to satisfy the foreign key and to
     * keep the authorship legible if anyone looks.
     */
    private function author(): User
    {
        return User::firstOrCreate(
            ['email' => 'kitchen@fridgemama.local'],
            [
                'name' => 'FridgeMama',
                'username' => 'fridgemama',
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ],
        );
    }

    /** @param  array<string, array{ingredient: Ingredient, urgency: float}>  $filled */
    private function interpolate(string $text, array $filled, bool $lower = true): string
    {
        foreach ($filled as $slot => $pick) {
            $name = $lower ? strtolower($pick['ingredient']->name) : $pick['ingredient']->name;
            $text = str_replace('{' . $slot . '}', $name, $text);
        }

        // A title keeps its capital even though the ingredient name is lowered
        // for the middle of a sentence.
        return preg_replace_callback('/^\p{Ll}/u', fn ($m) => mb_strtoupper($m[0]), $text) ?? $text;
    }
}
