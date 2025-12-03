<?php
// Incluir la conexión y empezar la sesión
require_once '../conexion.php';
session_start();

// ----------------------------------------------------
// 1. VERIFICACIÓN DE SEGURIDAD Y REDIRECCIÓN
// ----------------------------------------------------

// Si no hay sesión iniciada o el rol no es 'ciudadano', redirigir al login
if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'ciudadano') {
    header('Location: ../auth.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$db = Conexion::obtener_conexion();
$mensaje = '';

// ----------------------------------------------------
// 2. LÓGICA PARA CREAR NUEVA SOLICITUD
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'nueva_solicitud') {
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (empty($titulo) || empty($descripcion)) {
        $mensaje = "<p class='error'>El título y la descripción de la solicitud son obligatorios.</p>";
    } else {
        try {
            // Estado inicial de toda solicitud enviada es 'pendiente'
            $estado_inicial = 'pendiente';
            
            $stmt = $db->prepare("INSERT INTO solicitudes (user_id, titulo, descripcion, estado) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$user_id, $titulo, $descripcion, $estado_inicial])) {
                $mensaje = "<p class='success'>¡Solicitud enviada con éxito! Su solicitud está ahora en estado **PENDIENTE**.</p>";
            }

        } catch (PDOException $e) {
            $mensaje = "<p class='error'>Error al enviar la solicitud: " . $e->getMessage() . "</p>";
        }
    }
}

// ----------------------------------------------------
// 3. OBTENER SOLICITUDES DEL CIUDADANO ACTUAL
// ----------------------------------------------------
try {
    $stmt = $db->prepare("SELECT * FROM solicitudes WHERE user_id = ? ORDER BY fecha_creacion DESC");
    $stmt->execute([$user_id]);
    $mis_solicitudes = $stmt->fetchAll();
} catch (PDOException $e) {
    $mis_solicitudes = [];
    $mensaje_db = "<p class='error'>Error al cargar sus solicitudes: " . $e->getMessage() . "</p>";
    if ($mensaje == '') $mensaje = $mensaje_db;
}

// Lógica para obtener el nombre del usuario (opcional, pero útil)
$nombre_usuario = 'Ciudadano';
try {
    $stmt = $db->prepare("SELECT nombre FROM usuarios WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    if ($user_data) {
        $nombre_usuario = htmlspecialchars($user_data['nombre']);
    }
} catch (PDOException $e) {
    // Silencioso
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ciudadano - Mis Solicitudes</title>
    <style>
        /* --- CSS Básico para el Panel de Ciudadano (Manteniendo el estilo) --- */
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 20px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
        .header h1 { color: #004a8f; margin: 0; }
        .logout a { text-decoration: none; color: white; background-color: #dc3545; padding: 8px 15px; border-radius: 4px; transition: background-color 0.3s; }
        .logout a:hover { background-color: #c82333; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); margin-bottom: 30px; }
        
        /* Estilos de formulario */
        h3 { border-bottom: 2px solid #007bff; padding-bottom: 10px; color: #007bff; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], textarea { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #28a745; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; transition: background-color 0.3s; }
        button:hover { background-color: #1e7e34; }

        /* Estilos de tabla */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #007bff; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }

        /* Estilos de estado (igual que admin) */
        .estado-pendiente { background-color: #ffc107; color: #333; padding: 4px 8px; border-radius: 3px; font-weight: bold; }
        .estado-procesado { background-color: #28a745; color: white; padding: 4px 8px; border-radius: 3px; font-weight: bold; }
        .estado-rechazado { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 3px; font-weight: bold; }
        .estado-borrador { background-color: #6c757d; color: white; padding: 4px 8px; border-radius: 3px; font-weight: bold; }

        .error { color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>

<div class="header">
    <h1>Bienvenido, <?php echo $nombre_usuario; ?> (Ciudadano)</h1>
    <div class="logout">
        <a href="../logout.php">Cerrar Sesión</a>
    </div>
</div>

<div class="container">
    <h2>1. Enviar Nueva Solicitud de Construcción</h2>
    
    <?php echo $mensaje; // Muestra mensajes de éxito o error ?>

    <form action="solicitudes.php" method="POST">
        <input type="hidden" name="accion" value="nueva_solicitud">
        
        <label for="titulo">Título del Proyecto (Breve Descripción):</label>
        <input type="text" id="titulo" name="titulo" required>
        
        <label for="descripcion">Descripción Detallada del Proyecto:</label>
        <textarea id="descripcion" name="descripcion" rows="6" required></textarea>
        
        <button type="submit">Enviar Solicitud</button>
    </form>
</div>

<div class="container">
    <h2>2. Estado de Mis Solicitudes</h2>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Título</th>
                <th>Fecha Envío</th>
                <th>Estado Actual</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($mis_solicitudes) > 0): ?>
                <?php foreach ($mis_solicitudes as $solicitud): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($solicitud['id']); ?></td>
                        <td><?php echo htmlspecialchars($solicitud['titulo']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_creacion'])); ?></td>
                        <td>
                            <span class="estado-<?php echo htmlspecialchars($solicitud['estado']); ?>">
                                <?php echo strtoupper(htmlspecialchars($solicitud['estado'])); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">Aún no ha enviado ninguna solicitud.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>