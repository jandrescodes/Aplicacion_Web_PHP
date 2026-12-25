<!doctype html>
<html lang="es">

<head>
  <title>StaffFlow</title>
  <!-- Required meta tags -->
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="csrf-token" content="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

  <link rel="icon" href="<?= $public_base; ?>img/brand/favicon.ico" sizes="48x48">
  <link rel="icon" href="<?= $public_base; ?>img/brand/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= $public_base; ?>img/brand/apple-touch-icon.png">
  <link rel="manifest" href="<?= $public_base; ?>img/brand/site.webmanifest">
  <!-- Bootstrap CSS v5.2.1 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-iYQeCzEYFbKjA/T2uDLTpkwGzCiq6soy8tYaI1GyVh/UjpbCx/TYkiZhlZB6+fzT" crossorigin="anonymous">

  <script src="https://code.jquery.com/jquery-3.7.0.min.js" integrity="sha256-2Pmvv0kuTBOenSvLm6bvfBSSHrUJ+3A7x6P5Ebd07/g=" crossorigin="anonymous" defer></script>

<!-- DataTables con Bootstrap 5 + Responsive + Buttons -->
  <?php if (!empty($needDataTables)) : ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" integrity="sha384-ISVEfRng8Op3e05C6sGn0g+2Dx1ksAPwbTbkf3mNMmYLxY883tj0WZV+vPNjwvt6" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap5.min.css" integrity="sha384-iNpi9d6S0L2XWb/Nqbmo7hVcVguZNZTLz7fVyZfoMG42jujihya8nmZ/F8Rl2Lx6" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css" integrity="sha384-760jVcHKEQ7zpIFhZXFECFibxtsaQSxVvecxbyuYKJI9zvZCZdEVfpjHmL/pNq9K" crossorigin="anonymous" />
  <?php endif; ?>

  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0" crossorigin="anonymous" />

  <!-- Estilos Personalizados -->
  <link rel="stylesheet" href="<?= $public_base; ?>css/style.css">

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25" integrity="sha384-nLoOnA/BDh8A/jxqtckg4DumuCGOBYUnNJLZdQz/zfYNp3wcjGSoWTAzgko06G/2" crossorigin="anonymous" defer></script>
</head>

<body>
  <a class="visually-hidden-focusable" href="#main-content">Saltar al contenido principal</a>
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm" aria-label="Navegación principal">
      <div class="container">
        <a class="navbar-brand fw-bold" href="<?= $public_base; ?>">
          <img src="<?= $public_base; ?>img/brand/logo-horizontal-white.svg" alt="StaffFlow" height="32">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <li class="nav-item">
              <a class="nav-link" href="<?= $public_base; ?>">
                <i class="fas fa-gauge-high me-1" aria-hidden="true"></i> Inicio
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="<?= $public_base; ?>empleados">
                <i class="fas fa-user-tie me-1" aria-hidden="true"></i> Empleados
              </a>
            </li>
            <?php if (!empty($isAdmin)) : ?>
              <li class="nav-item">
                <a class="nav-link" href="<?= $public_base; ?>puestos">
                  <i class="fas fa-briefcase me-1" aria-hidden="true"></i> Puestos
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="<?= $public_base; ?>usuarios">
                  <i class="fas fa-users-cog me-1" aria-hidden="true"></i> Usuarios
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="<?= $public_base; ?>auditoria">
                  <i class="fas fa-clipboard-list me-1" aria-hidden="true"></i> Auditoría
                </a>
              </li>
            <?php endif; ?>
          </ul>
          <div class="mt-2 mt-lg-0">
            <div class="dropdown">
              <button class="btn btn-outline-light btn-sm dropdown-toggle w-100" type="button"
                data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
                <i class="fas fa-user-circle me-1" aria-hidden="true"></i>
                <?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?>
              </button>
              <ul class="dropdown-menu dropdown-menu-lg-end">
                <li>
                  <a class="dropdown-item" href="<?= htmlspecialchars($public_base, ENT_QUOTES, 'UTF-8'); ?>perfil">
                    <i class="fas fa-id-card me-2" aria-hidden="true"></i>Mi Perfil
                  </a>
                </li>
                <li>
                  <hr class="dropdown-divider">
                </li>
                <li>
                  <form action="<?= htmlspecialchars($public_base, ENT_QUOTES, 'UTF-8'); ?>cerrar" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="dropdown-item text-danger">
                      <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>Cerrar Sesión
                    </button>
                  </form>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </nav>
  </header>

  <main class="container" id="main-content">
    <?php if ($flash !== null) : ?>
      <div id="flash-data"
        data-icon="<?= htmlspecialchars($flash['icon']); ?>"
        data-message="<?= htmlspecialchars($flash['message']); ?>">
      </div>
    <?php endif; ?>