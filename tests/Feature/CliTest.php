<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

// Runs the real bin/rootone script against a small fake API (tests/Fixtures/fake-api.php).
// No Laravel here: the script must work on its own.
class CliTest extends TestCase
{
    private static Process $server;

    private static string $api;

    private static string $log;

    private string $folder;

    public static function setUpBeforeClass(): void
    {
        $port = 18500 + random_int(0, 400);
        self::$api = "http://127.0.0.1:$port/api/v1";
        self::$log = sys_get_temp_dir().'/rootone-fake-api-'.getmypid().'.log';

        self::$server = new Process([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__.'/../Fixtures/fake-api.php'], env: ['FAKE_API_LOG' => self::$log]);
        self::$server->start();

        // Wait until the server answers (at most 5 seconds).
        for ($i = 0; $i < 50 && ! @fsockopen('127.0.0.1', $port); $i++) {
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        @unlink(self::$log);
    }

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/rootone-cli-'.uniqid();
        mkdir($this->folder);
        @unlink(self::$log);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->folder);
    }

    private function rootone(array $arguments, ?string $folder = null, array $env = []): Process
    {
        $process = new Process(
            [PHP_BINARY, __DIR__.'/../../bin/rootone', ...$arguments],
            $folder ?? $this->folder,
            ['ROOTONE_TOKEN' => false, ...$env], // false: make sure it is not set from outside
        );
        $process->run();

        return $process;
    }

    // The requests the fake API received.
    private function requests(): array
    {
        return array_map(fn ($line) => json_decode($line, true), file(self::$log, FILE_IGNORE_NEW_LINES));
    }

    public function test_pull_saves_the_file_and_creates_folders(): void
    {
        $run = $this->rootone(['pull', '--url='.self::$api, '--system=demo', '--format=css', '--out=src/styles/tokens.css']);

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        $this->assertStringContainsString('Saved src/styles/tokens.css (demo, latest version, css', $run->getOutput());
        $this->assertSame(":root {\n  --primary: #1E3A5F;\n}\n", file_get_contents("$this->folder/src/styles/tokens.css"));
        $this->assertSame(['path' => '/api/v1/systems/demo/export', 'query' => ['format' => 'css'], 'auth' => null], $this->requests()[0]);
    }

    public function test_options_can_also_be_written_with_a_space_and_a_version(): void
    {
        $run = $this->rootone(['pull', '--url', self::$api, '--system', 'demo', '--format', 'json', '--version', '2', '--out', 'tokens.json']);

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        $this->assertSame(['format' => 'json', 'version' => '2'], $this->requests()[0]['query']);
    }

    public function test_settings_come_from_rootone_json_in_a_folder_above(): void
    {
        file_put_contents("$this->folder/.rootone.json", json_encode([
            'url' => self::$api, 'system' => 'private', 'format' => 'json', 'out' => 'design/tokens.json', 'token' => 'good-token',
        ]));
        mkdir("$this->folder/app/deep", 0777, true);

        $run = $this->rootone(['pull'], "$this->folder/app/deep");

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        // "out" in the config file is relative to the config file, not to the current folder.
        $this->assertFileExists("$this->folder/design/tokens.json");
        $this->assertSame('Bearer good-token', $this->requests()[0]['auth']);
    }

    public function test_the_command_line_and_rootone_token_win_over_the_file(): void
    {
        file_put_contents("$this->folder/.rootone.json", json_encode(['url' => self::$api, 'system' => 'demo', 'out' => 'a.css', 'token' => 'old']));

        $run = $this->rootone(['pull', '--system=private', '--out=b.json'], env: ['ROOTONE_TOKEN' => 'good-token']);

        $this->assertSame(0, $run->getExitCode(), $run->getErrorOutput());
        $this->assertFileExists("$this->folder/b.json");
        $this->assertSame('/api/v1/systems/private/export', $this->requests()[0]['path']);
        $this->assertSame('Bearer good-token', $this->requests()[0]['auth']);
    }

    public function test_api_errors_are_explained(): void
    {
        $private = $this->rootone(['pull', '--url='.self::$api, '--system=private', '--out=x.css']);
        $this->assertSame(1, $private->getExitCode());
        $this->assertStringContainsString('Unauthenticated. (status 401) This system is private', $private->getErrorOutput());

        $missing = $this->rootone(['pull', '--url='.self::$api, '--system=nope', '--out=x.css']);
        $this->assertStringContainsString('Resource not found. (status 404) Check the system name', $missing->getErrorOutput());

        $this->assertFileDoesNotExist("$this->folder/x.css"); // nothing is written on an error
    }

    public function test_mistakes_are_explained_before_calling_the_api(): void
    {
        $cases = [
            [['pull', '--url='.self::$api, '--out=x.css'], 'Which system?'],
            [['pull', '--url='.self::$api, '--system=demo'], 'Where should the file go?'],
            [['pull', '--system=demo', '--out=x.css'], 'No API URL'],
            [['pull', '--url='.self::$api, '--system=demo', '--out=x', '--format=pdf'], 'Unknown format "pdf"'],
            [['pull', '--url='.self::$api, '--system=demo', '--out=x', '--version=new'], '--version must be a number'],
            [['deploy'], 'Unknown command "deploy"'],
        ];

        foreach ($cases as [$arguments, $message]) {
            $run = $this->rootone($arguments);
            $this->assertSame(1, $run->getExitCode());
            $this->assertStringContainsString($message, $run->getErrorOutput());
        }

        $this->assertFileDoesNotExist(self::$log); // the API was never called
    }

    public function test_an_api_that_is_not_running_is_explained(): void
    {
        $run = $this->rootone(['pull', '--url=http://127.0.0.1:1/api/v1', '--system=demo', '--out=x.css']);

        $this->assertSame(1, $run->getExitCode());
        $this->assertStringContainsString('Is the API running?', $run->getErrorOutput());
    }

    public function test_init_creates_the_config_file_once(): void
    {
        $run = $this->rootone(['init', '--url='.self::$api, '--system=demo']);

        $this->assertSame(0, $run->getExitCode());
        $this->assertSame(
            ['url' => self::$api, 'system' => 'demo', 'format' => 'css', 'out' => 'src/tokens.css'],
            json_decode(file_get_contents("$this->folder/.rootone.json"), true),
        );

        $this->assertSame(1, $this->rootone(['init'])->getExitCode()); // already exists
        $this->assertSame(0, $this->rootone(['init', '--force', '--url='.self::$api, '--system=demo'])->getExitCode());

        // And pull works with only the file.
        $this->assertSame(0, $this->rootone(['pull'])->getExitCode());
        $this->assertFileExists("$this->folder/src/tokens.css");
    }

    public function test_help(): void
    {
        $run = $this->rootone([]);

        $this->assertSame(0, $run->getExitCode());
        $this->assertStringContainsString('pull   Download the tokens', $run->getOutput());
    }
}
