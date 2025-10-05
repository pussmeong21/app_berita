<?php
require_once './helper/connection.php';

// Start the session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Pagination setup
$limit = 10; // Number of items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total count of majalah
$countQuery = mysqli_query($connection, "SELECT COUNT(*) as total FROM majalah");
$totalCount = mysqli_fetch_assoc($countQuery)['total'];
$totalPages = ceil($totalCount / $limit);

// Get all majalah with pagination
$allMajalahQuery = mysqli_query($connection, "
    SELECT m.id, m.judul, m.deskripsi, m.file_url, m.uploaded_at, u.name as uploader
    FROM majalah m
    LEFT JOIN users u ON m.uploaded_by = u.id
    ORDER BY m.uploaded_at DESC
    LIMIT $offset, $limit
");

// Format date function
function formatDate($dateString) {
    $date = new DateTime($dateString);
    return $date->format('d M Y');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Majalah - Quack Berita</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/app_berita/assets/css/frontend/home.css">
    <link rel="stylesheet" href="/app_berita/assets/css/frontend/allnews.css">
</head>
<body>

    <?php include 'layout/frontend_header.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1 class="page-title">Semua Majalah</h1>
                    <p class="lead">Kumpulan majalah yang telah diterbitkan.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- All Majalah Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <!-- Main Content -->
                <div class="col-lg-12">
                    <?php if (mysqli_num_rows($allMajalahQuery) > 0) : ?>
                        <div class="row g-4">
                            <?php 
                            mysqli_data_seek($allMajalahQuery, 0);
                            while ($majalah = mysqli_fetch_assoc($allMajalahQuery)) : ?>
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-img-top" style="height:300px; overflow:hidden; display:flex; justify-content:center; align-items:center; background:#f4f4f4;">
                                            <canvas id="pdf-canvas-<?= $majalah['id'] ?>" style="max-width:100%; height:auto;"></canvas>
                                        </div>
                                        <div class="card-body">
                                            <h5 class="card-title"><?= htmlspecialchars($majalah['judul']) ?></h5>
                                            <p class="card-text small">
                                                <?= !empty($majalah['deskripsi']) ? htmlspecialchars(substr($majalah['deskripsi'], 0, 100)) . '...' : 'Tidak ada deskripsi' ?>
                                            </p>
                                            <a href="/app_berita<?= htmlspecialchars($majalah['file_url']) ?>" target="_blank" class="btn btn-primary btn-sm">
                                                Lihat / Download
                                            </a>
                                        </div>
                                        <div class="card-footer bg-white border-0">
                                            <div class="meta-info d-flex justify-content-between">
                                                <span><i class="far fa-user me-1"></i> <?= htmlspecialchars($majalah['uploader'] ?? 'Unknown') ?></span>
                                                <span><i class="far fa-calendar me-1"></i> <?= formatDate($majalah['uploaded_at']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1) : ?>
                            <nav aria-label="Page navigation" class="mt-5">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1) : ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php
                                    $startPage = max(1, $page - 2);
                                    $endPage = min($totalPages, $page + 2);

                                    if ($startPage > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page=1">1</a></li>';
                                        if ($startPage > 2) {
                                            echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                                        }
                                    }

                                    for ($i = $startPage; $i <= $endPage; $i++) {
                                        echo '<li class="page-item ' . ($i == $page ? 'active' : '') . '"><a class="page-link" href="?page=' . $i . '">' . $i . '</a></li>';
                                    }

                                    if ($endPage < $totalPages) {
                                        if ($endPage < $totalPages - 1) {
                                            echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                                        }
                                        echo '<li class="page-item"><a class="page-link" href="?page=' . $totalPages . '">' . $totalPages . '</a></li>';
                                    }
                                    ?>

                                    <?php if ($page < $totalPages) : ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>" aria-label="Next">
                                                <span aria-hidden="true">&raquo;</span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else : ?>
                        <div class="alert alert-info">Belum ada majalah yang tersedia.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php include 'layout/frontend_footer.php'; ?>

<!-- PDF.js pakai ES Module -->
<script type="module">
    import * as pdfjsLib from '/app_berita/assets/js/pdfjs/pdf.mjs';

    pdfjsLib.GlobalWorkerOptions.workerSrc = '/app_berita/assets/js/pdfjs/pdf.worker.mjs';

    document.addEventListener("DOMContentLoaded", function() {
        <?php
        mysqli_data_seek($allMajalahQuery, 0); 
        while ($majalah = mysqli_fetch_assoc($allMajalahQuery)) :
        ?>
        (function() {
            const url = "<?= '/app_berita' . ltrim($majalah['file_url'], '/') ?>"; 
            const canvas = document.getElementById("pdf-canvas-<?= $majalah['id'] ?>");
            if (!canvas) return;

            console.log("Load PDF:", url); // 🔎 cek di console

            pdfjsLib.getDocument(url).promise.then(function(pdf) {
                console.log("PDF loaded, total pages:", pdf.numPages);

                pdf.getPage(1).then(function(page) {
                    const viewport = page.getViewport({ scale: 0.5 }); // kecilin scale biar gak kepotong
                    const context = canvas.getContext('2d');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;

                    page.render({
                        canvasContext: context,
                        viewport: viewport
                    });
                });
            }).catch(function(error) {
                console.error("PDF load error:", error);
            });
        })();
        <?php endwhile; ?>
    });
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
