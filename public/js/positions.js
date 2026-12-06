/**
 * Sistema de Gestión Empresarial - Lógica de Puestos/Cargos
 */

/**
 * Confirma y ejecuta la eliminación de un puesto vía AJAX
 * @param {number} id - ID del puesto a eliminar
 */
function eliminarCargo(id) {
    confirmRecordDeletion({
        endpoint: 'puestos-eliminar',
        id: id,
        entityLabel: 'el puesto',
        title: '¿Está seguro de borrar el registro?'
    });
}
