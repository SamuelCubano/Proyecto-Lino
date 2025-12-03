<?php
// Incluye la clase de conexión y empezar la sesión
require_once 'conexion.php';

// Iniciar sesión para manejar el estado del usuario (logueado o no)
session_start();

// Si el usuario ya está logueado, redirigir al panel correspondiente
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['rol'] === 'admin') {
        header('Location: admin/panel.php');
    } else {
        header('Location: ciudadano/solicitudes.php');
    }
    exit();
}

// Variables para mensajes de error o éxito
$mensaje = '';
$tipo_form = 'login'; // Estado inicial para mostrar el formulario de login

// ----------------------------------------------------
// --- CREDENCIALES CODIFICADAS DEL ADMINISTRADOR (¡SIN HASHEAR!) ---
// --- ATENCIÓN: Solo para propósitos académicos y de testing rápido. ---
// ----------------------------------------------------
$ADMIN_EMAIL = 'admin@admin.com'; 
$ADMIN_PASSWORD = 'admin123'; 

// --- LÓGICA DE MANEJO DE FORMULARIOS ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Conexion::obtener_conexion(); // Inicializa la conexión solo si hay POST

    // Determinar qué formulario se envió
    if (isset($_POST['accion']) && $_POST['accion'] === 'registro') {
        // --- LÓGICA DE REGISTRO DE CIUDADANOS (Mantiene el hasheo seguro) ---
        $tipo_form = 'registro';

        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        // Validaciones básicas
        if (empty($nombre) || empty($email) || empty($password)) {
            $mensaje = "<p class='error'>Todos los campos son obligatorios.</p>";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = "<p class='error'>El formato del correo electrónico no es válido.</p>";
        } else {
            try {
                // Se hashea la contraseña del ciudadano antes de guardarla
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'ciudadano')");
                
                if ($stmt->execute([$nombre, $email, $hashed_password])) {
                    $mensaje = "<p class='success'>¡Registro exitoso! Por favor, inicia sesión.</p>";
                    $tipo_form = 'login';
                }

            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                     $mensaje = "<p class='error'>El correo electrónico ya está registrado.</p>";
                } else {
                     $mensaje = "<p class='error'>Ocurrió un error en el registro.</p>";
                }
            }
        }
    } 
    
    // --- LÓGICA DE INICIO DE SESIÓN (LOGIN) ---
    elseif (isset($_POST['accion']) && $_POST['accion'] === 'login') {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        // 1. VERIFICAR SI ES EL ADMINISTRADOR CODIFICADO (Texto Plano)
        // NOTA: USO DIRECTO DE CADENAS DE TEXTO SIN HASHEAR
        if ($email === $ADMIN_EMAIL && $password === $ADMIN_PASSWORD) {
            // Credenciales del administrador codificado correctas
            $_SESSION['user_id'] = 0; // ID 0 para el admin hardcoded
            $_SESSION['rol'] = 'admin';
            header('Location: admin/panel.php');
            exit();
        }
        
        // 2. SI NO ES EL ADMINISTRADOR CODIFICADO, BUSCAR EN LA BASE DE DATOS (Ciudadanos)
        try {
            // Buscar al usuario ciudadano por email
            $stmt = $db->prepare("SELECT id, password, rol FROM usuarios WHERE email = ? AND rol = 'ciudadano'");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            // Verificar la contraseña hasheada del ciudadano
            if ($usuario && password_verify($password, $usuario['password'])) {
                // Credenciales correctas: Iniciar sesión como ciudadano
                $_SESSION['user_id'] = $usuario['id'];
                $_SESSION['rol'] = $usuario['rol'];

                header('Location: ciudadano/solicitudes.php');
                exit();
            } else {
                // Si no fue el admin hardcoded ni un ciudadano de la BD
                $mensaje = "<p class='error'>Credenciales incorrectas.</p>";
            }

        } catch (PDOException $e) {
            $mensaje = "<p class='error'>Error al intentar iniciar sesión en la BD.</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gobierno - Login/Registro</title>
    <style>
        /* --- CSS Básico (Mismos estilos que antes) --- */
        body { font-family: sans-serif; background-color: #f4f7f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .contenedor-auth { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); width: 100%; max-width: 400px; }
        .formulario { display: none; margin-top: 20px; transition: opacity 0.3s ease-in-out; }
        .formulario.activo { display: block; opacity: 1; }
        h2 { text-align: center; color: #004a8f; margin-bottom: 25px; }
        h3 { text-align: center; color: #333; margin-top: 0; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #007bff; color: white; padding: 12px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; transition: background-color 0.3s; }
        button:hover { background-color: #0056b3; }
        .cambio-form { text-align: center; margin-top: 20px; font-size: 14px; }
        .cambio-form a { color: #007bff; text-decoration: none; cursor: pointer; font-weight: bold; }
        
        .error { color: #dc3545; text-align: center; padding: 10px; border: 1px solid #f5c6cb; background-color: #f8d7da; border-radius: 4px; margin-bottom: 15px; }
        .success { color: #28a745; text-align: center; padding: 10px; border: 1px solid #c3e6cb; background-color: #d4edda; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="contenedor-auth">
    <h2>Sistema de Solicitudes</h2>

    <?php echo $mensaje; // Mostrar mensajes de éxito o error ?>

    <div id="login-form" class="formulario <?php echo ($tipo_form === 'login' ? 'activo' : ''); ?>">
        <h3>Iniciar Sesión</h3>
        <form action="auth.php" method="POST">
            <input type="hidden" name="accion" value="login">
            <input type="email" name="email" placeholder="Correo Electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Entrar</button>
        </form>
    </div>

    <div id="registro-form" class="formulario <?php echo ($tipo_form === 'registro' ? 'activo' : ''); ?>">
        <h3>Registro de Ciudadano</h3>
        <form action="auth.php" method="POST">
            <input type="hidden" name="accion" value="registro">
            <input type="text" name="nombre" placeholder="Nombre Completo" required>
            <input type="email" name="email" placeholder="Correo Electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Registrarme</button>
        </form>
    </div>
    
    <div class="cambio-form">
        <a href="#" id="link-alternar">
            <?php echo ($tipo_form === 'login' ? '¿No tienes cuenta? Regístrate aquí' : '¿Ya tienes cuenta? Inicia Sesión'); ?>
        </a>
    </div>
</div>

<script>
    // --- JAVASCRIPT para alternar vistas (Login/Registro) ---

    const loginForm = document.getElementById('login-form');
    const registroForm = document.getElementById('registro-form');
    const linkAlternar = document.getElementById('link-alternar');

    // Función para alternar las clases y el texto del enlace
    function alternarVistas(mostrar) {
        if (mostrar === 'registro') {
            loginForm.classList.remove('activo');
            registroForm.classList.add('activo');
            linkAlternar.textContent = '¿Ya tienes cuenta? Inicia Sesión';
            linkAlternar.dataset.modo = 'login';
        } else { // mostrar === 'login'
            registroForm.classList.remove('activo');
            loginForm.classList.add('activo');
            linkAlternar.textContent = '¿No tienes cuenta? Regístrate aquí';
            linkAlternar.dataset.modo = 'registro';
        }
    }

    // Inicializar el modo de visualización basado en PHP
    const tipoFormPHP = "<?php echo $tipo_form; ?>";
    if (tipoFormPHP === 'registro') {
        // Si PHP nos dice que se mostró el formulario de registro (por un error de registro),
        // queremos que el link ahora ofrezca cambiar a login.
        linkAlternar.dataset.modo = 'login';
    } else {
        linkAlternar.dataset.modo = 'registro';
    }


    // Listener para el click en el enlace
    if (linkAlternar) {
        linkAlternar.addEventListener('click', (e) => {
            e.preventDefault();
            const modoActual = linkAlternar.dataset.modo;
            
            // Alternar al modo opuesto
            if (modoActual === 'registro') {
                alternarVistas('registro');
            } else {
                alternarVistas('login');
            }
        });
    }
</script>

</body>
</html>