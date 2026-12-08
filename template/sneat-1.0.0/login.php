<!DOCTYPE html>
<html
  lang="id"
  class="light-style customizer-hide"
  dir="ltr"
  data-theme="theme-default"
  data-assets-path="<?php echo PATH_TEMPLATE; ?>assets/"
  data-template="vertical-menu-template-free"
>
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title><?php echo htmlspecialchars(strip_tags($title ?? 'Halaman Login')); ?></title>
    <meta name="description" content="" />

    <link rel="icon" type="image/x-icon" href="<?php echo PATH_TEMPLATE; ?>assets/img/favicon/favicon.ico" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?php echo PATH_TEMPLATE; ?>assets/vendor/fonts/boxicons.css" />
    <link rel="stylesheet" href="<?php echo PATH_TEMPLATE; ?>assets/vendor/css/core.css" />
    <link rel="stylesheet" href="<?php echo PATH_TEMPLATE; ?>assets/vendor/css/theme-default.css" />
    <link rel="stylesheet" href="<?php echo PATH_TEMPLATE; ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?php echo PATH_TEMPLATE; ?>assets/vendor/css/pages/page-auth.css" />
    <link rel="stylesheet" href="<?php echo PATH_TEMPLATE; ?>basefw-sneat.css?v=20260518" />
    <script src="<?php echo PATH_TEMPLATE; ?>assets/vendor/js/helpers.js"></script>
    <script src="<?php echo PATH_TEMPLATE; ?>assets/js/config.js"></script>
    <?php if (!empty($captcha_enabled) && ($captcha_type ?? '') === 'recaptcha' && !empty($captcha_site_key)): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>
  </head>

  <body>
    <div class="container-xxl">
      <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner">
          <div class="card">
            <div class="card-body">
              <div class="app-brand justify-content-center mb-4">
                <a href="index.php" class="app-brand-link gap-2">
                  <span class="app-brand-logo">
                    <img src="assets/legacy/img/logo.png" alt="Logo" />
                  </span>
                  <span class="app-brand-text demo text-body fw-bolder"><?php echo htmlspecialchars($db->get('app_name', 'BaseFW')); ?></span>
                </a>
              </div>

              <h4 class="mb-2">Login Admin</h4>
              <p class="mb-4">Masuk untuk mengelola aplikasi.</p>

              <form id="login-form" class="mb-3" action="#" method="POST">
                <div id="msg-login" class="alert alert-danger is-hidden" role="alert"></div>

                <div class="mb-3">
                  <label for="username" class="form-label">Username</label>
                  <input type="text" class="form-control" id="username" name="username" placeholder="Username" autocomplete="off" autofocus />
                </div>

                <div class="mb-3 form-password-toggle">
                  <label class="form-label" for="password">Password</label>
                  <div class="input-group input-group-merge">
                    <input type="password" id="password" class="form-control" name="password" placeholder="Password" autocomplete="off" />
                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                  </div>
                </div>

                <?php if (!empty($captcha_enabled)): ?>
                <div class="mb-3">
                  <label class="form-label">Captcha</label>
                  <?php if (($captcha_type ?? '') === 'recaptcha'): ?>
                    <div class="g-recaptcha" data-sitekey="<?php echo htmlspecialchars($captcha_site_key ?? ''); ?>"></div>
                  <?php else: ?>
                    <div class="d-flex align-items-center gap-2">
                      <span id="local-captcha-html"><?php echo $captcha_html ?? ''; ?></span>
                      <input type="text" id="captcha-input" class="form-control" placeholder="Isi captcha" name="chaptcha" autocomplete="off" />
                    </div>
                  <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="mb-3">
                  <button class="btn btn-primary d-grid w-100" id="btn-login" type="submit">Login</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

    <script src="<?php echo PATH_TEMPLATE; ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?php echo PATH_TEMPLATE; ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?php echo PATH_TEMPLATE; ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?php echo PATH_TEMPLATE; ?>assets/js/main.js"></script>
    <script src="app/login.js?v=20260526-captcha-refresh"></script>
  </body>
</html>
