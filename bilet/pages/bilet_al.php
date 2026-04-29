<?php
// Set session configuration to ensure persistence BEFORE starting session
ini_set('session.gc_maxlifetime', 3600);
ini_set('session.cookie_lifetime', 3600);

session_start();

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include '../database/db_connect.php';

$message = "";
$toastClass = "";
$ticket = null;
$seats = [];
$user_booked_count = 0;
$can_book_more = true;
$seats_remaining = 4;
const MAX_SEATS_PER_TICKET = 4;

// Retrieve ticket data from session (set on index.php after insert)
$ticket = $_SESSION['ticket'] ?? null;

// Fallback: If no ticket in session, check if it was passed via POST or form data
if (!$ticket && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ticket_id'])) {
    $ticket = [
        'id' => $_POST['ticket_id'],
        'nerden' => $_POST['ticket_nerden'] ?? '',
        'nereye' => $_POST['ticket_nereye'] ?? '',
        'gtarihi' => $_POST['ticket_gtarihi'] ?? '',
        'dtarihi' => $_POST['ticket_dtarihi'] ?? '',
        'fiyat' => $_POST['ticket_fiyat'] ?? ''
    ];
}

if ($ticket) {
    $ticket_id = $ticket['id'];
    $id = $_SESSION['username'] ?? null;
    
    // Create tickets table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS tickets (id INT AUTO_INCREMENT PRIMARY KEY, username INT, ticket_id INT, seat_number INT, purchase_date DATETIME DEFAULT CURRENT_TIMESTAMP)");
    
    // Create sefer table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS sefer (id INT AUTO_INCREMENT PRIMARY KEY, nerden VARCHAR(255), nereye VARCHAR(255), gtarihi VARCHAR(255), dtarihi VARCHAR(255), fiyat VARCHAR(255))");
    
    // Insert trip data into sefer table immediately (even before seat selection)
    $checkSefer = $conn->prepare("SELECT id FROM sefer WHERE id = ?");
    if (!$checkSefer) {
        die("Prepare failed: " . $conn->error);
    }
    $checkSefer->bind_param("i", $ticket_id);
    if (!$checkSefer->execute()) {
        die("Execute failed: " . $checkSefer->error);
    }
    $seferExists = $checkSefer->get_result()->num_rows > 0;
    $checkSefer->close();
    
    if (!$seferExists) {
        $fiyat = $ticket['fiyat'] ?? '';
        if ($fiyat === '') {
            $stmtSefer = $conn->prepare("INSERT INTO sefer (id, nerden, nereye, gtarihi, dtarihi, fiyat) VALUES (?, ?, ?, ?, ?, NULL)");
            if (!$stmtSefer) {
                die("Prepare failed: " . $conn->error);
            }
            $stmtSefer->bind_param("issss", $ticket_id, $ticket['nerden'], $ticket['nereye'], $ticket['gtarihi'], $ticket['dtarihi']);
        } else {
            $stmtSefer = $conn->prepare("INSERT INTO sefer (id, nerden, nereye, gtarihi, dtarihi, fiyat) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmtSefer) {
                die("Prepare failed: " . $conn->error);
            }
            $stmtSefer->bind_param("isssss", $ticket_id, $ticket['nerden'], $ticket['nereye'], $ticket['gtarihi'], $ticket['dtarihi'], $fiyat);
        }
        if (!$stmtSefer->execute()) {
            die("Execute failed: " . $stmtSefer->error);
        }
        $stmtSefer->close();
    }
    
    // Count how many seats this user has already booked for this ticket
    if ($id) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tickets WHERE username = ? AND ticket_id = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("ii", $id, $ticket_id);
        if (!$stmt->execute()) {
            die("Execute failed: " . $stmt->error);
        }
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $user_booked_count = $row['count'] ?? 0;
        $stmt->close();
        
        $seats_remaining = MAX_SEATS_PER_TICKET - $user_booked_count;
        $can_book_more = $seats_remaining > 0;
    }
    
    // Fetch seats for this trip
    $conn->query("CREATE TABLE IF NOT EXISTS seats (id INT AUTO_INCREMENT PRIMARY KEY, trip_id INT, seat_number INT, occupied BOOLEAN DEFAULT FALSE)");
    
    $stmt = $conn->prepare("SELECT seat_number, occupied FROM seats WHERE trip_id = ? ORDER BY seat_number");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $ticket_id);
    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $seats[$row['seat_number']] = $row['occupied'];
        }
    }
    $stmt->close();

    // If no seats, initialize 10 seats (adjust as needed)
    if (empty($seats)) {
        for ($i = 1; $i <= 10; $i++) {
            $seats[$i] = false;
            // Insert into DB
            $stmt = $conn->prepare("INSERT INTO seats (trip_id, seat_number, occupied) VALUES (?, ?, 0)");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("ii", $ticket_id, $i);
            if (!$stmt->execute()) {
                die("Execute failed: " . $stmt->error);
            }
            $stmt->close();
        }
    }
} else {
    $message = "No ticket data found. Please go back and select a ticket.";
    $toastClass = "error";
}

