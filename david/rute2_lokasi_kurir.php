<?php
// ====== KONFIG DATABASE ======
$pdo = new PDO("mysql:host=localhost;dbname=db_aco;charset=utf8mb4", "root", "");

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

// ====== AMBIL DATA JSON (JIKA GET=kurir) ======
if (isset($_GET['kurir'])) {
    $kurir_id = $_GET['kurir'] ?? 1;
    $stmt = $pdo->prepare("SELECT lat, lng, updated_at FROM tb_lokasi_kurir WHERE kurir_id=? ORDER BY updated_at DESC LIMIT 1");
    $stmt->execute([$kurir_id]);
    $row = $stmt->fetch();
    header('Content-Type: application/json');
    echo json_encode($row ?: []);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tracking Kurir Realtime</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
  <style>
    #map { height: 500px; margin-top: 10px; }
  </style>
</head>
<body>
  <h2>🚚 Tracking Kurir Realtime</h2>

  <!-- Form manual input -->
  <form method="post" style="margin-bottom:10px;">
    <input type="hidden" name="kurir_id" value="1">
    Lat: <input type="text" name="lat">
    Lng: <input type="text" name="lng">
    <button type="submit">Update Manual</button>
  </form>

  <!-- Tombol update GPS -->
  <button onclick="updateLocation()">📡 Kirim Lokasi via GPS</button>

  <div id="map"></div>

  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <script>
    // ====== MAP LEAFLET ======
    const map = L.map('map').setView([-6.2, 106.8], 12); // default Jakarta
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let kurirMarker = null;

    // ====== FUNGSI UPDATE POSISI DARI SERVER ======
    function fetchKurirLocation() {
        fetch("<?=$_SERVER['PHP_SELF']?>?kurir=1")
          .then(res => res.json())
          .then(data => {
              if (data && data.lat && data.lng) {
                  const lat = parseFloat(data.lat);
                  const lng = parseFloat(data.lng);

                  if (!kurirMarker) {
                      kurirMarker = L.marker([lat, lng], {
                          icon: L.icon({
                              iconUrl: "https://cdn-icons-png.flaticon.com/512/1995/1995525.png",
                              iconSize: [32, 32]
                          })
                      }).addTo(map).bindPopup("📦 Kurir");
                      map.setView([lat, lng], 14);
                  } else {
                      kurirMarker.setLatLng([lat, lng]);
                  }
              }
          });
    }
    setInterval(fetchKurirLocation, 5000);
    fetchKurirLocation();

    // ====== FUNGSI KIRIM POSISI GPS ======
    function updateLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                let lat = pos.coords.latitude;
                let lng = pos.coords.longitude;

                fetch("<?=$_SERVER['PHP_SELF']?>", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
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
