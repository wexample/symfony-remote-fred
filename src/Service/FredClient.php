<?php

namespace Wexample\SymfonyRemoteFred\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteCall;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteFred\Class\FirstPublication;

/**
 * FRED, the economic series the Federal Reserve Bank of Saint Louis gathers —
 * American inflation, jobs, rates —, on its API, with a free key.
 *
 * It keeps what each series said on each past day (its archive, ALFRED): a
 * figure is read here as it was first told, with the day it was, never as it
 * was corrected later.
 */
class FredClient extends AbstractHttpRemote
{
    public const string KEY = 'fred';

    public const string DEFAULT_URL = 'https://api.stlouisfed.org/fred';

    /** The first and the last day FRED knows. */
    private const string FIRST_DAY = '1776-07-04';

    private const string LAST_DAY = '9999-12-31';

    /** Each period as it was first told, among the forms the observations come in. */
    private const int AS_FIRST_TOLD = 4;

    /** The most it gives at once: more than any series holds. */
    private const int OBSERVATIONS = 100_000;

    private const int DATES = 10_000;

    /** What it writes for a value that is none. */
    private const string NO_VALUE = '.';

    public function __construct(
        HttpClientInterface $httpClient,
        string $userAgent,
        private readonly ?string $apiKey,
        private readonly string $url = self::DEFAULT_URL,
        ClientOptions $options = new ClientOptions(timeout: 60, retries: 3, retryDelay: 5),
    ) {
        parent::__construct($httpClient, $options, ['User-Agent' => $userAgent]);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'FRED (Federal Reserve Bank of Saint Louis)';
    }

    protected function getUnconfiguredReason(): ?string
    {
        return '' === (string) $this->apiKey ? 'No FRED key.' : null;
    }

    protected function getSecrets(): array
    {
        return [$this->apiKey];
    }

    protected function probe(): RemoteStatus
    {
        $this->ask('releases', 'releases', ['limit' => 1]);

        return RemoteStatus::up();
    }

    /**
     * What a series said of each period the first time, and the day it did.
     *
     * @param string                 $series its id: `CPIAUCSL`, the American consumer prices
     * @param DateTimeInterface|null $since  published that day or later; since FRED keeps the series when null
     *
     * @return list<FirstPublication> by period, oldest first; several of a day when they came out together
     *
     * @throws RemoteException
     */
    public function getFirstPublications(
        string $series,
        ?DateTimeInterface $since = null
    ): array {
        $rows = $this->ask('series/observations', 'observations', [
            'series_id' => $series,
            'output_type' => self::AS_FIRST_TOLD,
            'realtime_start' => $since?->format('Y-m-d') ?? self::FIRST_DAY,
            'realtime_end' => self::LAST_DAY,
            'limit' => self::OBSERVATIONS,
        ]);

        return array_map(fn (array $row): FirstPublication => new FirstPublication(
            $this->readDay($row, 'date'),
            $this->readDay($row, 'realtime_start'),
            is_numeric($row['value'] ?? null) ? (float) $row['value'] : (self::NO_VALUE === ($row['value'] ?? null) ? null : throw $this->changed('value')),
        ), $rows);
    }

    /**
     * The days a release came out and those it is due, as far as its publisher
     * has told: the calendar to come — for the past, a day it was only
     * corrected counts as any other, and getFirstPublications() tells them
     * apart.
     *
     * @param int $release its id: 10, the American consumer prices
     *
     * @return list<DateTimeImmutable> at midnight UTC, oldest first
     *
     * @throws RemoteException
     */
    public function getReleaseDays(
        int $release,
        DateTimeInterface $since
    ): array {
        $rows = $this->ask('release/dates', 'release_dates', [
            'release_id' => $release,
            'include_release_dates_with_no_data' => 'true',
            'realtime_start' => $since->format('Y-m-d'),
            'realtime_end' => self::LAST_DAY,
            'sort_order' => 'asc',
            'limit' => self::DATES,
        ]);

        return array_map(fn (array $row): DateTimeImmutable => $this->readDay($row, 'date'), $rows);
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<array<string, mixed>> what the answer holds under $field
     */
    private function ask(
        string $path,
        string $field,
        array $query
    ): array {
        $this->assertConfigured();

        return $this->request('GET', $this->url.'/'.$path, ['query' => $query + ['api_key' => $this->apiKey, 'file_type' => 'json']], function (ResponseInterface $response) use ($field): array {
            $answer = $response->toArray(false);

            // It says in the answer what it refuses: a key it does not know, a series it does not hold.
            if (isset($answer['error_message'])) {
                throw new RemoteException(self::KEY, sprintf('HTTP %d: %s', $response->getStatusCode(), RemoteCall::redact($answer['error_message'], $this->getSecrets())));
            }

            return $answer[$field] ?? throw $this->changed($field);
        });
    }

    /**
     * @param array<string, mixed> $row
     */
    private function readDay(
        array $row,
        string $field
    ): DateTimeImmutable {
        return DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($row[$field] ?? ''), new DateTimeZone('UTC')) ?: throw $this->changed($field);
    }

    private function changed(string $field): RemoteException
    {
        return new RemoteException(self::KEY, sprintf('The answer has no "%s" that reads: its format changed.', $field));
    }
}
