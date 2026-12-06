<?php

namespace Tests\Unit\Services;

use App\Infrastructure\EmployeeFileStorage;
use PHPUnit\Framework\TestCase;

class EmployeeFileStorageTest extends TestCase
{
    public function testRejectsUploadsLargerThanTenMegabytesBeforePreparingTheDirectory(): void
    {
        $directory = sys_get_temp_dir() . '/oversized-upload-' . getmypid() . '-' . bin2hex(random_bytes(6));
        $error = null;

        $storedFile = (new EmployeeFileStorage())->storeUploadedFile([
            'error' => UPLOAD_ERR_OK,
            'name' => 'large.pdf',
            'size' => EmployeeFileStorage::MAX_UPLOAD_SIZE_BYTES + 1,
            'tmp_name' => '/tmp/not-an-upload',
        ], $directory, $error, ['pdf']);

        $this->assertSame('', $storedFile);
        $this->assertSame('El archivo no puede superar los 10 MB.', $error);
        $this->assertDirectoryDoesNotExist($directory);
    }

    public function testAllowsTheExactUploadSizeLimitPastTheSizeCheck(): void
    {
        $directory = sys_get_temp_dir() . '/max-sized-upload-' . getmypid() . '-' . bin2hex(random_bytes(6));
        $error = null;

        $storedFile = (new EmployeeFileStorage())->storeUploadedFile([
            'error' => UPLOAD_ERR_OK,
            'name' => 'large.pdf',
            'size' => EmployeeFileStorage::MAX_UPLOAD_SIZE_BYTES,
            'tmp_name' => '',
        ], $directory, $error, ['pdf']);

        $this->assertSame('', $storedFile);
        $this->assertSame('No se recibió el archivo temporal de la subida.', $error);
        $this->assertDirectoryDoesNotExist($directory);
    }
}
