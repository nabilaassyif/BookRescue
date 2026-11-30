<?php
session_start();

$error = "";
$success = "";

// Simpan input lama biar user nggak capek ngetik ulang kalau ada error
$name  = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phoneNumSignup'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($name);
    $email  = trim($email);
    $phone  = trim($phone);

    // 1. Validasi Kirim kode
    if ($action === 'send_code') {
        if (empty($phone)) {
            $error = "Masukkan nomor telepon terlebih dahulu sebelum meminta kode.";
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $phone)) {
            $error = "Format nomor telepon tidak valid (harus diawali 08 dan 10-13 digit).";
        } else {
            // Generate 5 digit kode acak
            $otp = str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
            $_SESSION['signup_otp'] = $otp;
            $_SESSION['signup_phone'] = $phone;

            // Simulasi SMS tampil di layar
            $success = "Kode verifikasi terkirim ke $phone! (Simulasi SMS: <strong>$otp</strong>)";
        }
    }

    // 2. Validasi sign up
    if ($action === 'signup') {
        $codes = $_POST['code'] ?? [];
        $enteredCode = implode('', $codes); // Gabung 5 kotak jadi 1 string

        if (empty($name) || empty($email) || empty($phone)) {
            $error = "Nama, Email, dan No. Telp wajib diisi.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $phone)) {
            $error = "Format nomor telepon tidak valid (harus diawali 08 dan 10-13 digit).";
        } elseif (!isset($_SESSION['signup_otp'])) {
            $error = "Silakan klik 'Kirim kode' terlebih dahulu.";
        } elseif ($phone !== ($_SESSION['signup_phone'] ?? '')) {
            $error = "Nomor telepon berubah. Silakan kirim ulang kode ke nomor baru.";
        } elseif (strlen($enteredCode) !== 5 || $enteredCode !== $_SESSION['signup_otp']) {
            $error = "Kode verifikasi 5 digit salah atau belum lengkap.";
        } else {
            // Simpan data user ke SESSION 
            $_SESSION['registered_user'] = [
                'name'  => $name,
                'email' => $email,
                'phone' => $phone
            ];

            // Hapus OTP biar cume dipakai sekali tdk dipakai ulang
            unset($_SESSION['signup_otp']);

            $success = "Akun berhasil dibuat untuk <strong>$name</strong>! Silakan <a href='signin.php'>Sign In</a>.";
            // Kosongin form setelah sukses
            $name = $email = $phone = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue | Sign Up</title>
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
        <h1>Create Your Account</h1>

        <!-- method="POST" mengirim data ke file PHP ini sendiri, novalidate agar validasi penuh di PHP -->
        <form method="POST" action="signup.php" novalidate>
          
          <div class="field">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="<?= htmlspecialchars($name) ?>">
          </div>
          
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= htmlspecialchars($email) ?>">
          </div>
          
          <div class="phoneRow">
            <div class="field">
              <label for="phoneNumSignup">No. Telp</label>
              <input id="phoneNumSignup" name="phoneNumSignup" type="tel" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($phone) ?>">
            </div>
            <!-- Ubah type="button" jadi type="submit" dengan name="action" -->
            <button class="sendCode" type="submit" name="action" value="send_code">Kirim kode</button>
          </div>
          
          <div class="verificationSection">
            <label class="verificationLabel">Kode Verifikasi</label>
            <p class="exp">Masukkan kode 5 digit yang telah dikirim ke nomormu.</p>

            <!-- Tambah name="code[]" di tiap input -->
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
          
          <button class="primary-button" type="submit" name="action" value="signup">Sign Up</button>
          
          <!-- Pesan Error / Sukses dari PHP -->
          <?php if ($error): ?>
            <p class="message" style="color: #d93025; font-size: 13px;"><?= $error ?></p>
          <?php elseif ($success): ?>
            <p class="message" style="color: #267a51; font-size: 13px;"><?= $success ?></p>
          <?php endif; ?>
          
          <p class="switch-text">Sudah punya akun? <a href="signin.php">Sign In</a></p>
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
  <title>BookRescue | Sign Up</title>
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
        <h1>Create Your Account</h1>
        <form dataForm>
          
          <div class="field">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" required>
          </div>
          
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required>
          </div>
          
          <div class="phoneRow">
            <div class="field">
              <label for="phoneNumSignup">No. Telp</label>
              <input id="phoneNumSignup" name="phoneNumSignup" type="tel" placeholder="08xxxxxxxxxx" required>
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
          
          <button class="primary-button" type="submit">Sign Up</button>
          
          <p class="message" role="status"></p>
          
          <p class="switch-text">Sudah punya akun? <a href="signin.php">Sign In</a></p>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
