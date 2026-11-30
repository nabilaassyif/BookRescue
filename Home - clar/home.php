<?php
    $username = "Anonymous";
    $email = "anonymous@gmail.com";

    $books = [
        [
            "name" => "Biologi SMA 12",
            "author" => "Kurikulum Merdeka",
            "price" => 75000,
            "condition" => "Masih Baru",
            "image" => "img/sampulbukubiologi.jpe"
        ],
        [
            "name" => "Serial Bumi",
            "author" => "Tere Liye",
            "price" => 105000,
            "condition" => "Masih Baru",
            "image" => "img/sampulbukukbumi.jpg"
        ],
        [
            "name" => "Laskar Pelangi",
            "author" => "Andrea Hirata",
            "price" => 65000,
            "condition" => "Bekas-Baik",
            "image" => "img/sampulbukulaskar.jpg"
        ]
    ];
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BookRescue | Home</title>

    <link rel="stylesheet" href="style.css">

    <!-- Nunito Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="br-home">

    <div class="br-layout">

        <!-- =================================
             SIDEBAR
        ================================== -->

        <aside class="sidebar">

            <!-- Logo -->
            <div class="brand-row">

                <div class="brand">
                    <img src="img/kucing.png" alt="BookRescue Logo">
                    <span>BookRescue</span>
                </div>

                <button class="menu-toggle" type="button" aria-label="Open menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

            </div>


            <!-- Search -->
            <div class="sidebar-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>Search</span>
            </div>


            <!-- Main Navigation -->
            <nav class="nav-list">

                <a class="nav-link active" href="home.html" aria-current="page">
                    <i class="fa-solid fa-house"></i>
                    <span>Home</span>
                </a>

                <a class="nav-link" href="#">
                    <i class="fa-regular fa-comments"></i>
                    <span>Forum</span>
                </a>

                <a class="nav-link" href="#">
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


            <!-- Flexible Space -->
            <div class="sidebar-spacer"></div>


            <!-- Bottom Navigation -->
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


            <!-- User Profile -->
            <!-- User Profile -->
            <div class="profile-card">

                <div class="profile-avatar">
                    <i class="fa-solid fa-user"></i>
                    <span class="online-dot"></span>
                </div>

                <div class="profile-info">
                    <div class="profile-name">
                        <?php echo $username; ?>
                    </div>

                    <div class="profile-email">
                        <?php echo $email; ?>
                    </div>
                </div>

                <button class="profile-menu" type="button" aria-label="Profile menu">
                    <i class="fa-solid fa-ellipsis-vertical"></i>
                </button>

            </div>

        </aside>


        <!-- =================================
             MAIN CONTENT
        ================================== -->

        <main class="br-main">

            <!-- Welcome Banner -->
            <section class="br-banner">

                <div class="br-banner-text">
                    <h1>Buku bagus<br>tak harus baru</h1>
                    <p>Jual - Beli - Baca - Bagi</p>
                </div>

                <div class="br-banner-image">
                    <img src="img/kucing2.png" alt="Cat sitting on books">
                </div>

            </section>


            <!-- Latest Offers -->
            <section class="br-offers">

                <h2>Penawaran Terbaru</h2>

                <div class="br-book-container">
                    <?php foreach ($books as $book) { ?>
                        <article class="br-book-card">
                            <button class="br-bookmark" type="button">
                                <i class="fa-regular fa-bookmark"></i>
                            </button>

                            <div class="br-book-cover">
                                <img src="<?php echo $book['image']; ?>">
                            </div>

                            <div class="br-book-info">

                                <h3>
                                    <?php echo $book['name']; ?>
                                    <br>
                                    (<?php echo $book['author']; ?>)
                                </h3>

                                <p class="br-price">
                                    Rp <?php echo number_format($book['price'], 0, ',', '.'); ?>,00
                                </p>

                                <?php if ($book['condition'] == "Masih Baru") { ?>

                                    <span class="br-condition new">
                                        <?php echo $book['condition']; ?>
                                    </span>

                                <?php } else { ?>

                                    <span class="br-condition used">
                                        <?php echo $book['condition']; ?>
                                    </span>

                                <?php } ?>

                            </div>

                        </article>

                    <?php } ?>

                </div>
            </section>

        </main>

    </div>

</body>
</html>
