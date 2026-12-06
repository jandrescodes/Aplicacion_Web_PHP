<?php

namespace App\Services;

use App\Domain\Contracts\UserRepositoryInterface;
use App\Domain\Models\User;
use App\UseCases\DTOs\OperationResult;
use PDOException;

class UserService
{
    private UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /** @return array<User> */
    public function listUsers(): array
    {
        return $this->userRepository->listAll();
    }

    public function getUser($id): ?User
    {
        $userId = (int)$id;
        if ($userId <= 0) {
            return null;
        }
        return $this->userRepository->findById($userId);
    }

    public function createUser($data): OperationResult
    {
        $validationError = $this->validateUserData($data, false);
        if ($validationError !== null) {
            return OperationResult::fail($validationError);
        }

        $correo = trim((string)($data['correo'] ?? ''));
        if ($this->userRepository->emailExists($correo)) {
            return OperationResult::fail('El correo electrónico ya está registrado.');
        }

        $rawPassword = trim((string)($data['password'] ?? ''));
        $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);
        if (!is_string($passwordHash) || $passwordHash === '') {
            return OperationResult::fail('No se pudo procesar la contraseña.');
        }

        try {
            $created = $this->userRepository->create([
                'Nombreusuario' => trim((string)($data['usuario'] ?? '')),
                'Password' => $passwordHash,
                'Correo' => $correo,
            ]);
        } catch (PDOException $exception) {
            return OperationResult::fail('No se pudo crear el usuario.');
        }

        if (!$created) {
            return OperationResult::fail('No se pudo crear el usuario.');
        }

