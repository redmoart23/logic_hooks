<?php
// index.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Página con Estilos SuiteCRM v8 - Dawn</title>
    <!-- Cargamos el CSS de SuiteCRM desde la ruta proporcionada -->
    <link rel="stylesheet" href="https://buhler.tenebitapps.com/legacy/cache/themes/suite8/css/Dawn/style.css">
    <style>
        /* Estilos adicionales (opcional) */
        .container {
            margin: 50px auto;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="btn btn-primary" onclick="window.open('https://buhler.tenebitapps.com/index.php?entryPoint=ReportesTableauEntryPoint&reporte=dashboard', '_blank');">
            Reporte de Pedidos
        </button>
    </div>
</body>
</html>