<?php

namespace App\Launches;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Reads the items of an RSS or RDF news feed: outlet, title, link and the time it was published. */
class FeedReader
{
    /**
     * @return list<array{outlet: string, title: string, url: string, published: CarbonImmutable}>
     *
     * @throws Throwable When the feed cannot be fetched.
     */
    public function read(string $outlet, string $url): array
    {
        $body = Http::timeout(10)->retry(1, 500)->get($url)->throw()->body();

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body);
        libxml_clear_errors();

        if ($xml === false) {
            return [];
        }

        $items = [];

        foreach ($xml->xpath('//item') ?: [] as $node) {
            $date = (string) $node->pubDate !== '' ? (string) $node->pubDate : (string) $node->children('dc', true)->date;
            $link = trim((string) $node->link);
            $title = trim((string) $node->title);

            try {
                $published = CarbonImmutable::parse($date);
            } catch (Throwable) {
                continue;
            }

            if ($title === '' || ! str_starts_with($link, 'https://')) {
                continue;
            }

            $items[] = ['outlet' => $outlet, 'title' => $title, 'url' => $link, 'published' => $published];
        }

        return $items;
    }
}