// Handle seat selection
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['seats'])) {
    // Use fallback ticket data if session data is missing
    if (!$ticket && isset($_POST['ticket_id'])) {
        $ticket = [
            'id' => $_POST['ticket_id'],
            'nerden' => $_POST['ticket_nerden'] ?? '',
            'nereye' => $_POST['ticket_nereye'] ?? '',
            'gtarihi' => $_POST['ticket_gtarihi'] ?? '',
            'dtarihi' => $_POST['ticket_dtarihi'] ?? '',
            'fiyat' => $_POST['ticket_fiyat'] ?? ''
        ];
        $ticket_id = $ticket['id'];
        $id = $_SESSION['username'] ?? null;
    }
    
    $selected_seats = $_POST['seats'];
    if (!is_array($selected_seats) || empty($selected_seats)) {
        $message = "No seats selected.";
        $toastClass = "error";
    } elseif (!$can_book_more) {
        $message = "You have reached the maximum limit of " . MAX_SEATS_PER_TICKET . " seats for this ticket!";
        $toastClass = "error";
    } elseif (count($selected_seats) > $seats_remaining) {
        $message = "You can only book " . $seats_remaining . " more seat(s) for this ticket. You've already booked " . $user_booked_count . ".";
        $toastClass = "error";
    } else {
        $failed_seats = [];
        $purchased_count = 0;
        
        // Create sefer table if it doesn't exist
        $conn->query("CREATE TABLE IF NOT EXISTS sefer (id INT AUTO_INCREMENT PRIMARY KEY, nerden VARCHAR(255), nereye VARCHAR(255), gtarihi VARCHAR(255), dtarihi VARCHAR(255), fiyat VARCHAR(255))");
        
        // Insert trip data into sefer table if not already there (for first booking of this ticket)
        $checkSefer = $conn->prepare("SELECT id FROM sefer WHERE id = ?");
        if (!$checkSefer) {
            die("Prepare failed: " . $conn->error);
        }
        $checkSefer->bind_param("i", $ticket_id);
        if (!$checkSefer->execute()) {
            die("Execute failed: " . $checkSefer->error);
        }
        $seferExists = $checkSefer->get_result()->num_rows > 0;
        $checkSefer->close();
        
        if (!$seferExists) {
            $fiyat = $ticket['fiyat'] ?? '';
            if ($fiyat === '') {
                $stmtSefer = $conn->prepare("INSERT INTO sefer (id, nerden, nereye, gtarihi, dtarihi, fiyat) VALUES (?, ?, ?, ?, ?, NULL)");
                if (!$stmtSefer) {
                    die("Prepare failed: " . $conn->error);
                }
                $stmtSefer->bind_param("issss", $ticket_id, $ticket['nerden'], $ticket['nereye'], $ticket['gtarihi'], $ticket['dtarihi']);
            } else {
                $stmtSefer = $conn->prepare("INSERT INTO sefer (id, nerden, nereye, gtarihi, dtarihi, fiyat) VALUES (?, ?, ?, ?, ?, ?)");
                if (!$stmtSefer) {
                    die("Prepare failed: " . $conn->error);
                }
                $stmtSefer->bind_param("isssss", $ticket_id, $ticket['nerden'], $ticket['nereye'], $ticket['gtarihi'], $ticket['dtarihi'], $fiyat);
            }
            if (!$stmtSefer->execute()) {
                die("Execute failed: " . $stmtSefer->error);
            }
            $stmtSefer->close();
        }
        
        foreach ($selected_seats as $selected_seat) {
            $selected_seat = (int)$selected_seat;
            if ($seats[$selected_seat]) {
                $failed_seats[] = $selected_seat;
            } else {
                // Mark seat as occupied
                $stmt = $conn->prepare("UPDATE seats SET occupied = 1 WHERE trip_id = ? AND seat_number = ?");
                if (!$stmt) {
                    die("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("ii", $ticket_id, $selected_seat);
                if ($stmt->execute()) {
                    // Save purchase to tickets table
                    $stmt2 = $conn->prepare("INSERT INTO tickets (username, ticket_id, seat_number) VALUES (?, ?, ?)");
                    if (!$stmt2) {
                        die("Prepare failed: " . $conn->error);
                    }
                    $stmt2->bind_param("iii", $id, $ticket_id, $selected_seat);
                    if ($stmt2->execute()) {
                        $seats[$selected_seat] = true;
                        $purchased_count++;
                    } else {
                        die("Execute failed: " . $stmt2->error);
                    }
                    $stmt2->close();
                } else {
                    die("Execute failed: " . $stmt->error);
                }
                $stmt->close();
            }
        }
        
        // Refresh user booked count
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tickets WHERE username = ? AND ticket_id = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("ii", $id, $ticket_id);
        if (!$stmt->execute()) {
            die("Execute failed: " . $stmt->error);
        }
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $user_booked_count = $row['count'] ?? 0;
        $seats_remaining = MAX_SEATS_PER_TICKET - $user_booked_count;
        $stmt->close();
        
        if (!empty($failed_seats)) {
            $message = "Seats " . implode(", ", $failed_seats) . " are already occupied.";
            $toastClass = "error";
        } elseif ($purchased_count > 0) {
            $remaining = $seats_remaining;
            if ($remaining > 0) {
                $message = "Congratulations! You have successfully purchased " . $purchased_count . " seat(s)! You can book " . $remaining . " more seat(s).";
            } else {
                $message = "Congratulations! You have successfully purchased " . $purchased_count . " seat(s)! You've reached your booking limit of " . MAX_SEATS_PER_TICKET . " seats.";
            }
            $toastClass = "success";
        } else {
            $message = "Error purchasing seats.";
            $toastClass = "error";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Buy Ticket</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            min-height: 100vh;
            background-image: linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)), url('https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTD3aDdg1JuO4-cwbimL_zL_aqLYjF6fOFtxQ&s');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #fff;
        }
        .page-card {
            backdrop-filter: blur(12px);
            background-color: rgba(255, 255, 255, 0.92);
            cursor: pointer;
            transition: transform 0.2s;
        }
        .page-card:hover {
            transform: scale(1.02);
        }
        .seat-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            max-width: 300px;
            margin: 0 auto;
        }
        @keyframes seatPulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }
        @keyframes seatPopIn {
            0% {
                background-color: inherit;
                color: inherit;
                transform: scale(0.95);
            }
            100% {
                background-color: #0d6efd;
                color: white;
                transform: scale(1);
            }
        }
        .seat {
            padding: 10px;
            text-align: center;
            border: 1px solid #ccc;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        .seat input[type="checkbox"]:checked ~ * {
            animation: seatPopIn 0.4s ease;
        }
        .seat input[type="checkbox"] {
            display: none;
        }
        .seat input[type="checkbox"]:checked + label,
        label.seat input[type="checkbox"]:checked {
            background-color: #0d6efd;
            color: white;
            animation: seatPulse 0.5s ease;
            box-shadow: 0 0 15px rgba(13, 110, 253, 0.5);
        }
        label.seat {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            transition: all 0.3s ease;
        }
        .occupied {
            background-color: #dc3545;
            color: white;
            cursor: not-allowed;
        }
        .available {
            background-color: #28a745;
            color: white;
        }
        .seat-selection {
            display: none;
        }
    </style>
