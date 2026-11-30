<?php
$pageTitle = 'Login';
$cssPath = $cssPath ?? '../../css/ekskulku.css';
$jsPath = $jsPath ?? '../../js/ekskulku-data.js';
$dashboardUrl = $dashboardUrl ?? '../dashboard/utama.php';
require_once __DIR__ . '/../../includes/header.php';
?>
<body class="ek-body d-flex flex-column flex-lg-row min-vh-100">
  <!-- Panel Informasi Kiri -->
  <section class="col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-between border-bottom border-lg-bottom-0 border-lg-end ek-divider" style="background: linear-gradient(155deg, #09193f 0%, #0f2559 60%, #132d6b 100%);">
    <div>
      <div class="d-flex align-items-center gap-3">
        <div class="ek-brand-badge">EK</div>
        <span class="fs-4 fw-bold text-white"><?= e($appTitle) ?></span>
      </div>
      <div class="mt-5">
        <span class="badge text-bg-warning text-dark fw-bold px-3 py-2 rounded-3 mb-3">
          <?= e($schoolPeriod) ?>
        </span>
        <h1 class="display-6 fw-bold text-white">
          Perjalanan kegiatan ekstrakurikuler yang terstruktur dan transparan.
        </h1>
        <p class="mt-3 text-ek-muted" style="max-width: 480px;">
          Siswa dan Orang Tua/Wali dapat masuk langsung menggunakan Nomor Induk Siswa (NIS). Pembina dan Admin masuk menggunakan email sekolah terdaftar.
        </p>
      </div>

      <div class="row g-3 mt-4" style="max-width: 520px;">
        <div class="col-12 col-sm-6">
          <div class="ek-card p-3 h-100">
            <i class="bi bi-card-heading text-ek-yellow fs-5"></i>
            <div class="fw-bold small text-white mt-2">Login Berbasis NIS</div>
            <div class="text-ek-muted" style="font-size: 0.78rem;">Akses cepat siswa dan orang tua cukup dengan NIS resmi.</div>
          </div>
        </div>
        <div class="col-12 col-sm-6">
          <div class="ek-card p-3 h-100">
            <i class="bi bi-calendar-check text-ek-yellow fs-5"></i>
            <div class="fw-bold small text-white mt-2">Presensi &amp; Jadwal Live</div>
            <div class="text-ek-muted" style="font-size: 0.78rem;">Deteksi bentrok jadwal otomatis serta check-in kehadiran real-time.</div>
          </div>
        </div>
      </div>
    </div>

    <p class="text-ek-yellow small mt-5 mb-0 opacity-75">
      <?= e($appTitle) ?> Management System · PHP &amp; Bootstrap 5
    </p>
  </section>

  <!-- Panel Form Autentikasi Kanan -->
  <section class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5" style="background: radial-gradient(circle at top right, rgba(250, 204, 21, 0.1), transparent 45%), #0b1e4d;">
    <div class="ek-card p-4 p-sm-5 w-100 shadow-lg" style="max-width: 470px; background-color: rgba(9, 25, 63, 0.92);">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
          <h2 class="h4 fw-bold text-white mb-1" id="auth-heading">Selamat Datang Kembali</h2>
          <p class="small text-ek-muted mb-0" id="auth-sub">Pilih peran Anda lalu masukkan NIS atau kredensial akun.</p>
        </div>
      </div>

      <!-- Mode Switcher (Login / Aktivasi NIS / Lupa Sandi) -->
      <div class="btn-group w-100 mb-4 ek-inset p-1" role="group">
        <button type="button" class="btn btn-sm rounded-3 fw-bold btn-ek-yellow" id="tab-btn-login">Masuk Akun</button>
        <button type="button" class="btn btn-sm rounded-3 fw-semibold text-white border-0" id="tab-btn-register">Aktivasi NIS</button>
        <button type="button" class="btn btn-sm rounded-3 fw-semibold text-white border-0" id="tab-btn-forgot">Lupa Sandi</button>
      </div>

      <div id="auth-alert" class="d-none p-3 small mb-3"></div>

      <!-- FORM LOGIN -->
      <form id="login-form" method="post" action="">
        <div class="mb-3">
          <label class="form-label text-ek-yellow small fw-bold text-uppercase">Saya adalah...</label>
          <div class="row g-2" id="role-grid">
            <?php foreach ($roleCards as $idx => $card): ?>
              <div class="col-6">
                <button type="button" class="ek-role-card<?= $idx === 0 ? ' active' : '' ?>" data-role="<?= e($card['role']) ?>">
                  <div class="d-flex align-items-center gap-2 fw-bold small"><i class="bi <?= e($card['icon']) ?> text-ek-yellow"></i><span><?= e($card['label']) ?></span></div>
                  <div class="text-ek-muted" style="font-size: 0.72rem;"><?= e($card['desc']) ?></div>
                </button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="mb-3">
          <label for="login-identifier" id="identifier-label" class="form-label small fw-semibold text-white">NIS (Nomor Induk Siswa)</label>
          <input type="text" id="login-identifier" name="identifier" class="form-control ek-input font-mono-tabular" value="20263789" placeholder="Contoh: 20263789" required />
          <div id="orangtua-hint" class="form-text text-ek-yellow d-none">
            Masukkan NIS anak Anda untuk memantau kehadiran, jadwal, prestasi, dan tagihan.
          </div>
        </div>

        <div class="mb-4">
          <label for="login-password" class="form-label small fw-semibold text-white">Kata Sandi</label>
          <div class="input-group">
            <input type="password" id="login-password" name="password" class="form-control ek-input" value="123" placeholder="Masukkan kata sandi" required />
            <button class="btn btn-ek-outline" type="button" id="toggle-pass-btn" aria-label="Tampilkan sandi">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-ek-yellow w-100 py-2 rounded-3">
          <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke <?= e($appTitle) ?>
        </button>

        <!-- Akun Demo Cepat -->
        <div class="mt-4 pt-3 border-top ek-divider">
          <div class="text-ek-muted mb-2" style="font-size: 0.72rem;">Akses Cepat Akun Demo (Sandi: <span class="text-ek-yellow font-mono-tabular">123</span>):</div>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($demoAccounts as $demo): ?>
              <button type="button" class="btn btn-ek-outline btn-sm quick-demo" data-role="<?= e($demo['role']) ?>" data-id="<?= e($demo['id']) ?>" style="font-size: 0.72rem;"><?= e($demo['label']) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
      </form>

      <!-- FORM AKTIVASI NIS -->
      <form id="register-form" class="d-none" method="post" action="">
        <div class="mb-3">
          <label for="reg-nis" class="form-label small fw-semibold text-white">Nomor Induk Siswa (NIS)</label>
          <input type="text" id="reg-nis" class="form-control ek-input font-mono-tabular" placeholder="Contoh: 20269901" required />
        </div>
        <div class="mb-3">
          <label for="reg-name" class="form-label small fw-semibold text-white">Nama Lengkap Siswa</label>
          <input type="text" id="reg-name" class="form-control ek-input" placeholder="Nama lengkap sesuai rapor" required />
        </div>
        <div class="mb-3">
          <label for="reg-kelas" class="form-label small fw-semibold text-white">Kelas</label>
          <select id="reg-kelas" class="form-select ek-select">
            <?php foreach ($kelasList as $kelas): ?>
              <option value="<?= e($kelas) ?>"><?= e($kelas) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-4">
          <label for="reg-pass" class="form-label small fw-semibold text-white">Buat Kata Sandi</label>
          <input type="password" id="reg-pass" class="form-control ek-input" placeholder="Minimal 3 karakter" required />
        </div>
        <button type="submit" class="btn btn-ek-yellow w-100 py-2 rounded-3">Aktifkan Akun NIS</button>
      </form>

      <!-- FORM LUPA SANDI -->
      <form id="forgot-form" class="d-none" method="post" action="">
        <div class="mb-3">
          <label for="forgot-id" class="form-label small fw-semibold text-white">NIS atau Email Sekolah</label>
          <input type="text" id="forgot-id" class="form-control ek-input font-mono-tabular" placeholder="Masukkan NIS atau email terdaftar" required />
        </div>
        <p class="small text-ek-muted">Permintaan reset kata sandi akan diteruskan ke administrator sekolah untuk verifikasi identitas.</p>
        <button type="submit" class="btn btn-ek-yellow w-100 py-2 rounded-3">Kirim Permintaan Reset</button>
      </form>
    </div>
  </section>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e($jsPath) ?>"></script>
  <script>
    (function () {
      var selectedRole = 'siswa';
      var loginForm = document.getElementById('login-form');
      var regForm = document.getElementById('register-form');
      var forgotForm = document.getElementById('forgot-form');
      var alertBox = document.getElementById('auth-alert');
      var idInput = document.getElementById('login-identifier');
      var passInput = document.getElementById('login-password');
      var idLabel = document.getElementById('identifier-label');
      var ortuHint = document.getElementById('orangtua-hint');

      function showAlert(ok, text) {
        alertBox.className = 'p-3 small mb-3 ' + (ok ? 'ek-alert-success' : 'ek-alert-error');
        alertBox.textContent = text;
        alertBox.classList.remove('d-none');
      }

      function clearAlert() {
        alertBox.classList.add('d-none');
      }

      function selectRole(role, customId) {
        selectedRole = role;
        clearAlert();
        document.querySelectorAll('#role-grid .ek-role-card').forEach(function (btn) {
          btn.classList.toggle('active', btn.getAttribute('data-role') === role);
        });
        if (role === 'siswa') {
          idLabel.textContent = 'NIS (Nomor Induk Siswa)';
          idInput.type = 'text';
          idInput.placeholder = 'Contoh: 20263789';
          idInput.value = customId || '20263789';
          ortuHint.classList.add('d-none');
        } else if (role === 'orangtua') {
          idLabel.textContent = 'NIS Anak (Nomor Induk Siswa)';
          idInput.type = 'text';
          idInput.placeholder = 'Contoh: 20263789';
          idInput.value = customId || '20263789';
          ortuHint.classList.remove('d-none');
        } else if (role === 'pembina') {
          idLabel.textContent = 'Alamat Email Pembina';
          idInput.type = 'email';
          idInput.placeholder = 'marna@school.edu';
          idInput.value = customId || 'marna@school.edu';
          ortuHint.classList.add('d-none');
        } else {
          idLabel.textContent = 'Alamat Email Administrator';
          idInput.type = 'email';
          idInput.placeholder = 'anugrah@school.edu';
          idInput.value = customId || 'anugrah@school.edu';
          ortuHint.classList.add('d-none');
        }
        passInput.value = '123';
      }

      document.querySelectorAll('#role-grid .ek-role-card').forEach(function (btn) {
        btn.addEventListener('click', function () {
          selectRole(btn.getAttribute('data-role'));
        });
      });

      document.querySelectorAll('.quick-demo').forEach(function (btn) {
        btn.addEventListener('click', function () {
          selectRole(btn.getAttribute('data-role'), btn.getAttribute('data-id'));
        });
      });

      document.getElementById('toggle-pass-btn').addEventListener('click', function () {
        var isPass = passInput.type === 'password';
        passInput.type = isPass ? 'text' : 'password';
        this.innerHTML = isPass ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
      });

      function switchMode(mode) {
        clearAlert();
        loginForm.classList.toggle('d-none', mode !== 'login');
        regForm.classList.toggle('d-none', mode !== 'register');
        forgotForm.classList.toggle('d-none', mode !== 'forgot');

        var map = {
          login: document.getElementById('tab-btn-login'),
          register: document.getElementById('tab-btn-register'),
          forgot: document.getElementById('tab-btn-forgot')
        };
        Object.keys(map).forEach(function (k) {
          map[k].className = k === mode
            ? 'btn btn-sm rounded-3 fw-bold btn-ek-yellow'
            : 'btn btn-sm rounded-3 fw-semibold text-white border-0';
        });
      }

      document.getElementById('tab-btn-login').addEventListener('click', function () { switchMode('login'); });
      document.getElementById('tab-btn-register').addEventListener('click', function () { switchMode('register'); });
      document.getElementById('tab-btn-forgot').addEventListener('click', function () { switchMode('forgot'); });

      loginForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var res = window.EkskulApp.login(selectedRole, idInput.value, passInput.value);
        if (!res.ok) {
          showAlert(false, res.message);
          return;
        }
        window.location.href = '<?= e($dashboardUrl) ?>';
      });

      regForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var res = window.EkskulApp.activateNis(
          document.getElementById('reg-nis').value,
          document.getElementById('reg-name').value,
          document.getElementById('reg-kelas').value,
          document.getElementById('reg-pass').value
        );
        showAlert(res.ok, res.message);
        if (res.ok) {
          idInput.value = document.getElementById('reg-nis').value.trim();
          switchMode('login');
          showAlert(true, res.message);
        }
      });

      forgotForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var val = document.getElementById('forgot-id').value.trim();
        if (!val) {
          showAlert(false, 'Masukkan NIS atau email Anda.');
          return;
        }
        showAlert(true, 'Permintaan reset kata sandi untuk ' + val + ' telah dikirim ke Admin sekolah.');
      });
    })();
  </script>
</body>
</html>