<?php

namespace App\Editorial;

/**
 * One place where a team post breaks an editorial rule.
 */
final readonly class Violation
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    /** Shown only on request (posts:lint --notices): rules with many legitimate exceptions. */
    public const NOTICE = 'notice';

    public function __construct(
        public string $rule,
        public string $level,
        public string $message,
        public ?string $locale = null,
        public ?string $field = null,
        public ?string $match = null,
    ) {}

    public function isError(): bool
    {
        return $this->level === self::ERROR;
    }

    public function isNotice(): bool
    {
        return $this->level === self::NOTICE;
    }

    /** "de.body [de-forbidden] «… führte …» The German edition never uses …" */
    public function describe(): string
    {
        $where = implode('.', array_filter([$this->locale, $this->field]));

        return trim(($where !== '' ? "{$where} " : '')."[{$this->rule}] "
            .($this->match !== null ? "«{$this->match}» " : '')
            .$this->message);
    }
}
