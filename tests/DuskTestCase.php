<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;
use Symfony\Component\Process\Process;

abstract class DuskTestCase extends BaseTestCase
{
    protected static ?Process $applicationServer = null;

    protected static ?string $databasePath = null;

    protected static ?string $applicationUrl = null;

    #[BeforeClass]
    public static function prepare(): void
    {
        $projectRoot = dirname(__DIR__);
        $directory = $projectRoot.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'testing';

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create Dusk database directory: {$directory}");
        }

        static::$databasePath = $directory.DIRECTORY_SEPARATOR.'dusk-'.bin2hex(random_bytes(6)).'.sqlite';

        if (file_put_contents(static::$databasePath, '') === false) {
            throw new RuntimeException('Unable to create the isolated Dusk database.');
        }

        static::afterClass(function (): void {
            static::$applicationServer?->stop();

            if (static::$databasePath !== null && is_file(static::$databasePath) && ! unlink(static::$databasePath)) {
                throw new RuntimeException('Unable to remove the isolated Dusk database.');
            }
        });

        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);

        if ($socket === false) {
            throw new RuntimeException("Unable to reserve a Dusk application port: {$errorMessage}", $errorCode);
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        if ($address === false) {
            throw new RuntimeException('Unable to determine the Dusk application port.');
        }

        $port = (int) substr(strrchr($address, ':'), 1);
        static::$applicationUrl = "http://127.0.0.1:{$port}";

        $environment = [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
            'APP_URL' => static::$applicationUrl,
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => static::$databasePath,
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'file',
        ];

        static::setEnvironment($environment);

        static::$applicationServer = new Process(
            [PHP_BINARY, 'artisan', 'serve', '--no-reload', '--host=127.0.0.1', '--port='.$port],
            $projectRoot,
            $environment
        );
        static::$applicationServer->start();

        $deadline = microtime(true) + 15;

        do {
            $connection = @fsockopen('127.0.0.1', $port, $errorCode, $errorMessage, 0.2);

            if ($connection !== false) {
                fclose($connection);
                break;
            }

            if (! static::$applicationServer->isRunning()) {
                throw new RuntimeException(
                    'The Dusk application server stopped unexpectedly: '.static::$applicationServer->getErrorOutput()
                );
            }

            usleep(100000);
        } while (microtime(true) < $deadline);

        if ($connection === false) {
            throw new RuntimeException('The Dusk application server did not become ready within 15 seconds.');
        }

        static::startChromeDriver(['--port=9515']);
    }

    protected function setUp(): void
    {
        static::setEnvironment([
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
            'APP_URL' => static::$applicationUrl,
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => static::$databasePath,
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'file',
        ]);

        parent::setUp();

        $this->beforeApplicationDestroyed(function (): void {
            DB::purge('sqlite');
        });
    }

    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                $options
            )
        );
    }

    protected function baseUrl(): string
    {
        return static::$applicationUrl ?? parent::baseUrl();
    }

    private static function setEnvironment(array $variables): void
    {
        foreach ($variables as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
