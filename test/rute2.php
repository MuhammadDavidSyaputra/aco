<?php
// visualisasi.php

// ---- Konfigurasi ----
$dbDsn = "mysql:host=localhost;dbname=db_aco;charset=utf8mb4";
$dbUser = "root";
$dbPass = "";
$ORS_API_KEY = "eyJvcmciOiI1YjNjZTM1OTc4NTExMTAwMDFjZjYyNDgiLCJpZCI6IjY2MDEwMmQ3YjQzMjRmMGM5MTAwODdkYjQyODE2MTUxIiwiaCI6Im11cm11cjY0In0="; // ganti dengan API key ORS
// ---------------------

try {
    $pdo = new PDO($dbDsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    die("Koneksi DB gagal: " . htmlspecialchars((string)$e->getMessage()));
}

$stmt = $pdo->query("SELECT data FROM tb_rute_json ORDER BY created_at DESC LIMIT 1");
$row = $stmt->fetch();

if (!$row) {
    die("❌ Tidak ada data rute di database (tb_rute_json kosong).");
}

$data = json_decode($row['data'], true);
if (!$data || !isset($data['alternatives'])) {
    die("❌ Format JSON pada tb_rute_json tidak valid atau tidak ada field 'alternatives'.");
}

$waypoints = [];
foreach ($data["alternatives"] as $alt) {
    if (!isset($alt["waypoints"])) continue;
    foreach ($alt["waypoints"] as $wp) {
        if (!isset($wp["lat"], $wp["lng"], $wp["name"])) continue;
        $key = $wp["lat"] . "," . $wp["lng"];
        $waypoints[$key] = $wp["name"] ?: ($wp["lat"] . ", " . $wp["lng"]);
    }
}
if (empty($waypoints)) {
    die("❌ Tidak ditemukan waypoint dalam JSON rute.");
}

function getRouteFromORS($coords, $apiKey)
{
    $url = "https://api.openrouteservice.org/v2/directions/driving-car/geojson";

    $payload = json_encode([
        "coordinates" => $coords,
        "alternative_routes" => ["share_factor" => 0.6, "target_count" => 3]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $apiKey"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $err = curl_error($ch);
        curl_close($ch);
        return ["error" => "cURL error: " . $err];
    }
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode($response, true);
    if ($httpCode !== 200) {
        $msg = isset($json['error']) ? json_encode($json['error']) : "HTTP $httpCode";
        return ["error" => "ORS returned non-200: $msg", "raw" => $json];
    }
    return $json;
}

$routeData = null;
$routeInfo = [];
$selectedStart = null;
$selectedEnd = null;
$namaPenerima = "";
$namaPaket = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start'], $_POST['end'])) {
    $selectedStart = trim((string)$_POST['start']);
    $selectedEnd = trim((string)$_POST['end']);
    $namaPenerima = isset($_POST['nama_penerima']) ? trim((string)$_POST['nama_penerima']) : "";
    $namaPaket = isset($_POST['nama_paket']) ? trim((string)$_POST['nama_paket']) : "";

    if ($selectedStart === $selectedEnd) {
        $routeData = ["error" => "Lokasi awal dan tujuan tidak boleh sama."];
    } else {
        list($sLat, $sLng) = array_map('trim', explode(',', $selectedStart));
        list($eLat, $eLng) = array_map('trim', explode(',', $selectedEnd));

        $coords = [
            [floatval($sLng), floatval($sLat)],
            [floatval($eLng), floatval($eLat)]
        ];

        $routeData = getRouteFromORS($coords, $ORS_API_KEY);

        if (isset($routeData['features']) && is_array($routeData['features'])) {
            foreach ($routeData['features'] as $idx => $feature) {
                $summary = $feature['properties']['summary'] ?? null;
                if ($summary && isset($summary['distance'], $summary['duration'])) {
                    $distKm = $summary['distance'] / 1000.0;
                    $durMin = $summary['duration'] / 60.0;
                    $routeInfo[] = [
                        "rute" => $idx + 1,
                        "distance_km" => round($distKm, 2),
                        "duration_min" => round($durMin, 2)
                    ];
                } else {
                    $routeInfo[] = [
                        "rute" => $idx + 1,
                        "distance_km" => null,
                        "duration_min" => null
                    ];
                }
            }
        }

        $stmt = $pdo->prepare("INSERT INTO tb_kirim (nama_penerima, nama_paket, lokasi_awal, lokasi_tujuan, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$namaPenerima, $namaPaket, $selectedStart, $selectedEnd]);
    }
}

$waypoints_json = json_encode($waypoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$routeData_json = json_encode($routeData ?? null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$routeInfo_json = json_encode($routeInfo);
$selectedStart_js = $selectedStart ? json_encode($selectedStart) : 'null';
$selectedEnd_js = $selectedEnd ? json_encode($selectedEnd) : 'null';
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>Rute Pengiriman Barang — ORS + Leaflet</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 16px;
        }

        .controls {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        select,
        input {
            padding: 6px;
            min-width: 240px;
        }

        button {
            padding: 6px 10px;
            cursor: pointer;
        }

        #map {
            height: 70vh;
            margin-top: 12px;
            border: 1px solid #ccc;
        }

        .info {
            margin-top: 12px;
        }

        .error {
            color: #a00;
            font-weight: bold;
        }

        @media (max-width:600px) {

            select,
            input {
                min-width: 100%
            }
        }
    </style>
</head>

<body>
    <h2>Rute Pengiriman Barang</code></h2>

    <form method="post" class="controls" id="form-route">
        <div>
            <label><strong>Nama Penerima</strong></label><br />
            <input type="text" name="nama_penerima" value="<?= htmlspecialchars((string)$namaPenerima) ?>" required />
        </div>

        <div>
            <label><strong>Nama Paket</strong></label><br />
            <input type="text" name="nama_paket" value="<?= htmlspecialchars((string)$namaPaket) ?>" required />
        </div>

        <div>
            <label><strong>Lokasi Awal</strong></label><br />
            <select name="start" required>
                <option value="">-- pilih lokasi awal --</option>
                <?php foreach ($waypoints as $key => $name): ?>
                    <option value="<?= htmlspecialchars((string)$key) ?>" <?= ($selectedStart && $selectedStart === $key) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label><strong>Lokasi Tujuan</strong></label><br />
            <select name="end" required>
                <option value="">-- pilih lokasi tujuan --</option>
                <?php foreach ($waypoints as $key => $name): ?>
                    <option value="<?= htmlspecialchars((string)$key) ?>" <?= ($selectedEnd && $selectedEnd === $key) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="align-self:flex-end">
            <button type="submit">Tampilkan Rute</button>
        </div>
    </form>

    <div id="map"></div>

    <div class="info">
        <?php if (isset($routeData['error'])): ?>
            <div class="error">Error: <?= htmlspecialchars((string)$routeData['error']) ?></div>
        <?php endif; ?>

        <?php if (!empty($routeInfo)): ?>
            <h3>Detail Rute</h3>
            <ul>
                <?php foreach ($routeInfo as $info): ?>
                    <li>
                        <strong>Rute <?= (int)$info["rute"] ?>:</strong>
                        <?= ($info["distance_km"] !== null) ? htmlspecialchars((string)$info["distance_km"]) . " km" : "jarak: -" ?>,
                        <?= ($info["duration_min"] !== null) ? htmlspecialchars((string)$info["duration_min"]) . " menit" : "durasi: -" ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><strong>Penerima:</strong> <?= htmlspecialchars((string)$namaPenerima) ?></p>
            <p><strong>Paket:</strong> <?= htmlspecialchars((string)$namaPaket) ?></p>
        <?php endif; ?>
    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        const waypoints = <?= $waypoints_json ?>;
        const routeData = <?= $routeData_json ?? 'null' ?>;
        const selectedStart = <?= $selectedStart_js ?>;
        const selectedEnd = <?= $selectedEnd_js ?>;

        const map = L.map('map').setView([5.2, 97.16], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        let markers = [];
        let routeLayers = [];

        function addMarker(lat, lng, label) {
            const m = L.marker([lat, lng]).addTo(map).bindPopup(label);
            markers.push(m);
            return m; 
        }

        function clearLayers() {
            routeLayers.forEach(l => map.removeLayer(l));
            routeLayers = [];
            markers.forEach(m => map.removeLayer(m));
            markers = [];
        }

        if (routeData && routeData.features && routeData.features.length > 0) {
            clearLayers();
            const colors = ["blue", "green", "red", "orange"];
            routeData.features.forEach((feature, idx) => {
                const layer = L.geoJSON(feature, {
                    style: {
                        color: colors[idx % colors.length],
                        weight: 5,
                        opacity: 0.85
                    }
                }).addTo(map).bindPopup("Rute " + (idx + 1));
                routeLayers.push(layer);
            });

            if (selectedStart && selectedEnd) {
                const s = selectedStart.split(',').map(x => parseFloat(x.trim()));
                const e = selectedEnd.split(',').map(x => parseFloat(x.trim()));
                addMarker(s[0], s[1], "Awal: " + (waypoints[selectedStart] || ""));
                addMarker(e[0], e[1], "Tujuan: " + (waypoints[selectedEnd] || ""));
                let groupBounds = null;
                routeLayers.forEach(layer => {
                    const b = layer.getBounds();
                    if (b && b.isValid()) {
                        groupBounds = groupBounds ? groupBounds.extend(b) : b;
                    }
                });
                if (groupBounds) map.fitBounds(groupBounds.pad(0.05));
            }
        }
    </script>
</body>

</html>