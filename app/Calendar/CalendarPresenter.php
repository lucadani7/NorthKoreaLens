<?php

namespace App\Calendar;

use App\Data\CalendarDateData;
use App\Data\CalendarDayData;
use App\Data\CalendarItemData;
use App\Data\CalendarPostData;
use App\Data\CalendarTodayData;
use App\Models\Post;

/**
 * Turns the calendar's days into data for the pages, in the visitor's language, with links to
 * our published articles about each entry.
 */
class CalendarPresenter
{
    /** @var array<string, CalendarPostData>|null Published NK Lens articles by key. */
    private ?array $posts = null;

    public function __construct(
        private readonly IntercoreanCalendar $calendar,
        private readonly string $locale,
    ) {}

    /**
     * Everything in a year, in date order.
     *
     * @return list<CalendarItemData>
     */
    public function year(int $year): array
    {
        $items = [];

        foreach ($this->calendar->year($year) as $day) {
            foreach ($day as $item) {
                $items[] = $this->item($item);
            }
        }

        return $items;
    }

    /** Today, and the next day that has something. */
    public function today(string $today): CalendarTodayData
    {
        $next = $this->calendar->next($today);

        return new CalendarTodayData(
            today: new CalendarDayData(CalendarDateData::fromDate($today), array_map(fn (array $item) => $this->item($item), $this->calendar->on($today))),
            next: $next === null ? null : new CalendarDayData(
                CalendarDateData::fromDate($next['date']),
                array_map(fn (array $item) => $this->item($item), $next['items']),
                $next['days'],
            ),
        );
    }

    /**
     * Every historical event on the day it happened, oldest first.
     *
     * @return list<CalendarItemData>
     */
    public function timeline(): array
    {
        $events = array_values(array_filter($this->calendar->entries(), fn (array $entry) => ($entry['kind'] ?? null) === 'event'));
        usort($events, fn (array $a, array $b) => strcmp((string) $a['date'], (string) $b['date']));

        return array_map(fn (array $entry) => $this->item(['entry' => $entry, 'date' => (string) $entry['date'], 'original' => true]), $events);
    }

    /**
     * @param  array{entry: array<string, mixed>, date: string, original: bool}  $item
     */
    private function item(array $item): CalendarItemData
    {
        $entry = $item['entry'];
        $year = (int) substr($item['date'], 0, 4);
        $event = ($entry['kind'] ?? null) === 'event';
        $dayOff = $this->calendar->dayOff($entry, $year);

        return new CalendarItemData(
            key: (string) ($entry['key'] ?? ''),
            kind: (string) ($entry['kind'] ?? 'holiday'),
            side: (string) ($entry['side'] ?? 'intercorean'),
            community: is_string($entry['community'] ?? null) ? $entry['community'] : null,
            name: $this->text($entry, 'names'),
            description: $this->text($entry, 'descriptions'),
            date: CalendarDateData::fromDate($item['date']),
            original: $event ? CalendarDateData::fromDate((string) $entry['date']) : null,
            years: $event ? $year - (int) substr((string) $entry['date'], 0, 4) : null,
            daysOff: $dayOff['dates'] ?? [],
            substitutes: $dayOff['substitutes'] ?? [],
            sources: array_values(array_filter((array) ($entry['sources'] ?? []), 'is_string')),
            posts: array_values(array_filter(array_map(fn ($key) => $this->posts()[$key] ?? null, (array) ($entry['posts'] ?? [])))),
        );
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function text(array $entry, string $field): string
    {
        $values = is_array($entry[$field] ?? null) ? $entry[$field] : [];

        return (string) ($values[$this->locale] ?? $values['en'] ?? '');
    }

    /**
     * Our published articles that calendar entries link to, looked up once.
     *
     * @return array<string, CalendarPostData>
     */
    private function posts(): array
    {
        if ($this->posts !== null) {
            return $this->posts;
        }

        $keys = [];

        foreach ($this->calendar->entries() as $entry) {
            foreach ((array) ($entry['posts'] ?? []) as $key) {
                $keys["nklens:{$key}"] = true;
            }
        }

        $this->posts = [];

        if ($keys === []) {
            return $this->posts;
        }

        $found = Post::query()
            ->whereIn('guid', array_keys($keys))
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with(['translations' => fn ($query) => $query->where('locale', $this->locale)])
            ->get();

        foreach ($found as $post) {
            $this->posts[substr((string) $post->guid, strlen('nklens:'))] = new CalendarPostData($post->id, (string) $post->localized('title', $this->locale));
        }

        return $this->posts;
    }
}
