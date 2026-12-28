<?php

namespace Tests\Unit\UseCases;

use App\Domain\Contracts\EventDispatcherInterface;
use App\Domain\Events\PasswordChanged;
use App\Domain\Events\ProfileUpdated;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\UserService;
use App\UseCases\DTOs\OperationResult;
use App\UseCases\ProfileUseCase;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class ProfileUseCaseTest extends TestCase
{
    private UserService&Stub $userService;
    private EventDispatcherInterface&Stub $dispatcher;
    private ProfileUseCase $useCase;

    protected function setUp(): void
    {
        $this->userService  = $this->createStub(UserService::class);
        $this->dispatcher   = $this->createStub(EventDispatcherInterface::class);
        $this->useCase      = new ProfileUseCase($this->userService, $this->dispatcher);
    }

    private function mockDispatcher(): EventDispatcherInterface&MockObject
    {
        $mock = $this->createMock(EventDispatcherInterface::class);
        $this->dispatcher = $mock;
        $this->useCase = new ProfileUseCase($this->userService, $this->dispatcher);

        return $mock;
    }

    private function makeUpdateReq(): UpdateProfileRequest
    {
        return UpdateProfileRequest::fromArray(['usuario' => 'jdoe', 'correo' => 'jdoe@example.com']);
    }

    private function makeChangePasswordReq(): ChangePasswordRequest
    {
        return ChangePasswordRequest::fromArray([
            'currentPassword'    => 'oldpass1',
            'newPassword'        => 'newpass1',
            'confirmNewPassword' => 'newpass1',
        ]);
    }

    // --- updateData ---

    public function test_updateData_returns_success_when_service_succeeds(): void
    {
        $this->userService->method('updateProfile')->willReturn(
            OperationResult::ok('Datos actualizados.', ['usuarioCambiado' => false, 'nuevoUsuario' => 'jdoe'])
        );

        $result = $this->useCase->updateData(5, $this->makeUpdateReq());

        $this->assertInstanceOf(OperationResult::class, $result);
        $this->assertTrue($result->success);
    }

    public function test_updateData_returns_failure_when_service_fails(): void
    {
        $this->userService->method('updateProfile')->willReturn(OperationResult::fail('Correo en uso.'));

        $result = $this->useCase->updateData(5, $this->makeUpdateReq());

        $this->assertFalse($result->success);
        $this->assertSame('Correo en uso.', $result->message);
    }

    public function test_updateData_dispatches_ProfileUpdated_on_success(): void
    {
        $this->mockDispatcher();
        $this->userService->method('updateProfile')->willReturn(
            OperationResult::ok('', ['usuarioCambiado' => false, 'nuevoUsuario' => ''])
        );
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof ProfileUpdated && $e->actorId === 5 && $e->entityId === 5
            ));

        $this->useCase->updateData(5, $this->makeUpdateReq());
    }

    public function test_updateData_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->userService->method('updateProfile')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->useCase->updateData(5, $this->makeUpdateReq());
    }

    // --- changePassword ---

    public function test_changePassword_returns_failure_when_current_password_is_wrong(): void
    {
        $this->mockDispatcher();
        $this->userService->method('verifyCurrentPassword')->willReturn(false);
        $this->dispatcher->expects($this->never())->method('dispatch');

        $result = $this->useCase->changePassword(5, $this->makeChangePasswordReq());

        $this->assertFalse($result->success);
        $this->assertSame('La contraseña actual es incorrecta.', $result->message);
    }

    public function test_changePassword_returns_success_when_service_succeeds(): void
    {
        $this->userService->method('verifyCurrentPassword')->willReturn(true);
        $this->userService->method('changePassword')->willReturn(OperationResult::ok('Contraseña actualizada.'));

        $result = $this->useCase->changePassword(5, $this->makeChangePasswordReq());

        $this->assertTrue($result->success);
    }

    public function test_changePassword_dispatches_PasswordChanged_on_success(): void
    {
        $this->mockDispatcher();
        $this->userService->method('verifyCurrentPassword')->willReturn(true);
        $this->userService->method('changePassword')->willReturn(OperationResult::ok(''));
        $this->dispatcher->expects($this->once())->method('dispatch')
            ->with($this->callback(
                fn($e) => $e instanceof PasswordChanged && $e->actorId === 5 && $e->entityId === 5
            ));

        $this->useCase->changePassword(5, $this->makeChangePasswordReq());
    }

    public function test_changePassword_does_not_dispatch_on_failure(): void
    {
        $this->mockDispatcher();
        $this->userService->method('verifyCurrentPassword')->willReturn(true);
        $this->userService->method('changePassword')->willReturn(OperationResult::fail(''));
        $this->dispatcher->expects($this->never())->method('dispatch');

        $this->useCase->changePassword(5, $this->makeChangePasswordReq());
    }
}
