/**
 * Gestión de Usuarios
 */

/**
 * Función para confirmar y eliminar un usuario vía AJAX
 * @param {number} id - ID del usuario a eliminar
 */
function eliminarUsuario(id) {
    confirmRecordDeletion({
        endpoint: 'usuarios-eliminar',
        id: id,
        entityLabel: 'el usuario',
        title: '¿Está seguro de borrar el usuario?'
    });
}
