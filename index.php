z2<?php
// 1. INICIAR SESIÓN (SIEMPRE PRIMERO)
session_start();
include("conexion.php"); // Este archivo define la variable $conn

// 2. DEFINIR VISTA ACTUAL
$vista = isset($_GET['vista']) ? $_GET['vista'] : 'inicio';

// 3. LÓGICA DE CERRAR SESIÓN
if ($vista === 'logout') {
    session_unset(); // Libera variables
    session_destroy(); // Destruye la sesión
    header("Location: index.php"); // Redirige al inicio
    exit;
}

// 4. LÓGICA DE LOGIN
if (isset($_POST['accion']) && $_POST['accion'] === 'login') {
    $usuario = $_POST['usuario']; 
    $password = $_POST['password'];
    $rol = $_POST['rol'];

    $consulta = "SELECT * FROM usuarios WHERE nombre_usuario='$usuario' AND rol='$rol'";
    
    $resultado = mysqli_query($conn, $consulta); 

    if ($resultado && mysqli_num_rows($resultado) > 0) {
        $fila = mysqli_fetch_assoc($resultado);
        
        if (password_verify($password, $fila['contrasena'])) {
            $_SESSION['usuario_logueado'] = $fila['nombre_usuario']; 
            $_SESSION['rol_logueado'] = $fila['rol'];

            // Todos van al inicio (admin y cliente)
            header("Location: index.php?vista=inicio"); 
            exit; 

        } else {
            echo "<script>alert('Contraseña incorrecta');</script>";
        }
    } else {
        echo "<script>alert('Usuario o rol no encontrado');</script>";
    }
}

// 5. LÓGICA DE REGISTRO
if (isset($_POST['accion']) && $_POST['accion'] === 'registro') {
    $usuario = $_POST['usuario'];
    $email = $_POST['email']; 
    $password = $_POST['password'];
    $rol = $_POST['rol'];

    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    $existe = mysqli_query($conn, "SELECT * FROM usuarios WHERE nombre_usuario='$usuario' OR email='$email'");

    if (mysqli_num_rows($existe) > 0) {
        echo "<script>alert('El nombre de usuario o el email ya existen');</script>";
    } else {
        $sql = "INSERT INTO usuarios (nombre_usuario, email, contrasena, rol) VALUES ('$usuario', '$email', '$password_hash', '$rol')";
        
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Cuenta creada correctamente'); window.location='index.php?vista=login';</script>";
        } else {
            echo "<script>alert('Error al crear la cuenta');</script>";
        }
    }
}

