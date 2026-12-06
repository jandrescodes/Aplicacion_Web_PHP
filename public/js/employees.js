/**
 * Sistema de Gestión Empresarial - Lógica de Empleados
 */

/**
 * Confirma y ejecuta la eliminación de un empleado vía AJAX
 * @param {HTMLElement} trigger - Botón que disparó la confirmación (para restaurar foco)
 * @param {number} id - ID del empleado a eliminar
 */
function eliminarEmpleado(trigger, id) {
    confirmRecordDeletion({
        endpoint: 'empleados-eliminar',
        id: id,
        entityLabel: 'el empleado',
        title: '¿Está seguro de borrar el registro?',
        trigger: trigger
    });
}
