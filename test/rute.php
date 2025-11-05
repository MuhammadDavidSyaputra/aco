<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Informasi GIS</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        #map {
            height: 500px;
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar {
            height: 500px;
            overflow-y: auto;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .location-item {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .location-item:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }
        
        .header-gradient {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
        }
        
        .btn-custom {
            border-radius: 25px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .info-panel {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .stats-card {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-gradient">
        <div class="container">
            <div class="text-center">
                <h1><i class="fas fa-map-marked-alt me-3"></i>Sistem Informasi GIS</h1>
                <p class="lead mb-0">Manajemen Data Geografis dengan Leaflet & PHP</p>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Info Panel -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="info-panel">
                    <h5><i class="fas fa-info-circle me-2 text-primary"></i>Informasi Sistem</h5>
                    <p class="mb-0">Klik pada peta untuk menambah lokasi baru, atau gunakan daftar lokasi di sebelah kanan untuk navigasi.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <h3 id="totalLocations">0</h3>
                    <p class="mb-0"><i class="fas fa-map-pin me-1"></i>Total Lokasi</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Map Column -->
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4><i class="fas fa-globe me-2"></i>Peta Interaktif</h4>
                    <button class="btn btn-success btn-custom" data-bs-toggle="modal" data-bs-target="#addLocationModal">
                        <i class="fas fa-plus me-2"></i>Tambah Lokasi
                    </button>
                </div>
                <div id="map"></div>
                
                <!-- Map Controls -->
                <div class="mt-3">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary btn-custom" onclick="centerMap()">
                            <i class="fas fa-crosshairs me-1"></i>Pusat Peta
                        </button>
                        <button type="button" class="btn btn-outline-info btn-custom" onclick="getCurrentLocation()">
                            <i class="fas fa-location-arrow me-1"></i>Lokasi Saya
                        </button>
                        <button type="button" class="btn btn-outline-success btn-custom" onclick="showAllLocations()">
                            <i class="fas fa-eye me-1"></i>Tampilkan Semua
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sidebar">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-list me-2"></i>Daftar Lokasi</h5>
                        <button class="btn btn-sm btn-outline-primary" onclick="loadLocations()">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                    <hr>
                    
                    <!-- Search -->
                    <div class="mb-3">
                        <input type="text" class="form-control" id="searchBox" placeholder="Cari lokasi..." onkeyup="filterLocations()">
                    </div>
                    
                    <div id="locationsList">
                        <!-- Locations will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Location Modal -->
    <div class="modal fade" id="addLocationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-map-pin me-2"></i>Tambah Lokasi Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addLocationForm">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-tag me-1"></i>Nama Lokasi</label>
                            <input type="text" class="form-control" id="locationName" required placeholder="Masukkan nama lokasi">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-align-left me-1"></i>Deskripsi</label>
                            <textarea class="form-control" id="locationDescription" rows="3" placeholder="Masukkan deskripsi lokasi (opsional)"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-map-marker-alt me-1"></i>Latitude</label>
                                <input type="number" class="form-control" id="locationLat" step="any" required readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-map-marker-alt me-1"></i>Longitude</label>
                                <input type="number" class="form-control" id="locationLng" step="any" required readonly>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>Klik pada peta untuk menentukan koordinat lokasi
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" onclick="saveLocation()">
                        <i class="fas fa-save me-1"></i>Simpan Lokasi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Location Modal -->
    <div class="modal fade" id="editLocationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Lokasi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editLocationForm">
                        <input type="hidden" id="editLocationId">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-tag me-1"></i>Nama Lokasi</label>
                            <input type="text" class="form-control" id="editLocationName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-align-left me-1"></i>Deskripsi</label>
                            <textarea class="form-control" id="editLocationDescription" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" onclick="updateLocation()">
                        <i class="fas fa-save me-1"></i>Update Lokasi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Initialize map
        let map = L.map('map').setView([-6.2088, 106.8456], 10); // Jakarta coordinates
        let markers = [];
        let tempMarker = null;
        let allLocations = [];

        // Add tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Custom marker icon
        const customIcon = L.divIcon({
            html: '<i class="fas fa-map-marker-alt" style="color: #dc3545; font-size: 24px;"></i>',
            iconSize: [20, 20],
            className: 'custom-div-icon'
        });

        // Map click event for adding new location
        map.on('click', function(e) {
            if (document.getElementById('addLocationModal').classList.contains('show')) {
                document.getElementById('locationLat').value = e.latlng.lat.toFixed(6);
                document.getElementById('locationLng').value = e.latlng.lng.toFixed(6);
                
                // Remove previous temp marker
                if (tempMarker) {
                    map.removeLayer(tempMarker);
                }
                
                // Add temporary marker
                tempMarker = L.marker([e.latlng.lat, e.latlng.lng], {icon: customIcon}).addTo(map)
                    .bindPopup('📍 Lokasi Baru')
                    .openPopup();
            }
        });

        // Load locations from database
        function loadLocations() {
            fetch('?action=get_locations')
                .then(response => response.json())
                .then(data => {
                    allLocations = data;
                    
                    // Clear existing markers
                    markers.forEach(marker => map.removeLayer(marker));
                    markers = [];
                    
                    // Add markers to map
                    data.forEach(location => {
                        const marker = L.marker([location.latitude, location.longitude], {icon: customIcon}).addTo(map);
                        
                        const popupContent = `
                            <div class="popup-content">
                                <h6><i class="fas fa-map-pin me-1"></i>${location.name}</h6>
                                <p class="mb-2">${location.description || 'Tidak ada deskripsi'}</p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    ${new Date(location.created_at).toLocaleDateString('id-ID')}
                                </small>
                                <div class="mt-2">
                                    <button class="btn btn-sm btn-primary me-1" onclick="editLocation(${location.id})">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLocation(${location.id})">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </div>
                            </div>
                        `;
                        
                        marker.bindPopup(popupContent);
                        markers.push(marker);
                    });
                    
                    // Update sidebar and stats
                    updateLocationsList(data);
                    updateStats(data.length);
                })
                .catch(error => {
                    console.error('Error loading locations:', error);
                    alert('Gagal memuat data lokasi!');
                });
        }

        // Update locations list in sidebar
        function updateLocationsList(locations) {
            const container = document.getElementById('locationsList');
            
            if (locations.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-map-marker-alt fa-3x mb-3" style="opacity: 0.3;"></i>
                        <h6>Belum ada lokasi</h6>
                        <p class="small">Klik tombol "Tambah Lokasi" untuk mulai menambahkan data</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = locations.map(location => {
                const date = new Date(location.created_at).toLocaleDateString('id-ID');
                return `
                    <div class="location-item" onclick="focusLocation(${location.latitude}, ${location.longitude})">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">
                                    <i class="fas fa-map-pin me-1 text-danger"></i>
                                    ${location.name}
                                </h6>
                                <p class="text-muted small mb-1">${location.description || 'Tidak ada deskripsi'}</p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>${date}
                                </small>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="event.stopPropagation(); editLocation(${location.id})">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a></li>
                                    <li><a class="dropdown-item text-danger" href="#" onclick="event.stopPropagation(); deleteLocation(${location.id})">
                                        <i class="fas fa-trash me-2"></i>Hapus
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Update statistics
        function updateStats(count) {
            document.getElementById('totalLocations').textContent = count;
        }

        // Filter locations based on search
        function filterLocations() {
            const searchText = document.getElementById('searchBox').value.toLowerCase();
            const filteredLocations = allLocations.filter(location => 
                location.name.toLowerCase().includes(searchText) ||
                (location.description && location.description.toLowerCase().includes(searchText))
            );
            updateLocationsList(filteredLocations);
        }

        // Save new location
        function saveLocation() {
            const name = document.getElementById('locationName').value.trim();
            const description = document.getElementById('locationDescription').value.trim();
            const lat = document.getElementById('locationLat').value;
            const lng = document.getElementById('locationLng').value;
            
            if (!name || !lat || !lng) {
                alert('Harap lengkapi nama lokasi dan koordinat!');
                return;
            }
            
            const data = {
                name: name,
                description: description,
                latitude: parseFloat(lat),
                longitude: parseFloat(lng)
            };
            
            fetch('?action=add_location', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('addLocationModal')).hide();
                    
                    // Clear form
                    document.getElementById('addLocationForm').reset();
                    
                    // Remove temp marker
                    if (tempMarker) {
                        map.removeLayer(tempMarker);
                        tempMarker = null;
                    }
                    
                    // Reload locations
                    loadLocations();
                    
                    // Show success message
                    showNotification('Lokasi berhasil ditambahkan!', 'success');
                } else {
                    showNotification('Gagal menambahkan lokasi!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat menyimpan!', 'error');
            });
        }

        // Delete location
        function deleteLocation(id) {
            if (confirm('Apakah Anda yakin ingin menghapus lokasi ini?')) {
                fetch('?action=delete_location', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        loadLocations();
                        showNotification('Lokasi berhasil dihapus!', 'success');
                    } else {
                        showNotification('Gagal menghapus lokasi!', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan!', 'error');
                });
            }
        }

        // Edit location
        function editLocation(id) {
            const location = allLocations.find(loc => loc.id == id);
            if (location) {
                document.getElementById('editLocationId').value = location.id;
                document.getElementById('editLocationName').value = location.name;
                document.getElementById('editLocationDescription').value = location.description || '';
                
                new bootstrap.Modal(document.getElementById('editLocationModal')).show();
            }
        }

        // Update location
        function updateLocation() {
            const id = document.getElementById('editLocationId').value;
            const name = document.getElementById('editLocationName').value.trim();
            const description = document.getElementById('editLocationDescription').value.trim();
            
            if (!name) {
                alert('Nama lokasi tidak boleh kosong!');
                return;
            }
            
            const data = {
                id: parseInt(id),
                name: name,
                description: description
            };
            
            fetch('?action=update_location', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    bootstrap.Modal.getInstance(document.getElementById('editLocationModal')).hide();
                    loadLocations();
                    showNotification('Lokasi berhasil diupdate!', 'success');
                } else {
                    showNotification('Gagal mengupdate lokasi!', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan!', 'error');
            });
        }

        // Focus on location
        function focusLocation(lat, lng) {
            map.setView([lat, lng], 15);
            // Find and open popup for this location
            markers.forEach(marker => {
                if (marker.getLatLng().lat === lat && marker.getLatLng().lng === lng) {
                    marker.openPopup();
                }
            });
        }

        // Center map
        function centerMap() {
            map.setView([-6.2088, 106.8456], 10);
        }

        // Get current location
        function getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    map.setView([lat, lng], 15);
                    
                    L.marker([lat, lng], {
                        icon: L.divIcon({
                            html: '<i class="fas fa-user-circle" style="color: #28a745; font-size: 24px;"></i>',
                            iconSize: [20, 20],
                            className: 'custom-div-icon'
                        })
                    }).addTo(map)
                        .bindPopup('📍 Lokasi Anda Saat Ini')
                        .openPopup();
                }, function(error) {
                    showNotification('Gagal mendapatkan lokasi Anda!', 'error');
                });
            } else {
                showNotification('Geolocation tidak didukung oleh browser ini!', 'error');
            }
        }

        // Show all locations on map
        function showAllLocations() {
            if (markers.length > 0) {
                const group = new L.featureGroup(markers);
                map.fitBounds(group.getBounds().pad(0.1));
            } else {
                showNotification('Tidak ada lokasi untuk ditampilkan!', 'info');
            }
        }

        // Show notification
        function showNotification(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 
                              type === 'error' ? 'alert-danger' : 'alert-info';
            
            const notification = document.createElement('div');
            notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }

        // Modal events
        document.getElementById('addLocationModal').addEventListener('hidden.bs.modal', function() {
            if (tempMarker) {
                map.removeLayer(tempMarker);
                tempMarker = null;
            }
            document.getElementById('addLocationForm').reset();
        });

        // Load locations on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadLocations();
        });
    </script>
</body>
</html>