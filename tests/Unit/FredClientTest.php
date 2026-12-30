<?php

namespace Wexample\SymfonyRemoteFred\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Enum\RemoteState;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\PhpRemote\Exception\RemoteNotConfiguredException;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteFred\Class\FirstPublication;
use Wexample\SymfonyRemoteFred\DependencyInjection\WexampleSymfonyRemoteFredExtension;
use Wexample\SymfonyRemoteFred\Service\FredClient;

class FredClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    private const string API_KEY = 'abcdef0123456789abcdef0123456789';

    /** @var list<array<string, string>> */
    private array $queries = [];

    /**
     * @param array<string, mixed> $answer
     */
    private function client(
        array $answer,
        int $status = 200
    ): FredClient {
        return self::build(new MockHttpClient(function (string $method, string $url) use ($answer, $status): MockResponse {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->queries[] = ['path' => parse_url($url, PHP_URL_PATH)] + $query;

            return new JsonMockResponse($answer, ['http_code' => $status]);
        }));
    }

    private static function build(
        HttpClientInterface $httpClient,
        ?string $apiKey = self::API_KEY
    ): FredClient {
        return new FredClient($httpClient, 'test/1.0', $apiKey, options: new ClientOptions(retries: 1, retryDelay: 0));
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed(self::build(new MockHttpClient([])));
        $this->assertRemoteChecksOnce(self::build(...));
        $this->assertRemoteReadsUnconfigured(static fn (HttpClientInterface $httpClient): FredClient => self::build($httpClient, null));
        $this->assertRemoteReadsUnconfigured(static fn (HttpClientInterface $httpClient): FredClient => self::build($httpClient, ''));
        $this->assertRemoteKeepsNoSecret(self::build(...), static fn (FredClient $fred): array => $fred->getFirstPublications('PAYEMS'), [self::API_KEY]);
        $this->assertSame(RemoteState::Up, $this->client(['releases' => []])->checkStatus()->state);
    }

    public function testAFigureIsReadAsItWasFirstToldWithTheDayItWas(): void
    {
        $publications = $this->client(['count' => 3, 'observations' => [
            ['realtime_start' => '2025-10-24', 'realtime_end' => '2026-02-12', 'date' => '2025-09-01', 'value' => '324.368'],
            // The month the closing of the offices left without a measure.
            ['realtime_start' => '2025-12-18', 'realtime_end' => '9999-12-31', 'date' => '2025-10-01', 'value' => '.'],
            ['realtime_start' => '2025-12-18', 'realtime_end' => '2026-02-12', 'date' => '2025-11-01', 'value' => '325.031'],
        ]])->getFirstPublications('CPIAUCSL');

        $this->assertSame(
            [['2025-09-01', '2025-10-24', 324.368], ['2025-10-01', '2025-12-18', null], ['2025-11-01', '2025-12-18', 325.031]],
            array_map(static fn (FirstPublication $one): array => [$one->period->format('Y-m-d'), $one->publishedOn->format('Y-m-d'), $one->value], $publications)
        );
        $this->assertSame([[
            'path' => '/fred/series/observations',
            'series_id' => 'CPIAUCSL',
            'output_type' => '4',
            'realtime_start' => '1776-07-04',
            'realtime_end' => '9999-12-31',
            'limit' => '100000',
            'api_key' => self::API_KEY,
            'file_type' => 'json',
        ]], $this->queries);
    }

    public function testOnlyWhatWasPublishedSinceADayIsAsked(): void
    {
        $this->client(['observations' => []])->getFirstPublications('CPIAUCSL', new DateTimeImmutable('2026-10-01 12:00'));

        $this->assertSame('2026-10-01', $this->queries[0]['realtime_start']);
    }

    public function testTheDaysToComeAreAmongThoseOfARelease(): void
    {
        $days = $this->client(['count' => 2, 'release_dates' => [['release_id' => 10, 'date' => '2026-12-10'], ['release_id' => 10, 'date' => '2027-01-13']]])
            ->getReleaseDays(10, new DateTimeImmutable('2026-12-01'));

        $this->assertSame(['2026-12-10', '2027-01-13'], array_map(static fn (DateTimeImmutable $day): string => $day->format('Y-m-d'), $days));
        $this->assertSame('true', $this->queries[0]['include_release_dates_with_no_data']);
        $this->assertSame('9999-12-31', $this->queries[0]['realtime_end']);
    }

    public function testARefusalSaysWhyAndIsNotAskedAgain(): void
    {
        try {
            $this->client(['error_code' => 400, 'error_message' => 'Bad Request. The value for variable api_key, '.self::API_KEY.', is not registered.'], 400)->getFirstPublications('CPIAUCSL');
            $this->fail('A refusal is a failure.');
        } catch (RemoteException $exception) {
            $this->assertStringContainsString('HTTP 400: Bad Request. The value for variable api_key', $exception->getMessage());
            $this->assertStringNotContainsString(self::API_KEY, $exception->getMessage());
            $this->assertCount(1, $this->queries);
        }
    }

    public function testNothingIsAskedWithoutAKey(): void
    {
        $this->expectException(RemoteNotConfiguredException::class);
        self::build(new MockHttpClient([]), null)->getFirstPublications('CPIAUCSL');
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideChangedAnswers(): iterable
    {
        yield 'nothing' => [[]];
        yield 'no day' => [['observations' => [['realtime_start' => '2026-12-10', 'value' => '1']]]];
        yield 'a day that does not read' => [['observations' => [['realtime_start' => 'December', 'date' => '2026-11-01', 'value' => '1']]]];
        yield 'no value' => [['observations' => [['realtime_start' => '2026-12-10', 'date' => '2026-11-01']]]];
        yield 'a value that is no number' => [['observations' => [['realtime_start' => '2026-12-10', 'date' => '2026-11-01', 'value' => 'n/a']]]];
    }

    /**
     * @param array<string, mixed> $answer
     */
    #[DataProvider('provideChangedAnswers')]
    public function testAnAnswerThatDoesNotReadIsAChangedFormat(array $answer): void
    {
        $this->expectException(RemoteException::class);
        $this->expectExceptionMessage('its format changed');
        $this->client($answer)->getFirstPublications('CPIAUCSL');
    }

    public function testTheExtensionBuildsItFromTheBundlesConfiguration(): void
    {
        $client = $this->buildRemoteService(new WexampleSymfonyRemoteFredExtension(), FredClient::class, ['api_key' => self::API_KEY, 'user_agent' => 'app/2.0', 'options' => ['retries' => 4]]);

        $this->assertEquals(new ClientOptions(timeout: 60, retries: 4, retryDelay: 5), new ReflectionProperty($client, 'options')->getValue($client));
        $this->assertSame(['User-Agent' => 'app/2.0'], new ReflectionProperty($client, 'headers')->getValue($client));
        $this->assertTrue($client->isConfigured());
    }
}
