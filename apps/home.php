<?php
// ==== Cek Login Session ====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

// ============================
// ENDPOINT TRACKING API
// ============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lat'], $_POST['lng']) && !isset($_POST['start'])) {
  $kurir_id = $_POST['kurir_id'] ?? 1;
  $lat = $_POST['lat'];
  $lng = $_POST['lng'];

  $stmt = $pdo->prepare("
        INSERT INTO tb_lokasi_kurir (kurir_id, lat, lng, updated_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng), updated_at=NOW()
    ");
  $stmt->execute([$kurir_id, $lat, $lng]);
  echo "OK";
  exit;
}

if (isset($_GET['kurir'])) {
  $kurir_id = $_GET['kurir'] ?? 1;
  $stmt = $pdo->prepare("SELECT lat, lng, updated_at FROM tb_lokasi_kurir WHERE kurir_id=? ORDER BY updated_at DESC LIMIT 1");
  $stmt->execute([$kurir_id]);
  $row = $stmt->fetch();
  header('Content-Type: application/json');
  echo json_encode($row ?: []);
  exit;
}

// ==============================
// AMBIL DATA RUTE DARI DB
// ==============================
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

// === fungsi ambil rute dari ORS ===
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
  $response = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $json = json_decode($response, true);
  if ($httpCode !== 200) {
    return ["error" => "ORS error: " . ($json['error']['message'] ?? $httpCode)];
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
  $namaPenerima = $_POST['nama_penerima'] ?? "";
  $namaPaket = $_POST['nama_paket'] ?? "";

  if ($selectedStart === $selectedEnd) {
    $routeData = ["error" => "Lokasi awal dan tujuan tidak boleh sama."];
  } else {
    list($sLat, $sLng) = explode(',', $selectedStart);
    list($eLat, $eLng) = explode(',', $selectedEnd);

    $coords = [[(float)$sLng, (float)$sLat], [(float)$eLng, (float)$eLat]];
    $routeData = getRouteFromORS($coords, $ORS_API_KEY);

    if (isset($routeData['features'])) {
      foreach ($routeData['features'] as $idx => $f) {
        $summary = $f['properties']['summary'] ?? null;
        $routeInfo[] = [
          "rute" => $idx + 1,
          "distance_km" => $summary ? round($summary['distance'] / 1000, 2) : null,
          "duration_min" => $summary ? round($summary['duration'] / 60, 2) : null
        ];
      }
    }

    $stmt = $pdo->prepare("INSERT INTO tb_kirim (nama_penerima, nama_paket, lokasi_awal, lokasi_tujuan, created_at) VALUES (?,?,?,?,NOW())");
    $stmt->execute([$namaPenerima, $namaPaket, $selectedStart, $selectedEnd]);
  }
}

// === siapkan data untuk JS ===
$waypoints_json = json_encode($waypoints);
$routeData_json = json_encode($routeData ?? null);
$selectedStart_js = $selectedStart ? json_encode($selectedStart) : 'null';
$selectedEnd_js = $selectedEnd ? json_encode($selectedEnd) : 'null';
?>

<!-- CSS untuk map -->
<style>
  .map-container {
    width: 100%;
    height: 60vh;      
    min-height: 400px; 
    margin-top: 20px;
    border-radius: 10px;
    overflow: hidden;  
  }
  #map {
    width: 100%;
    height: 100%; 
  }
</style>

