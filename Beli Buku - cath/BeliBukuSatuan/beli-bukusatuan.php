
<?php
require_once '../koneksi.php';

$id_buku = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $conn->prepare("SELECT * FROM buku WHERE id_buku = ?");
$stmt->execute([$id_buku]);

$buku = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$buku) {
    die("Buku tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Buku — <?= htmlspecialchars($buku['judul']) ?></title>

    <link rel="stylesheet" href="beli-bukusatuan.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

<div class="app-shell">

    <aside class="sidebar">

        <div class="brand-row">
            <div class="brand">
                <img src="../../img/kucing.png" alt="BookRescue">
                <span>BookRescue</span>
            </div>

            <button class="menu-toggle" type="button" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Search</span>
        </div>

        <nav class="nav-list">
            <a class="nav-link" href="#">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>

            <a class="nav-link" href="#">
                <i class="fa-regular fa-comments"></i>
                <span>Forum</span>
            </a>

            <a class="nav-link active" href="../beli-buku.php">
                <i class="fa-solid fa-tag"></i>
                <span>Jual / Beli</span>
            </a>

            <a class="nav-link notifications" href="#">
                <span class="nav-label">
                    <i class="fa-regular fa-bell"></i>
                    <span>Notifications</span>
                </span>
                <span class="notification-count">12</span>
            </a>
        </nav>

        <div class="sidebar-spacer"></div>

        <nav class="bottom-nav">
            <a class="nav-link" href="#">
                <i class="fa-regular fa-circle-question"></i>
                <span>Support</span>
            </a>

            <a class="nav-link" href="#">
                <i class="fa-solid fa-gear"></i>
                <span>Settings</span>
            </a>
        </nav>

        <div class="profile-card">
            <div class="profile-avatar">
                <i class="fa-solid fa-user"></i>
                <span class="online-dot"></span>
            </div>

            <div class="profile-info">
                <div class="profile-name">Anonymous</div>
                <div class="profile-email">anonymous@gmail.com</div>
            </div>

            <button class="profile-menu" type="button" aria-label="Menu profil">
                <i class="fa-solid fa-ellipsis-vertical"></i>
            </button>
        </div>

    </aside>

    <main class="page">

        <h1>Jual Beli Buku</h1>

        <section class="product-layout">

            <div class="cover-column">
                <div class="book-cover" role="img"
                    aria-label="Sampul buku <?= htmlspecialchars($buku['judul']) ?>">

                    <img
                        src="../../img/<?= htmlspecialchars($buku['cover']) ?>"
                        alt="Sampul <?= htmlspecialchars($buku['judul']) ?>">

                </div>
            </div>

            <div class="details-column">

                <header class="book-heading">
                    <div>
                        <h2><?= htmlspecialchars($buku['judul']) ?></h2>

                        <p class="author">
                            <?= htmlspecialchars($buku['penulis']) ?>
                        </p>
                    </div>
                </header>

                <div class="price-row">
                    <strong class="price">
                        Rp <?= number_format($buku['harga'], 0, ',', '.') ?>,00
                    </strong>

                    <span class="availability">
                        <?= htmlspecialchars($buku['status']) ?>
                    </span>
                </div>

                <div class="rating-row">

                    <span class="stars" aria-label="Rating <?= htmlspecialchars($buku['rating']) ?> dari 5">
                        <?php
                        $rating = (float) $buku['rating'];

                        for ($i = 1; $i <= 5; $i++):
                        ?>
                            <i class="fa-solid fa-star <?= $i <= round($rating) ? '' : 'muted-star' ?>"></i>
                        <?php endfor; ?>
                    </span>

                    <span class="rating-text">
                        <?= htmlspecialchars($buku['rating']) ?>
                        (<?= (int) $buku['ulasan'] ?> ulasan)
                    </span>

                </div>

                <div class="tags">

                    <span class="tag genre">
                        <?= htmlspecialchars($buku['genre']) ?>
                    </span>

                    <span class="tag condition">
                        <?= htmlspecialchars($buku['kondisi']) ?>
                    </span>

                    <span class="tag distance">
                        <?= htmlspecialchars($buku['jarak']) ?>
                    </span>

                </div>

                <section class="description">
                    <h3>Deskripsi</h3>

                    <p>
                        <?= nl2br(htmlspecialchars($buku['deskripsi'] ?? 'Belum ada deskripsi buku.')) ?>
                    </p>
                </section>

                <section class="seller-card">

                    <div class="seller-avatar">
                        <?= strtoupper(substr($buku['nama_penjual'], 0, 1)) ?>
                    </div>

                    <div class="seller-info">
                        <strong>
                            <?= htmlspecialchars($buku['nama_penjual']) ?>
                        </strong>

                        <span>
                            Member sejak <?= htmlspecialchars($buku['member_sejak']) ?>
                        </span>
                    </div>

                    <a href="chat.php?id=<?= (int) $buku['id_buku'] ?>" class="chat-button">
                        <i class="fa-regular fa-comments"></i> Chat Penjual
                    </a>

                </section>

                <div class="action-row">

                    <button type="button" class="save-button" id="saveBook">
                        <i class="fa-regular fa-bookmark"></i> Simpan Buku
                    </button>

                    <div id="saveNotification" style="display:none; margin-top:10px; font-size:13px; color:#4967b5;">
                        Buku berhasil disimpan!
                        <a href="buku-disimpan.php" style="color:#687fe0; font-weight:600;">
                            Lihat daftar simpan
                        </a>
                    </div>

                    <a
                        href="detailtransaksi.php?id=<?= (int) $buku['id_buku'] ?>"
                        class="buy-button"
                        onclick="window.location.href=this.href; return false;"
                    >
                        Beli Sekarang
                    </a>

                </div>

            </div>

        </section>

    </main>

</div>

<script>
document.getElementById('saveBook').addEventListener('click', function() {
    const button = this;

    const data = new FormData();
    data.append('action', 'save');
    data.append('id', <?= (int) $buku['id_buku'] ?>);

    fetch('buku-disimpan.php', {
        method: 'POST',
        body: data
    })
    .then(response => response.text())
    .then(() => {
        document.getElementById('saveNotification').style.display = 'block';
        button.innerHTML = '<i class="fa-solid fa-bookmark"></i> Tersimpan';
    })
    .catch(() => {
        alert('Buku gagal disimpan. Silakan coba lagi.');
    });
});
</script>

</body>
</html>
