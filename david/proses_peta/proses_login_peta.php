<?php
session_start();

// Koneksi database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_aco";

$conn = new mysqli($host, $user, $pass, $db);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data dari form
$username = $_POST['username'];
$password = $_POST['password'];

// Enkripsi password input dengan md5
$password_md5 = md5($password);

// Query cari user
$sql = "SELECT * FROM tb_kurir_peta WHERE username = ? AND password = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username, $password_md5);
$stmt->execute();
$result = $stmt->get_result();

// Cek user
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();

    // Set session
    $_SESSION['login'] = true;
    $_SESSION['id_kurir'] = $row['id_kurir'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['nama_kurir'] = $row['nama_kurir'];

    // Redirect ke peta
    header("Location: ../rute2.php");
    exit;
} else {
    echo "<script>alert('Username atau Password salah!'); window.location.href='../login.php';</script>";
}

$stmt->close();
$conn->close();
?>
