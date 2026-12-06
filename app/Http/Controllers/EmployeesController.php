<?php

namespace App\Http\Controllers;

use App\Http\Requests\Employees\StoreEmployeeRequest;
use App\Http\Requests\Employees\UpdateEmployeeRequest;
use App\Middleware\AuthMiddleware;
use App\UseCases\EmployeeUseCase;
use Core\Flash;
use Core\View;
use Dompdf\Dompdf;
use Dompdf\Options;

class EmployeesController extends Controller
{
    private EmployeeUseCase $employeeUseCase;

    public function __construct(AuthMiddleware $authMiddleware, EmployeeUseCase $employeeUseCase)
    {
        parent::__construct($authMiddleware);
        $this->employeeUseCase = $employeeUseCase;
    }

    public function index(): void
    {
        $lista_tbl_empleados = $this->employeeUseCase->listEmployees();
        $this->renderWithLayout(
            'employees/index.php',
            array_merge(
                compact('lista_tbl_empleados'),
                ['needDataTables' => true],
                $this->pageHeaderData(
                    'Gestión de Empleados',
                    'fas fa-users',
                    $this->moduleBreadcrumbs('Empleados', 'empleados', 'fas fa-users')
                )
            )
        );
    }

    public function createForm(): void
    {
        $lista_tbl_puestos = $this->employeeUseCase->listPositions();
        $formAction = 'empleados-crear';
        $mensaje = '';
        $this->renderWithLayout(
            'employees/create.php',
            array_merge(
                compact('lista_tbl_puestos', 'formAction', 'mensaje'),
                $this->pageHeaderData(
                    'Nuevo Empleado',
                    'fas fa-user-plus',
                    $this->moduleBreadcrumbs('Empleados', 'empleados', 'fas fa-users', 'Nuevo', 'fas fa-plus')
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
                $this->redirect('empleados-crear');
            });
            return;
        }

        $req    = StoreEmployeeRequest::fromArray($_POST);
        $positionId = (int)($_POST['idpuesto'] ?? 0);
        $validationError = $this->firstEmployeeValidationError($req->validate(), $positionId);
        if ($validationError !== null) {
            Flash::set($validationError, 'error');
            $this->redirect('empleados-crear');
        }

        $photoUpload = is_array($_FILES['foto'] ?? null) ? $_FILES['foto'] : [];
        $cvUpload    = is_array($_FILES['CV'] ?? null) ? $_FILES['CV'] : [];
        $result = $this->employeeUseCase->createEmployee(
            $req,
            $positionId,
            $photoUpload,
            $cvUpload,
            $this->uploadsDirectory,
            $_SESSION['user_id'] ?? null
        );
        if ($result->success) {
            Flash::set($result->message ?? 'Empleado creado exitosamente.');
            $this->redirect('empleados');
        }

        $lista_tbl_puestos = $this->employeeUseCase->listPositions();
        $formAction = 'empleados-crear';
        $mensaje    = $result->message ?? 'No se pudo crear el empleado.';
        $this->renderWithLayout(
            'employees/create.php',
            array_merge(
                compact('lista_tbl_puestos', 'formAction', 'mensaje'),
                $this->pageHeaderData(
                    'Nuevo Empleado',
                    'fas fa-user-plus',
                    $this->moduleBreadcrumbs('Empleados', 'empleados', 'fas fa-users', 'Nuevo', 'fas fa-plus')
                )
            )
        );
    }

