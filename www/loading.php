<?php
session_save_path(__DIR__ . '/../sessions');
session_start();


if (isset($_SESSION['loaded']) && $_SESSION['loaded'] === true) {

    $_SESSION['loaded'] = false;
    header("Location: /paginas/dashboard.php");
    exit;
} else {
    $_SESSION['loaded'] = true;

    header("Refresh: 4; url=" . $_SERVER['PHP_SELF']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="/build/css/app.css">
</head>

<body style="background-color: #19237d;">

    <h1 class="loading-text">Agua para todos</h1>
    <div class="drop-container">
        <div class="drop"></div>
    </div>
</body>


</html>