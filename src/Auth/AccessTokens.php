<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Auth;

use DateTimeImmutable;
use OxidNova\MerchantSdk\Api\Answer;
use OxidNova\MerchantSdk\Api\Operations;
use OxidNova\MerchantSdk\Problem\ApiProblem;
use OxidNova\MerchantSdk\Problem\PlatformUnreachable;
use OxidNova\MerchantSdk\Problem\UnexpectedAnswer;
use Psr\Clock\ClockInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * The access token of the client (operation "createToken", client credentials over mutual TLS). One token
 * request for each token lifetime: the token is kept in this object and replaced shortly before its end.
 * The token is not written to a file, to a log or to an error message.
 *
 * @api The caller is a merchant application with its own PSR-18 client.
 */
final class AccessTokens
{
    /** Seconds before the end of a token at which the client gets a new one. */
    private const int RENEW_BEFORE = 30;

    private ?string $token = null;

    private ?DateTimeImmutable $renewAt = null;

    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requests,
        private readonly StreamFactoryInterface $streams,
        private readonly ClockInterface $clock,
        private readonly string $apiUrl,
        private readonly string $clientId,
    ) {
    }

    public function current(): string
    {
        if ($this->token === null || $this->renewAt === null || $this->clock->now() >= $this->renewAt) {
            return $this->request();
        }

        return $this->token;
    }

    /**
     * The platform refused the token: the next call asks for a new one.
     */
    public function forget(): void
    {
        $this->token = null;
    }

    private function request(): string
    {
        $answer = new Answer($this->answer(), 'token');
        $lifetime = $answer->optionalNumber('expires_in') ?? throw UnexpectedAnswer::without('token', 'expires_in');
        $this->token = $answer->text('access_token');
        $this->renewAt = $this->clock->now()->modify('+' . max(0, $lifetime - self::RENEW_BEFORE) . ' seconds');

        return $this->token;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function answer(): array
    {
        $form = http_build_query(['grant_type' => 'client_credentials', 'client_id' => $this->clientId]);
        $request = $this->requests
            ->createRequest('POST', $this->apiUrl . Operations::path('createToken', []))
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streams->createStream($form));
        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $failure) {
            throw PlatformUnreachable::during('createToken', $failure);
        }
        if ($response->getStatusCode() !== 200) {
            throw ApiProblem::fromResponse('createToken', $response);
        }
        $fields = json_decode((string) $response->getBody(), true);

        return is_array($fields) ? $fields : throw UnexpectedAnswer::without('token', 'access_token');
    }
}
