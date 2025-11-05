            <?php 
            if(isset($_GET['x'])&& $_GET['x']=='home'){
                $page = "home.php";
                include "main.php";
            }elseif(isset($_GET['x'])&& $_GET['x']=='operator'){
                 $page = "operator.php";
                include "main.php";
            }elseif(isset($_GET['x'])&& $_GET['x']=='kurir'){
                 $page = "kurir.php";
                include "main.php";
            }elseif(isset($_GET['x'])&& $_GET['x']=='barang'){
                 $page = "barang.php";
                include "main.php";
            }elseif(isset($_GET['x'])&& $_GET['x']=='login'){
                include "login.php";
            }elseif(isset($_GET['x'])&& $_GET['x']=='logout'){
                include "proses/proses_logout.php";
            }else{
                $page = "home.php";
                include "main.php";
            }
            ?>