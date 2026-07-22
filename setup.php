<?php
$host = 'localhost';
$port = 3306;
$username = 'root';
$password = '';
$dbname = 'hotel_db';
$messages = [];

// Step 1: Test connection to MySQL (without selecting a database)
try {
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $messages[] = ['success', 'Conexion a MySQL exitosa (puerto ' . $port . ')'];
} catch (PDOException $e) {
    $messages[] = ['error', 'No se pudo conectar a MySQL: ' . $e->getMessage()];
    render($messages);
    exit;
}

// Step 2: Create database
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $messages[] = ['success', "Base de datos '$dbname' creada/verificada"];
} catch (PDOException $e) {
    $messages[] = ['error', 'Error al crear la base de datos: ' . $e->getMessage()];
    render($messages);
    exit;
}

// Step 3: Select database
$pdo->exec("USE `$dbname`");
$messages[] = ['success', "Base de datos '$dbname' seleccionada"];

// Step 4: Create tables
$queries = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        role ENUM('admin', 'staff', 'guest') DEFAULT 'guest',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_number VARCHAR(10) UNIQUE NOT NULL,
        room_type ENUM('single', 'double', 'suite', 'deluxe') NOT NULL,
        price_per_night DECIMAL(10,2) NOT NULL,
        status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS guests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        id_document VARCHAR(50) UNIQUE NOT NULL,
        phone VARCHAR(20),
        email VARCHAR(100),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS reservations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guest_id INT NOT NULL,
        room_id INT NOT NULL,
        user_id INT NOT NULL,
        check_in_date DATE NOT NULL,
        check_out_date DATE NOT NULL,
        check_in_time TIME DEFAULT '14:00:00',
        check_out_time TIME DEFAULT '12:00:00',
        total_price DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled') DEFAULT 'pending',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
        FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
];

foreach ($queries as $i => $sql) {
    try {
        $pdo->exec($sql);
        $messages[] = ['success', 'Tabla ' . ['users', 'rooms', 'guests', 'reservations'][$i] . ' creada/verificada'];
    } catch (PDOException $e) {
        $messages[] = ['error', 'Error en tabla ' . ['users', 'rooms', 'guests', 'reservations'][$i] . ': ' . $e->getMessage()];
    }
}

// Step 5: Insert admin user if not exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute(['admin@hotel.com']);
if (!$stmt->fetch()) {
    $hashed = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, 'admin')");
    $stmt->execute(['Admin', 'admin@hotel.com', $hashed, '1234567890']);
    $messages[] = ['success', 'Usuario admin creado (email: admin@hotel.com, password: admin123)'];
} else {
    $messages[] = ['info', 'Usuario admin ya existe'];
}

// Step 6: Insert sample rooms if not exists
$stmt = $pdo->query("SELECT COUNT(*) FROM rooms");
$count = $stmt->fetchColumn();
if ($count == 0) {
    $rooms = [
        ['101', 'single', 50.00, 'Single room with one bed'],
        ['102', 'single', 50.00, 'Single room with one bed'],
        ['201', 'double', 80.00, 'Double room with two beds'],
        ['202', 'double', 80.00, 'Double room with two beds'],
        ['301', 'suite', 150.00, 'Suite with living area'],
        ['302', 'deluxe', 200.00, 'Deluxe room with ocean view']
    ];
    $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type, price_per_night, description) VALUES (?, ?, ?, ?)");
    foreach ($rooms as $room) {
        $stmt->execute($room);
    }
    $messages[] = ['success', '6 habitaciones de ejemplo insertadas'];
} else {
    $messages[] = ['info', "Ya existen $count habitaciones"];
}

$messages[] = ['success', '¡Setup completado! Ahora ve a <a href="login.php">login.php</a>'];

function render($messages) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Setup - Hotel Management</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .msg { padding: 10px 15px; margin: 8px 0; border-radius: 4px; }
        .success { background: #e8f5e9; color: #2e7d32; border-left: 4px solid #2e7d32; }
        .error { background: #ffebee; color: #c62828; border-left: 4px solid #c62828; }
        .info { background: #e3f2fd; color: #1565c0; border-left: 4px solid #1565c0; }
        h1 { margin-top: 0; }
        a { color: #1565c0; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Hotel Management - Setup</h1>
        <?php foreach ($messages as $msg): ?>
            <div class="msg <?php echo $msg[0]; ?>"><?php echo $msg[1]; ?></div>
        <?php endforeach; ?>
    </div>
</body>
</html>
<?php
}
render($messages);
?>