<div class="col-lg-9 mt-2">
  <div class="card">
    <div class="card-header">Dashboard</div>
    <div class="card-body">

      <form method="post" class="controls">
        <div>
          <label>Nama Penerima</label><br>
          <input type="text" name="nama_penerima" value="<?= htmlspecialchars($namaPenerima) ?>" required>
        </div>
        <div>
          <label>Nama Paket</label><br>
          <input type="text" name="nama_paket" value="<?= htmlspecialchars($namaPaket) ?>" required>
        </div>
        <div>
          <label>Lokasi Awal</label><br>
          <select name="start" required>
            <option value="">-- pilih --</option>
            <?php foreach ($waypoints as $key => $name): ?>
              <option value="<?= $key ?>" <?= ($selectedStart === $key) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Lokasi Tujuan</label><br>
          <select name="end" required>
            <option value="">-- pilih --</option>
            <?php foreach ($waypoints as $key => $name): ?>
              <option value="<?= $key ?>" <?= ($selectedEnd === $key) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="align-self:flex-end">
          <button type="submit">Tampilkan Rute</button>
        </div>
      </form>

      <div class="map-container">
        <div id="map"></div>
      </div>

      <div class="info">
        <?php if (isset($routeData['error'])): ?>
          <div class="error"><?= htmlspecialchars($routeData['error']) ?></div>
        <?php endif; ?>
        <?php if (!empty($routeInfo)): ?>
          <h3>Detail Rute</h3>
          <ul>
            <?php foreach ($routeInfo as $i): ?>
              <li>Rute <?= $i['rute'] ?>: <?= $i['distance_km'] ?> km, <?= $i['duration_min'] ?> menit</li>
            <?php endforeach; ?>
          </ul>
          <p><strong>Penerima:</strong> <?= htmlspecialchars($namaPenerima) ?></p>
          <p><strong>Paket:</strong> <?= htmlspecialchars($namaPaket) ?></p>
        <?php endif; ?>
      </div>

      <h2>🚚 Tracking Kurir Realtime</h2>
      <button onclick="updateLocation()">📡 Kirim Lokasi via GPS</button>

      <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
      <script>
        const waypoints = <?= $waypoints_json ?>;
        const routeData = <?= $routeData_json ?>;
        const selectedStart = <?= $selectedStart_js ?>;
        const selectedEnd = <?= $selectedEnd_js ?>;

        const map = L.map('map').setView([5.2, 97.16], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        let routeLayers = [];
        let kurirMarker = null;
        let bounds = null;

        // Marker start
        if (selectedStart) {
          const [sLat, sLng] = selectedStart.split(",").map(Number);
          const m = L.marker([sLat, sLng], {
            icon: L.icon({
              iconUrl: "https://cdn-icons-png.flaticon.com/512/684/684908.png",
              iconSize: [32, 32]
            })
          }).addTo(map).bindPopup("Lokasi Awal: " + waypoints[selectedStart]);
          bounds = m.getLatLng();
        }

        // Marker end
        if (selectedEnd) {
          const [eLat, eLng] = selectedEnd.split(",").map(Number);
          const m = L.marker([eLat, eLng], {
            icon: L.icon({
              iconUrl: "https://cdn-icons-png.flaticon.com/512/149/149060.png",
              iconSize: [32, 32]
            })
          }).addTo(map).bindPopup("Lokasi Tujuan: " + waypoints[selectedEnd]);
          if (bounds) {
            bounds = L.latLngBounds(bounds, m.getLatLng());
          } else {
            bounds = m.getLatLng();
          }
        }

        // Rute dari ORS
        if (routeData && routeData.features) {
          const colors = ["blue", "green", "red"];
          routeData.features.forEach((f, i) => {
            const l = L.geoJSON(f, {
              style: {
                color: colors[i % 3],
                weight: 5,
                opacity: 0.85
              }
            }).addTo(map);
            routeLayers.push(l);
            if (!bounds) {
              bounds = l.getBounds();
            } else {
              bounds = bounds.extend(l.getBounds());
            }
          });
        }

        if (bounds) {
          map.fitBounds(bounds, { padding: [50, 50] });
        }

        // 👇 fix tile kosong/blue area
        setTimeout(() => {
          map.invalidateSize();
        }, 500);

        // Tracking kurir realtime
        function fetchKurir() {
          fetch("<?= $_SERVER['PHP_SELF'] ?>?kurir=1")
            .then(r => r.json())
            .then(d => {
              if (d.lat && d.lng) {
                const lat = parseFloat(d.lat), lng = parseFloat(d.lng);
                if (!kurirMarker) {
                  kurirMarker = L.marker([lat, lng], {
                    icon: L.icon({
                      iconUrl: "https://cdn-icons-png.flaticon.com/512/1995/1995525.png",
                      iconSize: [32, 32]
                    })
                  }).addTo(map).bindPopup("Kurir");
                } else {
                  kurirMarker.setLatLng([lat, lng]);
                }
              }
            });
        }
        setInterval(fetchKurir, 5000);
        fetchKurir();

        // Kirim lokasi GPS
        function updateLocation() {
          if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(pos => {
              const lat = pos.coords.latitude, lng = pos.coords.longitude;
              fetch("<?= $_SERVER['PHP_SELF'] ?>", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "kurir_id=1&lat=" + lat + "&lng=" + lng
              }).then(r => r.text()).then(t => alert("Lokasi dikirim: " + t));
            });
          } else {
            alert("Browser tidak support GPS");
          }
        }
      </script>
    </div>
  </div>
</div>
