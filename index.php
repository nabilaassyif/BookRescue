<?php
/**
 * BookRescue — Halaman Onboarding / Landing
 */
require_once __DIR__ . '/includes/db.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue</title>
  <link rel="stylesheet" href="css/onboarding.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
  <main class="scene">
    <div class="branding">
      <img src="img/Logo.webp" alt="BookRescue" class="BookRescueText">
      <img src="img/kucing2.webp" alt="Maskot BookRescue" class="BookRescueCat">
    </div>
    <div>
      <a class="signup" href="pages/signup.php">Sign Up</a>
    </div>
    <div>
      <p class="askaccount">Sudah punya akun? <a href="pages/signin.php">Sign In</a></p>
      <p class="askaccount" style="margin-top:4px;">
        <a href="pages/home.php" style="color:#1765c0;font-weight:700;">↳ Lanjut sebagai tamu</a>
      </p>
    </div>
  </main>
</body>
</html>
