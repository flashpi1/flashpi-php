<?php

declare(strict_types=1);

namespace Flashpi\Tests\Types\Fixtures;

use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * Code written the way a consumer of the SDK writes it. PHPStan analyses it with the rest of the
 * tests, at level max: all of it must pass. Its counterpart, Invalid/TypesMisuse.php, must not.
 *
 * @phpstan-import-type Certificate from ApiTypes
 * @phpstan-import-type CertificateUploadLink from ApiTypes
 * @phpstan-import-type CreateWebhookEndpoint from ApiTypes
 * @phpstan-import-type CreateInvoice from ApiTypes
 * @phpstan-import-type Document from ApiTypes
 * @phpstan-import-type ErrorCode from ApiTypes
 * @phpstan-import-type Export from ApiTypes
 * @phpstan-import-type FieldError from ApiTypes
 * @phpstan-import-type FieldErrorCode from ApiTypes
 * @phpstan-import-type IssuerOnboarding from ApiTypes
 * @phpstan-import-type Status from ApiTypes
 * @phpstan-import-type DocumentListParams from SdkTypes
 * @phpstan-import-type EventListParams from SdkTypes
 * @phpstan-import-type EventType from SdkTypes
 * @phpstan-import-type ExportListParams from SdkTypes
 * @phpstan-import-type Problem from SdkTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 * @phpstan-import-type ThinWebhookEvent from SdkTypes
 * @phpstan-import-type WebhookEvent from SdkTypes
 */
final class TypesConsumer
{
    /**
     * @return CreateInvoice
     */
    public static function invoice(string $issuerId): array
    {
        $item = [
            'code' => 'PAN-01',
            'description' => 'Pan de yuca',
            'quantity' => '2',
            'unitPrice' => '0.50',
            'taxes' => [['type' => 'vat', 'rate' => '15']],
        ];

        return [
            'issuerId' => $issuerId,
            'establishment' => '001',
            'emissionPoint' => '001',
            'customer' => ['idType' => 'final_consumer'],
            'items' => [$item],
            'payments' => [['method' => 'cash', 'amount' => '1.15']],
            'options' => ['waitForAuthorization' => true, 'waitTimeoutSeconds' => 20],
        ];
    }

    /**
     * @return RequestOptions
     */
    public static function options(): array
    {
        return ['idempotencyKey' => 'order-42', 'timeout' => 30, 'language' => 'es', 'extraHeaders' => ['X-Tenant' => 'acme']];
    }

    /**
     * @return DocumentListParams
     */
    public static function filters(): array
    {
        return ['status' => 'authorized', 'issueDateFrom' => '2026-11-01', 'limit' => 50];
    }

    /**
     * @param Document $document
     */
    public static function describe(array $document): string
    {
        $label = match ($document['status']) {
            'processing', 'pending_sri' => 'waiting',
            'authorized' => 'valid',
            'rejected', 'failed', 'voided' => 'not valid',
        };

        return "{$document['number']} ({$document['accessKey']}): {$label}";
    }

    /**
     * @param WebhookEvent $event
     *
     * @return array{challenge: string}|null
     */
    public static function handle(array $event): ?array
    {
        if ($event['type'] === 'webhook_endpoint.verification') {
            return ['challenge' => $event['data']['challenge']];
        }
        if ($event['type'] === 'invoice.authorized') {
            // Narrowed to a DocumentEvent: its data is the document.
            return ['challenge' => self::describe($event['data'])];
        }

        return null;
    }

    /**
     * @param WebhookEvent $event
     */
    public static function exportOrCertificate(array $event): ?string
    {
        if ($event['type'] === 'export.completed') {
            // Narrowed to an ExportEvent: its data is the export.
            return "{$event['data']['id']} can be downloaded until " . ($event['data']['expiresAt'] ?? 'it expires');
        }
        if ($event['type'] === 'export.failed') {
            return $event['data']['failureCode'];
        }
        if ($event['type'] === 'certificate.deleted') {
            // Narrowed to a CertificateEvent.
            return $event['data']['deletedAt'];
        }
        if ($event['type'] === 'certificate.expiring' || $event['type'] === 'certificate.expired') {
            return "The signature of {$event['data']['issuerId']} lasts until " . ($event['data']['validUntil'] ?? 'an unknown date');
        }

        return null;
    }

    /**
     * @param CertificateUploadLink $link
     */
    public static function linkStatus(array $link): string
    {
        return match ($link['status']) {
            'active' => "{$link['attemptsLeft']} uploads left until {$link['expiresAt']}",
            'verifying' => 'Flashpi is checking the certificate',
            'used' => 'Authorized on ' . ($link['authorization']['acceptedAt'] ?? 'an unknown date'),
            'expired', 'revoked', 'attempts_exhausted' => 'Create another link',
        };
    }

    /**
     * @param Export $export
     */
    public static function exportStatus(array $export): string
    {
        return match ($export['status']) {
            'queued', 'processing' => "Built {$export['processedCount']} of " . ($export['documentCount'] ?? '?'),
            'completed' => 'Ready: ' . ($export['sizeBytes'] ?? 0) . ' bytes',
            'failed' => 'Failed: ' . ($export['failureCode'] ?? 'unknown'),
            'expired' => 'Expired: create another export',
        };
    }

