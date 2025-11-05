<?php 
    include "connect.php";
$name = (isset($_POST['nama'])) ? htmlentities($_POST['nama']) : "";
$username = (isset($_POST['username'])) ? htmlentities($_POST['username']) : "";
$nohp = (isset($_POST['nohp'])) ? htmlentities($_POST['nohp']) : "";
$alamat = (isset($_POST['alamat'])) ? htmlentities($_POST['alamat']) : "";
$password = md5('password');

if(!empty($_POST['input_operator_validate'])){
    $query = mysqli_query($conn,"INSERT INTO tb_operator (nama,username,nohp,alamat,password) value ('$name','$username','$nohp','$alamat','$password')");
    if ($query) {
        $message = '<script>alert("Data berhasil dimasukkan")
                    window.location="../operator"</script>
                    </script>';
    } else {
        $message = '<script>alert("Data gagal dimasukkan")</script>';
    }
}echo $message;
?>