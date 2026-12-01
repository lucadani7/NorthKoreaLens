<?php

namespace App\Http\Controllers;

use App\Data\GlossaryTermData;
use App\Data\PageData;
use App\Glossary\Glossary;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The glossary: an introduction in Markdown (resources/content/pages/glossary) and the names and
 * terms NK Lens uses, grouped by type and sorted in the visitor's language.
 */
class GlossaryController extends Controller
{
    public function __invoke(): Response
    {
        $locale = app()->getLocale();
        $terms = array_map(fn (array $term) => GlossaryTermData::fromTerm($term, $locale), Glossary::terms());
        $collator = class_exists(\Collator::class) ? new \Collator($locale) : null;

        usort($terms, fn (GlossaryTermData $a, GlossaryTermData $b) => $collator?->compare($a->name, $b->name) ?: strcasecmp($a->name, $b->name));

        return Inertia::render('glossary', [
            'page' => PageData::load('glossary', $locale),
            'terms' => $terms,
            'types' => Glossary::TYPES,
            // Highlighted in the sections column and the phone menu.
            'activeCategory' => 'glossary',
        ]);
    }
}
