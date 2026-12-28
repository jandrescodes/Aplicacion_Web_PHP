<?php

namespace Tests\Unit\UseCases;

use App\Domain\Contracts\EventDispatcherInterface;
use App\Domain\Events\UserCreated;
use App\Domain\Events\UserDeleted;
use App\Domain\Events\UserUpdated;
use App\Domain\Models\User;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Services\UserService;
use App\UseCases\DTOs\OperationResult;
use App\UseCases\UserUseCase;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class UserUseCaseTest extends TestCase
{
    private UserService&Stub $service;
    private EventDispatcherInterface&Stub $dispatcher;
    private UserUseCase $useCase;

    protected function setUp(): void
    {
        $this->service    = $this->createStub(UserService::class);
        $this->dispatcher = $this->createStub(EventDispatcherInterface::class);
        $this->useCase    = new UserUseCase($this->service, $this->dispatcher);
    }

    private function mockService(): UserService&MockObject
    {
        $mock = $this->createMock(UserService::class);
        $this->service = $mock;
        $this->useCase = new UserUseCase($this->service, $this->dispatcher);

        return $mock;
    }

    private function mockDispatcher(): EventDispatcherInterface&MockObject
    {
        $mock = $this->createMock(EventDispatcherInterface::class);
        $this->dispatcher = $mock;
        $this->useCase = new UserUseCase($this->service, $this->dispatcher);

        return $mock;
    }

    private function makeUser(int $id = 1, string $usuario = 'admin'): User
    {
        return User::fromRow([
            'ID' => $id, 'Nombreusuario' => $usuario,
            'Password' => null, 'Correo' => 'admin@example.com',
        ]);
    }

    // --- listUsers ---

    public function test_listUsers_maps_models_to_arrays(): void
    {
        $this->service->method('listUsers')->willReturn([$this->makeUser(1, 'admin'), $this->makeUser(2, 'jdoe')]);

        $result = $this->useCase->listUsers();

        $this->assertCount(2, $result);
        $this->assertSame('admin', $result[0]['Nombreusuario']);
        $this->assertSame('jdoe', $result[1]['Nombreusuario']);
    }

    public function test_listUsers_omits_password_in_output(): void
    {
        $this->service->method('listUsers')->willReturn([$this->makeUser()]);

        $result = $this->useCase->listUsers();

        $this->assertArrayNotHasKey('Password', $result[0]);
    }

    public function test_listUsers_returns_empty_array_when_no_users(): void
    {
        $this->service->method('listUsers')->willReturn([]);

        $this->assertSame([], $this->useCase->listUsers());
    }

    // --- getUser ---

    public function test_getUser_returns_array_when_found(): void
    {
        $this->mockService();
        $this->service->expects($this->once())->method('getUser')->with(2)->willReturn($this->makeUser(2, 'jdoe'));

        $result = $this->useCase->getUser(2);

        $this->assertIsArray($result);
        $this->assertSame(2, $result['ID']);
        $this->assertSame('jdoe', $result['Nombreusuario']);
    }

    public function test_getUser_returns_null_when_not_found(): void
    {
        $this->service->method('getUser')->willReturn(null);

        $this->assertNull($this->useCase->getUser(99));
    }

    // --- createUser ---

    public function test_createUser_passes_request_fields_to_service(): void
    {
        $this->mockService();
        $req = StoreUserRequest::fromArray([
            'usuario' => 'jdoe', 'password' => 'secret123', 'correo' => 'jdoe@example.com',
        ]);

        $this->service->expects($this->once())
            ->method('createUser')
            ->with($this->callback(fn($data) =>
                $data['usuario'] === 'jdoe' &&
                $data['password'] === 'secret123' &&
                $data['correo'] === 'jdoe@example.com'
            ))
            ->willReturn(OperationResult::ok('Usuario creado exitosamente.'));

        $result = $this->useCase->createUser($req);

        $this->assertInstanceOf(OperationResult::class, $result);
        $this->assertTrue($result->success);
    }

    public function test_createUser_wraps_service_failure_in_OperationResult(): void
    {
        $req = StoreUserRequest::fromArray([
            'usuario' => 'jdoe', 'password' => 'secret123', 'correo' => 'jdoe@example.com',
        ]);
        $this->service->method('createUser')
            ->willReturn(OperationResult::fail('No se pudo crear el usuario.'));

        $result = $this->useCase->createUser($req);

        $this->assertFalse($result->success);
        $this->assertSame('No se pudo crear el usuario.', $result->message);
    }

    // --- updateUser ---

    public function test_updateUser_passes_id_and_request_fields_to_service(): void
    {
        $this->mockService();
        $req = UpdateUserRequest::fromArray([
            'usuario' => 'jdoe', 'password' => '', 'correo' => 'jdoe@example.com',
        ]);

        $this->service->expects($this->once())
            ->method('updateUser')
            ->with(3, $this->callback(fn($data) =>
                $data['usuario'] === 'jdoe' && $data['correo'] === 'jdoe@example.com'
            ))
            ->willReturn(OperationResult::ok('Usuario actualizado exitosamente.'));

        $result = $this->useCase->updateUser(3, $req);

        $this->assertTrue($result->success);
        $this->assertSame('Usuario actualizado exitosamente.', $result->message);
    }

    public function test_updateUser_wraps_service_failure_in_OperationResult(): void
    {
        $req = UpdateUserRequest::fromArray([
            'usuario' => 'jdoe', 'password' => '', 'correo' => 'jdoe@example.com',
        ]);
        $this->service->method('updateUser')
            ->willReturn(OperationResult::fail('No se encontró el usuario a editar.'));

        $result = $this->useCase->updateUser(3, $req);

        $this->assertFalse($result->success);
    }

    // --- deleteUser ---

    public function test_deleteUser_delegates_to_service_and_returns_true(): void
    {
        $this->mockService();
        $this->service->expects($this->once())->method('deleteUser')->with(4)->willReturn(OperationResult::ok(''));

        $this->assertTrue($this->useCase->deleteUser(4));
    }

    public function test_deleteUser_returns_false_when_service_returns_false(): void
    {
        $this->service->method('deleteUser')->willReturn(OperationResult::fail(''));

        $this->assertFalse($this->useCase->deleteUser(99));
    }

    public function test_deleteUser_refuses_when_actor_is_the_target(): void
    {
        $this->mockService();
        // Un admin no puede eliminarse a sí mismo: el guard debe cortar antes de tocar el servicio.
        $this->service->expects($this->never())->method('deleteUser');

        $this->assertFalse($this->useCase->deleteUser(4, 4));
    }

    // --- eventos ---

    public function test_createUser_dispatches_UserCreated_on_success(): void
    {
        $this->mockDispatcher();
        $this->service->method('createUser')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof UserCreated && $e->actorId === 1 && $e->entityId === null
            ));

        $req = StoreUserRequest::fromArray(['usuario' => 'jdoe', 'password' => 'secret123', 'correo' => 'jdoe@example.com']);
        $this->useCase->createUser($req, 1);
    }

    public function test_createUser_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->service->method('createUser')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $req = StoreUserRequest::fromArray(['usuario' => 'jdoe', 'password' => 'secret123', 'correo' => 'jdoe@example.com']);
        $this->useCase->createUser($req, 1);
    }

    public function test_updateUser_dispatches_UserUpdated_on_success(): void
    {
        $this->mockDispatcher();
        $this->service->method('updateUser')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof UserUpdated && $e->actorId === 1 && $e->entityId === 3
            ));

        $req = UpdateUserRequest::fromArray(['usuario' => 'jdoe', 'password' => '', 'correo' => 'jdoe@example.com']);
        $this->useCase->updateUser(3, $req, 1);
    }

    public function test_updateUser_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->service->method('updateUser')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $req = UpdateUserRequest::fromArray(['usuario' => 'jdoe', 'password' => '', 'correo' => 'jdoe@example.com']);
        $this->useCase->updateUser(3, $req, 1);
    }

    public function test_deleteUser_dispatches_UserDeleted_on_success(): void
    {
        $this->mockDispatcher();
        $this->service->method('deleteUser')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof UserDeleted && $e->actorId === 1 && $e->entityId === 4
            ));

        $this->useCase->deleteUser(4, 1);
    }

    public function test_deleteUser_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->service->method('deleteUser')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->useCase->deleteUser(4, 1);
    }
}
