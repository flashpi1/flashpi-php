<?php

declare(strict_types=1);

namespace Flashpi\Tests\Resources;

use Flashpi\ApiResponse;
use Flashpi\Tests\Support\Replies;
use Flashpi\Tests\Support\TestCase;

/**
 * `$flashpi->status` (Python: tests/test_resources.py).
 */
final class StatusResourceTest extends TestCase
{
    private const STATUS = [
        'status' => 'operational',
        'sri' => [
            'test' => ['status' => 'degraded', 'since' => '2026-11-27T19:02:11.000Z', 'checkedAt' => '2026-11-27T19:30:05.000Z', 'latencyMs' => 3140],
            'production' => ['status' => 'outage', 'since' => '2026-11-27T19:10:00.000Z', 'checkedAt' => '2026-11-27T19:30:05.000Z', 'latencyMs' => null],
        ],
    ];

    public function testReturnsTheApiStatus(): void
    {
        $api = self::api([Replies::json(self::STATUS)]);
        self::assertSame(self::STATUS, $api->client->status->get());
        self::assertSentOnly($api, 'GET', '/v1/status');
    }

    public function testReadsTheSriAvailabilityPerEnvironment(): void
    {
        $api = self::api([Replies::json(self::STATUS)]);
        $sri = $api->client->status->get()['sri'];
        self::assertSame(['degraded', 3140], [$sri['test']['status'], $sri['test']['latencyMs']]);
        self::assertSame(['outage', '2026-11-27T19:10:00.000Z', null], [$sri['production']['status'], $sri['production']['since'], $sri['production']['latencyMs']]);
    }

    public function testReturnsTheResponseWithWithResponse(): void
    {
        $api = self::api([Replies::json(self::STATUS, 200, ['X-Request-Id' => 'req_status'])]);
        $result = $api->client->status->withResponse()->get(['language' => 'es']);
        self::assertInstanceOf(ApiResponse::class, $result);
        self::assertSame(self::STATUS, $result->data);
        self::assertSame('req_status', $result->requestId);
        self::assertSame(200, $result->response->getStatusCode());
        self::assertSame('es', $api->request(0)->getHeaderLine('accept-language'));
    }
}
