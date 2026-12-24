<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    /**
     * Autocomplete source for the pantry and shopping-list inputs.
     */
    public function index(Request $request)
    {
        $query = Ingredient::query()->orderBy('name');

        if ($request->filled('search')) {
            $term = trim((string) $request->string('search'));

            if (preg_match('/\p{Bengali}/u', $term)) {
                // Compared here rather than in SQL: the same Bangla letter can
                // be stored in two ways, and LIKE sees them as different.
                $bangla = Ingredient::normaliseBangla($term);
                $query->whereIn('id', Ingredient::whereNotNull('name_bn')->get(['id', 'name_bn'])
                    ->filter(fn (Ingredient $row) => str_contains(Ingredient::normaliseBangla($row->name_bn), $bangla))
                    ->pluck('id'));
            } else {
                $query->where('name', 'like', '%' . $term . '%');
            }
        }

        if ($request->boolean('staples')) {
            $query->where('is_staple', true);
        }

        return response()->json([
            'data' => $query->limit((int) $request->integer('limit', 40) ?: 40)
                ->get(['id', 'name', 'name_bn', 'slug', 'aisle', 'is_staple']),
        ]);
    }

    /** The aisle buckets the shopping list groups by. */
    public function aisles()
    {
        return response()->json([
            'data' => Ingredient::query()
                ->select('aisle')
                ->distinct()
                ->orderBy('aisle')
                ->pluck('aisle'),
        ]);
    }
}
