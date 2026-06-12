<?php
// ================================================================
//  InvorixTech — Control de Acceso por Roles (RBAC)
//  Incluir DESPUÉS de session_start() en cada API
// ================================================================

/**
 * Exige sesión activa. Retorna 401 si no hay sesión.
 */
function requireAuth(): void
{
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'ok'  => false,
            'msg' => 'No autenticado. Por favor inicia sesión.',
        ]);
        exit;
    }
}

/**
 * Exige que el usuario tenga uno de los roles indicados.
 * Llama a requireAuth() internamente.
 *
 * @param string[] $roles  Ej. ['Administrador', 'Cajero']
 */
function requireRole(array $roles): void
{
    requireAuth();
    $rolActual = $_SESSION['rol'] ?? '';
    if (!in_array($rolActual, $roles, true)) {
        http_response_code(403);
        echo json_encode([
            'ok'  => false,
            'msg' => 'Acceso denegado. Tu rol "' . $rolActual
                   . '" no tiene permiso para esta acción.',
        ]);
        exit;
    }
}

/** Solo Administrador */
function requireAdmin(): void
{
    requireRole(['Administrador']);
}

/** Devuelve el rol del usuario en sesión */
function getRol(): string
{
    return $_SESSION['rol'] ?? '';
}

/** Roles con acceso de escritura a inventario/compras */
function rolesInventario(): array
{
    return ['Administrador', 'Inventario'];
}

/** Roles con acceso de escritura a ventas/clientes/facturas */
function rolesVentas(): array
{
    return ['Administrador', 'Cajero'];
}
