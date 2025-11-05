<?php
include "connect.php";

// Ambil semua lokasi pengiriman dari database
$data_lokasi = [];
$query = mysqli_query($conn, "SELECT nama_lokasi FROM lokasi_pengiriman");

while ($row = mysqli_fetch_assoc($query)) {
    $data_lokasi[] = $row['nama_lokasi'];
}

// Simpan ke file input_lokasi.json (pastikan Python bisa mengaksesnya)
file_put_contents("input_lokasi.json", json_encode($data_lokasi, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

// Jalankan Python script ACO
$output = null;
$return_var = null;
exec("python3 aco_script.py", $output, $return_var);

if ($return_var === 0) {
    echo "✅ Data lokasi berhasil dikirim dan diproses oleh Python.";
} else {
    echo "❌ Terjadi kesalahan saat menjalankan Python. Output:\n";
    echo implode("\n", $output);
}
?>
