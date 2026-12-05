<?php

namespace App\Tests\Service;

use App\Service\ConfigService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;

class ConfigServiceTest extends TestCase
{
    private string $projectDir;
    private Filesystem $filesystem;

    /** @var array<string, mixed> */
    private array $testConfigData = [
        'edition' => 'Test Edition',
        'teams' => ['Team Test 1', 'Team Test 2'],
        'performances' => [
            'TST' => [
                'name' => 'Test Country',
                'flagType' => 'emoji',
                'flag' => '🏁',
                'metadata' => ['artist' => 'Test Artist', 'song' => 'Test Song'],
            ],
        ],
    ];

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir() . '/config-service-test-' . bin2hex(random_bytes(4));
        $this->filesystem->mkdir($this->projectDir . '/config/data');
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    /**
     * @param array<string, mixed>|string|null $data Contenu du fichier (null = pas de fichier)
     */
    private function createService(array|string|null $data, string $mode = 'test'): ConfigService
    {
        if ($data !== null) {
            $content = is_string($data) ? $data : json_encode($data);
            file_put_contents($this->projectDir . '/config/data/' . $mode . '.json', $content);
        }

        $parameterBag = new ParameterBag([
            'app.mode' => $mode,
            'kernel.project_dir' => $this->projectDir,
        ]);

        return new ConfigService($parameterBag, $this->filesystem);
    }

    public function testLoadsFileMatchingAppMode(): void
    {
        file_put_contents($this->projectDir . '/config/data/other.json', json_encode(['edition' => 'Other']));
        $service = $this->createService($this->testConfigData);

        $this->assertSame('Test Edition', $service->getEdition());
    }

    public function testGetConfig(): void
    {
        $this->assertSame($this->testConfigData, $this->createService($this->testConfigData)->getConfig());
    }

    public function testGetTeams(): void
    {
        $this->assertSame(['Team Test 1', 'Team Test 2'], $this->createService($this->testConfigData)->getTeams());
    }

    public function testGetPerformances(): void
    {
        $this->assertSame(
            $this->testConfigData['performances'],
            $this->createService($this->testConfigData)->getPerformances()
        );
    }

    public function testGetPerformance(): void
    {
        $service = $this->createService($this->testConfigData);

        $performance = $service->getPerformance('TST');
        $this->assertNotNull($performance);
        $this->assertSame('Test Country', $performance['name']);
        $this->assertSame('Test Artist', $performance['metadata']['artist']);

        $this->assertNull($service->getPerformance('XXX'));
    }

    public function testMissingTeamsAndPerformancesReturnEmptyArrays(): void
    {
        $service = $this->createService(['edition' => 'Test Edition']);

        $this->assertSame([], $service->getTeams());
        $this->assertSame([], $service->getPerformances());
    }

    public function testMissingFileThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->createService(null)->getConfig();
    }

    public function testInvalidJsonThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->createService('{not json')->getConfig();
    }

    /**
     * Les fichiers de données réellement commités doivent rester chargeables
     * et respecter la structure attendue par les templates.
     *
     * @dataProvider realModesProvider
     */
    public function testRealDataFilesAreValid(string $mode): void
    {
        $parameterBag = new ParameterBag([
            'app.mode' => $mode,
            'kernel.project_dir' => dirname(__DIR__, 2),
        ]);
        $service = new ConfigService($parameterBag, $this->filesystem);

        $this->assertNotEmpty($service->getEdition());
        $this->assertNotEmpty($service->getTeams());
        $this->assertNotEmpty($service->getPerformances());

        foreach ($service->getPerformances() as $code => $performance) {
            $this->assertArrayHasKey('name', $performance, "$mode/$code");
            $this->assertArrayHasKey('flag', $performance, "$mode/$code");
            $this->assertArrayHasKey('metadata', $performance, "$mode/$code");
            $this->assertIsArray($performance['metadata'], "$mode/$code");
        }
    }

    /**
     * @return iterable<array{string}>
     */
    public static function realModesProvider(): iterable
    {
        yield ['eurovision'];
        yield ['missfrance'];
    }
}
