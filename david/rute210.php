<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// ---- Konfigurasi ----
$dbDsn = "mysql:host=localhost;dbname=db_aco;charset=utf8mb4";
$dbUser = "root";
$dbPass = "";
$ORS_API_KEY = "eyJvcmciOiI1YjNjZTM1OTc4NTExMTAwMDFjZjYyNDgiLCJpZCI6IjY2MDEwMmQ3YjQzMjRmMGM5MTAwODdkYjQyODE2MTUxIiwiaCI6Im11cm11cjY0In0="; // ganti dengan API key ORS

try {
    $pdo = new PDO($dbDsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    die("Koneksi DB gagal: " . htmlspecialchars((string)$e->getMessage()));
}

// === Endpoint tracking kurir ===
if (isset($_GET['kurir'])) {
    $kurir_id = $_GET['kurir'] ?? 1;
    $stmt = $pdo->prepare("SELECT lat, lng, updated_at FROM tb_lokasi_kurir WHERE kurir_id=? ORDER BY updated_at DESC LIMIT 1");
    $stmt->execute([$kurir_id]);
    $row = $stmt->fetch();
    header('Content-Type: application/json');
    echo json_encode($row ?: []);
    exit;
}

// ====== SIMPAN LOKASI (JIKA POST) ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kurir_id = $_POST['kurir_id'] ?? 1;
    $lat = $_POST['lat'] ?? null;
    $lng = $_POST['lng'] ?? null;

    if ($lat && $lng) {
        // insert/update lokasi
        $stmt = $pdo->prepare("
            INSERT INTO tb_lokasi_kurir (kurir_id, lat, lng, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng), updated_at=NOW()
        ");
        $stmt->execute([$kurir_id, $lat, $lng]);
        echo "OK";
        exit;
    }
}

// === Ambil data rute terakhir dari DB ===
$stmt = $pdo->query("SELECT data FROM tb_rute_json ORDER BY created_at DESC LIMIT 1");
$row = $stmt->fetch();
if (!$row) {
    die("❌ Tidak ada data rute di database (tb_rute_json kosong).");
}

$data = json_decode($row['data'], true);
if (!$data || !isset($data['alternatives'])) {
    die("❌ Format JSON pada tb_rute_json tidak valid atau tidak ada field 'alternatives'.");
}

// Ambil semua waypoint dari JSON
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

// === Lokasi dipilih user ===
$selectedPoints = $_POST['selected'] ?? [];

// batasi hanya 10 titik
if (count($selectedPoints) > 10) {
    $selectedPoints = array_slice($selectedPoints, 0, 10);
}

// siapkan koordinat
$coords = [];
$waypointsSelected = [];
foreach ($selectedPoints as $key) {
    if (!isset($waypoints[$key])) continue;
    list($lat, $lng) = explode(',', $key);
    $coords[] = [(float)$lng, (float)$lat];
    $waypointsSelected[$key] = $waypoints[$key];
}

// === fungsi ambil rute dari ORS ===
function getRouteFromORS($coords, $apiKey, $withAlternatives = false)
{
    $url = "https://api.openrouteservice.org/v2/directions/driving-car/geojson";
    $payload = ["coordinates" => $coords];

    if ($withAlternatives) {
        $payload["alternative_routes"] = [
            "share_factor" => 0.6,
            "target_count" => 3
        ];
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $apiKey"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode($response, true);
    if ($httpCode !== 200) {
        return ["error" => true, "message" => "ORS error $httpCode: " . ($json['error']['message'] ?? $response)];
    }
    return $json;
}

// === Ambil rute per segmen (dengan alternatif) ===
$allRoutes = [];
if (count($coords) >= 2) {
    for ($i = 0; $i < count($coords) - 1; $i++) {
        $segmentCoords = [$coords[$i], $coords[$i + 1]];
        $route = getRouteFromORS($segmentCoords, $ORS_API_KEY, true);
        $allRoutes[] = $route;
    }
}

// === siapkan data untuk JS ===
$waypoints_json = json_encode($waypointsSelected);
$allRoutes_json = json_encode($allRoutes);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Filter Lokasi & Multi Rute</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 16px;
        }

        #map {
            height: 70vh;
            border: 1px solid #ccc;
            margin-top: 16px;
        }

        .lokasi-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ddd;
            padding: 8px;
        }

        #info {
            margin-top: 16px;
            padding: 10px;
            border: 1px solid #ccc;
            background: #fafafa;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <h2>🚚 Pilih Lokasi (maksimal 10)</h2>

    <form method="post">
        <div class="lokasi-list">
            <?php foreach ($waypoints as $key => $name): ?>
                <label>
                    <input type="checkbox" name="selected[]" value="<?= $key ?>"
                        <?= in_array($key, $selectedPoints) ? 'checked' : '' ?>>
                    <?= htmlspecialchars($name) ?>
                </label><br>
            <?php endforeach; ?>
        </div>
        <button type="submit">Tampilkan Rute</button>
        <button onclick="updateLocation()">📡 Kirim Lokasi via GPS</button>
    </form>

    <div id="map"></div>
    <div id="info"><b>Detail Rute:</b><br></div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        const waypoints = <?= $waypoints_json ?>;
        const allRoutes = <?= $allRoutes_json ?>;

        const map = L.map('map').setView([5.2, 97.16], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // marker untuk lokasi yang dipilih
        Object.entries(waypoints).forEach(([key, name], idx) => {
            const [lat, lng] = key.split(",").map(Number);
            L.marker([lat, lng]).addTo(map).bindPopup("Lokasi " + (idx + 1) + ": " + name);
        });

        const colors = ["blue", "green", "purple", "orange", "red"];
        let firstBounds = null;

        allRoutes.forEach((segment, segIdx) => {
            if (!segment || !segment.features) return;

            segment.features.forEach((feature, idx) => {
                const color = colors[idx % colors.length];
                const routeLayer = L.geoJSON(feature, {
                    style: {
                        color: color,
                        weight: idx === 0 ? 5 : 3,
                        dashArray: idx === 0 ? null : "6,6",
                        opacity: 0.85
                    }
                }).addTo(map);

                if (!firstBounds) {
                    firstBounds = routeLayer.getBounds();
                    map.fitBounds(firstBounds);
                }

                if (feature.properties && feature.properties.summary) {
                    const props = feature.properties.summary;
                    const jarak = (props.distance / 1000).toFixed(2) + " km";
                    const durasi = (props.duration / 60).toFixed(1) + " menit";

                    document.getElementById("info").innerHTML += `
                        <p>
                            <b>Segmen ${segIdx+1} - Rute ${idx+1} ${idx===0?"(Utama)":"(Alternatif)"}</b><br>
                            🚗 ${jarak}, ⏱️ ${durasi}
                        </p>
                    `;
                }
            });
        });
        let kurirMarker = null;

        // fungsi ambil posisi kurir
        function fetchKurir() {
            fetch("<?= $_SERVER['PHP_SELF'] ?>?kurir=1")
                .then(r => r.json())
                .then(d => {
                    if (d.lat && d.lng) {
                        const lat = parseFloat(d.lat),
                            lng = parseFloat(d.lng);
                        if (!kurirMarker) {
                            kurirMarker = L.marker([lat, lng], {
                                icon: L.icon({
                                    iconUrl: "https://cdn-icons-png.flaticon.com/512/1995/1995525.png",
                                    iconSize: [32, 32]
                                })
                            }).addTo(map).bindPopup("Kurir 🚚");
                        } else {
                            kurirMarker.setLatLng([lat, lng]);
                        }
                    }
                });
        }
        setInterval(fetchKurir, 5000);
        fetchKurir();

        // ====== FUNGSI KIRIM POSISI GPS ======
        function updateLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(pos) {
                    let lat = pos.coords.latitude;
                    let lng = pos.coords.longitude;

                    fetch("<?= $_SERVER['PHP_SELF'] ?>", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "kurir_id=1&lat=" + lat + "&lng=" + lng
                    }).then(res => res.text()).then(txt => {
                        alert("Lokasi dikirim: " + txt);
                    });
                });
            } else {
                alert("Browser tidak mendukung GPS");
            }
        }
    </script>
</body>

</html>