<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('Location: loginteknisi.php');
    exit;
}
require '../function.php';

// handle delete
if (isset($_POST['delete_ulasan'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (verify_csrf_token($token)) {
        $id = (int)$_POST['id'];
        if (deleteUlasan($id) > 0) {
            echo "<script>alert('Ulasan dihapus');window.location='ulasan.php';</script>";
        } else {
            echo "<script>alert('Gagal menghapus ulasan');window.location='ulasan.php';</script>";
        }
    } else {
        echo "<script>alert('Token tidak valid');window.location='ulasan.php';</script>";
    }
}

$ulasan = getAllUlasan();
$stats = getAverageRating();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css" />
    <title>Daftar Ulasan</title>
  </head>
  <body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success fixed-top">
      <div class="container">
        <a class="navbar-brand" href="dashboard.php">Teknisi Hebat</a>
        <div class="collapse navbar-collapse">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="ulasan.php">Ulasan</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <section class="mt-5 pt-5">
      <div class="container">
        <div class="row mb-3">
          <div class="col-md-8">
            <h3>Daftar Ulasan</h3>
            <p>Rata-rata rating: <strong><?= esc($stats['avg']); ?></strong> (<?= esc($stats['count']); ?> ulasan)</p>
          </div>
        </div>
        <div class="row">
          <div class="col">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Order ID</th>
                  <th>Pelanggan</th>
                  <th>Teknisi</th>
                  <th>Rating</th>
                  <th>Ulasan</th>
                  <th>Waktu</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($ulasan as $u): ?>
                <tr>
                  <td><?= esc($u['id']); ?></td>
                  <td><?= esc($u['order_id']); ?></td>
                  <td><?= esc($u['pelanggan']); ?></td>
                  <td><?= esc($u['teknisi']); ?></td>
                  <td><?= esc($u['rating']); ?></td>
                  <td><?= nl2br(esc($u['review'])); ?></td>
                  <td><?= esc($u['created_at']); ?></td>
                  <td>
                    <form method="post" onsubmit="return confirm('Hapus ulasan ini?')">
                      <?= csrf_input(); ?>
                      <input type="hidden" name="id" value="<?= esc($u['id']); ?>">
                      <button name="delete_ulasan" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

  </body>
</html>
