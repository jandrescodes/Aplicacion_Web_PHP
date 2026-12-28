<?php

namespace Tests\Unit\Services;

use App\Domain\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\EmployeeFileStorage;
use App\Services\EmployeeService;
use PHPUnit\Framework\TestCase;

class EmployeeServiceFileCleanupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = dirname(__DIR__, 3) . '/storage/employee-cleanup-' . getmypid() . '-' . bin2hex(random_bytes(6));
        mkdir($this->directory, 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        rmdir($this->directory);
    }

    public function testRealStorageDeletesAStoredFile(): void
    {
        $file = $this->directory . '/photo.jpg';
        file_put_contents($file, 'fixture');

        (new EmployeeFileStorage())->deleteFileIfExists($this->directory, 'photo.jpg');

        $this->assertFileDoesNotExist($file);
    }

    public function testDeleteEmployeeKeepsDefaultFilesOnDisk(): void
    {
        $photo = $this->directory . '/user-default.jpg';
        $cv = $this->directory . '/cv_default.pdf';
        file_put_contents($photo, 'default photo');
        file_put_contents($cv, 'default cv');

        $repository = $this->createMock(EmployeeRepositoryInterface::class);
        $repository->expects($this->once())->method('findFilesById')->with(1)->willReturn([
            'Foto' => 'user-default.jpg',
            'CV' => 'cv_default.pdf',
        ]);
        $repository->expects($this->once())->method('deleteById')->with(1)->willReturn(true);

        $service = new EmployeeService($repository, new EmployeeFileStorage());

        $this->assertTrue($service->deleteEmployee(1, $this->directory)->success);
        $this->assertFileExists($photo);
        $this->assertFileExists($cv);
    }
}
