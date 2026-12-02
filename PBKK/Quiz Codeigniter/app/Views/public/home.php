
<?= $this->extend('public/layout') ?>

<?= $this->section('content') ?>

<div class="container py-5">

    <!-- HERO SECTION -->
    <section class="hero mb-5">

        <div class="row align-items-center g-4">

            <div class="col-lg-8">

                <span class="badge bg-warning text-dark mb-3 px-3 py-2">
                    EVENT TICKETING PLATFORM
                </span>

                <h1 class="display-5 mb-3">
                    Temukan Acara.<br>
                    Ciptakan Pengalaman.
                </h1>

                <p class="fs-6 mb-4">
                    Temukan seminar, konser, workshop, festival,
                    dan berbagai kegiatan menarik lainnya.
                    Semua tiket dalam satu platform.
                </p>

                <a href="#daftar-acara"
                   class="btn btn-light fw-semibold px-4 py-3">
                    Jelajahi Acara
                </a>

            </div>

            <div class="col-lg-4 d-none d-lg-block text-center">

                <div style="
                    font-size:110px;
                    filter:drop-shadow(0 10px 15px rgba(0,0,0,.15));
                ">
                    🎟️
                </div>

                <div class="fs-5 fw-bold">
                    Your Event, Your Experience
                </div>

            </div>

        </div>

    </section>

    <!-- SEARCH SECTION -->
    <section class="mb-5">

        <div class="mb-3">
            <h3 class="section-title">
                Cari Acara Favoritmu
            </h3>

            <p class="text-muted-custom mb-0">
                Temukan acara berdasarkan nama, lokasi, atau kategori.
            </p>
        </div>

        <form action="<?= site_url('/') ?>"
              method="get"
              class="search-panel">

            <div class="row g-3 align-items-end">

                <div class="col-lg-5">

                    <label class="form-label fw-semibold">
                        Nama atau lokasi acara
                    </label>

                    <input
                        type="search"
                        name="q"
                        class="form-control"
                        placeholder="Contoh: Seminar Teknologi..."
                        value="<?= esc($search) ?>"
                    >

                </div>

                <div class="col-lg-4">

                    <label class="form-label fw-semibold">
                        Kategori Acara
                    </label>

                    <select name="category" class="form-select">

                        <option value="">Semua Kategori</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= $category['id'] ?>"
                                <?= (int) $selectedCategory === (int) $category['id']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= esc($category['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-lg-3">

                    <button type="submit"
                            class="btn btn-tiketin w-100">
                        Cari Acara
                    </button>

                </div>

            </div>

        </form>

    </section>

    <!-- EVENT LIST -->
    <section id="daftar-acara">

        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">

            <div>

                <h3 class="section-title mb-1">
                    Acara Pilihan
                </h3>

                <p class="text-muted-custom mb-0">
                    Temukan acara yang sesuai dengan minatmu.
                </p>

            </div>

            <div class="text-muted-custom small">
                <?= count($events) ?> acara ditemukan
            </div>

        </div>

        <?php if (empty($events)): ?>

            <div class="bg-white rounded-4 text-center py-5 px-3">

                <div class="fs-1 mb-3">🎪</div>

                <h5 class="fw-bold">
                    Belum Ada Acara
                </h5>

                <p class="text-muted-custom mb-3">
                    Belum ada acara yang sesuai dengan pencarianmu.
                </p>

                <a href="<?= site_url('/') ?>"
                   class="btn btn-outline-secondary">
                    Reset Pencarian
                </a>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($events as $event): ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="event-card">

                            <a href="<?= site_url('events/' . $event['slug']) ?>"
                               class="text-decoration-none text-dark">

                                <?php if ($event['banner']): ?>

                                    <img
                                        src="<?= base_url('uploads/events/' . $event['banner']) ?>"
                                        alt="<?= esc($event['title']) ?>"
                                        class="event-image"
                                    >

                                <?php else: ?>

                                    <div class="event-placeholder">
                                        🎫
                                    </div>

                                <?php endif; ?>

                                <div class="p-4">

                                    <span class="category-badge">
                                        <?= esc($event['category_name']) ?>
                                    </span>

                                    <h5 class="fw-bold mt-3 mb-2">
                                        <?= esc($event['title']) ?>
                                    </h5>

                                    <div class="small text-muted-custom mb-2">
                                        📅
                                        <?= date('d M Y, H:i', strtotime($event['start_at'])) ?>
                                    </div>

                                    <div class="small text-muted-custom mb-3">
                                        📍 <?= esc($event['venue']) ?>
                                    </div>

                                    <p class="small text-muted-custom mb-3">
                                        <?= esc(character_limiter(strip_tags($event['description']), 100)) ?>
                                    </p>

                                    <div class="d-flex justify-content-between align-items-center">

                                        <span class="small fw-semibold"
                                              style="color:#4935a8">
                                            Lihat Detail
                                        </span>

                                        <span style="color:#4935a8;font-size:20px">
                                            →
                                        </span>

                                    </div>

                                </div>

                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

<?= $this->endSection() ?>
