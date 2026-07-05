<?php 
session_start();

// CEK APAKAH USER SUDAH LOGIN
if (!isset($_SESSION['loginpelanggan'])) {
  header("Location: loginpelanggan.php");
  exit;
}

// mengambil nama user
$user = $_SESSION['userpelanggan'];

// set waktu local
date_default_timezone_set('Asia/Jakarta');
$waktu = date('d-m-Y H:i:s');

// menghubungkan halaman function
require '../function.php';
global $conn;

// Handle review submission
// Handle review submission with CSRF check
if (isset($_POST['submit_review'])) {
  $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
  if (!verify_csrf_token($token)) {
    echo "<script>alert('Token keamanan tidak valid.');window.location='history.php';</script>";
  } else {
    if (addUlasan($_POST) > 0) {
      echo "<script>alert('Terima kasih atas ulasan Anda');window.location='history.php';</script>";
    } else {
      echo "<script>alert('Gagal mengirim ulasan.');window.location='history.php';</script>";
    }
  }
}


// query mengambil semua data di tabel orderperbaikan berdasarkan user
$perbaikan = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM orderperbaikan WHERE nama = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "s", $user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $perbaikan[] = $row;
}

 ?>


<!doctype html>
<html lang="en">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1">


    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">

     <!-- css costum -->
     <link rel="stylesheet" href="../style.css" />

    <title>History Order</title>
  </head>
  <body>
  
     <!-- navbar -->
        
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
      <div class="container">
        <a class="navbar-brand" href="../index.html">Teknisi Hebat</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link active" aria-current="page" href="dashboard.php">Beranda</a>
            </li>
            <li class="nav-item">
              <a class="nav-link active" href="order.php">Order</a>
            </li>
            <li class="nav-item">
              <a class="nav-link active" href="history.php">History</a>
            </li>
          </ul>
          <ul class="navbar-nav ms-auto">
            <li class="nav-item dropdown me-2">
              <a class="nav-link dropdown-toggle" href="#" id="translateDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">Translate</a>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="translateDropdown">
                <li><a class="dropdown-item" href="#" onclick="translatePageTo('en');return false;">English</a></li>
                <li><a class="dropdown-item" href="#" onclick="translatePageTo('id');return false;">Bahasa Indonesia</a></li>
                <li><a class="dropdown-item" href="#" onclick="translatePageTo('es');return false;">Español</a></li>
                <li><a class="dropdown-item" href="#" onclick="translatePageTo('ar');return false;">العربية</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="#" onclick="resetTranslation();return false;">Reset</a></li>
              </ul>
            </li>
             <li class="nav-item">
              <a class="nav-link active" href=""><?= $user; ?></a>
            </li>
            <li class="nav-item">
              <a class="nav-link active" href="logout.php">Logout</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <!-- Akhir Navbar -->

    <!-- card history -->


    
    <section class="history mt-5 pt-5">
      <div class="container">
        <div class="row mb-3">
          <div class="col-md-11">
            <p>Terakhir Update : <?= $waktu; ?> </p>
          </div>
          <div class="col-md-1">
            <a href="refresh.php" class="btn btn-primary">Refresh</a>
          </div>
        </div>
        <div class="row">
          <div class="col">
            <?php $i=1; ?>
            <?php if (empty($perbaikan)): ?>
              <div class="card text-center border-0 shadow-sm p-4">
                <div class="card-body">
                  <h5 class="card-title">Belum ada riwayat order</h5>
                  <p class="card-text">Anda belum membuat permintaan perbaikan. Silakan membuat order baru jika diperlukan.</p>
                  <a href="order.php" class="btn btn-primary">Buat Order</a>
                  <a href="refresh.php" class="btn btn-outline-secondary ms-2">Refresh</a>
                </div>
              </div>
            <?php else: ?>
             <?php foreach($perbaikan as $data) : ?>
            <div class="card mb-4">
              <div class="card-header">
                <div class="row">
                  <div class="col-md-10">
                    <h5><?= $i; ?>. Layanan Perbaikan <?= $data["layananperbaikan"]; ?></h5>
                    <p>Merk : <?= $data["merk"]; ?></p>
                  </div>
                  <div class="col-md-2">
                    <p><?= $data["tanggal"]; ?> <?= $data["waktu"]; ?></p>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-9">
                    <h5 class="card-title">Jenis Perbaikan : <?= $data["jenisperbaikan"]; ?></h5>
                  </div>
                  <div class="col-md-3">
                    <h5 class="card-title">Status  : <a href="" class="btn btn-success" disabled><?= $data['status']; ?></a></h5>
                    <p>Teknisi : <?= $data["teknisi"]; ?></p>
                  </div>
                </div>
                <hr>
                <table border="0" cellspacing="" cellpadding="5">
                  <tr>
                    <td>Atas Nama </td>
                    <td>: <?= $data["nama"]; ?></td>
                  </tr>
                  <tr>
                    <td>No. Hp </td>
                    <td>: <?= $data["hp"]; ?></td>
                  </tr>
                  <tr>
                    <td>Alamat </td>
                    <td>: <?= $data["alamat"]; ?></td>
                  </tr>
                </table>
                
                <hr>
                <h6>Informasi Teknisi</h6>
                <?php if (!empty($data['teknisi'])):
                    $info = getTeknisi($data['teknisi']);
                    if ($info): ?>
                      <table border="0" cellspacing="" cellpadding="5">
                        <tr>
                          <td>Nama Teknisi</td>
                          <td>: <?= esc($info['nama']); ?></td>
                        </tr>
                        <tr>
                          <td>No. HP</td>
                          <td>: <a href="tel:<?= esc($info['hp']); ?>"><?= esc($info['hp']); ?></a>
                            <?php $wa_num = formatWhatsAppNumber($info['hp']); if (!empty($wa_num)): ?>
                              <?php $wa_msg = rawurlencode("Halo " . $info['nama'] . ", saya pelanggan terkait order ID " . $data['id'] . ", ingin menanyakan status."); ?>
                              <br><a class="btn btn-success btn-sm mt-2" target="_blank" href="https://wa.me/<?= $wa_num; ?>?text=<?= $wa_msg; ?>" onclick="return confirm('Anda akan membuka WhatsApp untuk menghubungi teknisi. Lanjutkan?')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-whatsapp me-1" viewBox="0 0 16 16" aria-hidden="true">
                                  <path d="M13.601 2.326A7.95 7.95 0 0 0 8.008.5C4.11.5.999 3.61.999 7.508c0 1.33.345 2.584.999 3.71L.5 15l3.845-1.327A7.95 7.95 0 0 0 8.008 14.5c3.898 0 7.009-3.11 7.009-6.992 0-1.86-.738-3.61-1.416-4.182zM8.008 13.5c-1.4 0-2.74-.38-3.9-1.09l-.28-.17-2.286.79.77-2.21-.18-.29A5.5 5.5 0 0 1 8.008 3.5c3.04 0 5.5 2.46 5.5 5.508 0 3.05-2.46 5.492-5.5 5.492z"/>
                                  <path d="M11.26 9.345c-.16-.08-.94-.46-1.09-.51-.15-.05-.26-.08-.37.08-.11.16-.43.51-.53.62-.1.11-.19.12-.36.04-.17-.08-.72-.26-1.37-.84-.51-.44-.85-.98-.95-1.15-.1-.16-.01-.25.07-.33.07-.07.16-.19.24-.28.08-.09.11-.16.17-.26.06-.09.03-.18-.02-.26-.05-.08-.37-.9-.51-1.24-.13-.33-.27-.28-.37-.28-.1 0-.22 0-.34 0-.11 0-.28.04-.43.2-.15.16-.58.57-.58 1.38 0 .81.6 1.59.68 1.7.08.11 1.17 1.78 2.84 2.5 1.97.85 2.14.76 2.52.71.38-.05 1.19-.48 1.36-.94.17-.46.17-.86.12-.94-.05-.09-.17-.14-.36-.22z"/>
                                </svg>
                                Hubungi via WhatsApp
                              </a>
                            <?php endif; ?>
                          </td>
                        </tr>
                        <tr>
                          <td>Keahlian</td>
                          <td>: <?= esc($info['keahlian']); ?></td>
                        </tr>
                        <tr>
                          <td>Email</td>
                          <td>: <a href="mailto:<?= esc($info['email']); ?>"><?= esc($info['email']); ?></a></td>
                        </tr>
                      </table>
                    <?php else: ?>
                      <p class="text-muted">Detail teknisi tidak tersedia.</p>
                    <?php endif; ?>
                <?php else: ?>
                  <p class="text-muted">Belum ada teknisi yang mengambil order ini. Silakan tunggu atau hubungi dukungan jika perlu.</p>
                <?php endif; ?>
                <?php
                  $ulasan = getUlasanByOrder($data['id']);
                  if ($data['status'] == 'Completed') {
                    if (!$ulasan) {
                ?>
                <form method="post" class="mt-3">
                  <?= csrf_input(); ?>
                  <input type="hidden" name="order_id" value="<?= $data['id']; ?>">
                  <input type="hidden" name="pelanggan" value="<?= htmlspecialchars($user); ?>">
                  <input type="hidden" name="teknisi" value="<?= htmlspecialchars($data['teknisi']); ?>">
                  <div class="mb-2">
                    <label class="form-label">Rating</label>
                    <select name="rating" class="form-select" required>
                      <option value="">Pilih rating</option>
                      <option value="5">5 - Excellent</option>
                      <option value="4">4 - Baik</option>
                      <option value="3">3 - Cukup</option>
                      <option value="2">2 - Kurang</option>
                      <option value="1">1 - Buruk</option>
                    </select>
                  </div>
                  <div class="mb-2">
                    <label class="form-label">Ulasan</label>
                    <textarea name="review" class="form-control" rows="3" placeholder="Tulis ulasan..."></textarea>
                  </div>
                  <button type="submit" name="submit_review" class="btn btn-primary btn-sm">Kirim Ulasan</button>
                </form>
                <?php } else { ?>
                  <div class="mt-3"><strong>Rating:</strong> <?= htmlspecialchars($ulasan['rating']); ?> /5<br><strong>Ulasan:</strong> <?= nl2br(htmlspecialchars($ulasan['review'])); ?></div>
                <?php } } ?>
              </div>
            </div>
            <?php $i++; ?>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>  
        </div>
      </div>
    </section>
    

    <!-- akhir card history -->
   
  

    <!-- Option 1: Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>
    <script src="../assets/translate.js"></script>

   
  </body>
</html>