// 6. LÓGICA DE ACTUALIZAR PRECIO (MODIFICADO PARA TU BD)
if (isset($_POST['accion']) && $_POST['accion'] === 'actualizar_precio') {
    // Solo los admins pueden hacer esto
    if (isset($_SESSION['rol_logueado']) && $_SESSION['rol_logueado'] === 'admin') {
        
        // CORRECCIÓN: Usamos 'id' y 'costo_venta'
        $id_producto = $_POST['id'];
        $nuevo_precio = $_POST['costo_venta']; 

        // CORRECCIÓN: Actualizamos 'costo_venta' donde el 'id' coincida
        $sql_update = "UPDATE productos SET costo_venta = '$nuevo_precio' WHERE id = '$id_producto'";
        
        if (mysqli_query($conn, $sql_update)) {
            // Éxito, recargar la página para ver el cambio
            header("Location: index.php?vista=inicio");
            exit;
        } else {
            echo "<script>alert('Error al actualizar el precio');</script>";
        }
    } else {
        echo "<script>alert('Acceso denegado');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LUXORIA-Plata 925</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <header class="header">
    <div class="container">
      <h1>LUXORIA</h1>
      <nav>
        <a href="index.php">Inicio</a>
        <a href="#">Anillos</a>
        <a href="#">Collares</a>
        <a href="#">Pulseras</a>

        <?php if (isset($_SESSION['usuario_logueado'])): ?>
            
            <?php // Se eliminó el enlace al Panel Admin (como pediste) ?>

            <a href="index.php?vista=logout">Cerrar Sesión (<?php echo $_SESSION['usuario_logueado']; ?>)</a> 

        <?php else: ?>
            <a href="index.php?vista=login">Iniciar Sesión</a>
        <?php endif; ?>
        
      </nav>
    </div>
  </header>

  <main class="container contenido">

    <?php if ($vista === 'inicio'): ?>
      <section class="hero">
        <h2>Encuentra la joya perfecta para ti</h2>
        <p>Elegancia y estilo en plata 925</p>
      </section>

      <div class="grid">
        <?php
        // 1. OBTENER PRODUCTOS DE LA BD (Usando tu tabla 'productos')
        $sql_productos = "SELECT id, nombre, tipo_producto, costo_venta FROM productos"; 
        $res_productos = mysqli_query($conn, $sql_productos);

        if ($res_productos && mysqli_num_rows($res_productos) > 0) {
            // 2. ITERAR SOBRE CADA PRODUCTO
            while ($fila_prod = mysqli_fetch_assoc($res_productos)) {
                ?>
                <div class="card">
                  
                  <?php 
                  // CORRECCIÓN: Ya no hay 'imagen_url'. 
                  // Mostramos el tipo de producto en su lugar.
                  ?>
                  <div style="height: 180px; display: flex; align-items: center; justify-content: center; background: #f4f4f4; border-radius: 8px;">
                    <h4 style="color: #888;"><?php echo $fila_prod['tipo_producto']; ?></h4>
                  </div>

                  <h3><?php echo $fila_prod['nombre']; ?></h3>

                  <?php 
                  // 3. REVISAR SI ES ADMIN
                  if (isset($_SESSION['usuario_logueado']) && $_SESSION['rol_logueado'] === 'admin'): 
                  ?>
                    
                    <form method="POST" action="" style="display: flex; justify-content: center; align-items: center; margin-top: 8px;">
                      <input type="hidden" name="accion" value="actualizar_precio">
                      
                      <input type="hidden" name="id" value="<?php echo $fila_prod['id']; ?>">
                      
                      <label style="margin-right: 5px; font-weight: bold;">$</label>
                      
                      <input type="number" step="0.01" name="costo_venta" 
                             value="<?php echo $fila_prod['costo_venta']; ?>" 
                             style="width: 80px; padding: 5px; font-size: 0.9rem; border: 1px solid #ccc; border-radius: 4px;">
                             
                      <button type="submit" style="padding: 5px 10px; font-size: 0.9rem; margin-left: 5px; background-color: #c6a664; color: white; border: none; border-radius: 4px; cursor: pointer;">
                        OK
                      </button>
                    </form>

                  <?php else: ?>
                    
                    <p>$<?php echo number_format($fila_prod['costo_venta'], 2); ?></p>
                    
                  <?php endif; ?>

                </div>
                <?php
            } // Fin del while
        } else {
            echo "<p>No hay productos para mostrar en la base de datos.</p>";
        }
        ?>
      </div> <?php elseif ($vista === 'login'): ?>
      <section class="form-section">
        <h2>Iniciar Sesión</h2>
        <form method="POST" action="" class="formulario"> 
          <input type="hidden" name="accion" value="login">
          <label for="usuario">Usuario</label>
          <input type="text" id="usuario" name="usuario" placeholder="Ingresa tu usuario" required>
          <label for="password">Contraseña</label>
          <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required>
          <label for="rol">Rol</label>
          <select id="rol" name="rol" required>
            <option value="cliente">Cliente</option>
            <option value="admin">Administrador</option>
          </select>
          <button type="submit">Entrar</button>
        </form>
        <div class="links">
          <a href="index.php?vista=registro">¿No tienes cuenta? Crear una</a>
        </div>
      </section>

    <?php elseif ($vista === 'registro'): ?>
      <section class="form-section">
        <h2>Crear Cuenta</h2>
        <form method="POST" action="" class="formulario"> 
          <input type="hidden" name="accion" value="registro">

          <label for="nuevoUsuario">Usuario</label>
          <input type="text" id="nuevoUsuario" name="usuario" placeholder="Elige un nombre de usuario" required>
          
          <label for="nuevoEmail">Email</label>
          <input type="email" id="nuevoEmail" name="email" placeholder="Ingresa tu correo" required>

          <label for="nuevaPassword">Contraseña</label>
          <input type="password" id="nuevaPassword" name="password" placeholder="Crea una contraseña" required>
          
          <label for="rol">Selecciona tu rol</label>
          <select id="rol" name="rol" required>
            <option value="cliente">Cliente</option>
            <option value="admin">Administrador</option>
          </select>
          
          <button type="submit">Crear Cuenta</button>
        </form>
        <div class="links">
          <a href="index.php?vista=login">¿Ya tienes cuenta? Inicia sesión</a>
        </div>
      </section>

    <?php // Se eliminó el 'elseif ($vista === 'admin_panel')' (como pediste) ?>

    <?php endif; ?>
  </main>



</body>
</html>