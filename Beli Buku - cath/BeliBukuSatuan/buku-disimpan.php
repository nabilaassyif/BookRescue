
<?php
require_once '../koneksi.php';

if (empty($_COOKIE['br_visitor'])) {
    $visitorToken = bin2hex(random_bytes(32));

    setcookie('br_visitor', $visitorToken, [
        'expires' => time() + (365 * 24 * 60 * 60),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} else {
    $visitorToken = $_COOKIE['br_visitor'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';
    $idBuku = (int) ($_POST['id'] ?? 0);

    if ($idBuku <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'ID buku tidak valid.'
        ]);
        exit;
    }

    if ($action === 'save') {
        $check = $conn->prepare(
            "SELECT id_buku FROM buku WHERE id_buku = ?"
        );
        $check->execute([$idBuku]);

        if (!$check->fetch()) {
            echo json_encode([
                'success' => false,
                'message' => 'Buku tidak ditemukan.'
            ]);
            exit;
        }

        $stmt = $conn->prepare(
            "INSERT IGNORE INTO buku_disimpan
             (visitor_token, id_buku) VALUES (?, ?)"
        );
        $stmt->execute([$visitorToken, $idBuku]);

        echo json_encode([
            'success' => true,
            'message' => 'Buku berhasil disimpan!'
        ]);
        exit;
    }

    if ($action === 'remove') {
        $stmt = $conn->prepare(
            "DELETE FROM buku_disimpan
             WHERE visitor_token = ? AND id_buku = ?"
        );
        $stmt->execute([$visitorToken, $idBuku]);

        echo json_encode([
            'success' => true,
            'message' => 'Buku berhasil dihapus dari daftar simpan.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => false,
        'message' => 'Aksi tidak dikenali.'
    ]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT buku.*
     FROM buku_disimpan
     JOIN buku ON buku_disimpan.id_buku = buku.id_buku
     WHERE buku_disimpan.visitor_token = ?
     ORDER BY buku_disimpan.created_at DESC"
);
$stmt->execute([$visitorToken]);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buku Disimpan — BookRescue</title>

    <link rel="stylesheet" href="beli-bukusatuan.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        .saved-page {
            padding: 45px 5%;
            background: transparent;
        }

        .back-saved {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 22px;
            color: #536fc6;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .back-saved:hover {
            color: #20283d;
        }

        .page-header {
            margin-bottom: 32px;
        }

        .page-header .eyebrow {
            margin: 0 0 9px;
            color: #6a80e0;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .page-header h1 {
            margin: 0 0 10px;
            color: #20283d;
            font-size: 34px;
            font-weight: 800;
        }

        .page-header .subtitle {
            margin: 0;
            color: #929bb0;
            font-size: 14px;
        }

        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 25px;
        }

        .book-card {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: white;
            border: 1px solid #dfe7fb;
            border-radius: 13px;
            box-shadow: 0 3px 10px #0000000a;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 18px #00000012;
        }

        .saved-cover {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 245px;
            padding: 15px;
            background: #f4f7ff;
            text-decoration: none;
        }

        .saved-cover img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
        }

        .book-info {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 17px;
        }

        .book-info h3 {
            margin: 0 0 7px;
            color: #20283d;
            font-size: 16px;
            font-weight: 750;
            line-height: 1.4;
        }

        .book-info .author {
            margin: 0 0 13px;
            color: #929bb0;
            font-size: 13px;
        }

        .book-info .price {
            margin: 0 0 17px;
            color: #6a80e0;
            font-size: 17px;
            font-weight: 800;
        }

        .card-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: auto;
        }

        .detail-button {
            flex: 1;
            padding: 10px 8px;
            border-radius: 20px;
            background: #6a80e0;
            color: white;
            text-decoration: none;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
        }

        .detail-button:hover {
            background: #536fc6;
        }

        .remove-button {
            padding: 10px 12px;
            border: 1px solid #f0caca;
            border-radius: 20px;
            background: white;
            color: #d66c6c;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .remove-button:hover {
            background: #fff2f2;
        }

        .empty-state {
            padding: 70px 20px;
            background: white;
            border: 1px solid #dfe7fb;
            border-radius: 15px;
            text-align: center;
        }

        .empty-icon {
            margin-bottom: 15px;
            color: #8ca0e9;
            font-size: 55px;
        }

        .empty-state h2 {
            margin: 0 0 10px;
            color: #20283d;
            font-size: 22px;
        }

        .empty-state p {
            margin: 0 auto 22px;
            max-width: 420px;
            color: #929bb0;
            font-size: 14px;
            line-height: 1.6;
        }

        .explore-button {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 12px 22px;
            border-radius: 25px;
            background: #6a80e0;
            color: white;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .explore-button:hover {
            background: #536fc6;
        }

        @media (max-width: 680px) {
            .saved-page {
                padding: 28px 18px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .book-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .saved-cover {
                height: 190px;
                padding: 10px;
            }

            .book-info {
                padding: 12px;
            }

            .book-info h3 {
                font-size: 14px;
            }

            .card-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .detail-button,
            .remove-button {
                width: 100%;
            }
        }

        @media (max-width: 370px) {
            .book-grid {
                grid-template-columns: 1fr;
            }

            .saved-cover {
                height: 240px;
            }
        }
    </style>
</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR SAMA DENGAN DETAIL BUKU -->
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

    <!-- HALAMAN BUKU DISIMPAN -->
    <main class="page saved-page">

        <a href="../beli-buku.php" class="back-saved">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke halaman beli buku
        </a>

        <header class="page-header">
            <p class="eyebrow">KOLEKSI PRIBADIMU</p>

            <h1>Buku Disimpan</h1>

            <p class="subtitle">
                Semua buku yang kamu simpan ada di sini.
            </p>
        </header>

        <?php if (count($books) > 0): ?>

            <div class="book-grid">

                <?php foreach ($books as $book): ?>

                    <div class="book-card">

                        <a class="saved-cover"
                           href="beli-bukusatuan.php?id=<?= (int) $book['id_buku'] ?>">

                            <img
                                src="../../img/<?= rawurlencode(basename($book['cover'])) ?>"
                                alt="Sampul <?= htmlspecialchars($book['judul']) ?>"
                            >

                        </a>

                        <div class="book-info">

                            <h3>
                                <?= htmlspecialchars($book['judul']) ?>
                            </h3>

                            <p class="author">
                                <?= htmlspecialchars($book['penulis']) ?>
                            </p>

                            <p class="price">
                                Rp<?= number_format($book['harga'], 0, ',', '.') ?>
                            </p>

                            <div class="card-actions">

                                <a
                                    href="beli-bukusatuan.php?id=<?= (int) $book['id_buku'] ?>"
                                    class="detail-button"
                                >
                                    Lihat Detail
                                </a>

                                <button
                                    type="button"
                                    class="remove-button"
                                    onclick="hapusBuku(<?= (int) $book['id_buku'] ?>)"
                                >
                                    <i class="fa-regular fa-trash-can"></i>
                                    Hapus
                                </button>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <div class="empty-icon">
                    <i class="fa-regular fa-bookmark"></i>
                </div>

                <h2>Belum Ada Buku Disimpan</h2>

                <p>
                    Yuk, jelajahi koleksi buku dan simpan buku
                    yang menarik perhatianmu!
                </p>

                <a href="../beli-buku.php" class="explore-button">
                    <i class="fa-solid fa-book"></i>
                    Jelajahi Buku
                </a>

            </div>

        <?php endif; ?>

    </main>

</div>

<script>
function hapusBuku(id) {
    if (!confirm('Hapus buku ini dari daftar simpan?')) {
        return;
    }

    const data = new FormData();
    data.append('action', 'remove');
    data.append('id', id);

    fetch('buku-disimpan.php', {
        method: 'POST',
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            location.reload();
        } else {
            alert(result.message);
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan. Silakan coba lagi.');
    });
}
</script>

</body>
</html>