</head>
<body class="py-5">
    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Can Seyahat</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="biletlerim.php">My Tickets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Admin Panel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 80px;">
        <div class="row justify-content-center mb-4">
            <div class="col-lg-8 text-center">
                <h1 class="display-5 fw-bold" style="text-shadow: 0 2px 12px rgba(0,0,0,0.6);">Purchase Your Ticket</h1>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="alert alert-<?php echo $toastClass === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($ticket): ?>
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card page-card shadow-lg mb-4" id="ticket-card">
                        <div class="card-body">
                            <h5 class="card-title">Ticket Details</h5>
                            <p><strong>From:</strong> <?php echo htmlspecialchars($ticket['nerden']); ?></p>
                            <p><strong>To:</strong> <?php echo htmlspecialchars($ticket['nereye']); ?></p>
                            <p><strong>Departure Date:</strong> <?php echo htmlspecialchars($ticket['gtarihi']); ?></p>
                            <p><strong>Return Date:</strong> <?php echo htmlspecialchars($ticket['dtarihi']); ?></p>
                            <p><strong>Price:</strong> <?php echo htmlspecialchars($ticket['fiyat']); ?> TL</p>
                            <p class="text-muted">Click to select your seat</p>
                        </div>
                    </div>

                    <div class="card page-card shadow-lg seat-selection" id="seat-selection">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Select Your Seats</h5>
                            
                            <!-- Booking Status Info -->
                            <div class="alert alert-info mb-3" role="alert">
                                <strong>Your Booking Status:</strong> You have booked <?php echo $user_booked_count; ?>/<?php echo MAX_SEATS_PER_TICKET; ?> seats for this ticket.
                                <?php if ($seats_remaining > 0): ?>
                                    <br>You can book <?php echo $seats_remaining; ?> more seat(s).
                                <?php else: ?>
                                    <br><strong style="color: #dc3545;">You've reached your booking limit!</strong>
                                <?php endif; ?>
                            </div>
                            
                            <form method="POST" action="">
                                <!-- Preserve ticket data in case session is lost -->
                                <input type="hidden" name="ticket_id" value="<?php echo htmlspecialchars($ticket['id'] ?? ''); ?>">
                                <input type="hidden" name="ticket_nerden" value="<?php echo htmlspecialchars($ticket['nerden'] ?? ''); ?>">
                                <input type="hidden" name="ticket_nereye" value="<?php echo htmlspecialchars($ticket['nereye'] ?? ''); ?>">
                                <input type="hidden" name="ticket_gtarihi" value="<?php echo htmlspecialchars($ticket['gtarihi'] ?? ''); ?>">
                                <input type="hidden" name="ticket_dtarihi" value="<?php echo htmlspecialchars($ticket['dtarihi'] ?? ''); ?>">
                                <input type="hidden" name="ticket_fiyat" value="<?php echo htmlspecialchars($ticket['fiyat'] ?? ''); ?>">
                                <div class="seat-grid">
                                    <?php for ($i = 1; $i <= 10; $i++): ?>
                                        <label class="seat <?php echo $seats[$i] ? 'occupied' : 'available'; ?>" style="position: relative; margin: 0;">
                                            <input type="checkbox" name="seats[]" value="<?php echo $i; ?>" style="position: absolute; opacity: 0; cursor: pointer;" <?php echo $seats[$i] || !$can_book_more ? 'disabled' : ''; ?>>
                                            <?php echo $i; ?>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                                <button type="submit" class="btn btn-primary mt-4 w-100" <?php echo !$can_book_more ? 'disabled' : ''; ?>>Purchase Selected Seats</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <h4 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> No Ticket Selected</h4>
                        <p>It looks like your ticket selection didn't carry over. This can happen if your session expired or cookies were cleared.</p>
                        <hr>
                        <p class="mb-0">Please <a href="index.php" class="alert-link">go back to the home page</a> and select a ticket again to continue.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ticketCard = document.getElementById('ticket-card');
        const seatSelection = document.getElementById('seat-selection');

        if (ticketCard && seatSelection) {
            ticketCard.addEventListener('click', function() {
                seatSelection.style.display = 'block';
                ticketCard.style.display = 'none';
            });
        }

        // Add animation feedback to seat checkboxes
        const seatCheckboxes = document.querySelectorAll('input[name="seats[]"]');
        const maxSeatsPerTicket = <?php echo MAX_SEATS_PER_TICKET; ?>;
        const userBookedCount = <?php echo $user_booked_count; ?>;
        const seatsRemaining = <?php echo $seats_remaining; ?>;
        
        seatCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const label = this.nextElementSibling;
                const checkedCount = document.querySelectorAll('input[name=\"seats[]\"]:checked').length;
                
                if (this.checked) {
                    // Check if selecting this seat would exceed the limit
                    if (checkedCount > seatsRemaining) {
                        this.checked = false;
                        Swal.fire({
                            icon: 'warning',
                            title: 'Booking Limit Reached',
                            text: 'You can only book ' + seatsRemaining + ' more seat(s) for this ticket.',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                        return;
                    }
                    
                    // Add success feedback with animation
                    label.style.animation = 'none';
                    setTimeout(() => {
                        label.style.animation = 'seatPulse 0.5s ease';
                    }, 10);
                }
            });
        });

        // If success message, show SweetAlert
        <?php if ($toastClass === 'success'): ?>
            Swal.fire({
                icon: 'success',
                title: '<?php echo $message; ?>',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        <?php endif; ?>
    });
    </script>
</body>
</html>