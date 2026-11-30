<?php
require_once XC_ROOT . '/app/config/settings.php';
require_once XC_ROOT . '/app/config/database.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title class="site-name"><?php echo $site_name." | ".$site_info;?></title>
  <meta content="Descubre, participa y conoce amigos de todas partes! Somos CyberOne, nueva comunidad para tu disfrute, no esperes mas y &uacute;nete ya!" name="description">
  <meta content="CyberOne, chat, comunidad, chat free" name="keywords">

  <!-- Favicon -->
  <link href="<?= xc_url('assets/img/favicon.png') ?>" rel="icon">
  
  <!-- Vendor CSS Files -->
  <link href="<?= xc_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= xc_url('assets/vendor/icofont/icofont.min.css') ?>" rel="stylesheet">
  <link href="<?= xc_url('assets/vendor/boxicons/css/boxicons.min.css') ?>" rel="stylesheet">
  <link href="<?= xc_url('assets/vendor/remixicon/remixicon.css') ?>" rel="stylesheet">
  <link href="<?= xc_url('assets/vendor/venobox/venobox.css') ?>" rel="stylesheet">
  <link href="<?= xc_url('assets/vendor/owl.carousel/assets/owl.carousel.min.css') ?>" rel="stylesheet">
  <link href="<?= xc_url('assets/vendor/aos/aos.css') ?>" rel="stylesheet">

  <!-- Template Main CSS File -->
  <link href="<?= xc_url('assets/css/style.css') ?>" rel="stylesheet">

<script>
/* Base pública del sitio: la inyecta index.php. */
window.XC = { base: <?= json_encode(XC_BASE) ?>, url: function (p) { return this.base + '/' + String(p).replace(/^\/+/, ''); } };
</script>
</head>

