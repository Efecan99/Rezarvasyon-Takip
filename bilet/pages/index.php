<?php
session_start();
include '../database/db_connect.php';

$message = "";
$toastClass = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nerden = $_POST['nerden'] ?? '';
    $nereye = $_POST['nereye'] ?? '';
    $gtarihi = $_POST['gtarihi'] ?? '';
    $dtarihi = $_POST['dtarihi'] ?? '';
    $fiyat = $_POST['fiyat'] ?? '';

    if (empty($nerden) || empty($nereye) || empty($gtarihi) || empty($dtarihi)) {
        $message = "From, To, Departure Date and Return Date are required.";
        $toastClass = "error";
    } else {
        // Create sefer table if it doesn't exist
        $conn->query("CREATE TABLE IF NOT EXISTS sefer (id INT AUTO_INCREMENT PRIMARY KEY, nerden VARCHAR(255), nereye VARCHAR(255), gtarihi VARCHAR(255), dtarihi VARCHAR(255), fiyat VARCHAR(255))");
        
        if ($fiyat === '') {
            $stmt = $conn->prepare("INSERT INTO sefer (nerden, nereye, gtarihi, dtarihi, fiyat) VALUES (?, ?, ?, ?, NULL)");
            $stmt->bind_param("ssss", $nerden, $nereye, $gtarihi, $dtarihi);
        } else {
            $stmt = $conn->prepare("INSERT INTO sefer (nerden, nereye, gtarihi, dtarihi, fiyat) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nerden, $nereye, $gtarihi, $dtarihi, $fiyat);
        }

        if ($stmt->execute()) {
            $ticket_id = $stmt->insert_id;
            $message = "Ticket added successfully.";
            $toastClass = "success";
            
            // Redirect to bilet_al.php with ticket data
            $_SESSION['ticket'] = [
                'id' => $ticket_id,
                'nerden' => $nerden,
                'nereye' => $nereye,
                'gtarihi' => $gtarihi,
                'dtarihi' => $dtarihi,
                'fiyat' => $fiyat
            ];
            header("Location: bilet_al.php");
            exit();
        } else {
            $message = "Error adding ticket: " . $stmt->error;
            $toastClass = "error";
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <title>Seferlerim</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
        }
        .hero-title {
            text-shadow: 0 2px 12px rgba(0,0,0,0.6);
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
                        <a class="nav-link active" aria-current="page" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="biletlerim.php">My Tickets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Admin Panel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 80px;">
        <div class="row justify-content-center mb-4">
            <div class="col-lg-8 text-center">
                <h1 class="display-5 fw-bold hero-title">Can Seyahat</h1>
                <p class="lead text-white-75">Select your route and travel dates, then save your reservation with one click.</p>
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

        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card page-card shadow-lg">
                    <div class="card-body">
                        <h5 class="card-title mb-4">New Ticket Details</h5>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="nerden" class="form-label">From</label>
                                <select class="form-select" id="nerden" name="nerden" required>
                                    <option value="">Select a city</option>
                                    <option value="Istanbul">Istanbul</option>
                                    <option value="Ankara">Ankara</option>
                                    <option value="Izmir">Izmir</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="nereye" class="form-label">To</label>
                                <select class="form-select" id="nereye" name="nereye" required>
                                    <option value="">Select a city</option>
                                    <option value="Istanbul">Istanbul</option>
                                    <option value="Ankara">Ankara</option>
                                    <option value="Izmir">Izmir</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="gtarihi" class="form-label">Departure Date</label>
                                <input type="date" class="form-control" id="gtarihi" name="gtarihi" required>
                            </div>
                            <div class="mb-3">
                                <label for="dtarihi" class="form-label">Return Date</label>
                                <input type="date" class="form-control" id="dtarihi" name="dtarihi" required>
                            </div>
                            <div class="mb-3">
                                <label for="fiyat" class="form-label">Price</label>
                                <select class="form-select" id="fiyat" name="fiyat">
                                    <option value="">Select a price</option>
                                    <option value="300">300</option>
                                    <option value="500">500</option>
                                    <option value="750">750</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Add Ticket</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            Swal.fire({
                icon: 'success',
                title: 'Your action has been saved',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1400,
                timerProgressBar: true
            });
            setTimeout(function() {
                form.submit();
            }, 500);
        });
    });
    </script>
</body>
</html>