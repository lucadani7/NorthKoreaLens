<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarPresenter;
use App\Calendar\IntercoreanCalendar;
use App\Data\PageData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Intercorean Calendar: holidays, religious days and historical events of the Korean
 * Peninsula, worked out for the year asked (?year=2027), with today at the top.
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();
        $today = now(IntercoreanCalendar::TIME_ZONE)->toDateString();
        $year = $request->integer('year', (int) substr($today, 0, 4));

        abort_if($year < IntercoreanCalendar::FIRST_YEAR || $year > IntercoreanCalendar::LAST_YEAR, 404);

        $presenter = new CalendarPresenter(IntercoreanCalendar::fromFile(), $locale);

        return Inertia::render('calendar', [
            'page' => PageData::load('calendar', $locale),
            'year' => $year,
            'firstYear' => IntercoreanCalendar::FIRST_YEAR,
            'lastYear' => IntercoreanCalendar::LAST_YEAR,
            'today' => $presenter->today($today),
            'items' => $presenter->year($year),
            'timeline' => $presenter->timeline(),
            // Highlighted in the sections column and the phone menu.
            'activeCategory' => 'calendar',
        ]);
    }
}
