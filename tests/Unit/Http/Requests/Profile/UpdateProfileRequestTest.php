<?php

namespace Tests\Unit\Http\Requests\Profile;

use App\Http\Requests\Profile\UpdateProfileRequest;
use PHPUnit\Framework\TestCase;

class UpdateProfileRequestTest extends TestCase
{
    private function valid(): array
    {
        return ['usuario' => 'jdoe', 'correo' => 'jdoe@example.com'];
    }

    public function test_fromArray_does_not_expose_user_id_from_payload(): void
    {
        $req = UpdateProfileRequest::fromArray(array_merge($this->valid(), ['userId' => 99]));

        $this->assertFalse(property_exists($req, 'userId'));
    }

    public function test_validate_passes_with_valid_data(): void
    {
        $errors = UpdateProfileRequest::fromArray($this->valid())->validate();

        $this->assertEmpty($errors);
    }

    public function test_validate_fails_when_usuario_empty(): void
    {
        $errors = UpdateProfileRequest::fromArray(array_merge($this->valid(), ['usuario' => '']))->validate();

        $this->assertArrayHasKey('usuario', $errors);
    }

    public function test_validate_fails_when_correo_empty(): void
    {
        $errors = UpdateProfileRequest::fromArray(array_merge($this->valid(), ['correo' => '']))->validate();

        $this->assertArrayHasKey('correo', $errors);
    }

    public function test_validate_fails_when_correo_invalid_format(): void
    {
        $errors = UpdateProfileRequest::fromArray(array_merge($this->valid(), ['correo' => 'no-es-email']))->validate();

        $this->assertArrayHasKey('correo', $errors);
    }
}
