<!doctype html>
<html lang="pt-BR" data-bs-theme="light">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script>
    (function () {
      try {
        var tema = localStorage.getItem('alunoTema');
        if (tema === 'dark' || tema === 'light') {
          document.documentElement.setAttribute('data-bs-theme', tema);
        }
      } catch (e) {}
    })();
  </script>
  <title><?= htmlspecialchars((($title ?? '') !== '' ? $title . ' :: IESB' : 'Área do Aluno :: IESB'), ENT_QUOTES, 'UTF-8') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="/assets/css/app.css" rel="stylesheet" />
</head>

<body class="d-flex flex-column min-vh-100">

  <nav class="navbar navbar-expand-lg site-navbar">
    <div class="container">
      <a class="navbar-brand" href="/aluno">
        <img src="/assets/img/logo-top.png" alt="IESB Logo" class="logo w-50">
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#alunoNavbar">
        <span class="navbar-toggler-icon"><span></span></span>
      </button>
      <div class="collapse navbar-collapse" id="alunoNavbar">
        <ul class="navbar-nav mx-auto">
          <li class="nav-item">
            <a class="nav-link <?= ($currentRoute ?? '') === '/area-do-aluno' ? 'active' : '' ?>" href="/aluno">
              <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentRoute ?? '') === '/aluno/cursos' ? 'active' : '' ?>" href="/aluno/cursos">
              <i class="bi bi-book me-1"></i>Meus Cursos
              <?php if (!empty($cursosMatriculados ?? [])): ?>
                <span class="badge bg-warning text-dark ms-1"><?= count($cursosMatriculados ?? []) ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentRoute ?? '') === '/aluno/materiais' ? 'active' : '' ?>" href="/aluno/materiais">
              <i class="bi bi-folder2 me-1"></i>Material
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentRoute ?? '') === '/aluno/financeiro' ? 'active' : '' ?>" href="/aluno/financeiro">
              <i class="bi bi-cash-coin me-1"></i>Financeiro
            </a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= in_array(($currentRoute ?? ''), ['/aluno/perfil', '/aluno/endereco', '/aluno/documentos', '/aluno/secretaria', '/aluno/protocolos', '/aluno/chamadas', '/aluno/avaliacoes', '/aluno/notificacoes'], true) ? 'active' : '' ?>" href="#" id="secretariaDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-badge me-1"></i>Secretaria
            </a>
            <ul class="dropdown-menu" aria-labelledby="secretariaDropdown">
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/perfil' ? 'active' : '' ?>" href="/aluno/perfil">
                  <i class="bi bi-person me-1"></i>Perfil
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/endereco' ? 'active' : '' ?>" href="/aluno/endereco">
                  <i class="bi bi-geo-alt me-1"></i>Endereço
                </a>
              </li>
              <li>
                <span class="dropdown-item-text fw-bold"><i class="bi bi-folder2-open me-1"></i>Documentos</span>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/documentos' ? 'active' : '' ?>" href="/aluno/documentos" style="padding-left:2.2rem;">
                  <i class="bi bi-person me-1"></i>Aluno
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/secretaria' ? 'active' : '' ?>" href="/aluno/secretaria" style="padding-left:2.2rem;">
                  <i class="bi bi-building me-1"></i>Secretaria
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/protocolos' ? 'active' : '' ?>" href="/aluno/protocolos">
                  <i class="bi bi-chat-left-text me-1"></i>Protocolos
                </a>
              </li>
              <li>
                <hr class="dropdown-divider">
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/chamadas' ? 'active' : '' ?>" href="/aluno/chamadas">
                  <i class="bi bi-clipboard-check me-1"></i>Chamadas
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/avaliacoes' ? 'active' : '' ?>" href="/aluno/avaliacoes">
                  <i class="bi bi-clipboard-data me-1"></i>Avaliações
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/calendario' ? 'active' : '' ?>" href="/aluno/calendario">
                  <i class="bi bi-calendar3 me-1"></i>Calendário
                </a>
              </li>
              <li>
                <a class="dropdown-item <?= ($currentRoute ?? '') === '/aluno/notificacoes' ? 'active' : '' ?>" href="/aluno/notificacoes">
                  <i class="bi bi-bell me-1"></i>Notificações
                </a>
              </li>
            </ul>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentRoute ?? '') === '/aluno/logs' ? 'active' : '' ?>" href="/aluno/logs">
              <i class="bi bi-clock-history me-1"></i>Logs
            </a>
          </li>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="theme-toggle" id="themeToggle" aria-label="Alternar tema claro/escuro" title="Alternar tema claro/escuro">
            <span class="toggle-ball"><i class="bi bi-moon-stars-fill toggle-icon" id="themeToggleIcon" aria-hidden="true"></i></span>
          </button>

          <form method="post" action="/logout" class="d-inline">
            <button type="submit" class="btn btn-sm btn-outline-danger">
              <i class="bi bi-box-arrow-right me-1"></i>Sair
            </button>
          </form>
        </div>
      </div>
    </div>
  </nav>

  <div class="aluno-preloader" id="alunoPreloader" role="status" aria-live="polite" aria-label="Carregando página">
    <div class="aluno-preloader-bar"></div>
  </div>
  <script>window.__alunoPreloaderStartedAt = performance.now();</script>

  <main class="flex-grow-1 w-100">
