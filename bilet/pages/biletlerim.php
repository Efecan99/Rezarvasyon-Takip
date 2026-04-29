<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include '../database/db_connect.php';

$username = $_SESSION['username'];
$user_tickets = [];
$message = '';
$toastClass = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_ticket_id'])) {
    $cancel_ticket_id = intval($_POST['cancel_ticket_id']);
    $canceledSeats = [];

    $stmt = $conn->prepare("SELECT seat_number FROM tickets WHERE username = ? AND ticket_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $username, $cancel_ticket_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $canceledSeats[] = $row['seat_number'];
        }
        $stmt->close();
    }

    if (!empty($canceledSeats)) {
        $stmt = $conn->prepare("DELETE FROM tickets WHERE username = ? AND ticket_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $username, $cancel_ticket_id);
            $stmt->execute();
            $stmt->close();
        }

        $stmt = $conn->prepare("UPDATE seats SET occupied = 0 WHERE trip_id = ? AND seat_number = ?");
        if ($stmt) {
            foreach ($canceledSeats as $seatNumber) {
                $stmt->bind_param("ii", $cancel_ticket_id, $seatNumber);
                $stmt->execute();
            }
            $stmt->close();
        }

        $message = "Your ticket has been cancelled.";
        $toastClass = "success";
    } else {
        $message = "Ticket not found or already canceled.";
        $toastClass = "error";
    }
}

$conn->query("CREATE TABLE IF NOT EXISTS tickets (id INT AUTO_INCREMENT PRIMARY KEY, username INT, ticket_id INT, seat_number INT, purchase_date DATETIME DEFAULT CURRENT_TIMESTAMP)");

$conn->query("CREATE TABLE IF NOT EXISTS sefer (id INT AUTO_INCREMENT PRIMARY KEY, nerden VARCHAR(255), nereye VARCHAR(255), gtarihi VARCHAR(255), dtarihi VARCHAR(255), fiyat VARCHAR(255))");

$stmt = $conn->prepare("SELECT t.username, t.id, t.ticket_id, t.seat_number, t.purchase_date, 
                               COALESCE(s.nerden, 'N/A') as nerden,
                               COALESCE(s.nereye, 'N/A') as nereye,
                               COALESCE(s.gtarihi, 'N/A') as gtarihi,
                               COALESCE(s.dtarihi, 'N/A') as dtarihi,
                               COALESCE(s.fiyat, '0') as fiyat
                        FROM tickets t 
                        LEFT JOIN sefer s ON t.ticket_id = s.id 
                        WHERE t.username = ? 
                        ORDER BY t.ticket_id DESC, t.seat_number ASC");

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $username);

if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

$result = $stmt->get_result();

