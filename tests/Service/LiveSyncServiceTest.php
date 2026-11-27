<?php

namespace App\Tests\Service;

use App\Service\LiveSyncService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;

class LiveSyncServiceTest extends TestCase
{
    private string $projectDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir() . '/live-sync-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    private function createService(string $mode = 'eurovision'): LiveSyncService
    {
        return new LiveSyncService(
            new ParameterBag(['app.mode' => $mode, 'kernel.project_dir' => $this->projectDir]),
            $this->filesystem
        );
    }

    public function testNoContestantByDefault(): void
    {
        $this->assertNull($this->createService()->getCurrentContestant());
    }

    public function testSetCurrentContestantWritesPublicJsonFile(): void
    {
        $this->createService()->setCurrentContestant('FRA');

        $file = $this->projectDir . '/public/live/eurovision.json';
        $this->assertFileExists($file);
        $this->assertSame(['id' => 'FRA'], json_decode((string) file_get_contents($file), true));
        $this->assertSame('FRA', $this->createService()->getCurrentContestant());
    }

    public function testEachModeHasItsOwnFile(): void
    {
        $this->createService('eurovision')->setCurrentContestant('FRA');
        $this->createService('missfrance')->setCurrentContestant('ALS');

        $this->assertSame('FRA', $this->createService('eurovision')->getCurrentContestant());
        $this->assertSame('ALS', $this->createService('missfrance')->getCurrentContestant());
    }

    public function testClearCurrentContestant(): void
    {
        $service = $this->createService();
        $service->setCurrentContestant('FRA');
        $service->clearCurrentContestant();

        $this->assertNull($service->getCurrentContestant());
    }
}
