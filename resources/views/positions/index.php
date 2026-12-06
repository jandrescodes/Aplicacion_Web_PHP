<section class="mt-3 mb-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-center border-bottom gap-3">
            <h5 class="card-title mb-0">
                <i class="fas fa-list-ul me-2 text-primary" aria-hidden="true"></i>Lista de Registros
            </h5>
            <div class="card-tools">
                <a class="btn btn-primary btn-sm shadow-sm" href="puestos-crear" role="button">
                    <i class="fas fa-plus-circle me-1" aria-hidden="true"></i> Agregar Puesto
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover table-bordered" id="tabla_id" data-module="positions">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="text-center col-width-index">#</th>
                        <th scope="col">Nombre del Puesto</th>
                        <th scope="col" class="text-center table-actions-header">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = 1;
                    foreach ($lista_tbl_puestos as $registro) :
                    ?>
                        <tr>
                            <td class="text-center fw-bold text-muted"><?= $counter++; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-3 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                        <i class="fas fa-id-badge text-primary" aria-hidden="true"></i>
                                    </div>
                                    <span class="fw-medium"><?= htmlspecialchars((string)$registro['Nombredelpuesto'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="btn-group shadow-sm" role="group">
                                    <a class="btn btn-outline-success btn-sm"
                                        href="puestos-editar?txtID=<?= urlencode((string)$registro['ID']); ?>"
                                        data-bs-toggle="tooltip"
                                        title="Editar Puesto"
                                        aria-label="Editar Puesto">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger btn-sm"
                                        onclick="eliminarCargo(<?= (int)$registro['ID']; ?>)"
                                        data-bs-toggle="tooltip"
                                        title="Eliminar Puesto"
                                        aria-label="Eliminar Puesto">
                                        <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Script específico para Puestos -->
<script src="<?= $public_base; ?>js/positions.js?v=<?= filemtime(__DIR__ . '/../../../public/js/positions.js'); ?>" defer></script>