    public function editForm(): void
    {
        $txtID    = (int)($_GET['txtID'] ?? 0);
        $empleado = $this->employeeUseCase->getEmployee($txtID);
        if ($empleado === null) {
            Flash::set('No se encontró el empleado a editar.', 'error');
            $this->redirect('empleados');
        }

        $lista_tbl_puestos = $this->employeeUseCase->listPositions();
        $formAction        = 'empleados-editar';
        $mensaje           = '';
        $primernombre      = (string)($empleado['Primernombre'] ?? '');
        $segundonombre     = (string)($empleado['Segundonombre'] ?? '');
        $primerapellido    = (string)($empleado['Primerapellido'] ?? '');
        $segundoapellido   = (string)($empleado['Segundoapellido'] ?? '');
        $foto              = (string)($empleado['Foto'] ?? '');
        $cv                = (string)($empleado['CV'] ?? '');
        $idpuesto          = (string)($empleado['Idpuesto'] ?? '');
        $fechadeingreso    = (string)($empleado['Fecha'] ?? '');

        $this->renderWithLayout(
            'employees/edit.php',
            array_merge(
                compact(
                    'lista_tbl_puestos', 'formAction', 'mensaje', 'txtID',
                    'primernombre', 'segundonombre', 'primerapellido', 'segundoapellido',
                    'foto', 'cv', 'idpuesto', 'fechadeingreso'
                ),
                $this->pageHeaderData(
                    'Editar Empleado',
                    'fas fa-user-edit',
                    $this->moduleBreadcrumbs('Empleados', 'empleados', 'fas fa-users', 'Editar', 'fas fa-pen')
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
                $this->redirect('empleados');
            });
            return;
        }

        $employeeId = (int)($_POST['txtID'] ?? 0);
        if ($employeeId <= 0) {
            Flash::set('El ID del empleado no es válido.', 'error');
            $this->redirect('empleados');
        }

        $positionId = (int)($_POST['idpuesto'] ?? 0);
        $req    = UpdateEmployeeRequest::fromArray($_POST);
        $validationError = $this->firstEmployeeValidationError($req->validate(), $positionId);
        if ($validationError !== null) {
            Flash::set($validationError, 'error');
            $this->redirect('empleados');
        }

        $photoUpload = is_array($_FILES['foto'] ?? null) ? $_FILES['foto'] : [];
        $cvUpload    = is_array($_FILES['CV'] ?? null) ? $_FILES['CV'] : [];
        $result = $this->employeeUseCase->updateEmployee(
            $employeeId,
            $req,
            $positionId,
            $photoUpload,
            $cvUpload,
            $this->uploadsDirectory,
            $_SESSION['user_id'] ?? null
        );
        if ($result->success) {
            Flash::set($result->message ?? 'Empleado actualizado exitosamente.');
            $this->redirect('empleados');
        }

        $empleado = $this->employeeUseCase->getEmployee($employeeId);
        if ($empleado === null) {
            Flash::set('No se encontró el empleado a editar.', 'error');
            $this->redirect('empleados');
        }

        $lista_tbl_puestos = $this->employeeUseCase->listPositions();
        $txtID             = $employeeId;
        $formAction        = 'empleados-editar';
        $mensaje           = $result->message ?? 'No se pudo actualizar el empleado.';
        $primernombre      = $req->primerNombre;
        $segundonombre     = $req->segundoNombre ?? '';
        $primerapellido    = $req->primerApellido;
        $segundoapellido   = $req->segundoApellido;
        $foto              = (string)($empleado['Foto'] ?? '');
        $cv                = (string)($empleado['CV'] ?? '');
        $idpuesto          = (string)$positionId;
        $fechadeingreso    = $req->fechaIngreso;

        $this->renderWithLayout(
            'employees/edit.php',
            array_merge(
                compact(
                    'lista_tbl_puestos', 'formAction', 'mensaje', 'txtID',
                    'primernombre', 'segundonombre', 'primerapellido', 'segundoapellido',
                    'foto', 'cv', 'idpuesto', 'fechadeingreso'
                ),
                $this->pageHeaderData(
                    'Editar Empleado',
                    'fas fa-user-edit',
                    $this->moduleBreadcrumbs('Empleados', 'empleados', 'fas fa-users', 'Editar', 'fas fa-pen')
                )
            )
        );
    }

    public function recommendation(): void
    {
        $txtID    = (int)($_GET['txtID'] ?? 0);
        $empleado = $this->employeeUseCase->getEmployeeWithPosition($txtID);
        if ($empleado === null) {
            Flash::set('No se encontró el empleado para la carta de recomendación.', 'error');
            $this->redirect('empleados');
        }

        $nombreCompleto = trim(preg_replace('/\s+/', ' ', implode(' ', [
            (string)($empleado['Primernombre'] ?? ''),
            (string)($empleado['Segundonombre'] ?? ''),
            (string)($empleado['Primerapellido'] ?? ''),
            (string)($empleado['Segundoapellido'] ?? ''),
        ])));
        $puesto       = (string)($empleado['puesto'] ?? '');
        $fechaIngreso = \DateTime::createFromFormat('Y-m-d', (string)($empleado['Fecha'] ?? ''));
        $fechaIngreso = $fechaIngreso ?: new \DateTime();
        $diferencia   = $fechaIngreso->diff(new \DateTime());
        $fechaActual  = (new \DateTime())->format('d/m/Y');

        $html = View::capture('employees/recommendation_letter.php', compact(
            'nombreCompleto', 'puesto', 'fechaIngreso', 'diferencia', 'fechaActual'
        ));

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'carta_recomendacion_' . preg_replace('/\s+/', '_', strtolower($nombreCompleto)) . '.pdf';
        $dompdf->stream($filename, ['Attachment' => false]);
    }

    public function delete(): void
    {
        $isAjax = $this->isAjaxRequest();

        if (!$this->hasValidCsrfToken()) {
            $msg = 'Solicitud inválida, recargue la página e intente nuevamente.';
            $this->handleInvalidCsrf($msg, function () use ($msg): void {
                Flash::set($msg, 'error');
                $this->redirect('empleados');
            }, $isAjax);
            return;
        }

        $txtID = (int)($_POST['txtID'] ?? 0);

        if ($txtID > 0) {
            $deleted = $this->employeeUseCase->deleteEmployee($txtID, $this->uploadsDirectory, $_SESSION['user_id'] ?? null);
            $success = $deleted;
            $message = $deleted ? 'Empleado eliminado exitosamente.' : 'No se pudo eliminar el empleado.';
        } else {
            $success = false;
            $message = 'El ID del empleado no es válido.';
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => $success, 'message' => $message]);
            exit;
        }

        Flash::set($message, $success ? 'success' : 'error');
        $this->redirect('empleados');
    }

    private function firstEmployeeValidationError(array $errors, int $positionId): ?string
    {
        foreach (['primernombre', 'primerapellido', 'segundoapellido'] as $field) {
            if (isset($errors[$field])) {
                return $errors[$field];
            }
        }

        if ($positionId <= 0) {
            return 'Debe seleccionar un puesto válido.';
        }

        return $this->firstValidationError($errors);
    }
}
