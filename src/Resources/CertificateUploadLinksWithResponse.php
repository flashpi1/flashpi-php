<?php

declare(strict_types=1);

namespace Flashpi\Resources;

use Flashpi\ApiResponse;
use Flashpi\Internal\ResponseView;
use Flashpi\Page;
use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * `$flashpi->issuers->certificateUploadLinks->withResponse()`: the same methods, returning an
 * ApiResponse with the HTTP response and the request id.
 *
 * @phpstan-import-type CertificateUploadLink from ApiTypes
 * @phpstan-import-type CertificateUploadLinkListParams from SdkTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 *
 * @method ApiResponse<CertificateUploadLink> create(string $issuerId, RequestOptions $options = [])
 * @method ApiResponse<Page<CertificateUploadLink>> list(string $issuerId, CertificateUploadLinkListParams|null $params = null, RequestOptions $options = [])
 * @method ApiResponse<CertificateUploadLink> get(string $issuerId, string $linkId, RequestOptions $options = [])
 * @method ApiResponse<CertificateUploadLink> revoke(string $issuerId, string $linkId, RequestOptions $options = [])
 */
final class CertificateUploadLinksWithResponse extends ResponseView {}
