<?php

declare(strict_types=1);

namespace Flashpi\Resources;

use Flashpi\Exception\FlashpiException;
use Flashpi\Internal\RequestSpec;
use Flashpi\Internal\Resource;
use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * The API's own status and the SRI's availability (`$flashpi->status`). Node exports it as
 * `StatusResource` too: the name `Status` is the type of its answer.
 *
 * @phpstan-import-type Status from ApiTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 */
final class StatusResource extends Resource
{
    /**
     * Whether Flashpi is operational, and whether the SRI's web services answer in each
     * environment: `test` for the documents of test keys, `production` for those of live keys.
     * Flashpi checks them every minute; while the SRI does not answer, it keeps the documents and
     * retries them.
     *
     * ```php
     * $sri = $flashpi->status->get()['sri']['production'];
     * echo $sri['status'], ' ', $sri['latencyMs'] ?? '-', "\n"; // operational, degraded, outage or unknown
     * ```
     *
     * @param RequestOptions $options
     *
     * @return Status
     *
     * @throws FlashpiException
     */
    public function get(array $options = []): array
    {
        /** @var Status $status */
        $status = $this->send(new RequestSpec('GET', '/v1/status', options: $options));

        return $status;
    }

    /**
     * The same methods, returning an ApiResponse with the HTTP response and the request id.
     */
    public function withResponse(): StatusResourceWithResponse
    {
        return $this->view(StatusResourceWithResponse::class);
    }
}
