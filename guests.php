<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';

// CREATE
if (isset($_POST['add_guest'])) {
    $full_name = trim($_POST['full_name']);
    $id_document = trim($_POST['id_document']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    $stmt = $conn->prepare("INSERT INTO guests (full_name, id_document, phone, email, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$full_name, $id_document, $phone, $email, $address]);
    $message = '<div class="alert alert-success">Huésped registrado exitosamente</div>';
}

// UPDATE
if (isset($_POST['update_guest'])) {
    $id = $_POST['id'];
    $full_name = trim($_POST['full_name']);
    $id_document = trim($_POST['id_document']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    $stmt = $conn->prepare("UPDATE guests SET full_name=?, id_document=?, phone=?, email=?, address=? WHERE id=?");
    $stmt->execute([$full_name, $id_document, $phone, $email, $address, $id]);
    $message = '<div class="alert alert-success">Huésped actualizado exitosamente</div>';
}

// DELETE
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM guests WHERE id=?");
    $stmt->execute([$id]);
    $message = '<div class="alert alert-success">Huésped eliminado exitosamente</div>';
}

$guests = $conn->query("SELECT * FROM guests ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$edit_guest = null;

if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM guests WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit_guest = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Huéspedes - Hotel Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <h1>Hotel Management</h1>
        <div class="user-info">
            <a href="index.php">Dashboard</a>
            <a href="rooms.php">Habitaciones</a>
            <a href="guests.php">Huéspedes</a>
            <a href="reservations.php">Reservaciones</a>
            <span style="color:#ccc">|</span>
            <span style="color:white"><?php echo $_SESSION['user_name']; ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm">Salir</a>
        </div>
    </nav>

    <div class="container">
        <?php echo $message; ?>

        <div class="card">
            <h2><?php echo $edit_guest ? 'Editar Huésped' : 'Registrar Huésped'; ?></h2>
            <form method="POST">
                <?php if ($edit_guest): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_guest['id']; ?>">
                <?php endif; ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre Completo</label>
                        <input type="text" name="full_name" value="<?php echo $edit_guest ? $edit_guest['full_name'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Documento de Identidad</label>
                        <input type="text" name="id_document" value="<?php echo $edit_guest ? $edit_guest['id_document'] : ''; ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="text" name="phone" value="<?php echo $edit_guest ? $edit_guest['phone'] : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo $edit_guest ? $edit_guest['email'] : ''; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Dirección</label>
                    <textarea name="address" rows="2"><?php echo $edit_guest ? $edit_guest['address'] : ''; ?></textarea>
                </div>
                <div class="btn-group">
                    <button type="submit" name="<?php echo $edit_guest ? 'update_guest' : 'add_guest'; ?>" class="btn btn-primary">
                        <?php echo $edit_guest ? 'Actualizar' : 'Registrar'; ?>
                    </button>
                    <?php if ($edit_guest): ?>
                        <a href="guests.php" class="btn btn-warning">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Lista de Huéspedes</h2>
            <?php if (empty($guests)): ?>
                <p>No hay huéspedes registrados.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Documento</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Dirección</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($guests as $guest): ?>
                            <tr>
                                <td><?php echo $guest['id']; ?></td>
                                <td><?php echo $guest['full_name']; ?></td>
                                <td><?php echo $guest['id_document']; ?></td>
                                <td><?php echo $guest['phone']; ?></td>
                                <td><?php echo $guest['email']; ?></td>
                                <td><?php echo $guest['address']; ?></td>
                                <td class="actions">
                                    <a href="guests.php?edit=<?php echo $guest['id']; ?>" class="btn btn-warning btn-sm">Editar</a>
                                    <a href="guests.php?delete=<?php echo $guest['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar este huésped?')">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