    /**
     * @return ExportListParams
     */
    public static function exportFilters(string $issuerId): array
    {
        return ['issuerId' => $issuerId, 'status' => 'completed', 'limit' => 10];
    }

    /**
     * @return list<EventType>
     */
    public static function exportEventTypes(): array
    {
        return ['export.completed', 'export.failed', 'certificate.deleted'];
    }

    /**
     * @return array{list<EventType>, CreateWebhookEndpoint, EventListParams}
     */
    public static function expiryEventTypes(): array
    {
        $types = ['certificate.expiring', 'certificate.expired'];

        return [$types, ['url' => 'https://example.com/webhooks/flashpi', 'enabledEvents' => $types], ['type' => 'certificate.expiring']];
    }

    /**
     * @param ThinWebhookEvent $event
     */
    public static function thin(array $event): string
    {
        return $event['id'];
    }

    /**
     * Codes are open: a code this version does not know yet still compiles.
     *
     * @param Problem $problem
     */
    public static function retryable(array $problem): bool
    {
        return $problem['code'] === 'a_code_added_later' || ($problem['documentId'] ?? '') !== '';
    }

    /**
     * @param list<FieldError> $errors
     *
     * @return list<string>
     */
    public static function fields(array $errors): array
    {
        return array_map(static fn(array $error): string => "{$error['field']}: {$error['code']}", $errors);
    }

    /**
     * @param Certificate $certificate
     *
     * @return list<string>
     */
    public static function warnings(array $certificate): array
    {
        return array_map(
            static fn(array $warning): string => match ($warning['code']) {
                'ruc_mismatch' => "Test documents only: {$warning['message']}",
            },
            $certificate['warnings'],
        );
    }

    /**
     * @param Document $document
     */
    public static function failure(array $document): ?string
    {
        return match ($document['failure']['code'] ?? null) {
            'certificate_ruc_mismatch' => "Upload a certificate of the issuer's RUC.",
            'sri_authorization_mismatch' => 'The SRI authorized another document: contact support.',
            default => null,
        };
    }

    /**
     * The company is companyName, not organization: some CAs put their own name in organization.
     *
     * @param IssuerOnboarding $onboarding
     *
     * @return array{signer: string|null, jobTitle: string|null, company: string|null}|null
     */
    public static function holder(array $onboarding): ?array
    {
        $holder = $onboarding['certificate']['holder'] ?? null;
        if ($holder === null) {
            return null;
        }

        return ['signer' => $holder['commonName'], 'jobTitle' => $holder['jobTitle'], 'company' => $holder['companyName']];
    }

    /**
     * @param Status $status
     */
    public static function sri(array $status): string
    {
        $production = $status['sri']['production'];

        return match ($production['status']) {
            'operational' => 'The SRI answers.',
            'degraded' => 'The SRI answers slowly: ' . ($production['latencyMs'] ?? 0) . ' ms.',
            'outage' => 'The SRI does not answer since ' . ($production['since'] ?? 'now') . ': Flashpi keeps the documents.',
            'unknown' => 'No recent check of the SRI' . ($production['checkedAt'] === null ? '.' : " since {$production['checkedAt']}."),
        };
    }

    /**
     * The codes the API lists are named in ErrorCode and FieldErrorCode, besides being open.
     *
     * @param ErrorCode $code
     */
    public static function advice(string $code): ?string
    {
        return match ($code) {
            'live_key_required' => 'The issuer has live documents: use an fp_live_ key.',
            'webhook_endpoint_limit_reached' => 'Delete a webhook endpoint first.',
            'certificate_in_use' => 'Documents are being signed with it: try again in a few minutes.',
            'export_in_progress' => 'Wait for the export of this issuer that is being built.',
            'export_not_ready' => 'Wait for the export.completed webhook.',
            'export_expired' => 'Create another export.',
            'certificate_required' => 'Upload the issuer\'s .p12, or wait until Flashpi accepts it, then issue again.',
            'certificate_expired', 'certificate_revoked' => 'Upload a valid certificate, then issue again.',
            'certificate_not_yet_valid' => 'Issue once the certificate is valid, or upload one valid now.',
            'certificate_blocked' => 'Try again later, or upload another certificate.',
            default => null,
        };
    }

    /**
     * @param FieldErrorCode $code
     */
    public static function fieldAdvice(string $code): ?string
    {
        return match ($code) {
            'demo_issuer_free_text_not_allowed' => 'Leave out the additional fields with the demo issuer.',
            'demo_issuer_description_too_long' => 'Keep descriptions to 291 characters with the demo issuer.',
            'certificate_ruc_missing' => 'Use a certificate that states the RUC or the cédula.',
            'final_consumer_limit_exceeded' => 'Identify the buyer: a final consumer invoice totals at most USD 50.00.',
            'modified_document_not_authorized' => 'Credit an authorized invoice only.',
            'date_mismatch' => 'Send the issue date of the invoice.',
            'final_consumer_invoice' => 'A final consumer invoice cannot be credited since 2026.',
            'credit_exceeds_invoice' => 'Credit at most what is left of the invoice.',
            default => null,
        };
    }
}
