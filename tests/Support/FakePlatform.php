<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * A platform for the tests: a PSR-18 client that keeps each request and gives the prepared answers in
 * their order. A token request gets a new token with the prepared lifetime; it is counted.
 */
final class FakePlatform implements ClientInterface
{
    public const string URL = 'https://platform.test:8443';

    /** @var list<RequestInterface> the requests of the API, without the token requests */
    public array $requests = [];

    public int $tokenRequests = 0;

    /** @var list<RequestInterface> */
    public array $sentTokenRequests = [];

    /** @var list<ResponseInterface|NetworkExceptionInterface> */
    private array $answers = [];

    public function __construct(public int $tokenLifetime = 3600)
    {
    }

    /**
     * @param array<array-key, mixed>|null $body
     */
    public function willAnswer(int $status, ?array $body = null, string $type = 'application/json'): self
    {
        $content = $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR);
        $this->answers[] = new Response($status, $body === null ? [] : ['Content-Type' => $type], $content);

        return $this;
    }

    public function willFail(): self
    {
        $failure = new class ('No answer.') extends RuntimeException implements NetworkExceptionInterface
        {
            public function getRequest(): RequestInterface
            {
                throw new RuntimeException('Not used by the tests.');
            }
        };
        $this->answers[] = $failure;

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        if ($request->getUri()->getPath() === '/v1/oauth/token') {
            $this->tokenRequests++;
            $this->sentTokenRequests[] = $request;
            $token = ['access_token' => 'token-' . $this->tokenRequests, 'token_type' => 'Bearer'];

            return self::json(200, $token + ['expires_in' => $this->tokenLifetime]);
        }
        $this->requests[] = $request;
        $answer = array_shift($this->answers) ?? throw new RuntimeException('The test prepared no answer.');

        return $answer instanceof ResponseInterface ? $answer : throw $answer;
    }

    /**
     * @return list<string> the access token of each request
     */
    public function tokens(): array
    {
        return array_map(
            static fn (RequestInterface $request): string => substr($request->getHeaderLine('Authorization'), 7),
            $this->requests,
        );
    }

    /**
     * @param array<array-key, mixed> $body
     */
    private static function json(int $status, array $body): ResponseInterface
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }
}
