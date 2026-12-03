<?php

declare(strict_types=1);

namespace Flashpi\Tests\Resources;

use Flashpi\ApiResponse;
use Flashpi\Exception\TimeoutException;
use Flashpi\Exception\UnprocessableEntityException;
use Flashpi\Tests\Support\FakeClock;
use Flashpi\Tests\Support\Replies;
use Flashpi\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The six document types: `$flashpi->invoices`, `creditNotes`, `debitNotes`,
 * `purchaseSettlements`, `waybills` and `withholdings` (Python: tests/test_resources.py's
 * TestIssuingDocuments).
 */
final class DocumentIssuersTest extends TestCase
{
    private const DOCUMENT = 'doc_1';

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function documentTypes(): iterable
    {
        yield 'invoices' => ['invoices', '/v1/invoices'];
        yield 'credit notes' => ['creditNotes', '/v1/credit-notes'];
        yield 'debit notes' => ['debitNotes', '/v1/debit-notes'];
        yield 'purchase settlements' => ['purchaseSettlements', '/v1/purchase-settlements'];
        yield 'waybills' => ['waybills', '/v1/waybills'];
        yield 'withholdings' => ['withholdings', '/v1/withholdings'];
    }

    #[DataProvider('documentTypes')]
    public function testSendsItsOperation(string $resource, string $path): void
    {
        $api = self::api([Replies::json(Replies::document(), 202)]);
        $api->op("{$resource}.create", ['a' => 1]);
        self::assertSentOnly($api, 'POST', $path, json: '{"a":1}');
        self::assertSame('application/json', $api->request(0)->getHeaderLine('accept'));
    }

    public function testReturnsTheDocumentOfA200AndOfA202(): void
    {
        $api = self::api([
            Replies::json(Replies::document(self::DOCUMENT, 'authorized')),
            Replies::json(Replies::document(self::DOCUMENT), 202),
        ]);
        self::assertSame('authorized', self::member($api->op('invoices.create', []), 'status'));
        self::assertSame('processing', self::member($api->op('invoices.create', []), 'status'));
    }

    #[DataProvider('documentTypes')]
    public function testWaitsForTheSriLongerThanTheClientTimeoutInSyncMode(string $resource, string $path): void
    {
        $api = self::api([Replies::json(Replies::document(self::DOCUMENT, 'authorized'))], ['timeout' => 5.0, 'maxRetries' => 0]);
        $body = ['options' => ['waitForAuthorization' => true, 'waitTimeoutSeconds' => 10]];
        self::assertSame('authorized', self::member($api->op("{$resource}.create", $body), 'status'));
        self::assertSame($path, $api->request(0)->getUri()->getPath());
        self::assertSame([25.0], $api->timeouts());
    }

    /**
     * @return iterable<string, array{mixed, float}>
     */
    public static function syncSettings(): iterable
    {
        yield 'waiting' => [['waitForAuthorization' => true], 30.0];
        yield 'waiting 1.5 s' => [['waitForAuthorization' => true, 'waitTimeoutSeconds' => 1.5], 16.5];
        yield 'waiting null seconds' => [['waitForAuthorization' => true, 'waitTimeoutSeconds' => null], 30.0];
        yield 'waiting "20" seconds' => [['waitForAuthorization' => true, 'waitTimeoutSeconds' => '20'], 30.0];
        yield 'waiting true seconds' => [['waitForAuthorization' => true, 'waitTimeoutSeconds' => true], 30.0];
        yield 'not waiting' => [['waitForAuthorization' => false, 'waitTimeoutSeconds' => 30], 5.0];
        yield 'waiting "yes"' => [['waitForAuthorization' => 'yes'], 5.0];
        yield 'no settings' => [[], 5.0];
        yield 'null options' => [null, 5.0];
        yield 'options that are text' => ['sync', 5.0];
    }

    #[DataProvider('syncSettings')]
    public function testRaisesTheTimeoutOnlyForASyncWait(mixed $settings, float $timeout): void
    {
        $api = self::api([Replies::json(Replies::document(), 202)], ['timeout' => 5.0]);
        $api->op('invoices.create', ['options' => $settings]);
        self::assertSame([$timeout], $api->timeouts());
    }

    public function testKeepsALongerClientOrRequestTimeout(): void
    {
        $api = self::api([Replies::json([]), Replies::json([])], ['timeout' => 90.0]);
        $body = ['options' => ['waitForAuthorization' => true]];
        $api->op('invoices.create', $body);
        $api->op('invoices.create', $body, ['timeout' => 45]);
        self::assertSame([90.0, 45.0], $api->timeouts());
    }

    public function testKeepsTheClientTimeoutWhenNotWaiting(): void
    {
        $clock = new FakeClock();
        $api = self::api([Replies::timeoutAfter($clock, 5)], ['timeout' => 5.0, 'maxRetries' => 0], $clock);
        self::throws(
            TimeoutException::class,
            static fn() => $api->op('invoices.create', ['options' => ['waitTimeoutSeconds' => 30]]),
            '/timed out after 5 seconds/',
        );
        self::assertSame([5.0], $api->timeouts());
    }

    public function testSendsABodyThatIsAListAsItIs(): void
    {
        $api = self::api([Replies::json([], 202)]);
        $api->op('invoices.create', [1, 2]);
        self::assertSame('[1,2]', (string) $api->request(0)->getBody());
    }

