<?php
/**
 * BookRescue — Sign In
 */
require_once __DIR__ . '/../includes/db.php';

$error   = '';
$success = '';
$phone   = $_POST['phone'] ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    $phone  = trim($phone);

    if ($action === 'send_code') {
        if (empty($phone)) {
            $error = 'Masukkan nomor telepon terlebih dahulu.';
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $phone)) {
            $error = 'Format nomor telepon tidak valid (harus diawali 08 dan 10–13 digit).';
        } else {
            // Cari user berdasarkan no_telp
            $st = db()->prepare('SELECT id, nama FROM users WHERE no_telp = ?');
            $st->execute([$phone]);
            $found = $st->fetch();
            if (!$found) {
                $error = 'Nomor telepon belum terdaftar. Silakan Sign Up terlebih dahulu.';
            } else {
                $otp = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
                $_SESSION['signin_otp']      = $otp;
                $_SESSION['signin_phone']    = $phone;
                $_SESSION['signin_user_id']  = $found['id'];
                $_SESSION['signin_name']     = $found['nama'];
                $_SESSION['signin_otp_exp']  = time() + 300;
                $_SESSION['signin_attempts'] = 0;
                $success = "Kode login terkirim ke $phone. Berlaku 5 menit. (Simulasi SMS: <strong>$otp</strong>)";
            }
        }
    }

    if ($action === 'signin') {
        $codes       = $_POST['code'] ?? [];
        $enteredCode = implode('', $codes);

        if (empty($phone)) {
            $error = 'Nomor telepon wajib diisi.';
        } elseif (!isset($_SESSION['signin_otp'])) {
            $error = "Silakan klik 'Kirim kode' terlebih dahulu.";
        } elseif ($phone !== ($_SESSION['signin_phone'] ?? '')) {
            $error = 'Nomor telepon tidak sesuai dengan nomor yang meminta kode.';
        } elseif (time() > (int) ($_SESSION['signin_otp_exp'] ?? 0)) {
            unset($_SESSION['signin_otp']);
            $error = 'Kode kedaluwarsa. Silakan kirim ulang kode.';
        } elseif (strlen($enteredCode) !== 5 || $enteredCode !== $_SESSION['signin_otp']) {
            $_SESSION['signin_attempts'] = (int) ($_SESSION['signin_attempts'] ?? 0) + 1;
            if ($_SESSION['signin_attempts'] >= 5) {
                unset($_SESSION['signin_otp']);
                $error = 'Terlalu banyak percobaan. Silakan kirim ulang kode.';
            } else {
                $error = 'Kode verifikasi 5 digit salah.';
            }
        } else {
            $_SESSION['user_id']   = $_SESSION['signin_user_id'];
            $_SESSION['user_name'] = $_SESSION['signin_name'];
            unset($_SESSION['signin_otp']);
            header('Location: home.php');
            exit;
        }
    }

    // Mode tamu (bypass login)
    if ($action === 'tamu') {
        $_SESSION['user_id']   = 1;
        $_SESSION['user_name'] = 'Nabila Assyifa';
        header('Location: home.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue | Masuk</title>
  <link rel="stylesheet" href="../css/onboarding.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <script src="../js/otp.js" defer></script>
</head>
<body>
  <main class="scene">
    <div class="signupCard">
      <aside class="brandingPanel">
        <img src="../img/Logo.webp" alt="BookRescue" class="logoTextCard">
        <img src="../img/kucing2.webp" alt="Maskot BookRescue" class="logoCatCard">
      </aside>

      <div class="formPanel">
        <h1>Welcome Back!</h1>
        <form method="POST" action="signin.php" novalidate>

          <div class="phoneRow">
            <div class="field">
              <label for="signin-phone">No. Telp</label>
              <input id="signin-phone" name="phone" type="tel" placeholder="08xxxxxxxxxx" value="<?= e($phone) ?>">
            </div>
            <button class="sendCode" type="submit" name="action" value="send_code">Kirim kode</button>
          </div>

          <div class="verificationSection">
            <label class="verificationLabel">Kode Verifikasi</label>
            <p class="exp">Masukkan kode 5 digit yang telah dikirim ke nomormu. Kode berlaku 5 menit.</p>
            <div class="inputCode" aria-label="Kode verifikasi 5 digit">
              <input name="code[]" aria-label="Digit 1" inputmode="numeric" maxlength="1">
              <input name="code[]" aria-label="Digit 2" inputmode="numeric" maxlength="1">
              <input name="code[]" aria-label="Digit 3" inputmode="numeric" maxlength="1">
              <input name="code[]" aria-label="Digit 4" inputmode="numeric" maxlength="1">
              <input name="code[]" aria-label="Digit 5" inputmode="numeric" maxlength="1">
            </div>
            <p class="verifyLine">
              Tidak menerima kode?
              <button type="submit" name="action" value="send_code" style="background:none;border:none;color:#1765c0;cursor:pointer;padding:0;font-family:inherit;font-size:12px;">Kirim Ulang Kode</button>
            </p>
          </div>

          <button class="primary-button" type="submit" name="action" value="signin">Sign In</button>

          <?php if ($error): ?>
            <p class="message" style="color:#d93025;"><?= $error ?></p>
          <?php elseif ($success): ?>
            <p class="message" style="color:#267a51;"><?= $success ?></p>
          <?php else: ?>
            <p class="message"></p>
          <?php endif; ?>

          <p class="switch-text">Belum punya akun? <a href="signup.php">Sign Up</a></p>
          <p class="switch-text demo-link">
            Hanya ingin lihat-lihat?
            <button type="submit" name="action" value="tamu" style="background:none;border:none;color:#1765c0;cursor:pointer;padding:0;font-family:inherit;font-size:12px;font-weight:700;">Masuk sebagai tamu →</button>
          </p>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
