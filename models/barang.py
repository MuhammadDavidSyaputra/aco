import mysql.connector
import random

# ================== KONEKSI DATABASE ==================
conn = mysql.connector.connect(
    host="localhost",      # ganti sesuai host DB
    user="root",           # ganti user DB
    password="",           # isi password DB
    database="db_aco"      # ganti nama database
)
cursor = conn.cursor()

# ================== DATA BARANG ==================
barang_list = [
    ("TV LED 55 inch", 1),
    ("Kulkas 2 pintu", 1),
    ("Mesin Cuci Front Loading", 1),
    ("Sofa Ruang Tamu 3 Dudukan", 1),
    ("Lemari Pakaian Kayu", 1),
    ("Meja Makan Kayu Jati", 1),
    ("Kasur King Size", 1),
    ("Motor Listrik Mini", 1),
    ("Dispenser Galon Bawah", 1),
    ("Rak Besi Serbaguna", 1),
    ("TV LED 32 inch", 2),
    ("Kulkas 1 pintu", 2),
    ("Mesin Cuci Twin Tub", 2),
    ("Sofa 2 Dudukan", 2),
    ("Lemari Plastik 4 Susun", 2),
    ("Meja Belajar Lipat", 2),
    ("Kasur Single", 2),
    ("Sepeda Gunung", 2),
    ("Kipas Angin Berdiri", 2),
    ("Kompor Gas 2 Tungku", 2),
    ("Blender", 3),
    ("Rice Cooker", 3),
    ("Setrika Listrik", 3),
    ("Magic Com Mini", 3),
    ("Toaster", 3),
    ("Mixer", 3),
    ("Handphone Android", 3),
    ("Tablet 10 inch", 3),
    ("Kamera Digital", 3),
    ("Headset Bluetooth", 3),
    ("Laptop 14 inch", 2),
    ("Printer Inkjet", 2),
    ("Speaker Aktif", 2),
    ("Oven Listrik", 2),
    ("Kursi Kantor Putar", 2),
    ("Lemari Arsip Besi", 1),
    ("Meja Kantor Kayu", 1),
    ("AC Split 1 PK", 1),
    ("TV Box Android", 3),
    ("Powerbank 20.000 mAh", 3),
    ("Smartwatch", 3),
    ("Router WiFi", 3),
    ("Harddisk Eksternal 1TB", 3),
    ("Drone Kamera", 3),
    ("Microwave", 2),
    ("Dispenser Mini", 2),
    ("Sepeda Anak", 2),
    ("Mesin Jahit Portabel", 2),
    ("Speaker Bluetooth Mini", 3),
    ("Vacuum Cleaner Mini", 3),
]

# ================== DATA KURIR ==================
kurir_list = [
    ("Ihsan", "081111111111"),
    ("Mansur", "082222222222"),
    ("Fikar", "083333333333"),
    ("Ali", "084444444444"),
]

# ================== DATA ALAMAT (acak di Lhokseumawe) ==================
alamat_list = [
    "Jl. Merdeka, Lhokseumawe",
    "Jl. Darussalam, Lhokseumawe",
    "Jl. Samudera, Lhokseumawe",
    "Jl. Teuku Umar, Lhokseumawe",
    "Jl. Cunda, Lhokseumawe",
    "Jl. Panglateh, Lhokseumawe",
    "Jl. Mon Geudong, Lhokseumawe",
    "Jl. Blang Panyang, Lhokseumawe",
    "Jl. Simpang Empat, Lhokseumawe",
    "Jl. Lancang Garam, Lhokseumawe",
]

# ================== INSERT ==================
sql = "INSERT INTO tb_barang (nama, kurir, jenis, nohp, alamat) VALUES (%s, %s, %s, %s, %s)"
data_insert = []

for nama_barang, jenis in barang_list:
    kurir, nohp = random.choice(kurir_list)   # pilih kurir random
    alamat = random.choice(alamat_list)       # pilih alamat random
    data_insert.append((nama_barang, kurir, jenis, nohp, alamat))

cursor.executemany(sql, data_insert)
conn.commit()

print(f"{cursor.rowcount} data barang berhasil ditambahkan!")

cursor.close()
conn.close()
