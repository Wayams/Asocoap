<?php

session_save_path(__DIR__ . '/../sessions');
session_start();
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();

$debugSessionId = session_id();
if (!isset($_SESSION['debug_counter'])) {
  $_SESSION['debug_counter'] = 1;
} else {
  $_SESSION['debug_counter']++;
}
$debugCounter = $_SESSION['debug_counter'];

function obtenerCorreoPresidente()
{
  require_once __DIR__ . '/includes/config/database.php';
  $db = new Database();
  $conn = $db->getConnection();
  if (!$conn) return '';
  $stmt = $conn->prepare("SELECT Email FROM Usuarios u INNER JOIN Roles r ON u.IdRol = r.IdRol WHERE r.NombreRol = 'Presidente'");
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  return $row ? $row['Email'] : '';
}

function obtenerIdRol($nombreRol)
{
  require_once __DIR__ . '/includes/config/database.php';
  $db = new Database();
  $conn = $db->getConnection();
  if (!$conn) return 0;
  $stmt = $conn->prepare("SELECT IdRol FROM Roles WHERE NombreRol = :nombreRol");
  $stmt->bindParam(':nombreRol', $nombreRol);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  return $row ? $row['IdRol'] : 0;
}

$presidenteEmail = obtenerCorreoPresidente();

if ($auth->isLoggedIn()) {
  $user = $auth->getCurrentUser();
  if ($user['role'] === 'Presidente' || $user['role'] === 'Secretaria' || $user['role'] === 'Tesorero') {
    header('Location: loading.php');
    exit();
  }
}

$error = '';
$roles = ['Presidente', 'Secretaria', 'Tesorero'];
$selectedRole = isset($_POST['rol']) ? $_POST['rol'] : 'Login';

// Procesar el formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
  $password = $_POST['password'];
  $rol = $_POST['rol'];
  $usuario = isset($_POST['usuario']) ? $_POST['usuario'] : '';
  if ($rol === 'Presidente' || $rol === 'Login') {
    $email = $presidenteEmail;
    $rolParaLogin = $rol === 'Login' ? 'Presidente' : $rol;
    $idRol = obtenerIdRol($rolParaLogin);
    if ($auth->login($email, $password, $idRol)) {
      header('Location: loading.php');
      exit();
    } else {
      $error = 'Credenciales incorrectas para el rol seleccionado.';
    }
  } else {
    // Secretaria y Tesorero: login por nombre de usuario
    $rolParaLogin = $rol;
    $idRol = obtenerIdRol($rolParaLogin);
    if ($auth->login($usuario, $password, $idRol)) {
      header('Location: loading.php');
      exit();
    } else {
      $error = 'Credenciales incorrectas para el rol seleccionado.';
    }
  }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ASOCOAP - Login</title>
  <link rel="stylesheet" href="/build/css/app.css">

</head>

<body>

  <!-- Session ID: <?php echo $debugSessionId; ?> -->
  <!-- Session Counter: <?php echo $debugCounter; ?> -->

  <div class="container">
    <nav class="nav-login">
      <a href="#" class="active" onclick="selectRol('Login'); return false;">Login</a>
      <a href="#" onclick="selectRol('Presidente'); return false;" class="<?php echo ($selectedRole === 'Presidente') ? 'active' : ''; ?>">Presidente</a>
      <a href="#" onclick="selectRol('Secretaria'); return false;" class="<?php echo ($selectedRole === 'Secretaria') ? 'active' : ''; ?>">Secretario</a>
      <a href="#" onclick="selectRol('Tesorero'); return false;" class="<?php echo ($selectedRole === 'Tesorero') ? 'active' : ''; ?>">Tesorero</a>
    </nav>

    <main class="contenido">

      <p class="title">ASOCOAP</p>
      <?php if ($error): ?>
        <div style="color:red; margin-bottom:10px;"> <?php echo $error; ?> </div>
      <?php endif; ?>
      <form class="formulario" method="post" autocomplete="off">
        <input type="hidden" name="rol" id="rolLoginInput" value="<?php echo htmlspecialchars($selectedRole); ?>">

        <?php if ($selectedRole === 'Presidente' || $selectedRole === 'Login'): ?>
          <input type="hidden" name="email" value="<?php echo htmlspecialchars($presidenteEmail); ?>">

          <div class="campo-grupo">
            <label for="password_presidente">Password</label>
            <input type="password" name="password" id="password_presidente" required autofocus>
            <img src="/build/img/ojo.svg" alt="Mostrar" id="toggle_presidente" class="toggle-password" style="width:24px; cursor:pointer;">
          </div>

        <?php elseif ($selectedRole === 'Secretaria' || $selectedRole === 'Tesorero'): ?>
          <div class="campo-grupo">
            <label for="usuario">Nombre de usuario</label>
            <input type="text" name="usuario" id="usuario" required autofocus>
          </div>

          <div class="campo-grupo">
            <label for="password_secretaria_tesorero">Contraseña</label>
            <input type="password" name="password" id="password_secretaria_tesorero" required>
            <img src="/build/img/ojo.svg" alt="Mostrar" id="toggle_secretaria_tesorero" class="toggle-password" style="width:24px; cursor:pointer;">
          </div>
        <?php endif; ?>

        <button type="submit" name="login" class="btn-login">
          Iniciar Sesión <i class="fas fa-sign-in-alt"></i>
        </button>
      </form>

      <div id="animacion-grifo" class="animacion-grifo"></div>
      <h2 class="parrafo">San Jose Caben, San Pedro Sacatepéques, San Marcos</h2>
    </main>
  </div>
</body>
<script src="build/js/lottie.min.js"></script>
<script src="build/js/app.js"></script>
<script>
  function selectRol(rol) {
    document.getElementById('rolLoginInput').value = rol;
    document.querySelector('.formulario').submit();
  }
  lottie.loadAnimation({
    container: document.getElementById('animacion-grifo'),
    renderer: 'svg',
    loop: true,
    autoplay: true,
    path: 'build/img/grifo.json'
  });
</script>

</html>