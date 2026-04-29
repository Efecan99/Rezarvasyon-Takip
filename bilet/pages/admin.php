<?php
session_start();

// Çıkış işlemi
if (isset($_GET["logout"])) {
    session_destroy();
    header("Location: admin.php");
    exit();
}

// Giriş işlemi
$hata = "";
if ($_POST) {
    $kullanici = $_POST["kullanici"];
    $sifre = $_POST["sifre"];

    if ($kullanici == "admin" && $sifre == "admin") {
        $_SESSION["admin_giris"] = true;
    } else {
        $hata = "Hatalı giriş!";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php if (!isset($_SESSION["admin_giris"])): ?>

<!-- LOGIN EKRANI -->
<div class="container mt-5" style="max-width:400px;">
    <h2 class="mb-3">Admin Giriş</h2>

    <?php if ($hata): ?>
        <div class="alert alert-danger"><?php echo $hata; ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="kullanici" class="form-control mb-3" placeholder="Kullanıcı Adı" required>
        <input type="password" name="sifre" class="form-control mb-3" placeholder="Şifre" required>
        <button class="btn btn-dark w-100">Giriş Yap</button>
    </form>
</div>

<?php else: ?>

<!-- ADMIN PANEL -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-4">
  <a class="navbar-brand" href="#">Can Seyahat</a>

  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
    <span class="navbar-toggler-icon"></span>
  </button>

  <div class="collapse navbar-collapse" id="nav">
    <ul class="navbar-nav ms-auto">
      <li class="nav-item"><a class="nav-link" href="#">Ana Sayfa</a></li>
      <li class="nav-item"><a class="nav-link" href="#">Hakkında</a></li>
      <li class="nav-item"><a class="nav-link" href="#">Hizmetler</a></li>
      <li class="nav-item">
        <a href="?logout=1" class="nav-link btn btn-info text-white ms-2 px-3">Çıkış Yap</a>
      </li>
    </ul>
  </div>
</nav>

<div class="container mt-5">
    <h1>Admin Panel</h1>
    <div class="list-group">
        <a href="biletduzenle.php" class="list-group-item list-group-item-action">Bilet Düzenleme</a>
    </div>
</div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>