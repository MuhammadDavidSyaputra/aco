<?php  
include "connect.php";

$id = (isset($_POST['id'])) ? htmlentities($_POST['id']) : "";

if (!empty($_POST['submit_kurir_validate'])) {
    $query = mysqli_query($conn, "DELETE FROM tb_kurir WHERE id= '$id'");
    
    if ($query) {
        $message = '<script>alert("Data berhasil hapus"); window.location="../kurir";</script>';
    } else {
        $message = '<script>alert("Data gagal hapus");</script>';
    }
}
echo $message;
?>
