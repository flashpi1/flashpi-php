<?php

declare(strict_types=1);

namespace Flashpi\Resources;

use Flashpi\Exception\ConflictException;
use Flashpi\Exception\FlashpiException;
use Flashpi\Exception\NotFoundException;
use Flashpi\Exception\PermissionDeniedException;
use Flashpi\Internal\CertificateForm;
use Flashpi\Internal\Path;
use Flashpi\Internal\RequestSpec;
use Flashpi\Internal\Resource;
use Flashpi\Page;
use Flashpi\Types\ApiTypes;
use Flashpi\Types\SdkTypes;

/**
 * The .p12 certificates (firmas electrónicas) of an issuer: `$flashpi->issuers->certificates`.
 *
 * @phpstan-import-type Certificate from ApiTypes
 * @phpstan-import-type CertificateListParams from SdkTypes
 * @phpstan-import-type CertificateUpload from SdkTypes
 * @phpstan-import-type RequestOptions from SdkTypes
 */
final class Certificates extends Resource
{
    /**
     * Uploads a .p12 for the issuer, for the mode of the API key only (test or live). To renew
     * the certificate of both modes, start an issuer onboarding with it instead.
     *
     * Flashpi checks it in the background: the certificate starts `processing`, then becomes
     * `accepted` (event `certificate.verified`, or `certificate.pending` while its revocation
     * status cannot be checked) or `rejected` (no event: follow it with get() and read
     * `rejection`). An accepted certificate lists what to fix in `warnings`: `ruc_mismatch` is a
     * test certificate that is not for the issuer's RUC, which signs test documents only.
     *
     * ```php
     * $flashpi->issuers->certificates->upload($issuerId, [
     *     'file' => (string) file_get_contents('firma.p12'),
     *     'password' => (string) getenv('P12_PASSWORD'),
     * ]);
     * ```
     *
     * The file is read once, before anything is sent, so every retry sends the same bytes.
     *
     * @param CertificateUpload $upload
     * @param RequestOptions $options
     *
     * @return Certificate
     *
     * @throws FlashpiException
     * @throws \InvalidArgumentException A file that is neither a string nor a readable stream.
     */
    public function upload(string $issuerId, #[\SensitiveParameter] array $upload, array $options = []): array
    {
        $form = CertificateForm::build($upload);
        /** @var Certificate $certificate */
        $certificate = $this->send(new RequestSpec('POST', Path::of('/v1/issuers/{}/certificates', $issuerId), multipart: $form, options: $options));

        return $certificate;
    }

    /**
     * Lists the certificates of an issuer, newest first. Iterate the page with foreach to walk
     * every following page too.
     *
     * @param CertificateListParams|null $params
     * @param RequestOptions $options
     *
     * @return Page<Certificate>
     *
     * @throws FlashpiException
     */
    public function list(string $issuerId, ?array $params = null, array $options = []): Page
    {
        /** @var Page<Certificate> $page */
        $page = $this->paginate(new RequestSpec('GET', Path::of('/v1/issuers/{}/certificates', $issuerId), query: $params, options: $options));

        return $page;
    }

    /**
     * Retrieves a certificate: its status, validity, revocation and, when rejected, why.
     *
     * @param RequestOptions $options
     *
     * @return Certificate
     *
     * @throws FlashpiException
     */
    public function get(string $issuerId, string $certificateId, array $options = []): array
    {
        /** @var Certificate $certificate */
        $certificate = $this->send(new RequestSpec('GET', Path::of('/v1/issuers/{}/certificates/{}', $issuerId, $certificateId), options: $options));

        return $certificate;
    }

    /**
     * Deletes a certificate: its .p12 and password are erased at once, every stored copy, and it
     * never signs again. Returns the certificate with the status `deleted` and its `deletedAt`;
     * its public data (subject, serial number, fingerprint, validity) stays, so the documents it
     * signed stay explainable, and its revocation is no longer checked. Until another
     * certificate is accepted, issuing throws a ConflictException with `certificate_required`,
     * and documents created before and not signed yet fail with that code: to replace a
     * signature, upload the new one first. Raises the event `certificate.deleted`.
     * Deleting a deleted certificate changes nothing.
     *
     * A ConflictException with the error code `certificate_in_use` while documents are being
     * signed with it or while it is still `processing`: try again in a few minutes. A certificate
     * of an issuer onboarding (`allModes`) signs live documents too: once the issuer has live
     * documents, deleting it needs an `fp_live_` key (a PermissionDeniedException with
     * `live_key_required`). A 503 `service_unavailable` means it is deleted but its .p12 is not
     * erased yet: the SDK retries it like any 5xx, and deleting it again finishes it. A 404 is a
     * NotFoundException, on a retry too: a deleted certificate is answered again, so a 404 means
     * it does not exist.
     *
     * @param RequestOptions $options
     *
     * @return Certificate
     *
     * @throws ConflictException
     * @throws NotFoundException
     * @throws PermissionDeniedException
     * @throws FlashpiException
     */
    public function delete(string $issuerId, string $certificateId, array $options = []): array
    {
        /** @var Certificate $certificate */
        $certificate = $this->send(new RequestSpec('DELETE', Path::of('/v1/issuers/{}/certificates/{}', $issuerId, $certificateId), options: $options, keepsDeleted: true));

        return $certificate;
    }

    /**
     * The same methods, returning an ApiResponse with the HTTP response and the request id.
     */
    public function withResponse(): CertificatesWithResponse
    {
        return $this->view(CertificatesWithResponse::class);
    }
}
