<?php
session_save_path(__DIR__ . '/../sessions');
session_start();
require_once __DIR__ . '/../classes/Auth.php';
$auth = new Auth();

// Si la sesión no es válida, devolver JSON de error
if (!$auth->isLoggedIn()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Sesión expirada o no autorizada.']);
    exit;
}

$auth->requireLogin();
$user = $auth->getCurrentUser();
$rol = $user['role'];

if (!in_array($rol, ['Presidente', 'Tesorero'])) {
    header('Location: /paginas/dashboard.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['error' => 'ID de recibo no especificado.']);
    exit;
}

$idRecibo = intval($_GET['id']);
require_once __DIR__ . '/../includes/config/database.php';
$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT r.NumeroReciboUnico, r.FechaEmision, r.DetallePago, r.MontoTotal, 
               p.FechaPago, c.NombreCompleto, c.CodigoClienteUnico, c.Direccion, c.Telefono, 
               u.NombreUsuario AS UsuarioEmite
        FROM Recibos r
        INNER JOIN Pagos p ON r.IdPago = p.IdPago
        INNER JOIN Clientes c ON p.IdCliente = c.IdCliente
        INNER JOIN Usuarios u ON r.IdUsuarioEmite = u.IdUsuario
        WHERE r.IdRecibo = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$idRecibo]);
$recibo = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
if (!$recibo) {
    http_response_code(404);
    echo json_encode(['error' => 'Recibo no encontrado.']);
    exit;
}
echo json_encode($recibo);
