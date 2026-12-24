<?php

namespace App\Support\Recipes;

/** Which ingredients can fill each part of a dish. */
class IngredientSlots
{
    /**
     * The slot vocabulary. Each list is in preference order, used to break
     * ties when two candidates are equally urgent.
     *
     * @var array<string, array<int, string>>
     */
    public const ALL = [
        'protein' => [
            'chicken-thigh', 'chicken-breast', 'beef-mince', 'lamb', 'prawns', 'prawn',
            'hilsa', 'rohu', 'white-fish', 'salmon', 'tuna', 'egg', 'tofu',
            'chickpeas', 'chickpea', 'black-beans', 'black-bean', 'duck', 'sausage', 'ham', 'bacon', 'pork', 'crab',
        ],
        'soft-veg' => [
            'aubergine', 'potato', 'sweet-potato', 'pumpkin', 'bottle-gourd',
            'tomato', 'cauliflower', 'courgette', 'bitter-gourd', 'pointed-gourd',
            'papaya', 'mushroom',
        ],
        'quick-veg' => [
            'spinach', 'cabbage', 'okra', 'green-beans', 'green-bean', 'peas', 'pea', 'carrot',
            'bell-pepper', 'cauliflower', 'courgette', 'mushroom', 'broccoli',
            'sweetcorn', 'radish', 'beetroot', 'lettuce', 'celery',
        ],
        'allium' => ['onion', 'spring-onion', 'garlic'],
        'garlic' => ['garlic', 'ginger'],
        'heat' => ['green-chilli', 'chilli-powder', 'paprika'],
        'warm-spice' => [
            'turmeric', 'cumin', 'coriander-powder', 'garam-masala',
            'curry-powder', 'panch-phoron', 'cinnamon', 'cardamom', 'bay-leaf',
        ],
        'fat' => ['mustard-oil', 'vegetable-oil', 'olive-oil', 'butter', 'sour-cream'],
        'herb' => ['coriander', 'parsley', 'basil', 'oregano', 'thyme'],
        'acid' => ['lemon', 'lime', 'tomato', 'vinegar'],
        'potato' => ['potato', 'sweet-potato'],
        'tomato' => ['tomato', 'chopped-tomatoes', 'chopped-tomato', 'tomato-paste', 'ketchup'],
        'egg' => ['egg'],
        'rice' => ['rice'],
        'lentil' => ['lentils', 'lentil', 'chickpeas', 'chickpea', 'black-beans', 'black-bean'],
        'dairy' => ['yoghurt', 'milk', 'cream', 'coconut-milk', 'cheddar-cheese', 'mozzarella', 'parmesan', 'sour-cream', 'cream-cheese'],
        'fruit' => ['banana', 'apple', 'mango', 'orange', 'strawberry', 'blueberry', 'grapes', 'pineapple', 'watermelon', 'papaya', 'guava', 'pear', 'peach', 'kiwi'],
        'bread' => ['bread', 'tortilla'],
        'pasta' => ['pasta', 'noodles'],
        'cucumber' => ['cucumber'],
        'sugar' => ['sugar', 'honey', 'jam'],
        'cheese' => ['cheddar-cheese', 'mozzarella', 'parmesan', 'cream-cheese'],
        'flour' => ['flour', 'breadcrumbs'],
        'salt' => ['salt', 'black-pepper'],
    ];
}
