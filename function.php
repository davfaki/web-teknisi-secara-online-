<?php

// Koneksi ke database

$conn = mysqli_connect("localhost", "root", "", "teknisibaik");

// fungsi registrasi pelanggan
// pastikan sesi berjalan untuk CSRF & helper lain
function secure_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}
secure_session_start();

// CSRF helpers
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_input() {
    $t = htmlspecialchars(generate_csrf_token());
    return "<input type='hidden' name='csrf_token' value='".$t."'>";
}

// small sanitization helper
function esc($str) {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Rate limiting helper
function check_rate_limit() {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    // Clean up old attempts (older than 15 minutes)
    $now = time();
    $valid_attempts = [];
    foreach ($_SESSION['login_attempts'] as $attempt) {
        if ($now - $attempt < 900) {
            $valid_attempts[] = $attempt;
        }
    }
    $_SESSION['login_attempts'] = $valid_attempts;

    if (count($_SESSION['login_attempts']) >= 5) {
        return false;
    }
    return true;
}

function record_failed_login() {
    $_SESSION['login_attempts'][] = time();
}

// admin review helpers
function getAllUlasan() {
    global $conn;
    $res = mysqli_query($conn, "SELECT * FROM ulasan ORDER BY created_at DESC");
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    return $rows;
}

function deleteUlasan($id) {
    global $conn;
    $id = (int)$id;
    $stmt = mysqli_prepare($conn, "DELETE FROM ulasan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected;
}

function getAverageRating() {
    global $conn;
    $res = mysqli_query($conn, "SELECT AVG(rating) as avg_rating, COUNT(*) as cnt FROM ulasan");
    $row = mysqli_fetch_assoc($res);
    return ['avg' => round($row['avg_rating'],2), 'count' => (int)$row['cnt']];
}

function getTeknisi($username) {
    global $conn;
    $username = mysqli_real_escape_string($conn, $username);
    $res = mysqli_query($conn, "SELECT id,nama,username,hp,email,keahlian,alamat FROM teknisi WHERE username = '$username' LIMIT 1");
    if (!$res) return null;
    return mysqli_fetch_assoc($res);
}

// Format phone number for WhatsApp links (basic Indonesia-friendly normalizer)
function formatWhatsAppNumber($phone) {
    // keep only digits and plus
    $digits = preg_replace('/[^0-9+]/', '', $phone);
    if (empty($digits)) return '';
    // remove leading +
    if ($digits[0] === '+') $digits = substr($digits,1);
    // if starts with 0 -> replace with 62
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits,1);
    } elseif (strpos($digits, '8') === 0) {
        // local number starting with 8 (Indonesia) -> add 62
        $digits = '62' . $digits;
    }
    return $digits;
}