$grouped_tickets = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $ticket_id = $row['ticket_id'];
        if (!isset($grouped_tickets[$ticket_id])) {
            $grouped_tickets[$ticket_id] = [
                'nerden' => $row['nerden'],
                'nereye' => $row['nereye'],
                'gtarihi' => $row['gtarihi'],
                'dtarihi' => $row['dtarihi'],
                'fiyat' => $row['fiyat'],
                'seats' => [],
                'purchase_date' => $row['purchase_date']
            ];
        }
        $grouped_tickets[$ticket_id]['seats'][] = $row['seat_number'];
    }
}
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Tickets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background-image: linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)), url('https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTD3aDdg1JuO4-cwbimL_zL_aqLYjF6fOFtxQ&s');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #fff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            backdrop-filter: blur(10px);
            background: rgba(33, 37, 41, 0.95) !important;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            padding: 0.4rem 1rem !important;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1rem;
            margin-right: 1rem !important;
        }
        
        .nav-link {
            font-size: 0.85rem;
            padding: 0.3rem 0.8rem !important;
        }

        .container-fluid {
            padding-top: 70px;
            padding-bottom: 50px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 50px;
            animation: slideDown 0.6s ease;
        }

        .page-header h1 {
            font-size: 3rem;
            font-weight: 700;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.9;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .ticket-card {
            background: rgba(255, 255, 255, 0.95);
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            margin-bottom: 25px;
            overflow: hidden;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease;
        }

        .ticket-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
        }

        .ticket-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .trip-route {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }

        .city {
            font-size: 1.3rem;
            font-weight: 600;
        }

        .arrow {
            font-size: 1.5rem;
            opacity: 0.8;
        }

        .ticket-status {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .ticket-body {
            padding: 25px;
            color: #333;
        }

        .trip-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 2px solid #e9ecef;
        }

        .detail-item {
            text-align: center;
        }

        .detail-label {
            font-size: 0.85rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .detail-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
        }

        .price {
            color: #28a745;
            font-size: 1.5rem;
        }

        .seats-section {
            margin-top: 20px;
        }

        .seats-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .seats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .seat-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .seat-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            animation: fadeIn 0.6s ease;
        }

        .empty-icon {
            font-size: 4rem;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 20px;
        }

        .empty-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: rgba(255, 255, 255, 0.9);
        }

        .empty-text {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 30px;
        }

        .btn-shop {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-shop:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Can Seyahat</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="biletlerim.php">My Tickets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Admin Panel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="fas fa-ticket-alt"></i> My Tickets</h1>
            <p>View and manage your booked trips</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <?php if (!empty($grouped_tickets)): ?>
                    <!-- Tickets List -->
                    <?php foreach ($grouped_tickets as $ticket_id => $ticket): ?>
                        <div class="ticket-card">
                            <div class="ticket-header">
                                <div class="trip-route">
                                    <div class="city"><?php echo htmlspecialchars($ticket['nerden'] ?? 'nerden'); ?></div>
                                    <div class="arrow"><i class="fas fa-arrow-right"></i></div>
                                    <div class="city"><?php echo htmlspecialchars($ticket['nereye'] ?? 'nereye'); ?></div>
                                </div>
                                <div class="ticket-status">
                                    <i class="fas fa-check-circle"></i> Booked
                                </div>
                                <form method="post" class="cancel-ticket-form" style="margin:0;" action="biletlerim.php">
                                    <input type="hidden" name="cancel_ticket_id" value="<?php echo htmlspecialchars($ticket_id); ?>">
                                    <button type="submit" class="btn btn-danger btn-sm cancel-ticket-btn" title="Cancel ticket">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>

                            <div class="ticket-body">
                                <div class="trip-details">
                                    <div class="detail-item">
                                        <div class="detail-label"><i class="fas fa-calendar"></i> Departure</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($ticket['gtarihi']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label"><i class="fas fa-calendar"></i> Return</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($ticket['dtarihi']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label"><i class="fas fa-coins"></i> Price</div>
                                        <div class="detail-value price"><?php echo htmlspecialchars($ticket['fiyat']); ?> TL</div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label"><i class="fas fa-chair"></i> Seats Booked</div>
                                        <div class="detail-value"><?php echo count($ticket['seats']); ?></div>
                                    </div>
                                </div>

                                <div class="seats-section">
                                    <div class="seats-title">
                                        <i class="fas fa-chair"></i>
                                        Your Seats
                                    </div>
                                    <div class="seats-container">
                                        <?php foreach ($ticket['seats'] as $seat): ?>
                                            <span class="seat-badge">
                                                <i class="fas fa-chair"></i> Seat <?php echo htmlspecialchars($seat); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e9ecef; color: #6c757d; font-size: 0.9rem;">
                                    <i class="fas fa-info-circle"></i> Booked on: <?php echo htmlspecialchars($ticket['purchase_date']); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <h2 class="empty-title">No Tickets Yet</h2>
                        <p class="empty-text">You haven't booked any trips yet. Start exploring destinations today!</p>
                        <a href="index.php" class="btn btn-shop btn-light">
                            <i class="fas fa-plane"></i> Book a Ticket
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.cancel-ticket-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    var icon = this.querySelector('i');
                    if (icon) {
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                    }

            });

            <?php if (!empty($message) && $toastClass === 'success'): ?>
                Swal.fire({
                    icon: 'success',
                    title: '<?php echo htmlspecialchars($message, ENT_QUOTES); ?>',
                    showConfirmButton: false,
                    timer: 2000,
                    toast: true,
                    position: 'top-end',
                    timerProgressBar: true
                });
            <?php elseif (!empty($message) && $toastClass !== 'success'): ?>
                Swal.fire({
                    icon: 'error',
                    title: '<?php echo htmlspecialchars($message, ENT_QUOTES); ?>',
                    showConfirmButton: false,
                    timer: 2000,
                    toast: true,
                    position: 'top-end',
                    timerProgressBar: true
                });
            <?php endif; ?>
        });
    </script>
</body>
</html>
