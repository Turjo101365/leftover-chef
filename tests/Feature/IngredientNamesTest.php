<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use Database\Seeders\IngredientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Food is typed in Bangla as often as in English, and both must find the same ingredient. */
class IngredientNamesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IngredientSeeder::class);
    }

    private function add(string $name): TestResponse
    {
        return $this->withHeader('X-Fridge-Session', 'bangla-names')->postJson('/api/fridge/items', ['name' => $name]);
    }

    public function test_a_bangla_name_adds_the_known_ingredient_with_its_shelf_life(): void
    {
        $before = Ingredient::count();

        foreach (['ডিম' => 'Egg', ' পালং  শাক ' => 'Spinach', 'আলু' => 'Potato'] as $bangla => $english) {
            $item = collect($this->add($bangla)->assertCreated()->json('items'))->firstWhere('name', $english);

            $this->assertNotNull($item, "{$bangla} should be {$english}");
            $this->assertNotNull($item['freshness'], "{$english} should be dated");
        }

        $this->assertSame($before, Ingredient::count(), 'nothing new was invented');
    }

    public function test_both_ways_of_typing_a_bangla_letter_match(): void
    {
        $onion = Ingredient::where('slug', 'onion')->firstOrFail();

        $this->assertTrue($onion->is(Ingredient::lookup("পে\u{0981}য\u{09BC}াজ")));
        $this->assertTrue($onion->is(Ingredient::lookup("পে\u{0981}\u{09DF}াজ")));
    }

    public function test_the_picker_searches_bangla_names(): void
    {
        $this->assertContains('Egg', $this->getJson('/api/ingredients?search=' . urlencode('ডিম'))->json('data.*.name'));
        $this->assertContains('Onion', $this->getJson('/api/ingredients?search=' . urlencode("পেঁ\u{09DF}"))->json('data.*.name'));
        $this->assertContains('Egg', $this->getJson('/api/ingredients?search=eg')->json('data.*.name'));
    }

    public function test_a_name_without_a_letter_is_refused(): void
    {
        foreach (['🥚', '!!!', '12'] as $name) {
            $this->add($name)->assertStatus(422)->assertJsonPath('errors.name.0', 'Write the name of an ingredient.');
        }

        $this->withHeader('X-Fridge-Session', 'bangla-names')
            ->postJson('/api/fridge/scan/confirm', ['items' => [['name' => '🍅']]])
            ->assertStatus(422);
    }

    public function test_names_that_have_no_latin_spelling_stay_apart(): void
    {
        $this->add('豆腐')->assertCreated();
        $names = collect($this->add('白菜')->assertCreated()->json('items'))->pluck('name');

        $this->assertEqualsCanonicalizing(['豆腐', '白菜'], $names->all());
    }
}
