<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Module;

use Closure;
use OxidNova\MerchantSdk\Configuration;
use OxidNova\MerchantSdk\PlatformClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * "platform:register": registers the merchant modules of the application as plugins of the platform.
 * The exit code is 1 when the platform has a module with another version.
 */
#[AsCommand('platform:register', 'Registers the merchant modules of this application as plugins of the platform.')]
final class RegisterCommand extends Command
{
    /**
     * @param Closure(Configuration): PlatformClient $connect
     * @param array<array-key, mixed> $environment
     */
    public function __construct(private readonly Closure $connect, private readonly array $environment)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'installed',
            InputArgument::OPTIONAL,
            'The list of the installed packages that Composer writes.',
            'vendor/composer/installed.json',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $baseUrl = rtrim(Configuration::value($this->environment, 'MERCHANT_BASE_URL'), '/');
        $client = ($this->connect)(Configuration::fromEnvironment($this->environment));
        $file = $input->getArgument('installed');
        $modules = InstalledModules::fromFile(is_string($file) ? $file : '');
        $exitCode = Command::SUCCESS;
        foreach ((new Registrar($client->plugins(), $baseUrl))->register($modules) as $result) {
            $output->writeln(sprintf(
                '%s: %s (plugin %s, version %s)',
                $result->module,
                $result->outcome->value,
                $result->pluginId,
                $result->registeredVersion,
            ));
            $exitCode = $result->outcome === Outcome::VersionDiffers ? Command::FAILURE : $exitCode;
        }
        if ($modules === []) {
            $output->writeln('This application has no merchant module.');
        }

        return $exitCode;
    }
}
