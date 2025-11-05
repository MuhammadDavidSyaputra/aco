<?php
// Koneksi database
$koneksi = new mysqli("localhost", "root", "", "db_aco");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$msg = "";

// Jika tombol ditekan → jalankan Python
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hitung_aco'])) {
    $output = shell_exec("python rute2.py 2>&1");
    $msg = "Proses Python selesai. Output:<br><pre>$output</pre>";
}

// Ambil data terbaru dari tb_rute_json
$result = $koneksi->query("SELECT * FROM tb_rute_json ORDER BY id DESC LIMIT 1");
$data = $result->fetch_assoc();
$rute = [];
if ($data) {
    $rute = json_decode($data['data'], true);
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Jalankan ACO</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }

        button {
            padding: 10px 15px;
            background: #2a8;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #185;
        }

        table {
            border-collapse: collapse;
            margin-top: 20px;
            width: 100%;
        }

        table,
        th,
        td {
            border: 1px solid #ccc;
        }

        th,
        td {
            padding: 8px;
            text-align: left;
        }
    </style>
</head>

<body>
    <h2>Jalankan Algoritma ACO (Python)</h2>

    <form method="post">
        <button type="submit" name="hitung_aco">🚀 Jalankan Python ACO</button>
    </form>

    <?php if ($msg): ?>
        <div style="margin-top:15px; padding:10px; background:#efe; border:1px solid #9c9;">
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($rute['alternatives'])): ?>
        <h3>Hasil Rute dari Database (tb_rute_json)</h3>
        <table>
            <tr>
                <th>No</th>
                <th>Total Jarak (km)</th>
                <th>Estimasi Waktu (menit)</th>
                <th>Jumlah Waypoint</th>
            </tr>
            <?php foreach ($rute['alternatives'] as $i => $alt): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($alt['total_distance_km']) ?></td>
                    <td><?= htmlspecialchars($alt['total_duration_min']) ?></td>
                    <td><?= count($alt['waypoints']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h3>Detail Waypoint Rute Pertama</h3>
        <table>
            <tr>
                <th>Nama</th>
                <th>Lat</th>
                <th>Lng</th>
                <th>Kondisi Jalan</th>
            </tr>
            <?php foreach ($rute['alternatives'][0]['waypoints'] as $wp): ?>
                <tr>
                    <td><?= htmlspecialchars($wp['name']) ?></td>
                    <td><?= $wp['lat'] ?></td>
                    <td><?= $wp['lng'] ?></td>
                    <td><?= htmlspecialchars($wp['kondisi_jalan']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p style="margin-top:20px; color:#c00;">Belum ada data rute. Silakan klik tombol untuk menjalankan Python ACO.</p>
    <?php endif; ?>
</body>

</html>