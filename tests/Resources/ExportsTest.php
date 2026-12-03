<?php

declare(strict_types=1);

namespace Flashpi\Tests\Resources;

use Flashpi\ApiResponse;
use Flashpi\Exception\ApiException;
use Flashpi\Exception\ConflictException;
use Flashpi\Exception\FlashpiException;
use Flashpi\Exception\UnprocessableEntityException;
use Flashpi\Page;
use Flashpi\Tests\Support\Replies;
use Flashpi\Tests\Support\TestCase;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `$flashpi->exports`: bulk exports of an issuer's documents and the download link of their ZIP.
 */
final class ExportsTest extends TestCase
{
    private const EXPORT = '019ad8c4-5b20-7e1f-a3c4-2d6e8f0a1b2c';

    private const ISSUER = '01a13eca-2e80-7c3d-9f21-5b8e4a6d0c17';

    private const BODY = ['issuerId' => self::ISSUER, 'issueDateFrom' => '2026-11-01', 'issueDateTo' => '2026-11-30'];

    private const LINK = [
        'url' => 'https://flashpi-exports.s3.us-east-1.amazonaws.com/live/export.zip?X-Amz-Signature=abc',
        'expiresAt' => '2026-12-02T15:09:05.000Z',
        'filename' => 'flashpi-export-1790012345001-2026-11-01-2026-11-30.zip',
    ];

    /**
     * Each method, its arguments, the request it sends (method, path, query, JSON body) and its
     * answer.
     *
     * @return iterable<string, array{string, list<mixed>, string, string, array<string, string>, string|null, Response}>
     */
    public static function operations(): iterable
    {
        $export = '/v1/exports/' . self::EXPORT;
        $body = '{"issuerId":"' . self::ISSUER . '","issueDateFrom":"2026-11-01","issueDateTo":"2026-11-30"}';
        yield 'create' => ['exports.create', [self::BODY], 'POST', '/v1/exports', [], $body, Replies::json(self::export('queued'), 202)];
        yield 'list' => ['exports.list', [], 'GET', '/v1/exports', [], null, Replies::page([])];
        yield 'list with filters' => ['exports.list', [['issuerId' => self::ISSUER, 'status' => 'completed', 'limit' => 5]], 'GET', '/v1/exports', ['issuerId' => self::ISSUER, 'status' => 'completed', 'limit' => '5'], null, Replies::page([])];
        yield 'get' => ['exports.get', [self::EXPORT], 'GET', $export, [], null, Replies::json(self::export('processing'))];
        yield 'downloadLink' => ['exports.downloadLink', [self::EXPORT], 'GET', "{$export}/download", [], null, Replies::json(self::LINK)];
    }

    /**
     * @param list<mixed> $arguments
     * @param array<string, string> $query
     */
    #[DataProvider('operations')]
    public function testSendsItsOperation(string $name, array $arguments, string $method, string $path, array $query, ?string $json, Response $reply): void
    {
        $api = self::api([$reply]);
        $api->op($name, ...$arguments);
        self::assertSentOnly($api, $method, $path, $query, $json);
        self::assertSame('application/json', $api->request(0)->getHeaderLine('accept'));
    }

    /**
     * @param list<mixed> $arguments
     * @param array<string, string> $query
     */
    #[DataProvider('operations')]
    public function testReturnsTheResponseWithWithResponse(string $name, array $arguments, string $method, string $path, array $query, ?string $json, Response $reply): void
    {
        $api = self::api([$reply]);
        $result = $api->opWithResponse($name, ...$arguments);
        self::assertInstanceOf(ApiResponse::class, $result);
        self::assertSame($reply->getStatusCode(), $result->response->getStatusCode());
        self::assertSame($path, $api->request(0)->getUri()->getPath());
        self::assertSame('req_123', $result->requestId);
    }

