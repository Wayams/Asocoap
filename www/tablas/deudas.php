<?php
session_save_path(__DIR__ . '/../sessions');
session_start();
require_once __DIR__ . '/../classes/Auth.php';
$auth = new Auth();
$auth->requireLogin();
$user = $auth->getCurrentUser();
$rol = $user['role'];

if (!in_array($rol, ['Presidente', 'Tesorero'])) {
    header('Location: paginas/dashboard.php');
    exit();
}

require_once __DIR__ . '/../includes/config/database.php';
$db = new Database();
$conn = $db->getConnection();

$mensaje = '';
$error = '';
$cliente = null;
$deudas = [];
$pagos = [];

// Buscar cliente
if (isset($_GET['buscar_cliente'])) {
    $busqueda = $_GET['buscar_cliente'];
    $stmt = $conn->prepare("SELECT * FROM Clientes WHERE CodigoClienteUnico LIKE ? OR NombreCompleto LIKE ?");
    $stmt->execute(["%$busqueda%", "%$busqueda%"]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($cliente) {
        // Obtener deudas del cliente
        $stmt = $conn->prepare("
            SELECT d.*, ed.Descripcion as EstadoDeuda 
            FROM Deudas d
            INNER JOIN EstadosDeuda ed ON d.IdEstadoDeuda = ed.IdEstadoDeuda
            WHERE d.IdCliente = ?
            ORDER BY d.Periodo DESC
        ");
        $stmt->execute([$cliente['IdCliente']]);
        $deudas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener pagos del cliente
        $stmt = $conn->prepare("
            SELECT p.*, mp.Descripcion as MetodoPago, u.NombreUsuario
            FROM Pagos p
            LEFT JOIN MetodosPago mp ON p.IdMetodoPago = mp.IdMetodoPago
            INNER JOIN Usuarios u ON p.IdUsuarioRegistra = u.IdUsuario
            WHERE p.IdCliente = ?
            ORDER BY p.FechaPago DESC
        ");
        $stmt->execute([$cliente['IdCliente']]);
        $pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Registrar nueva deuda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_deuda'])) {
    $idCliente = $_POST['IdCliente'];
    $periodo = $_POST['Periodo'];
    $monto = $_POST['Monto'];
    $fechaVencimiento = $_POST['FechaVencimiento'];
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO Deudas (IdCliente, Periodo, MontoCargo, FechaVencimiento, IdEstadoDeuda)
            VALUES (?, ?, ?, ?, 1)
        ");
        $stmt->execute([$idCliente, $periodo, $monto, $fechaVencimiento]);
        $mensaje = "Deuda registrada exitosamente";
        
        // Refrescar la página para mostrar la nueva deuda
        header("Location: deudas.php?buscar_cliente=" . urlencode($_GET['buscar_cliente']));
        exit();
    } catch (Exception $e) {
        $error = "Error al registrar la deuda: " . $e->getMessage();
    }
}

// Marcar deuda como pagada
if (isset($_POST['marcar_pagada'])) {
    $idDeuda = $_POST['IdDeuda'];
    try {
        $stmt = $conn->prepare("EXEC sp_ActualizarEstadosDeuda @IdDeuda = ?");
        $stmt->execute([$idDeuda]);
        $mensaje = "Estado de deuda actualizado exitosamente";
        
        // Refrescar la página
        header("Location: deudas.php?buscar_cliente=" . urlencode($_GET['buscar_cliente']));
        exit();
    } catch (Exception $e) {
        $error = "Error al actualizar el estado: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Deudas - Sistema Administrativo</title>
    <link rel="stylesheet" href="/build/css/app.css">
</head>
<body>
    <div class="app-container-deuda">
        <nav class="sidebar-deuda">
            <div class="sidebar-header-deuda">
                <div class="sidebar-title-deuda">Deudas</div>
            </div>
            <div class="sidebar-nav-deuda">
                <a href="/paginas/dashboard.php" class="nav-link-deuda">← Volver al Dashboard</a>
                <a href="#" class="nav-link-deuda active">Gestión de Deudas</a>
            </div>
        </nav>

        <main class="main-content-deuda">
            <div class="page-header-deuda">
                <h1 class="page-title-deuda">Gestión de Deudas</h1>
                <p class="page-subtitle-deuda">Administra las deudas y pagos de los clientes</p>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert-deuda alert-success-deuda"><?php echo htmlspecialchars($mensaje); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert-deuda alert-error-deuda"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="search-section-deuda">
                <form method="get" class="search-form-deuda">
                    <div class="form-group-deuda">
                        <label class="form-label-deuda">Buscar Cliente</label>
                        <input 
                            type="text" 
                            name="buscar_cliente" 
                            class="form-input-deuda"
                            placeholder="Ingrese código o nombre del cliente" 
                            value="<?php echo htmlspecialchars($_GET['buscar_cliente'] ?? ''); ?>"
                        >
                    </div>
                    <button type="submit" class="btn-deuda btn-primary-deuda">Buscar Cliente</button>
                </form>
            </div>

            <?php if ($cliente): ?>
                <div class="card-deuda">
                    <div class="card-header-deuda">Información del Cliente</div>
                    <div class="card-body-deuda">
                        <div class="client-info-deuda">
                            <div class="client-name-deuda">
                                <?php echo htmlspecialchars($cliente['CodigoClienteUnico'] . ' - ' . $cliente['NombreCompleto']); ?>
                            </div>
                            <div class="client-status-deuda">
                                Estado: <?php 
                                    $estados = [1 => 'Activo', 2 => 'Con retraso', 3 => 'Moroso'];
                                    echo htmlspecialchars($estados[$cliente['IdEstadoCliente']] ?? 'Desconocido'); 
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-deuda">
                    <div class="card-header-deuda">Registrar Nueva Deuda</div>
                    <div class="card-body-deuda">
                        <form method="post">
                            <input type="hidden" name="IdCliente" value="<?php echo $cliente['IdCliente']; ?>">
                            <div class="form-row-deuda">
                                <div class="form-group-deuda">
                                    <label class="form-label-deuda">Período</label>
                                    <input type="month" name="Periodo" class="form-input-deuda" required>
                                </div>
                                <div class="form-group-deuda">
                                    <label class="form-label-deuda">Monto (Q)</label>
                                    <input type="number" name="Monto" class="form-input-deuda" step="0.01" required>
                                </div>
                                <div class="form-group-deuda">
                                    <label class="form-label-deuda">Fecha de Vencimiento</label>
                                    <input type="date" name="FechaVencimiento" class="form-input-deuda" required>
                                </div>
                                <div class="form-group-deuda">
                                    <label class="form-label-deuda">&nbsp;</label>
                                    <button type="submit" name="registrar_deuda" class="btn-deuda btn-success-deuda">Registrar Deuda</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card-deuda">
                    <div class="card-header-deuda">Deudas Registradas</div>
                    <div class="card-body-deuda">
                        <?php if (!empty($deudas)): ?>
                            <div class="table-container-deuda">
                                <table class="data-table-deuda">
                                    <thead>
                                        <tr>
                                            <th>Período</th>
                                            <th>Monto</th>
                                            <th>Fecha Vencimiento</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($deudas as $d): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($d['Periodo']); ?></td>
                                                <td class="amount-deuda">Q<?php echo number_format($d['MontoCargo'], 2); ?></td>
                                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($d['FechaVencimiento']))); ?></td>
                                                <td>
                                                    <span class="status-badge-deuda <?php echo $d['IdEstadoDeuda'] == 2 ? 'status-paid-deuda' : 'status-pending-deuda'; ?>">
                                                        <?php echo htmlspecialchars($d['EstadoDeuda']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($d['IdEstadoDeuda'] != 2): ?>
                                                        <form method="post" style="display: inline;">
                                                            <input type="hidden" name="IdDeuda" value="<?php echo $d['IdDeuda']; ?>">
                                                            <button type="submit" name="marcar_pagada" class="btn-deuda btn-warning-deuda">Marcar como Pagada</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span style="color: #28a745; font-weight: 600;">✓ Pagada</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="no-results-deuda">
                                <div class="empty-icon-deuda">📄</div>
                                <p>No hay deudas registradas para este cliente</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-deuda">
                    <div class="card-header-deuda">Historial de Pagos</div>
                    <div class="card-body-deuda">
                        <?php if (!empty($pagos)): ?>
                            <div class="table-container-deuda">
                                <table class="data-table-deuda">
                                    <thead>
                                        <tr>
                                            <th>Fecha de Pago</th>
                                            <th>Período Pagado</th>
                                            <th>Monto</th>
                                            <th>Método de Pago</th>
                                            <th>Usuario</th>
                                            <th>Observaciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pagos as $p): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($p['FechaPago']))); ?></td>
                                                <td><?php echo htmlspecialchars($p['PeriodoPagado']); ?></td>
                                                <td class="amount-deuda">Q<?php echo number_format($p['Monto'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($p['MetodoPago']); ?></td>
                                                <td><?php echo htmlspecialchars($p['NombreUsuario']); ?></td>
                                                <td><?php echo htmlspecialchars($p['Observaciones']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="no-results-deuda">
                                <div class="empty-icon-deuda">💳</div>
                                <p>No hay pagos registrados para este cliente</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif (isset($_GET['buscar_cliente'])): ?>
                <div class="empty-state-deuda">
                    <div class="empty-icon-deuda">🔍</div>
                    <h3>Cliente no encontrado</h3>
                    <p>No se encontró ningún cliente con los criterios de búsqueda especificados o dicho no tiene deudas.</p>
                </div>
            <?php else: ?>
                <div class="empty-state-deuda">
                    <div class="empty-icon-deuda">👤</div>
                    <h3>Buscar Cliente</h3>
                    <p>Utiliza el formulario de búsqueda para encontrar un cliente y gestionar sus deudas.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>