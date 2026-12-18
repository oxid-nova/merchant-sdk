<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Unit\Problem;

use OxidNova\MerchantSdk\Api\Registration;
use OxidNova\MerchantSdk\Problem\ApiProblem;
use OxidNova\MerchantSdk\Problem\Conflict;
use OxidNova\MerchantSdk\Problem\Invalid;
use OxidNova\MerchantSdk\Problem\NotFound;
use OxidNova\MerchantSdk\Problem\PlatformUnreachable;
use OxidNova\MerchantSdk\Tests\Support\Contract;
use OxidNova\MerchantSdk\Tests\Support\FakePlatform;
use OxidNova\MerchantSdk\Tests\Support\Fixtures;
use OxidNova\MerchantSdk\Tests\Support\Sdk;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An answer with a status of 400 or more is an exception with the problem details of the platform
 * (RFC 9457). A safe call is sent one more time when the platform did not answer.
 */
final class ProblemTest extends TestCase
{
    /**
     * @param class-string<ApiProblem> $class
     */
    #[DataProvider('statuses')]
    public function testStatusOfTheAnswerSelectsTheException(int $status, string $class): void
    {
        $body = Fixtures::problem($status, 'A title') + ['detail' => 'What went wrong.'];
        self::assertSame('', Contract::schemaErrors('common/error.json', (string) json_encode($body)));
        $platform = (new FakePlatform())->willAnswer($status, $body, 'application/problem+json');

        try {
            Sdk::client($platform)->plugins()->enable(Fixtures::PLUGIN_ID);
            self::fail('The client must report the problem.');
        } catch (ApiProblem $problem) {
            self::assertSame($class, $problem::class);
            self::assertSame([$status, 'A title'], [$problem->status, $problem->title]);
            self::assertSame('What went wrong.', $problem->detail);
            self::assertStringContainsString('enablePlugin', $problem->getMessage());
        }
    }

    /**
     * @return iterable<string, array{int, class-string<ApiProblem>}>
     */
    public static function statuses(): iterable
    {
        yield 'not found' => [404, NotFound::class];
        yield 'conflict' => [409, Conflict::class];
        yield 'not valid' => [422, Invalid::class];
        yield 'forbidden' => [403, ApiProblem::class];
        yield 'not implemented' => [501, ApiProblem::class];
    }

    public function testInvalidRequestNamesTheFields(): void
    {
        $error = ['code' => 'invalid', 'message' => 'A plugin with events needs it.', 'field' => '/events_endpoint'];
        $body = Fixtures::problem(422, 'Unprocessable Content') + ['errors' => [$error]];
        self::assertSame('', Contract::schemaErrors('common/error.json', (string) json_encode($body)));
        $platform = (new FakePlatform())->willAnswer(422, $body, 'application/problem+json');
        $registration = new Registration('acme/erp', '1.0.0', 'https://merchant.internal', null, ['api' => 'v1']);

        try {
            Sdk::client($platform)->plugins()->register($registration);
            self::fail('The client must report the problem.');
        } catch (Invalid $problem) {
            self::assertSame(['/events_endpoint' => 'A plugin with events needs it.'], $problem->fields());
        }
    }

    /**
     * A proxy can answer without problem details. The exception has the status still.
     */
    public function testAnswerThatIsNoProblemDocumentIsAnExceptionWithTheStatus(): void
    {
        $platform = (new FakePlatform())->willAnswer(500);

        try {
            Sdk::client($platform)->plugins()->enable(Fixtures::PLUGIN_ID);
            self::fail('The client must report the problem.');
        } catch (ApiProblem $problem) {
            self::assertSame([500, ''], [$problem->status, $problem->title]);
        }
    }

    public function testSafeCallIsSentOneMoreTimeWhenThePlatformDoesNotAnswer(): void
    {
        $platform = (new FakePlatform())->willFail()->willAnswer(200, Fixtures::plugin());

        $plugin = Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);

        self::assertSame(Fixtures::PLUGIN_ID, $plugin->id);
        self::assertCount(2, $platform->requests);
    }

    #[DataProvider('temporaryStatuses')]
    public function testSafeCallIsSentOneMoreTimeAfterATemporaryStatus(int $status): void
    {
        $platform = (new FakePlatform())->willAnswer($status)->willAnswer(200, Fixtures::plugin());

        Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);

        self::assertCount(2, $platform->requests);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function temporaryStatuses(): iterable
    {
        yield 'bad gateway' => [502];
        yield 'service unavailable' => [503];
        yield 'gateway timeout' => [504];
    }

    public function testSafeCallIsNotSentAThirdTime(): void
    {
        $platform = (new FakePlatform())->willFail()->willFail();

        $this->expectException(PlatformUnreachable::class);

        try {
            Sdk::client($platform)->plugins()->get(Fixtures::PLUGIN_ID);
        } finally {
            self::assertCount(2, $platform->requests);
        }
    }

    /**
     * The client does not know if the platform did the change. Only the caller can decide to send it again.
     */
    public function testStateChangeIsNotSentAgain(): void
    {
        $platform = (new FakePlatform())->willFail();

        $this->expectException(PlatformUnreachable::class);

        try {
            Sdk::client($platform)->plugins()->enable(Fixtures::PLUGIN_ID);
        } finally {
            self::assertCount(1, $platform->requests);
        }
    }
}
