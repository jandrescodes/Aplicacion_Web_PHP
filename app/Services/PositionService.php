<?php

namespace App\Services;

use App\Domain\Contracts\PositionRepositoryInterface;
use App\Domain\Models\Position;
use App\UseCases\DTOs\OperationResult;
use PDOException;

class PositionService
{
    private PositionRepositoryInterface $positionRepository;

    public function __construct(PositionRepositoryInterface $positionRepository)
    {
        $this->positionRepository = $positionRepository;
    }

    /** @return array<Position> */
    public function listPositions(): array
    {
        return $this->positionRepository->listAll();
    }

    public function getPosition($id): ?Position
    {
        $positionId = (int)$id;
        if ($positionId <= 0) {
            return null;
        }
        return $this->positionRepository->findById($positionId);
    }

    public function createPosition($data): OperationResult
    {
        $name = $this->sanitizeName($data);
        if ($name === '') {
            return OperationResult::fail('Debe ingresar el nombre del puesto.');
        }

        try {
            $created = $this->positionRepository->create($name);
        } catch (PDOException $exception) {
            if ($this->isDuplicateNameError($exception)) {
                return OperationResult::fail('El nombre del puesto ya está registrado.');
            }
            return OperationResult::fail('No se pudo crear el puesto.');
        }

        if (!$created) {
            return OperationResult::fail('No se pudo crear el puesto.');
        }

        return OperationResult::ok('Puesto creado exitosamente.');
    }

    public function updatePosition($id, $data): OperationResult
    {
        $positionId = (int)$id;
        if ($positionId <= 0) {
            return OperationResult::fail('El ID del puesto no es válido.');
        }

        $name = $this->sanitizeName($data);
        if ($name === '') {
            return OperationResult::fail('Debe ingresar el nombre del puesto.');
        }

        $existingPosition = $this->positionRepository->findById($positionId);
        if ($existingPosition === null) {
            return OperationResult::fail('No se encontró el puesto a editar.');
        }

        try {
            $updated = $this->positionRepository->update($positionId, $name);
        } catch (PDOException $exception) {
            if ($this->isDuplicateNameError($exception)) {
                return OperationResult::fail('El nombre del puesto ya está registrado.');
            }
            return OperationResult::fail('No se pudo actualizar el puesto.');
        }

        if (!$updated) {
            return OperationResult::fail('No se pudo actualizar el puesto.');
        }

        return OperationResult::ok('Puesto actualizado exitosamente.');
    }

    public function deletePosition($id): OperationResult
    {
        $positionId = (int)$id;
        if ($positionId <= 0) {
            return OperationResult::fail('El ID del puesto no es válido.');
        }

        if (!$this->positionRepository->deleteById($positionId)) {
            return OperationResult::fail('No se pudo eliminar el puesto.');
        }

        return OperationResult::ok('Puesto eliminado exitosamente.');
    }

    private function sanitizeName($data): string
    {
        return trim((string)($data['nombredelpuesto'] ?? ''));
    }

    private function isDuplicateNameError(PDOException $exception): bool
    {
        return isset($exception->errorInfo[1]) && (int)$exception->errorInfo[1] === 1062;
    }
}
