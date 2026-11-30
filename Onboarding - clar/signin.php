<?php
session_start();

$error = "";
$success = "";
$phone = $_POST['phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $phone  = trim($phone);

    // Validasi Kirim kode
    if ($action === 'send_code') {
        if (empty($phone)) {
            $error = "Masukkan nomor telepon terlebih dahulu.";
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $phone)) {
            $error = "Format nomor telepon tidak valid (harus diawali 08 dan 10-13 digit).";
        } elseif (!isset($_SESSION['registered_user']) || $_SESSION['registered_user']['phone'] !== $phone) {
            $error = "Nomor telepon belum terdaftar. Silakan Sign Up terlebih dahulu.";
        } else {
            $otp = str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
            $_SESSION['signin_otp'] = $otp;
            $_SESSION['signin_phone'] = $phone;

            $success = "Kode login terkirim ke $phone! (Simulasi SMS: <strong>$otp</strong>)";
        }
    }

    // Validasi Sign in
    if ($action === 'signin') {
        $codes = $_POST['code'] ?? [];
        $enteredCode = implode('', $codes);

        if (empty($phone)) {
            $error = "Nomor telepon wajib diisi.";
        } elseif (!isset($_SESSION['signin_otp'])) {
            $error = "Silakan klik 'Kirim kode' terlebih dahulu.";
        } elseif ($phone !== ($_SESSION['signin_phone'] ?? '')) {
            $error = "Nomor telepon tidak sesuai dengan nomor yang meminta kode.";
        } elseif (strlen($enteredCode) !== 5 || $enteredCode !== $_SESSION['signin_otp']) {
            $error = "Kode verifikasi 5 digit salah.";
        } else {
            $userName = $_SESSION['registered_user']['name'];
            unset($_SESSION['signin_otp']);

            $success = "Login berhasil! Selamat datang kembali, <strong>$userName</strong>.";
              //harusnya lanjut ke halaman home
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue | Sign In</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<body>
  <main class="scene">
    <div class="signupCard">
      <aside class="brandingPanel">
        <img src="Assets/Logo.png" alt="BookRescueText" class="logoTextCard">
        <img src="Assets/kucing2.png" alt="BookRescueCat" class="logoCatCard">
      </aside>

      <div class="formPanel">
        <h1>Welcome Back!</h1>
        <form method="POST" action="signin.php" novalidate>

          <div class="phoneRow">
            <div class="field">
              <label for="signin-phone">No. Telp</label>
              <input id="signin-phone" name="phone" type="tel" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($phone) ?>">
            </div>
            <button class="sendCode" type="submit" name="action" value="send_code">Kirim kode</button>
          </div>
          
          <div class="verificationSection">
            <label class="verificationLabel">Kode Verifikasi</label>
            <p class="exp">Masukkan kode 5 digit yang telah dikirim ke nomormu.</p>

            <div class="inputCode" aria-label="5 digit verification code">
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
            <p class="message" style="color: #d93025; font-size: 13px;"><?= $error ?></p>
          <?php elseif ($success): ?>
            <p class="message" style="color: #267a51; font-size: 13px;"><?= $success ?></p>
          <?php endif; ?>
          
          <p class="switch-text">Belum punya akun? <a href="signup.php">Sign Up</a></p>
        </form>
      </div>
    </div>
  </main>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue | Sign In</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<body>
  <main class="scene">
    <div class="signupCard">
      <aside class="brandingPanel">
        <img src="Assets/Logo.png" alt="BookRescueText" class="logoTextCard">
        <img src="Assets/kucing2.png" alt="BookRescueCat" class="logoCatCard">
      </aside>

      <div class="formPanel">
        <h1>Welcome Back!</h1>
        <form dataform>

          <div class="phoneRow">
            <div class="field">
              <label for="signin-phone">No. Telp</label>
              <input id="signin-phone" name="phone" type="tel" placeholder="08xxxxxxxxxx" required>
            </div>
            <button class="sendCode" type="button" data-send-code>Kirim kode</button>
          </div>
          
          <div class="verificationSection">
            <label class="verificationLabel">Kode Verifikasi</label>

            <p class="exp">
              Masukkan kode 5 digit yang telah dikirim ke nomormu.
            </p>

            <div class="inputCode" aria-label="5 digit verification code">
              <input aria-label="Digit 1" inputmode="numeric" maxlength="1" required>
              <input aria-label="Digit 2" inputmode="numeric" maxlength="1" required>
              <input aria-label="Digit 3" inputmode="numeric" maxlength="1" required>
              <input aria-label="Digit 4" inputmode="numeric" maxlength="1" required>
              <input aria-label="Digit 5" inputmode="numeric" maxlength="1" required>
            </div>

            <p class="verifyLine">
              Tidak menerima kode?
              <a href="#" onclick="return false;">Kirim Ulang Kode</a>
            </p>
          </div>
                    
          <button class="primary-button" type="submit">Sign In</button>
          
          <p class="message" role="status"></p>
          
          <p class="switch-text">Belum punya akun? <a href="signup.php">Sign Up</a></p>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
