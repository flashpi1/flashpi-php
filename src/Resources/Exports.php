<?php

declare(strict_types=1);

namespace Flashpi\Resources;

use Flashpi\Exception\ApiException;
use Flashpi\Exception\ConflictException;
use Flashpi\Exception\FlashpiException;
use Flashpi\Internal\Path;
use Flashpi\Internal\RequestSpec;
use Flashpi\Internal\Resource;
use Flashpi\Page;
use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * Bulk exports of an issuer's documents (`$flashpi->exports`): a ZIP with the authorized XML and
 * the RIDE (PDF) of each authorized document issued between two dates, plus `index.csv`, one row
 * per document of those dates in any status. An export covers the documents of the API key's mode
 * (test or live) and uses no credits.
 *
 * Flashpi builds it in the background (`queued`, then `processing`): the `export.completed` and
 * `export.failed` webhooks report the outcome, or call get(). Once it is `completed`,
 * downloadLink() gives a link to the ZIP that works for 5 minutes; fetch it without the API key.
 * The ZIP is kept 7 days, then the export is `expired`.
 *
 * ```php
 * $export = $flashpi->exports->create([
 *     'issuerId' => $issuerId,
 *     'issueDateFrom' => '2026-11-01',
 *     'issueDateTo' => '2026-11-30',
 * ]);
 * // Later, after the export.completed webhook or once get() says `completed`:
 * $link = $flashpi->exports->downloadLink($export['id']);
 * ```
 *
 * @phpstan-import-type CreateExport from ApiTypes
 * @phpstan-import-type Export from ApiTypes
 * @phpstan-import-type ExportDownload from ApiTypes
 * @phpstan-import-type ExportListParams from SdkTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 */
final class Exports extends Resource
{
    private const EXPORTS = '/v1/exports';

    private const EXPORT = '/v1/exports/{}';

    /**
     * Queues an export of one issuer's documents whose issue date falls between `issueDateFrom`
     * and `issueDateTo` (`YYYY-MM-DD`, Ecuador calendar dates, both included, at most one year,
     * none after today). Needs a read_write API key; an issuer-scoped key only exports its issuer.
     *
     * An issuer has at most one export of each mode queued or being built: another one meanwhile
     * is a ConflictException with the error code `export_in_progress`.
     *
     * @param CreateExport $body
     * @param RequestOptions $options
     *
     * @return Export
     *
     * @throws ConflictException
     * @throws FlashpiException
     */
    public function create(array $body, array $options = []): array
    {
        /** @var Export $export */
        $export = $this->send(new RequestSpec('POST', self::EXPORTS, body: $body, options: $options));

        return $export;
    }

    /**
     * Lists the exports of the API key's mode, newest first, optionally of one issuer or in one
     * status. Iterate the page with foreach to walk every following page too.
     *
     * @param ExportListParams|null $params
     * @param RequestOptions $options
     *
     * @return Page<Export>
     *
     * @throws FlashpiException
     */
    public function list(?array $params = null, array $options = []): Page
    {
        /** @var Page<Export> $page */
        $page = $this->paginate(new RequestSpec('GET', self::EXPORTS, query: $params, options: $options));

        return $page;
    }

    /**
     * Retrieves an export: its status, its progress (`processedCount` of `documentCount`) and,
     * once `completed`, what the ZIP holds and until when (`expiresAt`).
     *
     * @param RequestOptions $options
     *
     * @return Export
     *
     * @throws FlashpiException
     */
    public function get(string $exportId, array $options = []): array
    {
        /** @var Export $export */
        $export = $this->send(new RequestSpec('GET', Path::of(self::EXPORT, $exportId), options: $options));

        return $export;
    }

    /**
     * A link to the ZIP of a completed export (`url`), when it stops working (`expiresAt`) and the
     * name the ZIP downloads as (`filename`). It only returns the link: fetch `url` with a plain
     * HTTP request, without the `Authorization` header (it goes straight to storage, which refuses
     * a second authentication, and the API key must never go there).
     *
     * The link works for 5 minutes (a download that started finishes): ask for a new one whenever
     * you need it, until the export expires 7 days after it was built. A ConflictException with
     * the error code `export_not_ready` while the export is queued or being built, or when it
     * failed; an ApiException (410) with `export_expired` once the ZIP was deleted.
     *
     * @param RequestOptions $options
     *
     * @return ExportDownload
     *
     * @throws ConflictException
     * @throws ApiException
     * @throws FlashpiException
     */
    public function downloadLink(string $exportId, array $options = []): array
    {
        /** @var ExportDownload $link */
        $link = $this->send(new RequestSpec('GET', Path::of(self::EXPORT . '/download', $exportId), options: $options));

        return $link;
    }

    /**
     * The same methods, returning an ApiResponse with the HTTP response and the request id.
     */
    public function withResponse(): ExportsWithResponse
    {
        return $this->view(ExportsWithResponse::class);
    }
}
