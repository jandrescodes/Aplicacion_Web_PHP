<?php

namespace Tests\Unit\Http\Requests\Positions;

use App\Http\Requests\Positions\UpdatePositionRequest;
use PHPUnit\Framework\TestCase;

class UpdatePositionRequestTest extends TestCase
{
    private function validData(): array
    {
        return ['nombredelpuesto' => 'Director'];
    }

    public function test_fromArray_populates_all_fields(): void
    {
        $req = UpdatePositionRequest::fromArray($this->validData());

        $this->assertSame('Director', $req->nombre);
    }

    public function test_validate_returns_empty_array_when_valid(): void
    {
        $errors = UpdatePositionRequest::fromArray($this->validData())->validate();

        $this->assertSame([], $errors);
    }

    public function test_fromArray_does_not_expose_route_id_from_payload(): void
    {
        $req = UpdatePositionRequest::fromArray(['txtID' => '99', 'nombredelpuesto' => 'Director']);

        $this->assertFalse(property_exists($req, 'id'));
    }

    public function test_validate_flags_empty_nombre(): void
    {
        $errors = UpdatePositionRequest::fromArray(['nombredelpuesto' => ''])->validate();

        $this->assertArrayHasKey('nombredelpuesto', $errors);
    }
}
