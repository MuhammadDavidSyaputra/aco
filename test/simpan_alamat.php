<?php
$alamat = $_POST['alamat'];
$lat = $_POST['lat'];
$lng = $_POST['lng'];
$kondisi = $_POST['kondisi'] ?? 'lancar';

$conn = new mysqli("localhost", "root", "", "db_aco");
$conn->query("INSERT INTO tb_pengiriman (alamat, latitude, longitude, kondisi_jalan)
              VALUES ('$alamat', '$lat', '$lng', '$kondisi')");

// Jalankan script Python ACO
exec("python D:/laragon/www/aco/aco_cli.py");

echo json_encode(["status" => "ok"]);
?>