<body>

  <!-- ======= Header ======= -->
  <header id="header" class="fixed-top ">
    <div class="container d-flex align-items-center">

      <h1 class="logo mr-auto"><a class="site-name"><i class="bx bx-comment-detail"></i><?php echo $site_name;?></a></h1>
      <!-- logo -->
      <!-- <a href="." class="logo mr-auto"><img src="<?= xc_url('assets/img/favicon.png') ?>" alt="" class="img-fluid"></a>-->

      <nav class="nav-menu d-none d-lg-block">
        <ul>
          <li class="active"><a href=".">Home</a></li>
        </ul>
      </nav><!-- .nav-menu -->

      <a href="home" class="get-started-btn scrollto">Acceder</a>

    </div>
  </header><!-- End Header -->

  <!-- ======= Hero Section ======= -->
  <section id="hero" class="d-flex align-items-center">

    <div class="container">
      <div class="row">
        <div class="col-lg-6 d-flex flex-column justify-content-center pt-4 pt-lg-0 order-2 order-lg-1" data-aos="fade-up" data-aos-delay="200">
          <h1>Tu Comunidad Favorita</h1>
          <h2>No tienes una cuenta! Qué esperas y únete a nuestra comunidad.</h2>
          <div class="d-lg-flex">
            <a href="home" class="btn-get-started scrollto">Crear Cuenta >></a>
            </div>
        </div>
        <div class="col-lg-6 order-1 order-lg-2 hero-img" data-aos="zoom-in" data-aos-delay="200">
          <img src="<?= xc_url('assets/img/landing/hero-img.png') ?>" class="img-fluid animated" alt="">
        </div>
      </div>
    </div>

  </section><!-- End Hero -->
  

  <main id="main">

    <!-- ======= Cliens Section ======= -->
    <section id="rank" class="cliens section-bg">
      <div class="container">
        <div class="row">
        <?php  
            $sql = "SELECT * FROM users WHERE user_thumb!='default.png' ORDER BY user_mess DESC limit 6";
            $query = $conn->prepare($sql);
            $query->execute();   
      while ($data = $query->fetch(PDO::FETCH_ASSOC)) { ?>
		<div class="col-lg-2 col-md-4 col-6 d-flex align-items-center justify-content-center">
            <img src="<?= xc_public('avatars/200/') ?>"<?php echo $data['user_thumb']; ?>" title="Mensajes <?php echo $data['user_mess']; ?>" style="border-radius: 50%;height: 100px;width: 70px;" class="img-fluid" >
          </div>
	   <?php } ?>
        </div>

      </div>
    </section> 
	
	<section id="services" class="services section-bg">
      <div class="container" data-aos="fade-up">

        <div class="section-title">
          <h2>Nosotros</h2>
          <p>Descubre, participa y conoce amigos de todas partes! Somos CyberOne, nueva comunidad para tu disfrute, no esperes mas y &uacute;nete ya!</p>
        </div>

        <div class="row">
          <div class="col-xl-3 col-md-6 d-flex align-items-stretch" data-aos="zoom-in" data-aos-delay="100">
            <div class="icon-box">
              <div class="icon"><i class="bx bx-user-plus"></i></div>
              <h4><a href="">Conoce</a></h4>
              <p>Conoce nuevos amigos de todo el mundo</p>
            </div>
          </div>

          <div class="col-xl-3 col-md-6 d-flex align-items-stretch mt-4 mt-md-0" data-aos="zoom-in" data-aos-delay="200">
            <div class="icon-box">
              <div class="icon"><i class="bx bx-camera"></i></div>
              <h4><a href="">Comparte</a></h4>
              <p>Camparte fotos y audios con tus amigos</p>
            </div>
          </div>

          <div class="col-xl-3 col-md-6 d-flex align-items-stretch mt-4 mt-xl-0" data-aos="zoom-in" data-aos-delay="300">
            <div class="icon-box">
              <div class="icon"><i class="bx bx-group"></i></div>
              <h4><a href="">Paricipa</a></h4>
              <p>Paricipa en debates publicos y expon tus ideas</p>
            </div>
          </div>

          <div class="col-xl-3 col-md-6 d-flex align-items-stretch mt-4 mt-xl-0" data-aos="zoom-in" data-aos-delay="400">
            <div class="icon-box">
              <div class="icon"><i class="bx bx-comment"></i></div>
              <h4><a href="">Mensajeria</a></h4>
              <p>Envia mensajes de forma rapida, simple y segura</p>
            </div>
          </div>

        </div>

      </div>
    </section><!-- End Services Section -->
	
	

       <!-- ======= Team Section ======= 
    <section id="team" style="padding:20px;" class="team section-bg">
      <div class="container" data-aos="fade-up">

        <div class="section-title" data-aos="fade-up">
          <h2>Staff</h2>
          <p>Descubre, participa y conoce amigos de todas partes! Somos CyberOne, nueva comunidad para tu disfrute, no esperes mas y &uacute;nete ya!.</p>
        </div>

        <div class="row">
		<?php
            $sql1 = "SELECT * FROM users WHERE user_nick='_Maxwell_' limit 1";
            $query1 = $conn->prepare($sql1);
            $query1->execute();
            $num = $query1->rowCount();
            if($num>0){
       while ($data1 = $query1->fetch(PDO::FETCH_ASSOC)) { ?>
          <div class="col-lg-6">
            <div class="member d-flex align-items-start" data-aos="zoom-in" data-aos-delay="100">
              <div class=""><img src="<?= xc_public('avatars/200/') ?>"<?php echo $data1['user_thumb']; ?>" class="img-fluid" style="width: 154px;height: 145px;border-radius: 50%;"></div>
              <div class="member-info">
                <h4>Maxwell</h4>
                <span>Webmaster</span>
                <?php if($data1['firma']=="") { ?>
                <p><?php echo $data1['firma'];?></p>
				<? } else { ?>
				<p> Soy parte de esta maravillosa comunidad</p> 
				<?php } ?>
                <div class="social">
                  <a href=""><i class="ri-twitter-fill"></i></a>
                  <a href=""><i class="ri-facebook-fill"></i></a>
                  <a href=""><i class="ri-instagram-fill"></i></a>
                  <a href=""> <i class="ri-linkedin-box-fill"></i> </a>
                </div>
              </div>
            </div>
          </div>
			<?php } } else { ?>
			<?php
            $sql11 = "SELECT * FROM users WHERE user_nick='admin' limit 1";
            $query11 = $conn->prepare($sql11);
            $query11->execute();

       while ($data11 = $query11->fetch(PDO::FETCH_ASSOC)) { ?>
          <div class="col-lg-6">
            <div class="member d-flex align-items-start" data-aos="zoom-in" data-aos-delay="100">
              <div class=""><img src="<?= xc_public('avatars/200/') ?>"<?php echo $data11['user_thumb']; ?>" style="width: 154px;height: 145px;border-radius: 50%;" class="img-fluid"></div>
              <div class="member-info">
                <h4>Admin</h4>
                <span>Webmaster</span>
				<?php if($data11['firma']=="") { ?>
                <p><?php echo $data11['firma'];?></p>
				<? } else { ?>
				<p> Soy parte de esta maravillosa comunidad</p> 
				<?php } ?>
                <div class="social">
                  <a href=""><i class="ri-twitter-fill"></i></a>
                  <a href=""><i class="ri-facebook-fill"></i></a>
                  <a href=""><i class="ri-instagram-fill"></i></a>
                  <a href=""> <i class="ri-linkedin-box-fill"></i> </a>
                </div>
              </div>
            </div>
          </div>
			<?php } } 
            $sql2 = "SELECT * FROM users WHERE user_nick='Yudier' limit 1";
            $query2 = $conn->prepare($sql1);
            $query2->execute();
       while ($data2 = $query1->fetch(PDO::FETCH_ASSOC)) { ?>
          <div class="col-lg-6 mt-4 mt-lg-0">
            <div class="member d-flex align-items-start" data-aos="zoom-in" data-aos-delay="200">
              <div class=""><img src="<?= xc_public('avatars/200/') ?>"<?php echo $data2['user_thumb']; ?>" style="width: 154px;height: 145px;border-radius: 50%;" class="img-fluid"></div>
              <div class="member-info">
                <h4>Yudier</h4>
                <span>Webmaster</span>
                <?php if($data2['firma']=="") { ?>
                <p><?php echo $data2['firma'];?></p>
				<? } else { ?>
				<p> Soy parte de esta maravillosa comunidad</p> 
				<?php } ?>
                <div class="social">
                  <a href=""><i class="ri-twitter-fill"></i></a>
                  <a href=""><i class="ri-facebook-fill"></i></a>
                  <a href=""><i class="ri-instagram-fill"></i></a>
                  <a href=""> <i class="ri-linkedin-box-fill"></i> </a>
                </div>
              </div>
            </div>
          </div>
           <? } 
		    $sql3 = "SELECT * FROM users WHERE user_group=15 ORDER BY user_nick DESC LIMIT 1";
            $query3 = $conn->prepare($sql3);
            $query3->execute();
       while ($data3 = $query3->fetch(PDO::FETCH_ASSOC)) { ?>
          <div class="col-lg-6 mt-4">
            <div class="member d-flex align-items-start" data-aos="zoom-in" data-aos-delay="300">
              <div class=""><img src="<?= xc_public('avatars/200/') ?>"<?php echo $data3['user_thumb']; ?>" style="width: 154px;height: 145px;border-radius: 50%;" class="img-fluid"></div>
              <div class="member-info">
                <h4><?php echo $data3['user_nick'];?></h4>
                <span>Administrador</span>
                <?php if($data3['firma']=="") { ?>
                <p><?php echo $data3['firma'];?></p>
				<? } else { ?>
				<p> Soy parte de esta maravillosa comunidad</p> 
				<?php } ?>
                <div class="social">
                  <a href=""><i class="ri-twitter-fill"></i></a>
                  <a href=""><i class="ri-facebook-fill"></i></a>
                  <a href=""><i class="ri-instagram-fill"></i></a>
                  <a href=""> <i class="ri-linkedin-box-fill"></i> </a>
                </div>
              </div>
            </div>
          </div>
           <?php } 
		    $fusadm = $data3['user_nick'];
		    $sql4 = "SELECT * FROM users WHERE user_group=15 and user_nick!='$fusadm' ORDER BY user_nick DESC LIMIT 1";
            $query4 = $conn->prepare($sql4);
            $query4->execute();
       while ($data4 = $query4->fetch(PDO::FETCH_ASSOC)) { ?> 
          <div class="col-lg-6 mt-4">
            <div class="member d-flex align-items-start" data-aos="zoom-in" data-aos-delay="400">
              <div class=""><img src="<?= xc_public('avatars/200/') ?>"<?php echo $data4['user_thumb']; ?>" style="width: 154px;height: 145px;border-radius: 50%;" class="img-fluid"></div>
              <div class="member-info">
                 <h4><?php echo $data4['user_nick'];?></h4>
                <span>Administrador s</span>
                <?php if($data4['firma']=="") { ?>
                <p><?php echo $data4['firma'];?></p>
				<? } else { ?>
				<p> Soy parte de esta maravillosa comunidad</p> 
				<?php } ?>
                <div class="social">
                  <a href=""><i class="ri-twitter-fill"></i></a>
                  <a href=""><i class="ri-facebook-fill"></i></a>
                  <a href=""><i class="ri-instagram-fill"></i></a>
                  <a href=""> <i class="ri-linkedin-box-fill"></i> </a>
                </div>
              </div>
            </div>
          </div>
<?php } ?>
        </div>

      </div>
    </section> End Team Section -->
  </main><!-- End #main -->

  <!-- ======= Footer ======= -->
  <footer id="footer">

        <div class="container footer-bottom clearfix">
      <div class="copyright">
        &copy; Copyright <strong><span><?php echo $site_name;?></span></strong>. All Rights Reserved
      </div>
      <div class="credits">
        Powered by <a href="mailto:carlosmaxwell93@gmail.com">CyberOne Project</a>
      </div>
    </div>
  </footer><!-- End Footer -->

  <a href="#" class="back-to-top"><i class="ri-arrow-up-line"></i></a>
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="<?= xc_url('assets/vendor/jquery/jquery.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/jquery.easing/jquery.easing.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/waypoints/jquery.waypoints.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/isotope-layout/isotope.pkgd.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/venobox/venobox.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/owl.carousel/owl.carousel.min.js') ?>"></script>
  <script src="<?= xc_url('assets/vendor/aos/aos.js') ?>"></script>
  
  <!-- Template Main JS File -->
  <script src="<?= xc_url('assets/js/main.js') ?>"></script>

</body>

</html>