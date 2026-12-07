<?php

namespace App\Links;

/** What the link checker found at one address. */
final class LinkResult
{
    public const OK = 'ok';

    /** It works, but the address has changed for good. */
    public const MOVED = 'moved';

    /** The page is gone (404, 410), or the address sends everyone to the home page. */
    public const DEAD = 'dead';

    /** The site refuses robots (403, 429, …): nothing can be said about the page. */
    public const BLOCKED = 'blocked';

    /** The site did not answer, or answered with an error of its own (5xx). */
    public const UNREACHABLE = 'unreachable';

    public function __construct(
        public readonly string $status,
        public readonly ?int $httpStatus = null,
        public readonly ?string $finalUrl = null,
        public readonly ?string $error = null,
    ) {}

    /** A dead or unreachable link counts against the page that points to it. */
    public function isProblem(): bool
    {
        return in_array($this->status, [self::DEAD, self::UNREACHABLE], true);
    }
}
