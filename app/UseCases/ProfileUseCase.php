<?php

namespace App\UseCases;

use App\Domain\Contracts\EventDispatcherInterface;
use App\Domain\Events\PasswordChanged;
use App\Domain\Events\ProfileUpdated;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\UserService;
use App\UseCases\DTOs\OperationResult;
use Core\Security;

class ProfileUseCase
{
    public function __construct(
        private UserService $userService,
        private EventDispatcherInterface $dispatcher,
    ) {}

    public function getProfile(int $userId): ?array
    {
        return $this->userService->getUser($userId)?->toArray();
    }

    public function updateData(int $userId, UpdateProfileRequest $req): OperationResult
    {
        $result = $this->userService->updateProfile($userId, [
            'usuario' => $req->usuario,
            'correo'  => $req->correo,
        ]);

        $data = $result->data;
        if ($result->success && is_array($data) && ($data['usuarioCambiado'] ?? false)) {
            Security::startSession();
            $_SESSION['usuario'] = (string)($data['nuevoUsuario'] ?? '');
        }

        if ($result->success) {
            $this->dispatcher->dispatch(new ProfileUpdated($userId, $userId));
        }
        return $result;
    }

    public function changePassword(int $userId, ChangePasswordRequest $req): OperationResult
    {
        $valid = $this->userService->verifyCurrentPassword($userId, $req->currentPassword);
        if (!$valid) {
            return OperationResult::fail('La contraseña actual es incorrecta.');
        }

        $result = $this->userService->changePassword($userId, $req->newPassword);
        if ($result->success) {
            $this->dispatcher->dispatch(new PasswordChanged($userId, $userId));
        }
        return $result;
    }
}
