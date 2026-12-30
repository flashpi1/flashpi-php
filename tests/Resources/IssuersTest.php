<?php

declare(strict_types=1);

namespace Flashpi\Tests\Resources;

use Flashpi\ApiResponse;
use Flashpi\Exception\ConflictException;
use Flashpi\Exception\FlashpiException;
use Flashpi\Exception\NotFoundException;
use Flashpi\Exception\PermissionDeniedException;
use Flashpi\Tests\Support\FakeClock;
use Flashpi\Tests\Support\MockApi;
use Flashpi\Tests\Support\Replies;
use Flashpi\Tests\Support\TestCase;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `$flashpi->issuers`, with its establishments, emission points, certificates and the links to
 * upload one (Python: tests/test_resources.py's cases and TestIssuers). The uploads are in
 * CertificateUploadsTest.
 */
final class IssuersTest extends TestCase
{
    private const ISSUER = 'iss_1';

    private const ESTABLISHMENT = 'est_1';

    private const POINT = 'pt_1';

    private const CERTIFICATE = 'cert_1';

    private const LINK = 'lnk_1';

    private const P12 = "\x30\x82\x01\x02";

    /**
     * Each method, its arguments, the request it sends (method, path, JSON body) and its answer.
     *
     * @return iterable<string, array{string, list<mixed>, string, string, string|null, Response}>
     */
    public static function operations(): iterable
    {
        $issuer = '/v1/issuers/' . self::ISSUER;
        $establishment = "{$issuer}/establishments/" . self::ESTABLISHMENT;
        $point = "{$establishment}/emission-points/" . self::POINT;
        yield 'issuers.create' => ['issuers.create', [['ruc' => '1']], 'POST', '/v1/issuers', '{"ruc":"1"}', Replies::json([], 201)];
        yield 'issuers.list' => ['issuers.list', [], 'GET', '/v1/issuers', null, Replies::page([])];
        yield 'issuers.get' => ['issuers.get', [self::ISSUER], 'GET', $issuer, null, Replies::json([])];
        yield 'issuers.update' => ['issuers.update', [self::ISSUER, ['tradeName' => 'X']], 'PATCH', $issuer, '{"tradeName":"X"}', Replies::json([])];
        yield 'issuers.delete' => ['issuers.delete', [self::ISSUER], 'DELETE', $issuer, null, new Response(204)];
        yield 'issuers.establishments.create' => ['issuers.establishments.create', [self::ISSUER, ['code' => '002']], 'POST', "{$issuer}/establishments", '{"code":"002"}', Replies::json([], 201)];
        yield 'issuers.establishments.list' => ['issuers.establishments.list', [self::ISSUER], 'GET', "{$issuer}/establishments", null, Replies::page([])];
        yield 'issuers.establishments.get' => ['issuers.establishments.get', [self::ISSUER, self::ESTABLISHMENT], 'GET', $establishment, null, Replies::json([])];
        yield 'issuers.establishments.update' => ['issuers.establishments.update', [self::ISSUER, self::ESTABLISHMENT, ['address' => 'Quito']], 'PATCH', $establishment, '{"address":"Quito"}', Replies::json([])];
        yield 'issuers.establishments.delete' => ['issuers.establishments.delete', [self::ISSUER, self::ESTABLISHMENT], 'DELETE', $establishment, null, new Response(204)];
        yield 'issuers.establishments.emissionPoints.create' => ['issuers.establishments.emissionPoints.create', [self::ISSUER, self::ESTABLISHMENT, ['code' => '002']], 'POST', "{$establishment}/emission-points", '{"code":"002"}', Replies::json([], 201)];
        yield 'issuers.establishments.emissionPoints.list' => ['issuers.establishments.emissionPoints.list', [self::ISSUER, self::ESTABLISHMENT], 'GET', "{$establishment}/emission-points", null, Replies::page([])];
        yield 'issuers.establishments.emissionPoints.get' => ['issuers.establishments.emissionPoints.get', [self::ISSUER, self::ESTABLISHMENT, self::POINT], 'GET', $point, null, Replies::json([])];
        yield 'issuers.establishments.emissionPoints.delete' => ['issuers.establishments.emissionPoints.delete', [self::ISSUER, self::ESTABLISHMENT, self::POINT], 'DELETE', $point, null, new Response(204)];
        yield 'issuers.certificates.list' => ['issuers.certificates.list', [self::ISSUER], 'GET', "{$issuer}/certificates", null, Replies::page([])];
        yield 'issuers.certificates.get' => ['issuers.certificates.get', [self::ISSUER, self::CERTIFICATE], 'GET', "{$issuer}/certificates/" . self::CERTIFICATE, null, Replies::json([])];
        yield 'issuers.certificates.delete' => ['issuers.certificates.delete', [self::ISSUER, self::CERTIFICATE], 'DELETE', "{$issuer}/certificates/" . self::CERTIFICATE, null, Replies::json(['status' => 'deleted'])];
        $links = "{$issuer}/certificate-upload-links";
        yield 'issuers.certificateUploadLinks.create' => ['issuers.certificateUploadLinks.create', [self::ISSUER], 'POST', $links, null, Replies::json(self::link(), 201)];
        yield 'issuers.certificateUploadLinks.list' => ['issuers.certificateUploadLinks.list', [self::ISSUER], 'GET', $links, null, Replies::page([])];
        yield 'issuers.certificateUploadLinks.get' => ['issuers.certificateUploadLinks.get', [self::ISSUER, self::LINK], 'GET', "{$links}/" . self::LINK, null, Replies::json(self::link(['url' => null]))];
        yield 'issuers.certificateUploadLinks.revoke' => ['issuers.certificateUploadLinks.revoke', [self::ISSUER, self::LINK], 'DELETE', "{$links}/" . self::LINK, null, Replies::json(self::link(['url' => null, 'status' => 'revoked']))];
    }

    /**
     * @param list<mixed> $arguments
     */
    #[DataProvider('operations')]
    public function testSendsItsOperation(string $name, array $arguments, string $method, string $path, ?string $json, Response $reply): void
    {
        $api = self::api([$reply]);
        $result = $api->op($name, ...$arguments);
        self::assertSentOnly($api, $method, $path, json: $json);
        if ($reply->getStatusCode() === 204) {
            self::assertNull($result);
        }
    }

    /**
     * @param list<mixed> $arguments
     */
    #[DataProvider('operations')]
    public function testReturnsTheResponseWithWithResponse(string $name, array $arguments, string $method, string $path, ?string $json, Response $reply): void
    {
        $api = self::api([$reply]);
        $result = $api->opWithResponse($name, ...$arguments);
        self::assertInstanceOf(ApiResponse::class, $result);
        self::assertSame($reply->getStatusCode(), $result->response->getStatusCode());
        self::assertSame($path, $api->request(0)->getUri()->getPath());
        self::assertSame($reply->getStatusCode() === 204 ? null : 'req_123', $result->requestId);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function lists(): iterable
    {
        yield 'issuers' => ['issuers.list', []];
        yield 'establishments' => ['issuers.establishments.list', [self::ISSUER]];
        yield 'emission points' => ['issuers.establishments.emissionPoints.list', [self::ISSUER, self::ESTABLISHMENT]];
        yield 'certificates' => ['issuers.certificates.list', [self::ISSUER]];
        yield 'certificate upload links' => ['issuers.certificateUploadLinks.list', [self::ISSUER]];
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('lists')]
    public function testListsWithPaging(string $name, array $arguments): void
    {
        $api = self::api([Replies::page([['id' => 'a']], 'next'), Replies::page([['id' => 'b']])]);
        $first = $api->op($name, ...[...$arguments, ['limit' => 1]]);
        self::assertIsIterable($first);
        $ids = [];
        foreach ($first as $item) {
            self::assertIsArray($item);
            $ids[] = $item['id'] ?? null;
        }
        self::assertSame(['a', 'b'], $ids);
        self::assertSame([['limit' => '1'], ['limit' => '1', 'cursor' => 'next']], self::queries($api));
    }

    public function testReachesTheNestedResourcesOfAnIssuer(): void
    {
        $api = self::api([Replies::json(['id' => self::POINT, 'code' => '001'])]);
        $point = $api->client->issuers->establishments->emissionPoints->get(self::ISSUER, self::ESTABLISHMENT, self::POINT);
        self::assertSame('001', $point['code']);
        self::assertSame([], $api->client->issuers->__debugInfo());
    }

    public function testReadsTheWarningsOfAnAcceptedCertificate(): void
    {
        $warning = ['code' => 'ruc_mismatch', 'message' => "This certificate is not for the issuer's RUC: it signs test documents only."];
        $api = self::api([Replies::json(['id' => self::CERTIFICATE, 'status' => 'accepted', 'warnings' => [$warning]])]);
        $certificate = $api->client->issuers->certificates->get(self::ISSUER, self::CERTIFICATE);
        self::assertSame([$warning], $certificate['warnings']);
        self::assertSame(['ruc_mismatch'], array_column($certificate['warnings'], 'code'));
    }

    public function testDeletesACertificateAndReturnsItDeleted(): void
    {
        $deleted = self::certificate('deleted', '2026-12-02T15:04:05.000Z');
        $api = self::api([Replies::json($deleted)]);
        $certificate = $api->client->issuers->certificates->delete(self::ISSUER, self::CERTIFICATE);
        self::assertSentOnly($api, 'DELETE', '/v1/issuers/' . self::ISSUER . '/certificates/' . self::CERTIFICATE);
        self::assertSame($deleted, $certificate);
        self::assertSame('deleted', $certificate['status']);
        self::assertSame('2026-12-02T15:04:05.000Z', $certificate['deletedAt']);
    }

    public function testReadsTheDeletedAtOfACertificateThatIsNotDeletedAsNull(): void
    {
        $api = self::api([Replies::json(self::certificate('accepted', null))]);
        $certificate = $api->client->issuers->certificates->get(self::ISSUER, self::CERTIFICATE);
        self::assertSame('accepted', $certificate['status']);
        self::assertArrayHasKey('deletedAt', $certificate);
        self::assertNull($certificate['deletedAt']);
    }

    public function testRaisesACertificateInUseAsAConflictWithoutRetrying(): void
    {
        $api = self::api([Replies::problem(409, 'certificate_in_use')]);
        $error = self::throws(ConflictException::class, static fn() => $api->client->issuers->certificates->delete(self::ISSUER, self::CERTIFICATE));
        self::assertSame('certificate_in_use', $error->errorCode);
        self::assertSame(409, $error->status);
        self::assertCount(1, $api->sent);
    }

    public function testRaisesLiveKeyRequiredWhenATestKeyDeletesACertificateOfBothModes(): void
    {
        $api = self::api([Replies::problem(403, 'live_key_required')]);
        $error = self::throws(PermissionDeniedException::class, static fn() => $api->client->issuers->certificates->delete(self::ISSUER, self::CERTIFICATE));
        self::assertSame('live_key_required', $error->errorCode);
        self::assertCount(1, $api->sent);
    }

    public function testDeletesTheCertificateAgainWhenItsP12WasNotErasedYet(): void
    {
        // 503 service_unavailable: deleted, but the .p12 must be erased again; a retry finishes it.
        $deleted = self::certificate('deleted', '2026-12-02T15:04:05.000Z');
        $api = self::api([Replies::problem(503, 'service_unavailable'), Replies::json($deleted)]);
        $certificate = $api->client->issuers->certificates->delete(self::ISSUER, self::CERTIFICATE);
        self::assertSame('deleted', $certificate['status']);
        self::assertCount(2, $api->sent);
        foreach ([0, 1] as $index) {
            self::assertSame('DELETE', $api->request($index)->getMethod());
            self::assertSame('/v1/issuers/' . self::ISSUER . '/certificates/' . self::CERTIFICATE, $api->request($index)->getUri()->getPath());
        }
    }

    /**
     * A first attempt whose answer is lost: a timeout, or a 5xx.
     *
     * @return iterable<string, array{string}>
     */
    public static function lostAnswers(): iterable
    {
        yield 'timeout' => ['timeout'];
        yield '503' => ['503'];
    }

    #[DataProvider('lostAnswers')]
    public function testThrowsNotFoundWhenARetriedCertificateDeleteIsAnswered404(string $lost): void
    {
        // The API keeps a deleted certificate and answers it again when it is deleted again: a 404
        // on the retry means it does not exist, never that the first attempt deleted it.
        $api = self::lostThen404($lost);
        $error = self::throws(NotFoundException::class, static fn() => $api->client->issuers->certificates->delete(self::ISSUER, self::CERTIFICATE));
        self::assertSame('not_found', $error->errorCode);
        self::assertSame(404, $error->status);
        self::assertCount(2, $api->sent);
        $api = self::lostThen404($lost);
        self::throws(NotFoundException::class, static fn() => $api->client->issuers->certificates->withResponse()->delete(self::ISSUER, self::CERTIFICATE));
    }

    #[DataProvider('lostAnswers')]
    public function testCountsARetriedIssuerDeleteAnswered404AsDone(string $lost): void
    {
        $api = self::lostThen404($lost);
        $api->client->issuers->delete(self::ISSUER);
        self::assertCount(2, $api->sent);
        $api = self::lostThen404($lost);
        $result = $api->client->issuers->withResponse()->delete(self::ISSUER);
        self::assertNull($result->data);
        self::assertSame(204, $result->response->getStatusCode());
    }

    public function testCreatesALinkWithItsUrlWhichARetryAfterALostAnswerDoesNotHave(): void
    {
        $created = self::link();
        $api = self::api([
            Replies::json($created, 201),
            Replies::networkError('socket hang up'),
            Replies::json(self::link(['url' => null]), 201),
        ]);
        $links = $api->client->issuers->certificateUploadLinks;
        self::assertSame($created, $links->create(self::ISSUER));

        // Flashpi does not keep the url: the repeated Idempotency-Key gets the same link without it.
        $retried = $links->create(self::ISSUER);
        self::assertSame(self::LINK, $retried['id']);
        self::assertArrayHasKey('url', $retried);
        self::assertNull($retried['url']);
        self::assertCount(3, $api->sent);
        // The retry repeats the lost attempt's key, and each create() has its own.
        self::assertSame($api->request(1)->getHeaderLine('idempotency-key'), $api->request(2)->getHeaderLine('idempotency-key'));
        self::assertNotSame($api->request(0)->getHeaderLine('idempotency-key'), $api->request(1)->getHeaderLine('idempotency-key'));
    }

    public function testReadsTheAuthorizationTheHolderOfALinkAccepted(): void
    {
        $authorization = [
            'acceptedAt' => '2026-12-31T10:00:00.000Z',
            'version' => '2026-12-30',
            'text' => 'Autorizo a Ofertas S.A. a guardar esta firma.',
            'ipAddress' => '203.0.113.7',
        ];
        $api = self::api([Replies::json(self::link([
            'status' => 'used',
            'url' => null,
            'attemptsLeft' => 9,
            'certificateId' => self::CERTIFICATE,
            'authorization' => $authorization,
            'usedAt' => '2026-12-31T10:00:20.000Z',
        ]))]);
        $link = $api->client->issuers->certificateUploadLinks->get(self::ISSUER, self::LINK);
        self::assertSame('used', $link['status']);
        self::assertSame(self::CERTIFICATE, $link['certificateId']);
        self::assertSame($authorization, $link['authorization']);
    }

    public function testRevokesALinkAndReturnsItRevoked(): void
    {
        $revoked = self::link(['status' => 'revoked', 'url' => null, 'revokedAt' => '2026-12-30T16:00:00.000Z']);
        $api = self::api([Replies::json($revoked)]);
        self::assertSame($revoked, $api->client->issuers->certificateUploadLinks->revoke(self::ISSUER, self::LINK));
        self::assertSentOnly($api, 'DELETE', '/v1/issuers/' . self::ISSUER . '/certificate-upload-links/' . self::LINK);
    }

    #[DataProvider('lostAnswers')]
    public function testThrowsNotFoundWhenARetriedLinkRevokeIsAnswered404(string $lost): void
    {
        // The API keeps a revoked link and answers it again: a 404 means it does not exist.
        $api = self::lostThen404($lost);
        $error = self::throws(NotFoundException::class, static fn() => $api->client->issuers->certificateUploadLinks->revoke(self::ISSUER, self::LINK));
        self::assertSame('not_found', $error->errorCode);
        self::assertCount(2, $api->sent);
    }

    public function testRaisesLiveKeyRequiredAsPermissionDenied(): void
    {
        $api = self::api([Replies::problem(403, 'live_key_required')]);
        $error = self::throws(PermissionDeniedException::class, static fn() => $api->client->issuers->update(self::ISSUER, ['tradeName' => 'X']));
        self::assertSame('live_key_required', $error->errorCode);
        self::assertSame(403, $error->status);
        self::assertCount(1, $api->sent);
    }

    public function testRefusesAMissingIdBeforeSendingAnything(): void
    {
        $api = self::api();
        self::throws(FlashpiException::class, static fn() => $api->client->issuers->get(''), '/^Missing id in \/v1\/issuers\/\{id\}: got \'\'$/');
        self::throws(FlashpiException::class, static fn() => $api->client->issuers->certificates->upload(' ', ['file' => self::P12, 'password' => 'x']), '/certificates/');
        self::throws(FlashpiException::class, static fn() => $api->client->issuers->certificates->delete(self::ISSUER, ''), '/certificates/');
        self::throws(FlashpiException::class, static fn() => $api->client->issuers->certificateUploadLinks->revoke(self::ISSUER, ''), '/certificate-upload-links/');
        self::assertSame([], $api->sent);
    }

    /**
     * An API whose first answer is lost (`timeout` or `503`) and whose second is a 404.
     */
    private static function lostThen404(string $lost): MockApi
    {
        $clock = new FakeClock();
        $first = $lost === 'timeout' ? Replies::timeoutAfter($clock, 1) : Replies::problem(503, 'service_unavailable');

        return self::api([$first, Replies::problem(404, 'not_found')], [], $clock);
    }

    /**
     * A certificate upload link as the API returns it when it is created.
     *
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private static function link(array $changes = []): array
    {
        return [
            'id' => self::LINK,
            'issuerId' => self::ISSUER,
            'environment' => 'live',
            'status' => 'active',
            'url' => 'https://flashpi.com.ec/app/certificate-upload#token=t0k3n',
            'attemptsLeft' => 10,
            'certificateId' => null,
            'authorization' => null,
            'expiresAt' => '2027-01-06T15:00:00.000Z',
            'usedAt' => null,
            'revokedAt' => null,
            'createdAt' => '2026-12-30T15:00:00.000Z',
            ...$changes,
        ];
    }

    /**
     * A certificate as the API returns it.
     *
     * @return array<string, mixed>
     */
    private static function certificate(string $status, ?string $deletedAt): array
    {
        return [
            'id' => self::CERTIFICATE,
            'issuerId' => self::ISSUER,
            'environment' => 'test',
            'allModes' => false,
            'status' => $status,
            'usable' => $status === 'accepted',
            'subject' => 'CN=PANADERIA FLASHPI',
            'issuedBy' => 'CN=AUTORIDAD DE CERTIFICACION',
            'serialNumber' => '01ab',
            'validFrom' => '2026-01-01T00:00:00.000Z',
            'validUntil' => '2028-01-01T00:00:00.000Z',
            'sha256Fingerprint' => str_repeat('a', 64),
            'ruc' => '1790012345001',
            'revocation' => null,
            'rejection' => null,
            'warnings' => [],
            'deletedAt' => $deletedAt,
            'createdAt' => '2026-11-01T00:00:00.000Z',
            'updatedAt' => '2026-12-02T15:04:05.000Z',
        ];
    }
}
