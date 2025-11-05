<?php
// ✅ JALANKAN PYTHON SCRIPT UNTUK GENERATE output_rute.json
$pythonPath = "d:/laragon/bin/python/python-3.10/python.exe"; // ← Ganti sesuai path Python-mu
$scriptPath = __DIR__ . "/aco_cli.py"; // File Python kamu (di folder yang sama dengan aco.php)

$command = escapeshellcmd("\"$pythonPath\" \"$scriptPath\"");
$output = shell_exec($command);

// ✅ CEK JIKA PYTHON GAGAL
if (!$output) {
    $error = "❌ Gagal menjalankan aco_cli.py. Periksa path Python atau isi script-nya.";
}

// ✅ AMBIL HASIL JSON DARI FILE
$jsonPath = __DIR__ . "/output_rute.json";

if (!file_exists($jsonPath)) {
    $error = "❌ FILE output_rute.json TIDAK DITEMUKAN di: " . $jsonPath;
} else {
    $content = file_get_contents($jsonPath);
    if (empty($content)) {
        $error = "❌ FILE output_rute.json ADA, tapi KOSONG";
    } else {
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = "❌ JSON INVALID: " . json_last_error_msg();
        } else {
            $rute = $data["rute"] ?? null;
            $best = $data["ringkasan"] ?? null;
        }
    }
}

// ✅ Fungsi bantu cari nama lokasi dari lat/lng
function findLocationName($lat, $lng, $waypoints) {
    foreach ($waypoints as $wp) {
        if (abs($wp["lat"] - $lat) < 0.0001 && abs($wp["lng"] - $lng) < 0.0001) {
            return $wp["nama"] ?? "{$lat}, {$lng}";
        }
    }
    return "{$lat}, {$lng}";
}
?>


<div class="col-lg-9 mt-2">
    <div class="card">
        <div class="card-header bg-success text-white">
            Algoritma ACO (Ant Colony Optimization)
        </div>
        <div class="card-body">

        <?php if (isset($rute) && isset($best)): ?>
            <!-- ✅ RINGKASAN -->
            <h5 class="card-title mb-2">
                Rute Terbaik dari <strong><?= htmlspecialchars($best["alamat_awal"]) ?></strong> ke 
                <strong><?= htmlspecialchars($best["alamat_tujuan"]) ?></strong>
            </h5>
            <p><strong>Total Jarak:</strong> <?= number_format($best["jarak"], 2) ?> km |
               <strong>Estimasi Waktu:</strong> <?= number_format($best["waktu"], 2) ?> menit
            </p>

            <!-- ✅ TABEL RUTE -->
            <div class="table-responsive mb-3">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark text-center">
                        <tr>
                            <th>No</th>
                            <th>Dari</th>
                            <th>Ke</th>
                            <th>Jarak (km)</th>
                            <th>Waktu Tempuh (menit)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rute["polyline"] as $index => $segment): ?>
                            <?php
                            $fromLat = $segment["from"]["lat"];
                            $fromLng = $segment["from"]["lng"];
                            $toLat = $segment["to"]["lat"];
                            $toLng = $segment["to"]["lng"];
                            $distance = $segment["distance_km"];
                            $duration = $segment["duration_min"];
                            $fromName = findLocationName($fromLat, $fromLng, $rute["waypoints"]);
                            $toName = findLocationName($toLat, $toLng, $rute["waypoints"]);
                            ?>
                            <tr>
                                <td class="text-center"><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($fromName) ?></td>
                                <td><?= htmlspecialchars($toName) ?></td>
                                <td class="text-end"><?= number_format($distance, 2) ?></td>
                                <td class="text-end"><?= number_format($duration, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary">
                        <tr>
                            <th colspan="3" class="text-end">Total</th>
                            <th class="text-end"><?= number_format($rute["total_distance_km"], 2) ?> km</th>
                            <th class="text-end"><?= number_format($rute["total_duration_min"], 2) ?> menit</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

        <?php else: ?>
            <div class="alert alert-danger mt-3">
                <?= $error ?? "❌ Data rute tidak ditemukan, kosong, atau format JSON tidak valid." ?>
            </div>
        <?php endif; ?>
        </div>
    </div>
</div>