function registrasiP($data) {
	global $conn;

	$nama = htmlspecialchars($data['nama']);
    $username = strtolower(stripcslashes($data["username"]));
    $hp = htmlspecialchars($data['hp']);
    $email = htmlspecialchars($data['email']);
	$password = $data["password"];

	// cek username sudah ada atau belum
    $stmt = mysqli_prepare($conn, "SELECT username FROM pelanggan WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

	if (mysqli_fetch_assoc($result)) {
		echo " 
			<script>
			alert('username sudah terdaftar!');
			</script> ";
		return false;
	}

	$password = password_hash($password, PASSWORD_DEFAULT);
	
    $stmt2 = mysqli_prepare($conn, "INSERT INTO pelanggan VALUES(NULL, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt2, "sssss", $nama, $username, $hp, $email, $password);
    mysqli_stmt_execute($stmt2);
    
	return mysqli_stmt_affected_rows($stmt2);
}

// fungsi registrasi Teknisi
function registrasiT($data) {
	global $conn;

	$nama = htmlspecialchars($data['nama']);
    $username = strtolower(stripcslashes($data["username"]));
    $hp = htmlspecialchars($data['hp']);
    $email = htmlspecialchars($data['email']);
	$password = $data["password"];
	$keahlian = htmlspecialchars($data['keahlian']);
	$alamat = htmlspecialchars($data['alamat']);

	// cek username sudah ada atau belum
    $stmt = mysqli_prepare($conn, "SELECT username FROM teknisi WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

	if (mysqli_fetch_assoc($result)) {
		echo " 
			<script>
			alert('username sudah terdaftar!');
			</script> ";
		return false;
	}

	$password = password_hash($password, PASSWORD_DEFAULT);
	
    $stmt2 = mysqli_prepare($conn, "INSERT INTO teknisi VALUES(NULL, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt2, "sssssss", $nama, $username, $hp, $email, $password, $keahlian, $alamat);
    mysqli_stmt_execute($stmt2);
    
	return mysqli_stmt_affected_rows($stmt2);
}

// fungsi order
function order($data){
    global $conn;

    $nama = htmlspecialchars($data['nama']);
    $hp = htmlspecialchars($data['hp']);
    $layananPerbaikan = $data['layananPerbaikan'];
    $merk = htmlspecialchars($data['merk']);
    $jenisPerbaikan = htmlspecialchars($data['jenisPerbaikan']);
    $harga = (int)$data['harga'];
    $tanggal = htmlspecialchars($data['tanggal']);
    $waktu = $data['waktu'];
    $alamat = htmlspecialchars($data['alamat']);
    $status = $data['status'];
    $teknisi = $data['teknisi'];

    $stmt = mysqli_prepare($conn, "INSERT INTO orderperbaikan VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssisssss", $nama, $hp, $layananPerbaikan, $merk, $jenisPerbaikan, $harga, $tanggal, $waktu, $alamat, $status, $teknisi);
    mysqli_stmt_execute($stmt);
    
    return mysqli_stmt_affected_rows($stmt);
}

// fungsi query
function query($query) {
	global $conn;
	$result = mysqli_query($conn, $query);
	$rows = [];
	while ($row = mysqli_fetch_assoc($result)) {
		$rows[] = $row;
	}
	return $rows;
}

// fungsi completed order
function completed($id) {
	global $conn;
    $id = (int)$id;
    $stmt = mysqli_prepare($conn, "UPDATE orderperbaikan SET status = 'Completed' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
	return mysqli_stmt_affected_rows($stmt);
}

// fungsi cancel order
function canceled($id) {
	global $conn;
    $id = (int)$id;
    $stmt = mysqli_prepare($conn, "UPDATE orderperbaikan SET status = 'Canceled' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
	return mysqli_stmt_affected_rows($stmt);
}

// fungsi ambil order
function ambil($id) {
	global $conn;
	secure_session_start();
	$user = isset($_SESSION['userteknisi']) ? $_SESSION['userteknisi'] : '';
	if (!$user) {
		return 0;
	}
    
    $id = (int)$id;
    $stmt = mysqli_prepare($conn, "UPDATE orderperbaikan SET status = 'Dalam Penanganan', teknisi = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $user, $id);
    $result = mysqli_stmt_execute($stmt);
    
	if (!$result) {
		echo '<script>alert("MySQL error: ' . mysqli_error($conn) . '");</script>';
	}
	return mysqli_stmt_affected_rows($stmt);
}

// CRUD Tipe Perbaikan
function getAllTipePerbaikan() {
    global $conn;
    $result = mysqli_query($conn, "SELECT * FROM tipeperbaikan ORDER BY id DESC");
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

// In the addTipePerbaikan function:
function addTipePerbaikan($data) {
    global $conn;
    $nama = htmlspecialchars($data['nama']);
    $harga = (int)$data['harga'];
    $icon = null;
    if (isset($_FILES['icon']) && $_FILES['icon']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['icon']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $icon = uniqid('icon_') . '.' . $ext;
            move_uploaded_file($_FILES['icon']['tmp_name'], __DIR__ . "/img/" . $icon);
        }
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO tipeperbaikan (nama, harga, icon) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sis", $nama, $harga, $icon);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_affected_rows($stmt);
}

// In the updateTipePerbaikan function:
function updateTipePerbaikan($id, $data) {
    global $conn;
    $id = (int)$id;
    $nama = htmlspecialchars($data['nama']);
    $harga = (int)$data['harga'];
    $icon = null;
    if (isset($_FILES['icon']) && $_FILES['icon']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['icon']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $icon = uniqid('icon_') . '.' . $ext;
            move_uploaded_file($_FILES['icon']['tmp_name'], __DIR__ . "/img/" . $icon);
        }
    }
    
    if ($icon) {
        $stmt = mysqli_prepare($conn, "UPDATE tipeperbaikan SET nama = ?, harga = ?, icon = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sisi", $nama, $harga, $icon, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE tipeperbaikan SET nama = ?, harga = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $nama, $harga, $id);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_affected_rows($stmt);
}

function deleteTipePerbaikan($id) {
    global $conn;
    $id = (int)$id;
    $stmt = mysqli_prepare($conn, "DELETE FROM tipeperbaikan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_affected_rows($stmt);
}


// Tambah ulasan (rating + review)
function addUlasan($data) {
    global $conn;
    // basic validation and sanitization
    $order_id = isset($data['order_id']) ? (int)$data['order_id'] : 0;
    $pelanggan = isset($data['pelanggan']) ? $data['pelanggan'] : '';
    $teknisi = isset($data['teknisi']) ? $data['teknisi'] : '';
    $rating = isset($data['rating']) ? (int)$data['rating'] : 0;
    $review = isset($data['review']) ? $data['review'] : '';

    if ($order_id <= 0) return 0;
    if ($rating < 1 || $rating > 5) return 0;
    if (mb_strlen($review) > 2000) $review = mb_substr($review, 0, 2000);

    // prepared statement to avoid injection
    $stmt = mysqli_prepare($conn, "INSERT INTO ulasan (order_id, pelanggan, teknisi, rating, review, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    if (!$stmt) return 0;
    mysqli_stmt_bind_param($stmt, 'issis', $order_id, $pelanggan, $teknisi, $rating, $review);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected;
}

function getUlasanByOrder($order_id) {
    global $conn;
    $order_id = (int)$order_id;
    $result = mysqli_query($conn, "SELECT * FROM ulasan WHERE order_id = $order_id LIMIT 1");
    if (!$result) return null;
    return mysqli_fetch_assoc($result);
}

?>