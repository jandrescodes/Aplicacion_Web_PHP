<?php

namespace Tests\Unit\UseCases;

use App\Domain\Contracts\EventDispatcherInterface;
use App\Domain\Events\PositionCreated;
use App\Domain\Events\PositionDeleted;
use App\Domain\Events\PositionUpdated;
use App\Domain\Models\Position;
use App\Http\Requests\Positions\StorePositionRequest;
use App\Http\Requests\Positions\UpdatePositionRequest;
use App\Services\PositionService;
use App\UseCases\DTOs\OperationResult;
use App\UseCases\PositionUseCase;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class PositionUseCaseTest extends TestCase
{
    private PositionService&Stub $service;
    private EventDispatcherInterface&Stub $dispatcher;
    private PositionUseCase $useCase;

    protected function setUp(): void
    {
        $this->service    = $this->createStub(PositionService::class);
        $this->dispatcher = $this->createStub(EventDispatcherInterface::class);
        $this->useCase    = new PositionUseCase($this->service, $this->dispatcher);
    }

    private function mockService(): PositionService&MockObject
    {
        $mock = $this->createMock(PositionService::class);
        $this->service = $mock;
        $this->useCase = new PositionUseCase($this->service, $this->dispatcher);

        return $mock;
    }

    private function mockDispatcher(): EventDispatcherInterface&MockObject
    {
        $mock = $this->createMock(EventDispatcherInterface::class);
        $this->dispatcher = $mock;
        $this->useCase = new PositionUseCase($this->service, $this->dispatcher);

        return $mock;
    }

    private function makePosition(int $id = 1, string $nombre = 'Gerente'): Position
    {
        return Position::fromRow(['ID' => $id, 'Nombredelpuesto' => $nombre]);
    }

    // --- listPositions ---

    public function test_listPositions_maps_models_to_arrays(): void
    {
        $this->service->method('listPositions')
            ->willReturn([$this->makePosition(1, 'Gerente'), $this->makePosition(2, 'Analista')]);

        $result = $this->useCase->listPositions();

        $this->assertCount(2, $result);
        $this->assertSame('Gerente', $result[0]['Nombredelpuesto']);
        $this->assertSame('Analista', $result[1]['Nombredelpuesto']);
    }

    public function test_listPositions_returns_empty_array_when_no_positions(): void
    {
        $this->service->method('listPositions')->willReturn([]);

        $this->assertSame([], $this->useCase->listPositions());
    }

    // --- getPosition ---

    public function test_getPosition_returns_array_when_found(): void
    {
        $this->mockService();
        $this->service->expects($this->once())->method('getPosition')->with(3)->willReturn($this->makePosition(3, 'Contador'));

        $result = $this->useCase->getPosition(3);

        $this->assertIsArray($result);
        $this->assertSame(3, $result['ID']);
        $this->assertSame('Contador', $result['Nombredelpuesto']);
    }

    public function test_getPosition_returns_null_when_not_found(): void
    {
        $this->service->method('getPosition')->willReturn(null);

        $this->assertNull($this->useCase->getPosition(99));
    }

    // --- createPosition ---

    public function test_createPosition_passes_nombre_to_service(): void
    {
        $this->mockService();
        $req = StorePositionRequest::fromArray(['nombredelpuesto' => 'Director']);

        $this->service->expects($this->once())
            ->method('createPosition')
            ->with(['nombredelpuesto' => 'Director'])
            ->willReturn(OperationResult::ok('Puesto creado exitosamente.'));

        $result = $this->useCase->createPosition($req);

        $this->assertInstanceOf(OperationResult::class, $result);
        $this->assertTrue($result->success);
    }

    public function test_createPosition_wraps_service_failure_in_OperationResult(): void
    {
        $req = StorePositionRequest::fromArray(['nombredelpuesto' => 'Director']);
        $this->service->method('createPosition')
            ->willReturn(OperationResult::fail('No se pudo crear el puesto.'));

        $result = $this->useCase->createPosition($req);

        $this->assertFalse($result->success);
        $this->assertSame('No se pudo crear el puesto.', $result->message);
    }

    // --- updatePosition ---

    public function test_updatePosition_passes_id_and_nombre_to_service(): void
    {
        $this->mockService();
        $req = UpdatePositionRequest::fromArray(['nombredelpuesto' => 'Supervisor']);

        $this->service->expects($this->once())
            ->method('updatePosition')
            ->with(4, ['nombredelpuesto' => 'Supervisor'])
            ->willReturn(OperationResult::ok('Puesto actualizado exitosamente.'));

        $result = $this->useCase->updatePosition(4, $req);

        $this->assertTrue($result->success);
        $this->assertSame('Puesto actualizado exitosamente.', $result->message);
    }

    public function test_updatePosition_wraps_service_failure_in_OperationResult(): void
    {
        $req = UpdatePositionRequest::fromArray(['nombredelpuesto' => 'Supervisor']);
        $this->service->method('updatePosition')
            ->willReturn(OperationResult::fail('No se encontró el puesto a editar.'));

        $result = $this->useCase->updatePosition(4, $req);

        $this->assertFalse($result->success);
    }

    // --- deletePosition ---

    public function test_deletePosition_delegates_to_service_and_returns_true(): void
    {
        $this->mockService();
        $this->service->expects($this->once())->method('deletePosition')->with(5)->willReturn(OperationResult::ok(''));

        $this->assertTrue($this->useCase->deletePosition(5));
    }

    public function test_deletePosition_returns_false_when_service_returns_false(): void
    {
        $this->service->method('deletePosition')->willReturn(OperationResult::fail(''));

        $this->assertFalse($this->useCase->deletePosition(99));
    }

    // --- eventos ---

    public function test_createPosition_dispatches_PositionCreated_on_success(): void
    {
        $this->mockDispatcher();
        $this->service->method('createPosition')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof PositionCreated && $e->actorId === 7 && $e->entityId === null
            ));

        $req = StorePositionRequest::fromArray(['nombredelpuesto' => 'Director']);
        $this->useCase->createPosition($req, 7);
    }

    public function test_createPosition_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->service->method('createPosition')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $req = StorePositionRequest::fromArray(['nombredelpuesto' => 'Director']);
        $this->useCase->createPosition($req, 7);
    }

    public function test_updatePosition_dispatches_PositionUpdated_on_success(): void
    {
        $this->mockDispatcher();
        $this->service->method('updatePosition')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof PositionUpdated && $e->actorId === 7 && $e->entityId === 4
            ));

        $req = UpdatePositionRequest::fromArray(['nombredelpuesto' => 'Supervisor']);
        $this->useCase->updatePosition(4, $req, 7);
    }

    public function test_updatePosition_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->service->method('updatePosition')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $req = UpdatePositionRequest::fromArray(['nombredelpuesto' => 'Supervisor']);
        $this->useCase->updatePosition(4, $req, 7);
    }

    public function test_deletePosition_dispatches_PositionDeleted_on_success(): void
    {
        $this->mockDispatcher();
        $this->service->method('deletePosition')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof PositionDeleted && $e->actorId === 7 && $e->entityId === 5
            ));

        $this->useCase->deletePosition(5, 7);
    }

    public function test_deletePosition_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->service->method('deletePosition')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->useCase->deletePosition(5, 7);
    }
}
