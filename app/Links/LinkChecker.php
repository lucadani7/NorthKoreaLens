<?php

namespace App\Links;

use App\Support\YouTube;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Visits an address and says whether the page is still there. Redirects are followed by hand, to see
 * whether a link has moved for good or now leads to the home page of the site, which is what many
 * sites do with a page they removed. A site that refuses robots is "blocked", not "dead".
 */
class LinkChecker
{
    public function check(string $url): LinkResult
    {
        // YouTube answers 200 for a video that was removed; its oEmbed service tells the truth (404), unless
        // the owner has turned embedding off (401).
        return YouTube::videoId($url) !== null ? $this->checkVideo($url) : $this->follow($url);
    }

    private function follow(string $url): LinkResult
    {
        $current = $url;
        $permanent = false;
        $hops = (int) config('links.max_redirects');

        for ($hop = 0; $hop <= $hops; $hop++) {
            try {
                $response = $this->request($current);
            } catch (Throwable $exception) {
                return new LinkResult(LinkResult::UNREACHABLE, null, null, Str::limit($exception->getMessage(), 150));
            }

            $location = $response->header('Location');

            if (in_array($response->status(), [301, 302, 303, 307, 308], true) && $location !== '') {
                $permanent = $permanent || in_array($response->status(), [301, 308], true);
                $current = $this->resolve($current, $location);

                continue;
            }

            return $this->classify($url, $current, $response->status(), $permanent);
        }

        return new LinkResult(LinkResult::DEAD, null, $current, 'Too many redirects');
    }

    private function classify(string $original, string $final, int $status, bool $permanent): LinkResult
    {
        if ($status >= 200 && $status < 300) {
            if ($final !== $original && $this->isHomePage($final) && ! $this->isHomePage($original)) {
                return new LinkResult(LinkResult::DEAD, $status, $final, 'The address leads to the home page of the site');
            }

            if ($permanent && $this->normalise($final) !== $this->normalise($original)) {
                return new LinkResult(LinkResult::MOVED, $status, $final);
            }

            return new LinkResult(LinkResult::OK, $status);
        }

        return match (true) {
            in_array($status, [404, 410], true) => new LinkResult(LinkResult::DEAD, $status, null, "HTTP {$status}"),
            $status >= 500 => new LinkResult(LinkResult::UNREACHABLE, $status, null, "HTTP {$status}"),
            // 401, 403, 429, 451, 999 and the rest: the site does not talk to robots.
            default => new LinkResult(LinkResult::BLOCKED, $status, null, "HTTP {$status}"),
        };
    }

    private function checkVideo(string $url): LinkResult
    {
        try {
            $response = Http::timeout((int) config('links.timeout'))
                ->withHeaders(['User-Agent' => (string) config('links.user_agent')])
                ->get('https://www.youtube.com/oembed', ['url' => $url, 'format' => 'json']);
        } catch (Throwable $exception) {
            return new LinkResult(LinkResult::UNREACHABLE, null, null, Str::limit($exception->getMessage(), 150));
        }

        return match (true) {
            $response->successful() => new LinkResult(LinkResult::OK, $response->status()),
            $response->status() === 404 => new LinkResult(LinkResult::DEAD, 404, null, 'The video was removed or is private'),
            // 401: the owner does not allow the video to be embedded (FIFA, for one), or it has an age limit. It may well be there.
            in_array($response->status(), [401, 403], true) => new LinkResult(LinkResult::BLOCKED, $response->status(), null, 'Embedding is off or the video is restricted: open it by hand'),
            $response->serverError() => new LinkResult(LinkResult::UNREACHABLE, $response->status(), null, "HTTP {$response->status()}"),
            default => new LinkResult(LinkResult::BLOCKED, $response->status(), null, "HTTP {$response->status()}"),
        };
    }

    /** HEAD first, which costs the site least; a site that does not like it is asked again with GET. */
    private function request(string $url): Response
    {
        try {
            $response = $this->client()->head($url);

            if ($response->status() < 400) {
                return $response;
            }
        } catch (ConnectionException) {
            // Some sites drop a HEAD request without an answer.
        }

        return $this->client()->get($url);
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders([
            'User-Agent' => (string) config('links.user_agent'),
            'Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8',
        ])->timeout((int) config('links.timeout'))->withoutRedirecting();
    }

    /** The address a Location header points to, from the address that sent it. */
    private function resolve(string $from, string $location): string
    {
        if (preg_match('~^https?://~i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($from);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        return $origin.rtrim(dirname($parts['path'] ?? '/'), '/').'/'.$location;
    }

    private function isHomePage(string $url): bool
    {
        $parts = parse_url($url);

        return in_array($parts['path'] ?? '', ['', '/'], true) && ! isset($parts['query']);
    }

    /** Two addresses that differ only in http/https, "www." or a closing slash are the same address. */
    private function normalise(string $url): string
    {
        $parts = parse_url($url);
        $host = Str::of($parts['host'] ?? '')->lower()->after('www.')->toString();

        return $host.rtrim($parts['path'] ?? '', '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
