<?php  
include "connect.php";

$id = (isset($_POST['id'])) ? htmlentities($_POST['id']) : "";
$message = ""; // Tambahkan inisialisasi awal

if (!empty($_POST['submit_barang_validate'])) {
    $query = mysqli_query($conn, "DELETE FROM tb_barang WHERE id= '$id'");
    
    if ($query) {
        $message = '<script>alert("Data berhasil hapus"); window.location="../barang";</script>';
    } else {
        $message = '<script>alert("Data gagal hapus");</script>';
    }
}

echo $message;
?>
