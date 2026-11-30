<?php
/**
 * BookRescue — Sign Up
 */
require_once __DIR__ . '/../includes/db.php';

$error   = '';
$success = '';
$name    = $_POST['name']          ?? '';
$email   = $_POST['email']         ?? '';
$phone   = $_POST['phoneNumSignup'] ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($name);
    $email  = trim($email);
    $phone  = trim($phone);

    // Kirim kode OTP
    if ($action === 'send_code') {
        if (empty($phone)) {
            $error = 'Masukkan nomor telepon terlebih dahulu sebelum meminta kode.';
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $phone)) {
            $error = 'Format nomor telepon tidak valid (harus diawali 08 dan 10–13 digit).';
        } else {
            $st = db()->prepare('SELECT id FROM users WHERE no_telp = ?');
            $st->execute([$phone]);
            if ($st->fetch()) {
                $error = 'Nomor telepon sudah terdaftar. Silakan Sign In.';
            } else {
            $otp = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $_SESSION['signup_otp']      = $otp;
            $_SESSION['signup_phone']    = $phone;
            $_SESSION['signup_otp_exp']  = time() + 300;
            $_SESSION['signup_attempts'] = 0;
            $success = "Kode verifikasi terkirim ke $phone. Berlaku 5 menit. (Simulasi SMS: <strong>$otp</strong>)";
            }
        }
    }

    // Proses sign up
    if ($action === 'signup') {
        $codes       = $_POST['code'] ?? [];
        $enteredCode = implode('', $codes);

        if (empty($name) || empty($email) || empty($phone)) {
            $error = 'Nama, Email, dan No. Telp wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $phone)) {
            $error = 'Format nomor telepon tidak valid.';
        } elseif (!isset($_SESSION['signup_otp'])) {
            $error = "Silakan klik 'Kirim kode' terlebih dahulu.";
        } elseif ($phone !== ($_SESSION['signup_phone'] ?? '')) {
            $error = 'Nomor telepon berubah. Silakan kirim ulang kode ke nomor baru.';
        } elseif (time() > (int) ($_SESSION['signup_otp_exp'] ?? 0)) {
            unset($_SESSION['signup_otp']);
            $error = 'Kode kedaluwarsa. Silakan kirim ulang kode.';
        } elseif (strlen($enteredCode) !== 5 || $enteredCode !== $_SESSION['signup_otp']) {
            $_SESSION['signup_attempts'] = (int) ($_SESSION['signup_attempts'] ?? 0) + 1;
            if ($_SESSION['signup_attempts'] >= 5) {
                unset($_SESSION['signup_otp']);
                $error = 'Terlalu banyak percobaan. Silakan kirim ulang kode.';
            } else {
                $error = 'Kode verifikasi 5 digit salah atau belum lengkap.';
            }
        } else {
            $dup = db()->prepare('SELECT email, no_telp FROM users WHERE email = ? OR no_telp = ?');
            $dup->execute([$email, $phone]);
            $existing = $dup->fetch();
            if ($existing) {
                $error = ($existing['email'] === $email)
                    ? 'Email sudah terdaftar. Silakan Sign In.'
                    : 'Nomor telepon sudah terdaftar. Silakan Sign In.';
            } else {
                try {
                    $st = db()->prepare('INSERT INTO users (nama, email, no_telp, joined) VALUES (?, ?, ?, ?)');
                    $st->execute([$name, $email, $phone, date('j F Y')]);
                    $newId = (int) db()->lastInsertId();
                } catch (\Exception $e) {
                    $error = 'Pendaftaran gagal. Email atau nomor mungkin sudah terdaftar.';
                    $newId = 0;
                }

                if ($newId > 0) {
                    $_SESSION['user_id']         = $newId;
                    $_SESSION['user_name']       = $name;
                    $_SESSION['registered_user'] = ['name' => $name, 'email' => $email, 'phone' => $phone];
                    unset($_SESSION['signup_otp']);

                    header('Location: home.php');
                    exit;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue | Daftar</title>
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
        <h1>Create Your Account</h1>
        <form method="POST" action="signup.php" novalidate>

          <div class="field">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="<?= e($name) ?>" placeholder="Nama lengkap">
          </div>

          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($email) ?>" placeholder="email@contoh.com">
          </div>

          <div class="phoneRow">
            <div class="field">
              <label for="phoneNumSignup">No. Telp</label>
              <input id="phoneNumSignup" name="phoneNumSignup" type="tel" placeholder="08xxxxxxxxxx" value="<?= e($phone) ?>">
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

          <button class="primary-button" type="submit" name="action" value="signup">Sign Up</button>

          <?php if ($error): ?>
            <p class="message" style="color:#d93025;"><?= $error ?></p>
          <?php elseif ($success): ?>
            <p class="message" style="color:#267a51;"><?= $success ?></p>
          <?php else: ?>
            <p class="message"></p>
          <?php endif; ?>

          <p class="switch-text">Sudah punya akun? <a href="signin.php">Sign In</a></p>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
