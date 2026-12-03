<?php

declare(strict_types=1);

namespace Flashpi\Resources;

use Flashpi\ApiResponse;
use Flashpi\Internal\ResponseView;
use Flashpi\Page;
use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * `$flashpi->exports->withResponse()`: the same methods, returning an ApiResponse with the HTTP
 * response and the request id.
 *
 * @phpstan-import-type CreateExport from ApiTypes
 * @phpstan-import-type Export from ApiTypes
 * @phpstan-import-type ExportDownload from ApiTypes
 * @phpstan-import-type ExportListParams from SdkTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 *
 * @method ApiResponse<Export> create(CreateExport $body, RequestOptions $options = [])
 * @method ApiResponse<Page<Export>> list(ExportListParams|null $params = null, RequestOptions $options = [])
 * @method ApiResponse<Export> get(string $exportId, RequestOptions $options = [])
 * @method ApiResponse<ExportDownload> downloadLink(string $exportId, RequestOptions $options = [])
 */
final class ExportsWithResponse extends ResponseView {}
