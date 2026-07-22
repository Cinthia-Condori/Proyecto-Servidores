<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$total_rooms = $conn->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$available_rooms = $conn->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn();
$total_guests = $conn->query("SELECT COUNT(*) FROM guests")->fetchColumn();
$total_reservations = $conn->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$active_reservations = $conn->query("SELECT COUNT(*) FROM reservations WHERE status IN ('pending','confirmed','checked_in')")->fetchColumn();

$recent_reservations = $conn->query("
    SELECT r.*, g.full_name AS guest_name, rm.room_number 
    FROM reservations r 
    JOIN guests g ON r.guest_id = g.id 
    JOIN rooms rm ON r.room_id = rm.id 
    ORDER BY r.created_at DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hotel Management</title>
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
        <h2 style="margin-bottom:20px;">Bienvenido, <?php echo $_SESSION['user_name']; ?></h2>

        <div class="dashboard-stats">
            <div class="stat-card">
                <h3><?php echo $total_rooms; ?></h3>
                <p>Total Habitaciones</p>
            </div>
            <div class="stat-card">
                <h3 style="color:#2e7d32"><?php echo $available_rooms; ?></h3>
                <p>Disponibles</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_guests; ?></h3>
                <p>Huéspedes Registrados</p>
            </div>
            <div class="stat-card">
                <h3 style="color:#1565c0"><?php echo $active_reservations; ?></h3>
                <p>Reservaciones Activas</p>
            </div>
        </div>

        <div class="card">
            <h2>Reservaciones Recientes</h2>
            <?php if (empty($recent_reservations)): ?>
                <p>No hay reservaciones recientes.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Huésped</th>
                            <th>Habitación</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_reservations as $res): ?>
                            <tr>
                                <td><?php echo $res['id']; ?></td>
                                <td><?php echo $res['guest_name']; ?></td>
                                <td><?php echo $res['room_number']; ?></td>
                                <td><?php echo $res['check_in_date']; ?></td>
                                <td><?php echo $res['check_out_date']; ?></td>
                                <td>$<?php echo number_format($res['total_price'], 2); ?></td>
                                <td><span class="status-<?php echo $res['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $res['status'])); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
