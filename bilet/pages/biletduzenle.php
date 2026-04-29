<?php
session_start();
include '../database/db_connect.php';

// SİL
if (isset($_GET['sil'])) {
    $id = intval($_GET['sil']);
    $conn->query("DELETE FROM sefer WHERE id=$id");
    header("Location: biletduzenle.php");
    exit();
}

// GÜNCELLE
if ($_POST && isset($_POST['guncelle'])) {
    $id = intval($_POST['id']);
    $nerden = $_POST['nerden'];
    $nereye = $_POST['nereye'];
    $gtarihi = $_POST['gtarihi'];
    $dtarihi = $_POST['dtarihi'];
    $fiyat = $_POST['fiyat'];

    $stmt = $conn->prepare("UPDATE sefer SET nerden=?, nereye=?, gtarihi=?, dtarihi=?, fiyat=? WHERE id=?");
    $stmt->bind_param("sssssi", $nerden, $nereye, $gtarihi, $dtarihi, $fiyat, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: biletduzenle.php");
    exit();
}

// EKLE
if ($_POST && isset($_POST['ekle'])) {
    $nerden = $_POST['nerden'];
    $nereye = $_POST['nereye'];
    $gtarihi = $_POST['gtarihi'];
    $dtarihi = $_POST['dtarihi'];
    $fiyat = $_POST['fiyat'];

    $stmt = $conn->prepare("INSERT INTO sefer (nerden,nereye,gtarihi,dtarihi,fiyat) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssss", $nerden, $nereye, $gtarihi, $dtarihi, $fiyat);
    $stmt->execute();
    $stmt->close();

    header("Location: biletduzenle.php");
    exit();
}

// 🔥 SEFER + KOLTUK SAYISI
$result = $conn->query("
    SELECT 
        s.*, 
        COUNT(CASE WHEN seats.occupied = 1 THEN 1 END) as dolu_koltuk,
        COUNT(seats.id) as toplam_koltuk
    FROM sefer s
    LEFT JOIN seats ON s.id = seats.trip_id
    GROUP BY s.id
    ORDER BY s.id DESC
");
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Bilet Düzenle</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-dark text-white">

<nav class="navbar navbar-expand-lg navbar-dark bg-black px-4">
  <a class="navbar-brand" href="#">Can Seyahat</a>

  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
    <span class="navbar-toggler-icon"></span>
  </button>

  <div class="collapse navbar-collapse" id="nav">
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a class="nav-link" href="index.php">Ana Sayfa</a></li>
      <li class="nav-item"><a class="nav-link" href="biletlerim.php">Biletlerim</a></li>
      <li class="nav-item"><a class="nav-link active" href="admin.php">Admin</a></li>
      <li class="nav-item"><a class="nav-link btn btn-info text-white ms-2 px-3" href="logout.php">Çıkış</a></li>
    </ul>
  </div>
</nav>

<div class="container mt-5">
    <h2 class="mb-4"> Sefer Yönetimi</h2>

    <!-- EKLE -->
    <form method="POST" class="row g-2 mb-4">
        <div class="col"><input type="text" name="nerden" placeholder="Nerden" class="form-control" required></div>
        <div class="col"><input type="text" name="nereye" placeholder="Nereye" class="form-control" required></div>
        <div class="col"><input type="text" name="gtarihi" placeholder="Gidiş Tarihi" class="form-control" required></div>
        <div class="col"><input type="text" name="dtarihi" placeholder="Dönüş Tarihi" class="form-control" required></div>
        <div class="col"><input type="text" name="fiyat" placeholder="Fiyat" class="form-control" required></div>
        <div class="col"><button name="ekle" class="btn btn-success w-100">Ekle</button></div>
    </form>

    <!-- TABLO -->
    <table class="table table-dark table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nerden</th>
                <th>Nereye</th>
                <th>Gidiş</th>
                <th>Dönüş</th>
                <th>Fiyat</th>
                <th>Koltuklar</th>
                <th>İşlem</th>
            </tr>
        </thead>
        <tbody>

        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <form method="POST">
                <td>
                    <?php echo $row['id']; ?>
                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                </td>

                <td><input type="text" name="nerden" value="<?php echo $row['nerden']; ?>" class="form-control"></td>
                <td><input type="text" name="nereye" value="<?php echo $row['nereye']; ?>" class="form-control"></td>
                <td><input type="text" name="gtarihi" value="<?php echo $row['gtarihi']; ?>" class="form-control"></td>
                <td><input type="text" name="dtarihi" value="<?php echo $row['dtarihi']; ?>" class="form-control"></td>
                <td><input type="text" name="fiyat" value="<?php echo $row['fiyat']; ?>" class="form-control"></td>

                <!-- 🔥 KOLTUK -->
                <td>
                    <?php echo $row['dolu_koltuk']; ?> / <?php echo $row['toplam_koltuk']; ?>
                </td>

                <td>
                    <button name="guncelle" class="btn btn-success btn-sm">Kaydet</button>
                    <a href="?sil=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm">Sil</a>
                </td>
            </form>
        </tr>
        <?php endwhile; ?>

        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>