    public function testCreatesAnExportWithAnIdempotencyKeyItsRetriesRepeat(): void
    {
        $api = self::api([Replies::problem(503, 'service_unavailable'), Replies::json(self::export('queued'), 202)]);
        $export = $api->client->exports->create(self::BODY);
        self::assertSame(self::export('queued'), $export);
        self::assertCount(2, $api->sent);
        $key = $api->request(0)->getHeaderLine('idempotency-key');
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $key);
        self::assertSame($key, $api->request(1)->getHeaderLine('idempotency-key'));
    }

    public function testCreatesAnExportWithTheCallersIdempotencyKey(): void
    {
        $api = self::api([Replies::json(self::export('queued'), 202)]);
        $api->client->exports->create(self::BODY, ['idempotencyKey' => 'export-2026-11']);
        self::assertSame('export-2026-11', $api->request(0)->getHeaderLine('idempotency-key'));
    }

    public function testReadsAQueuedExportWithItsNulls(): void
    {
        $api = self::api([Replies::json(self::export('queued'), 202)]);
        $export = $api->client->exports->create(self::BODY);
        self::assertSame('queued', $export['status']);
        self::assertSame(0, $export['processedCount']);
        foreach (['documentCount', 'xmlCount', 'pdfCount', 'sizeBytes', 'failureCode', 'startedAt', 'completedAt', 'expiresAt'] as $member) {
            self::assertArrayHasKey($member, $export);
            self::assertNull($export[$member], $member);
        }
    }

    public function testReadsACompletedExport(): void
    {
        $completed = [
            ...self::export('completed'),
            'documentCount' => 152,
            'processedCount' => 152,
            'xmlCount' => 150,
            'pdfCount' => 149,
            'sizeBytes' => 4821337,
            'startedAt' => '2026-12-02T15:00:01.000Z',
            'completedAt' => '2026-12-02T15:00:30.000Z',
            'expiresAt' => '2026-12-09T15:00:30.000Z',
        ];
        $api = self::api([Replies::json($completed)]);
        $export = $api->client->exports->get(self::EXPORT);
        self::assertSame($completed, $export);
        self::assertSame(4821337, $export['sizeBytes']);
        self::assertSame('2026-12-09T15:00:30.000Z', $export['expiresAt']);
    }

    public function testReadsAFailedExportAndAStatusAddedLater(): void
    {
        $api = self::api([
            Replies::json([...self::export('failed'), 'failureCode' => 'build_failed']),
            Replies::json(self::export('archived')),
        ]);
        $failed = $api->client->exports->get(self::EXPORT);
        self::assertSame(['failed', 'build_failed'], [$failed['status'], $failed['failureCode']]);
        // A status this version does not know yet is returned as the API sent it.
        $later = $api->client->exports->get(self::EXPORT);
        self::assertSame('archived', $later['status']);
    }

    public function testWalksEveryExportAcrossPagesWithTheSameFilters(): void
    {
        $api = self::api([
            Replies::page([self::export('completed', 'exp_1')], 'c1'),
            Replies::page([self::export('expired', 'exp_2')]),
        ]);
        $page = $api->client->exports->list(['issuerId' => self::ISSUER, 'limit' => 1]);
        self::assertInstanceOf(Page::class, $page);
        self::assertTrue($page->hasMore);
        self::assertSame('c1', $page->nextCursor);
        $statuses = [];
        foreach ($page as $export) {
            $statuses[$export['id']] = $export['status'];
        }
        self::assertSame(['exp_1' => 'completed', 'exp_2' => 'expired'], $statuses);
        self::assertSame([
            ['issuerId' => self::ISSUER, 'limit' => '1'],
            ['issuerId' => self::ISSUER, 'limit' => '1', 'cursor' => 'c1'],
        ], self::queries($api));
    }

    public function testReturnsTheDownloadLinkWithoutFetchingIt(): void
    {
        $api = self::api([Replies::json(self::LINK)]);
        $link = $api->client->exports->downloadLink(self::EXPORT);
        self::assertSame(self::LINK, $link);
        // Only the API was called: the ZIP is the caller's to fetch, without the API key.
        self::assertCount(1, $api->sent);
        self::assertSame('api.flashpi.com.ec', $api->request(0)->getUri()->getHost());
        self::assertSame('/v1/exports/' . self::EXPORT . '/download', $api->request(0)->getUri()->getPath());
    }

    public function testRaisesAnExportInProgressAsAConflictWithoutRetrying(): void
    {
        $api = self::api([Replies::problem(409, 'export_in_progress')]);
        $error = self::throws(ConflictException::class, static fn() => $api->client->exports->create(self::BODY));
        self::assertSame('export_in_progress', $error->errorCode);
        self::assertNotNull($error->idempotencyKey);
        self::assertCount(1, $api->sent);
    }

    public function testRaisesInvalidDatesAsUnprocessable(): void
    {
        $errors = [['field' => 'issueDateTo', 'code' => 'date_too_late', 'message' => 'At most one year after issueDateFrom']];
        $api = self::api([Replies::problem(422, 'validation_failed', ['errors' => $errors])]);
        $error = self::throws(UnprocessableEntityException::class, static fn() => $api->client->exports->create([...self::BODY, 'issueDateTo' => '2027-12-01']));
        self::assertSame('validation_failed', $error->errorCode);
        self::assertSame($errors, $error->errors);
        self::assertCount(1, $api->sent);
    }

    public function testRaisesAnExportNotReadyAsAConflictWithoutRetrying(): void
    {
        $api = self::api([Replies::problem(409, 'export_not_ready')]);
        $error = self::throws(ConflictException::class, static fn() => $api->client->exports->downloadLink(self::EXPORT));
        self::assertSame('export_not_ready', $error->errorCode);
        self::assertCount(1, $api->sent);
    }

    public function testRaisesAnExpiredExportAsAnApiExceptionWithoutRetrying(): void
    {
        $api = self::api([Replies::problem(410, 'export_expired')]);
        $error = self::throws(ApiException::class, static fn() => $api->client->exports->downloadLink(self::EXPORT));
        self::assertSame(ApiException::class, $error::class);
        self::assertSame('export_expired', $error->errorCode);
        self::assertSame(410, $error->getCode());
        self::assertCount(1, $api->sent);
    }

    public function testRefusesAMissingIdBeforeSendingAnything(): void
    {
        $api = self::api();
        self::throws(FlashpiException::class, static fn() => $api->client->exports->get(''), '/^Missing id in \/v1\/exports\/\{id\}: got \'\'$/');
        self::throws(FlashpiException::class, static fn() => $api->client->exports->downloadLink(' '), '/exports/');
        self::assertSame([], $api->sent);
    }

    /**
     * An export as the API returns it, before it is built.
     *
     * @return array<string, mixed>
     */
    private static function export(string $status, string $id = self::EXPORT): array
    {
        return [
            'id' => $id,
            'issuerId' => self::ISSUER,
            'environment' => 'test',
            'status' => $status,
            'issueDateFrom' => '2026-11-01',
            'issueDateTo' => '2026-11-30',
            'documentCount' => null,
            'processedCount' => 0,
            'xmlCount' => null,
            'pdfCount' => null,
            'sizeBytes' => null,
            'failureCode' => null,
            'createdAt' => '2026-12-02T15:00:00.000Z',
            'startedAt' => null,
            'completedAt' => null,
            'expiresAt' => null,
        ];
    }
}