    /**
     * The last payment may leave out `amount`, and Flashpi gives it what the other payments leave
     * of the total: the typed bodies accept it (PHPStan analyses this file) and the SDK sends the
     * payment without the key.
     */
    public function testSendsALastPaymentWithoutAnAmountAsItIs(): void
    {
        $api = self::api([Replies::json(Replies::document(), 202), Replies::json(Replies::document(), 202)]);
        $api->client->invoices->create([
            'issuerId' => 'iss_1',
            'establishment' => '001',
            'emissionPoint' => '001',
            'customer' => ['idType' => 'final_consumer'],
            'items' => [['description' => 'Pan de yuca', 'quantity' => '40', 'unitPrice' => '0.50', 'taxes' => [['type' => 'vat', 'rate' => '15']]]],
            'payments' => [['method' => 'credit_card', 'amount' => '10.00'], ['method' => 'cash']],
        ]);
        $api->client->withholdings->create([
            'issuerId' => 'iss_1',
            'establishment' => '001',
            'emissionPoint' => '001',
            'subject' => ['idType' => 'ruc', 'id' => '1760013210001', 'name' => 'PRUEBAS SERVICIO DE RENTAS INTERNAS', 'relatedParty' => false],
            'supportingDocuments' => [[
                'taxSupportCode' => '01',
                'documentTypeCode' => '01',
                'number' => '001-001-000000001',
                'issueDate' => '2026-11-18',
                'subtotal' => '100.00',
                'total' => '115.00',
                'taxes' => [['type' => 'vat', 'rate' => '15', 'taxableBase' => '100.00']],
                'withholdings' => [['tax' => 'income_tax', 'code' => '312', 'taxableBase' => '100.00']],
                'payments' => [['method' => 'other_financial_system']],
            ]],
        ]);
        self::assertStringContainsString(
            '"payments":[{"method":"credit_card","amount":"10.00"},{"method":"cash"}]',
            (string) $api->request(0)->getBody(),
        );
        self::assertStringContainsString('"payments":[{"method":"other_financial_system"}]', (string) $api->request(1)->getBody());
    }

    /**
     * An income tax code with one percentage in the Catálogo ATS takes it when `rate` is left out:
     * the typed body accepts the line without it (PHPStan analyses this file) and the SDK sends it
     * as it is.
     */
    public function testSendsAnIncomeTaxWithholdingWithoutItsRate(): void
    {
        $api = self::api([Replies::json(Replies::document(), 202)]);
        $api->client->withholdings->create([
            'issuerId' => 'iss_1',
            'establishment' => '001',
            'emissionPoint' => '001',
            'subject' => ['idType' => 'ruc', 'id' => '0990000000001', 'name' => 'Distribuidora del Pacífico S.A.', 'relatedParty' => false],
            'supportingDocuments' => [[
                'taxSupportCode' => '01',
                'documentTypeCode' => '01',
                'number' => '001-002-000004567',
                'issueDate' => '2026-10-10',
                'subtotal' => '1000.00',
                'total' => '1150.00',
                'taxes' => [['type' => 'vat', 'rate' => '15', 'taxableBase' => '1000.00']],
                'withholdings' => [['tax' => 'income_tax', 'code' => '312', 'taxableBase' => '1000.00']],
                'payments' => [['method' => 'other_financial_system', 'amount' => '1150.00']],
            ]],
        ]);
        self::assertStringContainsString(
            '"withholdings":[{"tax":"income_tax","code":"312","taxableBase":"1000.00"}]',
            (string) $api->request(0)->getBody(),
        );
    }

    public function testListsTheSriRuleCodesOfACreditNoteTogether(): void
    {
        $errors = [
            ['field' => 'modifiedDocument.number', 'code' => 'modified_document_not_authorized', 'message' => 'A'],
            ['field' => 'modifiedDocument.issueDate', 'code' => 'date_mismatch', 'message' => 'B'],
            ['field' => 'modifiedDocument.number', 'code' => 'final_consumer_invoice', 'message' => 'C'],
            ['field' => 'modifiedDocument.number', 'code' => 'credit_exceeds_invoice', 'message' => 'D'],
        ];
        $api = self::api([Replies::problem(422, 'validation_failed', ['errors' => $errors])]);
        $error = self::throws(UnprocessableEntityException::class, static fn() => $api->op('creditNotes.create', []));
        self::assertSame('validation_failed', $error->errorCode);
        self::assertSame($errors, $error->errors);
        self::assertCount(1, $api->sent);
    }

    #[DataProvider('documentTypes')]
    public function testReturnsTheDocumentAnEarlierAttemptCreated(string $resource, string $path): void
    {
        $api = self::api([
            Replies::networkError('reset'),
            Replies::problem(422, 'idempotency_key_reused', ['documentId' => Replies::OTHER_ID]),
            Replies::json(Replies::document(Replies::OTHER_ID, 'authorized')),
        ]);
        self::assertSame(Replies::OTHER_ID, self::member($api->op("{$resource}.create", []), 'id'));
        self::assertSame(
            ["POST {$path}", "POST {$path}", 'GET /v1/documents/' . Replies::OTHER_ID],
            array_map(static fn($request): string => $request->getMethod() . ' ' . $request->getUri()->getPath(), $api->sent),
        );
        self::assertSame($api->request(0)->getHeaderLine('idempotency-key'), $api->request(1)->getHeaderLine('idempotency-key'));
    }

    #[DataProvider('documentTypes')]
    public function testReturnsTheResponseWithWithResponse(string $resource, string $path): void
    {
        $api = self::api([Replies::json(Replies::document(), 202, ['X-Request-Id' => 'req_issue'])]);
        $result = $api->opWithResponse("{$resource}.create", []);
        self::assertInstanceOf(ApiResponse::class, $result);
        self::assertSame(Replies::ID, self::member($result->data, 'id'));
        self::assertSame(202, $result->response->getStatusCode());
        self::assertSame('req_issue', $result->requestId);
        self::assertSame($path, $api->request(0)->getUri()->getPath());
    }

    private static function member(mixed $document, string $name): mixed
    {
        self::assertIsArray($document);

        return $document[$name] ?? null;
    }
}