        return OperationResult::ok('Usuario creado exitosamente.');
    }

    public function updateUser($id, $data): OperationResult
    {
        $userId = (int)$id;
        if ($userId <= 0) {
            return OperationResult::fail('El ID del usuario no es válido.');
        }

        $validationError = $this->validateUserData($data, true);
        if ($validationError !== null) {
            return OperationResult::fail($validationError);
        }

        $existingUser = $this->userRepository->findById($userId);
        if ($existingUser === null) {
            return OperationResult::fail('No se encontró el usuario a editar.');
        }

        $correo = trim((string)($data['correo'] ?? ''));
        if ($this->userRepository->emailExists($correo, $userId)) {
            return OperationResult::fail('El correo electrónico ya está registrado.');
        }

        $rawPassword = trim((string)($data['password'] ?? ''));
        $passwordToPersist = $existingUser->password ?? '';
        if ($rawPassword !== '') {
            $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);
            if (!is_string($passwordHash) || $passwordHash === '') {
                return OperationResult::fail('No se pudo procesar la contraseña.');
            }
            $passwordToPersist = $passwordHash;
        }

        try {
            $updated = $this->userRepository->update($userId, [
                'Nombreusuario' => trim((string)($data['usuario'] ?? '')),
                'Password' => $passwordToPersist,
                'Correo' => trim((string)($data['correo'] ?? ''))
            ]);

            // La cookie "recordarme" emitida con la contraseña anterior no debe seguir abriendo sesiones.
            if ($updated && $rawPassword !== '') {
                $this->userRepository->clearRememberToken($userId);
            }
        } catch (PDOException $exception) {
            return OperationResult::fail('No se pudo actualizar el usuario.');
        }

        if (!$updated) {
            return OperationResult::fail('No se pudo actualizar el usuario.');
        }

        return OperationResult::ok('Usuario actualizado exitosamente.');
    }

    public function verifyCurrentPassword(int $userId, string $plainPassword): bool
    {
        if ($userId <= 0 || $plainPassword === '') {
            return false;
        }
        $user = $this->userRepository->findById($userId);
        if ($user === null || $user->password === null || $user->password === '') {
            return false;
        }
        return password_verify($plainPassword, $user->password);
    }

    public function updateProfile(int $userId, array $data): OperationResult
    {
        if ($userId <= 0) {
            return OperationResult::fail('El ID del usuario no es válido.');
        }

        $existingUser = $this->userRepository->findById($userId);
        if ($existingUser === null) {
            return OperationResult::fail('No se encontró el usuario.');
        }

        $usuario = trim((string)($data['usuario'] ?? ''));
        $correo  = trim((string)($data['correo'] ?? ''));

        $identityErrors = $this->validateIdentity($usuario, $correo);
        if (isset($identityErrors['usuario'])) {
            return OperationResult::fail('El usuario es obligatorio.');
        }
        if (isset($identityErrors['correo'])) {
            return OperationResult::fail('Debe ingresar un correo válido.');
        }
        if ($this->userRepository->usernameExistsExcluding($usuario, $userId)) {
            return OperationResult::fail('El nombre de usuario ya está en uso.');
        }
        if ($this->userRepository->emailExists($correo, $userId)) {
            return OperationResult::fail('El correo electrónico ya está registrado.');
        }

        $usuarioCambiado = $usuario !== $existingUser->usuario;

        try {
            $updated = $this->userRepository->update($userId, [
                'Nombreusuario' => $usuario,
                'Password'      => $existingUser->password ?? '',
                'Correo'        => $correo,
            ]);
        } catch (PDOException $exception) {
            return OperationResult::fail('No se pudo actualizar el perfil.');
        }

        if (!$updated) {
            return OperationResult::fail('No se pudo actualizar el perfil.');
        }

        return OperationResult::ok('Perfil actualizado exitosamente.', [
            'usuarioCambiado' => $usuarioCambiado,
            'nuevoUsuario' => $usuario,
        ]);
    }

    public function changePassword(int $userId, string $newPassword): OperationResult
    {
        if ($userId <= 0) {
            return OperationResult::fail('El ID del usuario no es válido.');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === '') {
            return OperationResult::fail('No se pudo procesar la contraseña.');
        }

        try {
            $updated = $this->userRepository->updatePasswordHash($userId, $hash);

            if ($updated) {
                $this->userRepository->clearRememberToken($userId);
            }
        } catch (PDOException $exception) {
            return OperationResult::fail('No se pudo cambiar la contraseña.');
        }

        if (!$updated) {
            return OperationResult::fail('No se pudo cambiar la contraseña.');
        }

        return OperationResult::ok('Contraseña actualizada exitosamente.');
    }

    public function deleteUser($id): OperationResult
    {
        $userId = (int)$id;
        if ($userId <= 0) {
            return OperationResult::fail('El ID del usuario no es válido.');
        }
        if (!$this->userRepository->deleteById($userId)) {
            return OperationResult::fail('No se pudo eliminar el usuario.');
        }
        return OperationResult::ok('Usuario eliminado exitosamente.');
    }

    private function validateUserData(array $data, bool $isUpdate = false): ?string
    {
        $usuario = trim((string)($data['usuario'] ?? ''));
        $password = trim((string)($data['password'] ?? ''));
        $correo = trim((string)($data['correo'] ?? ''));

        $identityErrors = $this->validateIdentity($usuario, $correo);
        if (
            isset($identityErrors['usuario'])
            || (isset($identityErrors['correo']) && $identityErrors['correo'] === 'required')
        ) {
            return 'Debe completar los campos obligatorios del usuario y correo.';
        }

        if (!$isUpdate && $password === '') {
            return 'Debe completar la contraseña del usuario.';
        }

        if ($password !== '' && strlen($password) < 8) {
            return 'La contraseña debe tener al menos 8 caracteres.';
        }

        if (isset($identityErrors['correo'])) {
            return 'Debe ingresar un correo válido.';
        }

        return null;
    }

    /**
     * @return array{usuario?: 'required', correo?: 'required'|'invalid'}
     */
    private function validateIdentity(string $usuario, string $correo): array
    {
        $errors = [];
        if ($usuario === '') {
            $errors['usuario'] = 'required';
        }
        if ($correo === '') {
            $errors['correo'] = 'required';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errors['correo'] = 'invalid';
        }
        return $errors;
    }
}
