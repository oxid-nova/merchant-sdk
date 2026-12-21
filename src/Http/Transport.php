<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Http;

use OxidNova\MerchantSdk\Api\Operations;
use OxidNova\MerchantSdk\Auth\AccessTokens;
use OxidNova\MerchantSdk\Problem\ApiProblem;
use OxidNova\MerchantSdk\Problem\PlatformUnreachable;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Sends one operation of the public API through a PSR-18 client (mutual TLS is a property of that client).
 * - A call that needs a token gets it from AccessTokens. After a 401 the call is sent one more time with a
 *   new token: the platform did nothing for a request that it did not authenticate.
 * - A safe call (GET) is sent one more time when the platform did not answer or answered 502, 503 or 504.
 *   A call that changes state is never sent again for that reason: only the caller knows if that is safe.
 * - A status of 400 or more is an ApiProblem.
 *
 * @api The caller is a merchant application with its own PSR-18 client.
 */
final readonly class Transport
{
    private const string SAFE_METHOD = 'GET';
    private const array TEMPORARY_STATUSES = [502, 503, 504];

    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private AccessTokens $tokens,
        private string $apiUrl,
    ) {
    }

    /**
     * @param string $operationId an operation of Operations::ALL
     * @param array<string, string> $parameters the values for the path
     * @param array<string, mixed>|null $body the JSON body
     * @param array<string, string> $query the query parameters
     *
     * @return array<array-key, mixed> the JSON object of the answer; empty for an answer without a body
     */
    public function call(string $operationId, array $parameters = [], ?array $body = null, array $query = []): array
    {
        [$method, , $withToken] = Operations::ALL[$operationId];
        $request = $this->requests
            ->createRequest($method, $this->apiUrl . Operations::path($operationId, $parameters, $query))
            ->withHeader('Accept', 'application/json');
        if ($body !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streams->createStream(json_encode($body, JSON_THROW_ON_ERROR)));
        }
        $response = $this->send($operationId, $request, $withToken);
        if ($response->getStatusCode() === 401 && $withToken) {
            $this->tokens->forget();
            $response = $this->send($operationId, $request, true);
        }
        if ($response->getStatusCode() >= 400) {
            throw ApiProblem::fromResponse($operationId, $response);
        }
        $fields = json_decode((string) $response->getBody(), true);

        return is_array($fields) ? $fields : [];
    }

    private function send(string $operationId, RequestInterface $request, bool $withToken): ResponseInterface
    {
        if ($withToken) {
            $request = $request->withHeader('Authorization', 'Bearer ' . $this->tokens->current());
        }
        $result = $this->attempt($request);
        if ($request->getMethod() === self::SAFE_METHOD && $this->isTemporary($result)) {
            $result = $this->attempt($request);
        }

        if ($result instanceof ClientExceptionInterface) {
            throw PlatformUnreachable::during($operationId, $result);
        }

        return $result;
    }

    private function attempt(RequestInterface $request): ResponseInterface|ClientExceptionInterface
    {
        $request->getBody()->rewind();
        try {
            return $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $failure) {
            return $failure;
        }
    }

    private function isTemporary(ResponseInterface|ClientExceptionInterface $result): bool
    {
        return $result instanceof ClientExceptionInterface
            || in_array($result->getStatusCode(), self::TEMPORARY_STATUSES, true);
    }
}
