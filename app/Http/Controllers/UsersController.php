<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Middleware\AuthMiddleware;
use App\UseCases\UserUseCase;
use Core\Flash;

class UsersController extends Controller
{
    private UserUseCase $userUseCase;

    public function __construct(AuthMiddleware $authMiddleware, UserUseCase $userUseCase)
    {
        parent::__construct($authMiddleware);
        $this->userUseCase = $userUseCase;
    }

    public function index(): void
    {
        $lista_tbl_usuarios = $this->userUseCase->listUsers();
        $this->renderWithLayout(
            'users/index.php',
            array_merge(
                compact('lista_tbl_usuarios'),
                ['needDataTables' => true],
                $this->pageHeaderData(
                    'Gestión de Usuarios',
                    'fas fa-users-cog',
                    $this->moduleBreadcrumbs('Usuarios', 'usuarios', 'fas fa-users-cog')
                )
            )
        );
    }

    public function createForm(): void
    {
        $formAction = 'usuarios-crear';
        $mensaje = '';
        $this->renderWithLayout(
            'users/create.php',
            array_merge(
                compact('formAction', 'mensaje'),
                $this->pageHeaderData(
                    'Nuevo Usuario',
                    'fas fa-user-plus',
                    $this->moduleBreadcrumbs('Usuarios', 'usuarios', 'fas fa-users-cog', 'Nuevo', 'fas fa-plus')
                )
            )
        );
    }

    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $message = 'Solicitud inválida, recargue la página e intente nuevamente.';
            $this->handleInvalidCsrf($message, function () use ($message): void {
                Flash::set($message, 'error');
                $this->redirect('usuarios-crear');
            });
            return;
        }

        $req    = StoreUserRequest::fromArray($_POST);
        $errors = $req->validate();
        if ($errors !== []) {
            Flash::set($this->firstValidationError($errors) ?? '', 'error');
            $this->redirect('usuarios-crear');
        }

        $result = $this->userUseCase->createUser($req, $_SESSION['user_id'] ?? null);
        if ($result->success) {
            Flash::set($result->message ?? 'Usuario creado exitosamente.');
            $this->redirect('usuarios');
        }

        $formAction = 'usuarios-crear';
        $mensaje    = $result->message ?? 'No se pudo crear el usuario.';
        $this->renderWithLayout(
            'users/create.php',
            array_merge(
                compact('formAction', 'mensaje'),
                $this->pageHeaderData(
                    'Nuevo Usuario',
                    'fas fa-user-plus',
                    $this->moduleBreadcrumbs('Usuarios', 'usuarios', 'fas fa-users-cog', 'Nuevo', 'fas fa-plus')
                )
            )
        );
    }

    public function editForm(): void
    {
        $txtID       = (int)($_GET['txtID'] ?? 0);
        $usuarioData = $this->userUseCase->getUser($txtID);
        if ($usuarioData === null) {
            Flash::set('No se encontró el usuario a editar.', 'error');
            $this->redirect('usuarios');
        }

        $formAction = 'usuarios-editar';
        $mensaje    = '';
        $usuario    = (string)($usuarioData['Nombreusuario'] ?? '');
        $correo     = (string)($usuarioData['Correo'] ?? '');
        $this->renderWithLayout(
            'users/edit.php',
            array_merge(
                compact('formAction', 'mensaje', 'txtID', 'usuario', 'correo'),
                $this->pageHeaderData(
                    'Editar Usuario',
                    'fas fa-user-edit',
                    $this->moduleBreadcrumbs('Usuarios', 'usuarios', 'fas fa-users-cog', 'Editar', 'fas fa-pen')
                )
            )
        );
    }

    public function edit(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $message = 'Solicitud inválida, recargue la página e intente nuevamente.';
            $this->handleInvalidCsrf($message, function () use ($message): void {
                Flash::set($message, 'error');
                $this->redirect('usuarios');
            });
            return;
        }

        $userId = (int)($_POST['txtID'] ?? 0);
        if ($userId <= 0) {
            Flash::set('El ID del usuario no es válido.', 'error');
            $this->redirect('usuarios');
        }

        $req    = UpdateUserRequest::fromArray($_POST);
        $errors = $req->validate();
        if ($errors !== []) {
            Flash::set($this->firstValidationError($errors) ?? '', 'error');
            $this->redirect('usuarios');
        }

        $result = $this->userUseCase->updateUser($userId, $req, $_SESSION['user_id'] ?? null);
        if ($result->success) {
            Flash::set($result->message ?? 'Usuario actualizado exitosamente.');
            $this->redirect('usuarios');
        }

        $txtID      = $userId;
        $formAction = 'usuarios-editar';
        $mensaje    = $result->message ?? 'No se pudo actualizar el usuario.';
        $usuario    = $req->usuario;
        $correo     = $req->correo;
        $this->renderWithLayout(
            'users/edit.php',
            array_merge(
                compact('formAction', 'mensaje', 'txtID', 'usuario', 'correo'),
                $this->pageHeaderData(
                    'Editar Usuario',
                    'fas fa-user-edit',
                    $this->moduleBreadcrumbs('Usuarios', 'usuarios', 'fas fa-users-cog', 'Editar', 'fas fa-pen')
                )
            )
        );
    }

    public function delete(): void
    {
        $isAjax = $this->isAjaxRequest();

        if (!$this->hasValidCsrfToken()) {
            $msg = 'Solicitud inválida, recargue la página e intente nuevamente.';
            $this->handleInvalidCsrf($msg, function () use ($msg): void {
                Flash::set($msg, 'error');
                $this->redirect('usuarios');
            }, $isAjax);
            return;
        }

        $txtID = (int)($_POST['txtID'] ?? 0);

        if ($txtID > 0) {
            $deleted = $this->userUseCase->deleteUser($txtID, $_SESSION['user_id'] ?? null);
            $success = $deleted;
            $isSelf  = $txtID === (int)($_SESSION['user_id'] ?? 0);
            $message = $deleted
                ? 'Usuario eliminado exitosamente.'
                : ($isSelf ? 'No puede eliminar su propia cuenta.' : 'No se pudo eliminar el usuario.');
        } else {
            $success = false;
            $message = 'El ID del usuario no es válido.';
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => $success, 'message' => $message]);
            exit;
        }

        Flash::set($message, $success ? 'success' : 'error');
        $this->redirect('usuarios');
    }
}
