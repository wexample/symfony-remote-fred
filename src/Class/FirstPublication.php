<?php

namespace Wexample\SymfonyRemoteFred\Class;

use DateTimeImmutable;

/**
 * What a series said of a period the first time it was published: the figure
 * known that day, whatever it was corrected to since.
 */
final readonly class FirstPublication
{
    /**
     * @param DateTimeImmutable $period      the first day it describes — the 1st of a month, for a monthly series —, at midnight UTC
     * @param DateTimeImmutable $publishedOn the day it came out, at midnight UTC; FRED does not say the time
     * @param float|null        $value       null when it came out empty: a month never measured
     */
    public function __construct(
        public DateTimeImmutable $period,
        public DateTimeImmutable $publishedOn,
        public ?float $value,
    ) {
    }
}
