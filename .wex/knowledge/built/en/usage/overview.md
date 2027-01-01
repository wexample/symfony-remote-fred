## What a series said, and when

```php
foreach ($fred->getFirstPublications('CPIAUCSL', since: new DateTimeImmutable('2026-12-01')) as $publication) {
    $publication->period;         // 2026-11-01: the month described
    $publication->publishedOn;    // 2026-12-10: the day it came out
    $publication->value;          // 337.196, as told that day; null when it came out empty
}
```

By period, oldest first; without `since`, all that FRED keeps (inflation since 1972, jobs since 1955). Two periods may come out together: after the closing of the American offices in 2025, October and November did. FRED gives the day and not the time: an application that needs it adds it — 8:30 in New York for the two reports below.

## When the next ones come out

```php
$days = $fred->getReleaseDays(10, since: new DateTimeImmutable('today'));
```

As far as the publisher has told them: the days of a year appear in the last weeks of the one before, or in its first. For the past, prefer the first publications: a release's days count those it was only corrected on.

## A few ids

A series is in a release, each with its own id, both in the address of its page on `fred.stlouisfed.org`.

| | Series | Release |
|---|---|---|
| Consumer prices (CPI) | `CPIAUCSL` | `10` |
| Jobs outside farming | `PAYEMS` | `50` |
| Unemployment | `UNRATE` | `50` |
