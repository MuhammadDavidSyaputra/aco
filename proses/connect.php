<?php 
    $conn = mysqli_connect("localhost", "root", "", "db_aco");

    if (!$conn) {
        // Jika koneksi gagal, tampilkan pesan
        die("Gagal koneksi: " . mysqli_connect_error());
    }

    // Jika koneksi berhasil, jangan lakukan apa-apa
?>
