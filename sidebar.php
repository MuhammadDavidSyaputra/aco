<div class="col-lg-3">
    <nav class="navbar navbar-expand-lg bg-body-tertiary rounded border mt-2">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel" style="width: 250px">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="offcanvasNavbarLabel">Offcanvas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav nav-pills flex-column justify-content-end flex-grow-1">
                        <li class="nav-item">
                            <a class="nav-link ps-2 <?php echo ((isset($_GET['x'])&& $_GET['x']=='home')|| !isset($_GET['x'])) ? 'bg-success active link-light'  : 'link-dark' ;?>"aria-current="page" href= "home"><i class="bi bi-house-door"></i> Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ps-2 <?php echo (isset($_GET['x'])&& $_GET['x']=='operator') ? 'bg-success active link-light'  : 'link-dark' ;?>" href="operator"><i class="bi bi-pc-display-horizontal"></i> Operator</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ps-2 <?php echo (isset($_GET['x'])&& $_GET['x']=='kurir') ? 'bg-success active link-light'  : 'link-dark' ;?>" href="kurir"><i class="bi bi-bicycle"></i> Kurir</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ps-2 <?php echo (isset($_GET['x'])&& $_GET['x']=='barang') ? 'bg-success active link-light'  : 'link-dark' ;?>" href="barang"><i class="bi bi-box"></i> Barang</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
</div>