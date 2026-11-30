
<?php
require_once '../koneksi.php';

$id_buku = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $conn->prepare("SELECT * FROM buku WHERE id_buku = ?");
$stmt->execute([$id_buku]);
$buku = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$buku) {
    die("Buku tidak ditemukan.");
}

$namaPenjual = htmlspecialchars($buku['nama_penjual']);
$judulBuku = htmlspecialchars($buku['judul']);
$coverBuku = htmlspecialchars($buku['cover']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chat Penjual - <?= $judulBuku ?></title>

    <link rel="stylesheet" href="beli-bukusatuan.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        .chat-page {
            padding: 45px 5%;
            background: transparent;
        }

        .chat-page h1 {
            margin-bottom: 25px;
        }

        .back-chat {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 22px;
            color: #536fc6;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .back-chat:hover {
            color: #20283d;
        }

        .chat-wrapper {
            width: 100%;
            max-width: 950px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #dfe7fb;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px #0000000a;
        }

        .chat-header {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px 25px;
            border-bottom: 1px solid #dfe7fb;
        }

        .chat-avatar {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #53658f;
            color: white;
            font-size: 20px;
            font-weight: 700;
        }

        .chat-seller-info strong {
            display: block;
            color: #20283d;
            font-size: 16px;
        }

        .chat-seller-info span {
            display: block;
            margin-top: 5px;
            color: #929398;
            font-size: 12px;
        }

        .chat-book-info {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 25px;
            background: #f4f7ff;
            border-bottom: 1px solid #dfe7fb;
        }

        .chat-book-cover {
            width: 48px;
            height: 65px;
            flex-shrink: 0;
            border-radius: 5px;
            background: #e9efff;
            overflow: hidden;
        }

        .chat-book-cover img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: contain;
        }

        .chat-book-detail strong {
            display: block;
            color: #20283d;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .chat-book-detail span {
            color: #929bb0;
            font-size: 12px;
        }

        .chat-messages {
            height: 420px;
            overflow-y: auto;
            padding: 25px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            background: #fff;
        }

        .message {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 14px;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .message.seller {
            align-self: flex-start;
            background: #edf2fc;
            color: #333d54;
            border-bottom-left-radius: 4px;
        }

        .message.user {
            align-self: flex-end;
            background: #6a80e0;
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message small {
            display: block;
            margin-top: 5px;
            font-size: 10px;
            opacity: .7;
            text-align: right;
        }

        .chat-input-area {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 17px 22px;
            border-top: 1px solid #dfe7fb;
        }

        .chat-input-area input {
            flex: 1;
            min-width: 0;
            height: 46px;
            padding: 0 18px;
            border: 1px solid #dfe7fb;
            border-radius: 25px;
            outline: none;
            font-family: inherit;
            font-size: 14px;
        }

        .chat-input-area input:focus {
            border-color: #6a80e0;
        }

        .send-button {
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            border: none;
            border-radius: 50%;
            background: #6a80e0;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .send-button:hover {
            background: #536fc6;
        }

        @media (max-width: 680px) {
            .chat-page {
                padding: 28px 18px;
            }

            .chat-messages {
                height: 380px;
                padding: 18px;
            }

            .chat-header,
            .chat-book-info {
                padding: 15px;
            }

            .message {
                max-width: 85%;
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

    <!-- HALAMAN CHAT -->
    <main class="page chat-page">

        <h1>Chat Penjual</h1>

        <a href="beli-bukusatuan.php?id=<?= $id_buku ?>" class="back-chat">
            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke detail buku
        </a>

        <div class="chat-wrapper">

            <div class="chat-header">

                <div class="chat-avatar">
                    <?= strtoupper(substr($buku['nama_penjual'], 0, 1)) ?>
                </div>

                <div class="chat-seller-info">
                    <strong><?= $namaPenjual ?></strong>
                    <span>Penjual BookRescue</span>
                </div>

            </div>

            <div class="chat-book-info">

                <div class="chat-book-cover">
                    <img
                        src="../../img/<?= $coverBuku ?>"
                        alt="Sampul <?= $judulBuku ?>">
                </div>

                <div class="chat-book-detail">
                    <strong><?= $judulBuku ?></strong>
                    <span>
                        Rp <?= number_format($buku['harga'], 0, ',', '.') ?>
                    </span>
                </div>

            </div>

            <div class="chat-messages" id="chatMessages">

                <div class="message seller">
                    Halo! Ada yang ingin ditanyakan mengenai buku ini?
                    <small>Penjual</small>
                </div>

            </div>

            <form class="chat-input-area" id="chatForm">

                <input
                    type="text"
                    id="chatInput"
                    placeholder="Tulis pesan..."
                    autocomplete="off"
                    required
                >

                <button type="submit" class="send-button">
                    <i class="fa-solid fa-paper-plane"></i>
                </button>

            </form>

        </div>

    </main>

</div>

<script>
const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');
const chatMessages = document.getElementById('chatMessages');

chatForm.addEventListener('submit', function(event) {
    event.preventDefault();

    const pesan = chatInput.value.trim();

    if (pesan === '') return;

    const message = document.createElement('div');
    message.className = 'message user';

    message.textContent = pesan;

    const waktu = document.createElement('small');
    waktu.textContent = 'Anda';

    message.appendChild(waktu);
    chatMessages.appendChild(message);

    chatInput.value = '';
    chatMessages.scrollTop = chatMessages.scrollHeight;
});
</script>

</body>
</html>
