<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Middleware\AuthMiddleware;
use App\UseCases\ProfileUseCase;
use Core\Flash;
use Core\Security;

class ProfileController extends Controller
{
    public function __construct(
        AuthMiddleware $authMiddleware,
        private ProfileUseCase $profileUseCase
    ) {
        parent::__construct($authMiddleware);
    }

    public function show(): void
    {

        Security::startSession();
        $userId  = (int)($_SESSION['user_id'] ?? 0);
        $profile = $this->profileUseCase->getProfile($userId);

        if ($profile === null) {
            Flash::set('No se pudo cargar el perfil.', 'error');
            $this->redirect('');
        }

        $this->renderWithLayout('profile/show.php', array_merge(
            $profile,
            $this->pageHeaderData('Mi Perfil', 'fas fa-user-circle', $this->moduleBreadcrumbs(
                'Mi Perfil', 'perfil', 'fas fa-user-circle'
            )),
            ['isAdmin' => (bool)($_SESSION['is_admin'] ?? false)]
        ));
    }

    public function updateData(): void
    {

        if (!$this->hasValidCsrfToken()) {
            $message = 'Token de seguridad inválido.';
            $this->handleInvalidCsrf($message, function () use ($message): void {
                Flash::set($message, 'error');
                $this->redirect('perfil');
            });
            return;
        }

        Security::startSession();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            Flash::set('Sesión de usuario no válida.', 'error');
            $this->redirect('perfil');
        }
        $req    = UpdateProfileRequest::fromArray($_POST);
        $errors = $req->validate();

        if (!empty($errors)) {
            Flash::set($this->firstValidationError($errors) ?? '', 'error');
            $this->redirect('perfil');
        }

        $result = $this->profileUseCase->updateData($userId, $req);

        if ($result->success) {
            Flash::set($result->message ?? 'Datos actualizados exitosamente.');
        } else {
            Flash::set($result->message ?? 'No se pudo actualizar el perfil.', 'error');
        }

        $this->redirect('perfil');
    }

    public function changePassword(): void
    {

        if (!$this->hasValidCsrfToken()) {
            $message = 'Token de seguridad inválido.';
            $this->handleInvalidCsrf($message, function () use ($message): void {
                Flash::set($message, 'error');
                $this->redirect('perfil');
            });
            return;
        }

        Security::startSession();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            Flash::set('Sesión de usuario no válida.', 'error');
            $this->redirect('perfil');
        }
        $req    = ChangePasswordRequest::fromArray($_POST);
        $errors = $req->validate();

        if (!empty($errors)) {
            Flash::set($this->firstValidationError($errors) ?? '', 'error');
            $this->redirect('perfil');
        }

        $result = $this->profileUseCase->changePassword($userId, $req);

        if ($result->success) {
            Flash::set($result->message ?? 'Contraseña actualizada exitosamente.');
        } else {
            Flash::set($result->message ?? 'No se pudo cambiar la contraseña.', 'error');
        }

        $this->redirect('perfil');
    }
}
