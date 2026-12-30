# Changelog

## [0.5.0](https://github.com/flashpi1/flashpi-php/compare/v0.4.1...v0.5.0) (2026-12-30)


### Features

* links to ask an issuer's holder for the signature, and the events before it expires ([f5fa801](https://github.com/flashpi1/flashpi-php/commit/f5fa801164b649354ad1eed88cdef32349f81dbd))
* links to ask an issuer's holder for the signature, and the events before it expires ([dbd8c47](https://github.com/flashpi1/flashpi-php/commit/dbd8c47e35de0fdc330e24f7457477a4b331062c))

## [0.4.1](https://github.com/flashpi1/flashpi-php/compare/v0.4.0...v0.4.1) (2026-12-03)


### Bug fixes

* **types:** add the certificate and SRI rule error codes ([d405fe3](https://github.com/flashpi1/flashpi-php/commit/d405fe3d3e3dbed0123fd10c0e21dc972625cfc9))
* **types:** the error codes of the SRI rules checked at issue ([5ddc8d1](https://github.com/flashpi1/flashpi-php/commit/5ddc8d1d7b90107ff956b70aa31420837200d7d5))

## [0.4.0](https://github.com/flashpi1/flashpi-php/compare/v0.3.3...v0.4.0) (2026-12-03)


### Features

* bulk exports and certificate deletion ([0d31fac](https://github.com/flashpi1/flashpi-php/commit/0d31facdcc2bebe334ea3bf46ba9d362754f1b32))
* **certificates:** delete a certificate ([b441494](https://github.com/flashpi1/flashpi-php/commit/b441494df0ecc39dac55b40cab1e047a82831e4b))
* **exports:** add the exports resource ([41fcb67](https://github.com/flashpi1/flashpi-php/commit/41fcb6761f1e73c385c2e44dc2862edc1e4ea48e))


### Bug fixes

* **certificates:** a retried certificate delete answered 404 is not found ([28d46e3](https://github.com/flashpi1/flashpi-php/commit/28d46e3628e8a362619b018019e2659d4fce436c))

## [0.3.3](https://github.com/flashpi1/flashpi-php/compare/v0.3.2...v0.3.3) (2026-12-01)


### Bug fixes

* **types:** add the billing error codes insufficient_credits and credits_frozen ([565f05a](https://github.com/flashpi1/flashpi-php/commit/565f05afa4045f64f66accdd2747a3a6daa06a7c))
* **types:** add the billing error codes insufficient_credits and credits_frozen ([fb4dcec](https://github.com/flashpi1/flashpi-php/commit/fb4dcec3de2f51a3c7c8717c468fe492a6619ede))

## [0.3.2](https://github.com/flashpi1/flashpi-php/compare/v0.3.1...v0.3.2) (2026-12-01)


### Bug fixes

* **types:** sync the API contract of 2026-12-01 ([16c14e5](https://github.com/flashpi1/flashpi-php/commit/16c14e5f486d77da9ecaeb84550860fac2b9a84a))

## [0.3.1](https://github.com/flashpi1/flashpi-php/compare/v0.3.0...v0.3.1) (2026-11-25)


### Bug fixes

* **types:** type the certificate warnings and the API's new codes ([a818511](https://github.com/flashpi1/flashpi-php/commit/a81851168eb43feb571ef4f162a63759885ea75c))

## [0.3.0](https://github.com/flashpi1/flashpi-php/compare/v0.2.0...v0.3.0) (2026-11-18)


### Features

* **types:** let the last payment leave out its amount ([049fbf9](https://github.com/flashpi1/flashpi-php/commit/049fbf96acac99489dedf51061ceaba30d3bb6b4))

## [0.2.0](https://github.com/flashpi1/flashpi-php/compare/v0.1.0...v0.2.0) (2026-11-17)


### ⚠ BREAKING CHANGES

* PHP 8.2 is no longer supported; 0.1.x stays available for it.

### Features

* require PHP 8.3 ([c468b80](https://github.com/flashpi1/flashpi-php/commit/c468b8075133067d3645783da0dc664a1986eff2))

## 0.1.0 (2026-11-14)


### Features

* add issuer onboardings ([310896e](https://github.com/flashpi1/flashpi-php/commit/310896e00d2e347a0357b9b2b3a54a0267647d5f))
* add issuers with establishments, emission points and certificates ([9b9de16](https://github.com/flashpi1/flashpi-php/commit/9b9de162364a901758fa57bd23c020175d5b3a69))
* add the client and the request engine ([94fe894](https://github.com/flashpi1/flashpi-php/commit/94fe894d8ced9ae9b958ee7b5b621ddd4ce7aef1))
* add the exceptions ([7cfed85](https://github.com/flashpi1/flashpi-php/commit/7cfed853698ba1c42d647b98df865197735ef7b4))
* add the SDK's own types and prove them on consumer code ([fae6385](https://github.com/flashpi1/flashpi-php/commit/fae6385b72243d993c67c1e7b5f41b52f8d81478))
* add the status and events resources ([5db37da](https://github.com/flashpi1/flashpi-php/commit/5db37da8bc67699a31844e6c80707f27b0688e6b))
* add webhook endpoints and their deliveries ([5d18ee0](https://github.com/flashpi1/flashpi-php/commit/5d18ee03509acc3605ace4aa188aebf923d3e67b))
* generate PHPStan types from the OpenAPI contract ([d94def1](https://github.com/flashpi1/flashpi-php/commit/d94def170acca8c369315bbb6cf9988fcc6f3398))
* issue the six document types ([a5778fa](https://github.com/flashpi1/flashpi-php/commit/a5778fa63edd5f46e9bd66e19f60cb4b47821aa5))
* search documents and read their XML, RIDE and email ([5565bca](https://github.com/flashpi1/flashpi-php/commit/5565bca4f98223b41fa1413676a76e127a67fcfe))
* the PHP SDK ([81c35d4](https://github.com/flashpi1/flashpi-php/commit/81c35d4398833d56ca4d301a9ba33f357068e2db))
* verify the webhooks Flashpi sends ([055febe](https://github.com/flashpi1/flashpi-php/commit/055febe100235829e991b25c8838dffb6c822440))


### Bug fixes

* accept the webhook headers PSR-7 and getallheaders() hand over ([dc72119](https://github.com/flashpi1/flashpi-php/commit/dc72119fb68f3a9fcf6c03320b5e5015f3534676))
* give the extra members of an open shape string keys ([6464881](https://github.com/flashpi1/flashpi-php/commit/64648817efb70219694c3d3d105d9b0467fca485))
* keep the API key and a .p12 in a SensitiveParameterValue ([6fc87c7](https://github.com/flashpi1/flashpi-php/commit/6fc87c7f5e1d4b8ea611c987631456d76683d7ab))
* keep the HTTP client's other errors and their trace out ([5a657d0](https://github.com/flashpi1/flashpi-php/commit/5a657d0cd353148f93ae4c963b354abb2f3e1af1))
* keep the idempotency key on a 2xx answer without a JSON object ([a6f18ac](https://github.com/flashpi1/flashpi-php/commit/a6f18aceda792ebeb83cb5ed2979335b01c1c5fd))
* name Guzzle 8's timeout exceptions by string ([64ad45e](https://github.com/flashpi1/flashpi-php/commit/64ad45efc4704e6c0ffd55e78b6345c26e2c7ab2))
* read a Retry-After date whose day has one digit ([80de2ec](https://github.com/flashpi1/flashpi-php/commit/80de2ecf1f56b9de46bbc0fe001fc7b43ab98946))
* read a webhook body once in unwrap() ([9b2c386](https://github.com/flashpi1/flashpi-php/commit/9b2c386351ec59e6da59c67903d49728caed3a90))
* record each withResponse() call's response on its own ([3125c10](https://github.com/flashpi1/flashpi-php/commit/3125c102191230307e9856b97686270d40431fa3))
* refuse a header name or a webhook timestamp ending in a line break ([dd4b12c](https://github.com/flashpi1/flashpi-php/commit/dd4b12cea29e3d53c0879e892911e4661aea7105))
* refuse a JSON answer without an array as a FlashpiException ([97d9942](https://github.com/flashpi1/flashpi-php/commit/97d9942a8ca46f6837292a75bfcc4958fb6bebe6))
* refuse contract strings that would end a PHPDoc comment ([fbf3953](https://github.com/flashpi1/flashpi-php/commit/fbf395308da1236a8999d86bee86f9db29c4dac8))
* refuse ids that JavaScript's trim() leaves blank ([6bb1733](https://github.com/flashpi1/flashpi-php/commit/6bb1733349cf862f13008e46cf5c936b6d762cae))
* refuse the Keep-Alive, Upgrade and Expect headers ([5219128](https://github.com/flashpi1/flashpi-php/commit/5219128841359a814c745979209c2f1258abb39b))
* retry an answer that ends before its Content-Length ([0c8bb10](https://github.com/flashpi1/flashpi-php/commit/0c8bb10002589b225b5653886b46ca1a47a9873a))
* round the read timeout up to whole seconds ([4cb9786](https://github.com/flashpi1/flashpi-php/commit/4cb97867e2c854010b6144168070b9aa662e70ff))
* run the live suite without Composer's process timeout ([4ffeb59](https://github.com/flashpi1/flashpi-php/commit/4ffeb59f8117b78ce80b3f9fc5f5d81c08c707ae))
* send a nested empty array as an object, except the contract's lists ([48f7fad](https://github.com/flashpi1/flashpi-php/commit/48f7fad364a6aa23b62a002da1803df93dcc0c2d))
* trim a webhook secret as JavaScript's trim() does ([5ace5eb](https://github.com/flashpi1/flashpi-php/commit/5ace5eb1131b94eb313d918bf72f124b962233d0))
* write the file name of a multipart part the same way on every Guzzle ([841bedd](https://github.com/flashpi1/flashpi-php/commit/841bedd6e6a736437a58c7936375fb4d76ccf035))
