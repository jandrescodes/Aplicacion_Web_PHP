<?php

namespace App\Http\Controllers;

use App\Middleware\AuthMiddleware;
use Core\Flash;
use Core\Security;
use Core\View;

abstract class Controller
{
    protected string $projectRoot;
    protected string $publicBaseUrl;
    protected string $uploadsDirectory;
    protected AuthMiddleware $authMiddleware;

    public function __construct(AuthMiddleware $authMiddleware)
    {
        $this->authMiddleware   = $authMiddleware;
        $this->projectRoot      = dirname(__DIR__, 3);
        $this->publicBaseUrl    = rtrim($_ENV['APP_URL'] ?? 'http://localhost/Aplicacion_Web_PHP/', '/') . '/public/';
        $this->uploadsDirectory = $this->projectRoot . '/public/storage/uploads';
    }

    protected function renderWithLayout(string $viewFile, array $data = []): void
    {
        $data['public_base']    = $this->publicBaseUrl;
        $data['nombreUsuario']  = $this->currentUser();
        $data['isAdmin']        = $this->authMiddleware->isAdmin();
        $data['flash']          = Flash::consume();
        View::renderWithLayout($viewFile, $data);
    }

    protected function pageHeaderData(string $title, string $icon, array $breadcrumbs): array
    {
        return [
            'pageHeaderTitle' => $title,
            'pageHeaderIcon'  => $icon,
            'pageBreadcrumbs' => $breadcrumbs,
        ];
    }

    protected function moduleBreadcrumbs(
        string $moduleLabel,
        string $moduleRoute,
        string $moduleIcon,
        string $currentLabel = '',
        string $currentIcon = ''
    ): array {
        $breadcrumbs = [[
            'label' => 'Inicio',
            'href'  => $this->publicBaseUrl,
            'icon'  => 'fas fa-house',
        ]];

        if ($currentLabel === '') {
            $breadcrumbs[] = ['label' => $moduleLabel, 'icon' => $moduleIcon, 'active' => true];
            return $breadcrumbs;
        }

        $breadcrumbs[] = [
            'label' => $moduleLabel,
            'href'  => $this->publicBaseUrl . ltrim($moduleRoute, '/'),
            'icon'  => $moduleIcon,
        ];
        $breadcrumbs[] = ['label' => $currentLabel, 'icon' => $currentIcon, 'active' => true];

        return $breadcrumbs;
    }

    protected function currentUser(): string
    {
        return (string)$this->authMiddleware->currentUser();
    }

    protected function redirect(string $route = ''): never
    {
        header('Location:' . $this->publicBaseUrl . ltrim($route, '/'));
        exit();
    }

    protected function hasValidCsrfToken(): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;
        return Security::isValidCsrfToken($token);
    }

    protected function firstValidationError(array $errors): ?string
    {
        return $errors === [] ? null : (string)reset($errors);
    }

    protected function handleInvalidCsrf(string $message, callable $htmlResponse, bool $jsonForAjax = false): void
    {
        if ($jsonForAjax && $this->isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }

        $htmlResponse();
    }

    protected function isAjaxRequest(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
