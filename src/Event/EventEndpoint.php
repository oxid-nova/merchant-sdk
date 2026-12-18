<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Event;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Receives the events of the platform (webhook "eventDelivery" of the contract) for the merchant modules of
 * the application. The path of a module is pathOf(<module name>); the registration gives it to the platform.
 *
 * The answer tells the platform what to do:
 * - 204: accepted. Also for an event that the module processed before, and for an event type without a
 *   handler (the platform can send a type that a later version of the module handles).
 * - 401: the signature is not valid. 400: the body is no event. 404: no such module. 405: not POST.
 * - 503: the application does not have the signing key of the module. 500: the handler failed.
 *   The platform sends the event again after each status that is not 2xx.
 *
 * The signature is checked on the bytes of the body, before the body is read as JSON. Replay protection is
 * the event ID: the contract has no time stamp.
 *
 * @api The caller is the merchant application.
 */
final readonly class EventEndpoint implements RequestHandlerInterface
{
    private const string PATH = '/platform/events/';
    private const string SIGNATURE_HEADER = 'X-Platform-Signature';
    private const string SIGNATURE_PREFIX = 'sha256=';

    /**
     * @param array<string, array<string, EventHandler>> $handlers
     *        for each module name, the handler for each event name ("order.created@1")
     */
    public function __construct(
        private array $handlers,
        private SigningKeys $keys,
        private ProcessedEvents $processed,
        private ResponseFactoryInterface $responses,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return string the path that receives the events of a merchant module
     */
    public static function pathOf(string $module): string
    {
        return self::PATH . $module;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $module = str_starts_with($path, self::PATH) ? substr($path, strlen(self::PATH)) : '';
        if (!isset($this->handlers[$module])) {
            return $this->responses->createResponse(404);
        }
        if ($request->getMethod() !== 'POST') {
            return $this->responses->createResponse(405)->withHeader('Allow', 'POST');
        }
        $key = $this->keys->keyOf($module);
        if ($key === null) {
            $this->logger->error('No signing key for the module {module}.', ['module' => $module]);

            return $this->responses->createResponse(503);
        }
        $body = (string) $request->getBody();
        $expected = self::SIGNATURE_PREFIX . hash_hmac('sha256', $body, $key);
        if (!hash_equals($expected, $request->getHeaderLine(self::SIGNATURE_HEADER))) {
            return $this->responses->createResponse(401);
        }

        return $this->responses->createResponse($this->accept($module, $body));
    }

    /**
     * @return int the status of the answer
     */
    private function accept(string $module, string $body): int
    {
        $event = $this->event($module, $body);
        if ($event === null) {
            return 400;
        }
        $handler = $this->handlers[$module][$event->name()] ?? null;
        if ($handler === null) {
            return 204;
        }
        try {
            $this->processed->once($module, $event->id, static fn () => $handler->handle($event));
        } catch (Throwable $failure) {
            $this->logger->error('Handler of {module} failed for the event {event}.', [
                'module' => $module,
                'event' => $event->id,
                'exception' => $failure,
            ]);

            return 500;
        }

        return 204;
    }

    private function event(string $module, string $body): ?Event
    {
        try {
            return Event::fromJson($body);
        } catch (InvalidEvent $invalid) {
            $this->logger->warning('Signed body for {module} is no event: {reason}', [
                'module' => $module,
                'reason' => $invalid->getMessage(),
            ]);

            return null;
        }
    }
}
