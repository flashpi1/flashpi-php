<?php

declare(strict_types=1);

namespace Flashpi\Resources;

use Flashpi\Exception\FlashpiException;
use Flashpi\Exception\NotFoundException;
use Flashpi\Internal\Path;
use Flashpi\Internal\RequestSpec;
use Flashpi\Internal\Resource;
use Flashpi\Page;
use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * Links you share with the holder of an issuer's signature, who uploads the .p12 and its password
 * on a Flashpi page, with no user: neither goes through your servers
 * (`$flashpi->issuers->certificateUploadLinks`).
 *
 * @phpstan-import-type CertificateUploadLink from ApiTypes
 * @phpstan-import-type CertificateUploadLinkListParams from SdkTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 */
final class CertificateUploadLinks extends Resource
{
    private const LINKS = '/v1/issuers/{}/certificate-upload-links';

    private const LINK = '/v1/issuers/{}/certificate-upload-links/{}';

    /**
     * Creates a link for the issuer, for the mode of the API key (test or live), and revokes the
     * one that was open for the same issuer and mode. It works 7 days and until a certificate
     * uploaded with it is accepted, which must be for the issuer's RUC; the holder has 10 uploads.
     *
     * ```php
     * $link = $flashpi->issuers->certificateUploadLinks->create($issuerId);
     * echo $link['url'] ?? '', "\n"; // share it: only this response has it
     * ```
     *
     * Share its `url` yourself: Flashpi writes to nobody. Only this response has it, and Flashpi
     * does not keep it. So `url` is null when the SDK retried because the first response was lost
     * (the retry sends the same `Idempotency-Key`), and in get() and list(): create another link
     * then.
     *
     * @param RequestOptions $options
     *
     * @return CertificateUploadLink
     *
     * @throws FlashpiException
     */
    public function create(string $issuerId, array $options = []): array
    {
        /** @var CertificateUploadLink $link */
        $link = $this->send(new RequestSpec('POST', Path::of(self::LINKS, $issuerId), options: $options));

        return $link;
    }

    /**
     * Lists the links of an issuer, newest first. Iterate the page with foreach to walk every
     * following page too.
     *
     * @param CertificateUploadLinkListParams|null $params
     * @param RequestOptions $options
     *
     * @return Page<CertificateUploadLink>
     *
     * @throws FlashpiException
     */
    public function list(string $issuerId, ?array $params = null, array $options = []): Page
    {
        /** @var Page<CertificateUploadLink> $page */
        $page = $this->paginate(new RequestSpec('GET', Path::of(self::LINKS, $issuerId), query: $params, options: $options));

        return $page;
    }

    /**
     * Retrieves a link: its `status`, the certificate of its last upload (`certificateId`) and the
     * authorization the holder accepted (`authorization`). To follow it without asking, listen to
     * `certificate.verified` and `certificate.pending`.
     *
     * @param RequestOptions $options
     *
     * @return CertificateUploadLink
     *
     * @throws FlashpiException
     */
    public function get(string $issuerId, string $linkId, array $options = []): array
    {
        /** @var CertificateUploadLink $link */
        $link = $this->send(new RequestSpec('GET', Path::of(self::LINK, $issuerId, $linkId), options: $options));

        return $link;
    }

    /**
     * Revokes a link at once and returns it, with the status `revoked`. A certificate that is
     * already being verified goes on. Revoking a link that was used, revoked or expired changes
     * nothing, so a 404 is a NotFoundException, on a retry too: the link does not exist.
     *
     * @param RequestOptions $options
     *
     * @return CertificateUploadLink
     *
     * @throws NotFoundException
     * @throws FlashpiException
     */
    public function revoke(string $issuerId, string $linkId, array $options = []): array
    {
        /** @var CertificateUploadLink $link */
        $link = $this->send(new RequestSpec('DELETE', Path::of(self::LINK, $issuerId, $linkId), options: $options, keepsDeleted: true));

        return $link;
    }

    /**
     * The same methods, returning an ApiResponse with the HTTP response and the request id.
     */
    public function withResponse(): CertificateUploadLinksWithResponse
    {
        return $this->view(CertificateUploadLinksWithResponse::class);
    }
}
