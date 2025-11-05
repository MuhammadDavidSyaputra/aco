<?php  
include "connect.php";

$id = (isset($_POST['id'])) ? htmlentities($_POST['id']) : "";
$name = (isset($_POST['nama'])) ? htmlentities($_POST['nama']) : "";
$jenis = (isset($_POST['jenis'])) ? htmlentities($_POST['jenis']) : "";
$nohp = (isset($_POST['nohp'])) ? htmlentities($_POST['nohp']) : "";

if (!empty($_POST['submit_kurir_validate'])) {
    $query = mysqli_query($conn, "UPDATE tb_kurir SET nama='$name', jenis='$jenis', nohp='$nohp' WHERE id='$id'");
    
    if ($query) {
        $message = '<script>alert("Data berhasil update"); window.location="../kurir";</script>';
    } else {
        $message = '<script>alert("Data gagal update");</script>';
    }
}
echo $message;
?>
