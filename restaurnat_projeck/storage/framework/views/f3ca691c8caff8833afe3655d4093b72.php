<?php $__env->startSection('title', 'Katalog Menu'); ?>

<?php $__env->startSection('hero'); ?>
<div class="container-xxl py-5 bg-dark hero-header mb-5">
    <div class="container text-center my-5 pt-5 pb-4">
        <h1 class="display-3 text-white mb-3 animated slideInDown">Katalog Menu</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb justify-content-center text-uppercase">
                <li class="breadcrumb-item"><a href="<?php echo e(route('home')); ?>">Beranda</a></li>
                <li class="breadcrumb-item text-white active" aria-current="page">Menu</li>
            </ol>
        </nav>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<!-- Menu Section Start -->
<div class="container-xxl py-5">
    <div class="container">
        <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
            <h5 class="section-title ff-secondary text-center text-primary fw-normal">Daftar Hidangan</h5>
            <h1 class="mb-5">Koleksi Masakan CV. Kedai Agung</h1>
        </div>

        <!-- Filter & Search Bar -->
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8">
                <form action="<?php echo e(route('menu')); ?>" method="GET" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-lg border-primary" placeholder="Cari nama menu (contoh: Ayam Geprek, Sarden, Rendang)..." value="<?php echo e(request('search')); ?>">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa fa-search me-1"></i> Cari
                    </button>
                    <?php if(request()->has('search') || request()->has('category')): ?>
                        <a href="<?php echo e(route('menu')); ?>" class="btn btn-outline-secondary px-3 d-flex align-items-center">
                            Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Category Pills / Tabs -->
        <div class="tab-class text-center wow fadeInUp" data-wow-delay="0.1s">
            <ul class="nav nav-pills d-inline-flex justify-content-center border-bottom mb-5">
                <li class="nav-item">
                    <a class="d-flex align-items-center text-start mx-3 ms-0 pb-3 <?php echo e(!request('category') ? 'active' : ''); ?>" href="<?php echo e(route('menu')); ?>">
                        <i class="fa fa-utensils fa-2x text-primary"></i>
                        <div class="ps-3">
                            <small class="text-body">Semua</small>
                            <h6 class="mt-n1 mb-0">Semua Menu</h6>
                        </div>
                    </a>
                </li>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="nav-item">
                        <a class="d-flex align-items-center text-start mx-3 pb-3 <?php echo e(request('category') == $cat->slug ? 'active' : ''); ?>" href="<?php echo e(route('menu', ['category' => $cat->slug])); ?>">
                            <i class="fa fa-hamburger fa-2x text-primary"></i>
                            <div class="ps-3">
                                <small class="text-body"><?php echo e($cat->menus->count()); ?> Pilihan</small>
                                <h6 class="mt-n1 mb-0"><?php echo e($cat->name); ?></h6>
                            </div>
                        </a>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>

            <!-- Menu Grid -->
            <div class="row g-4 text-start">
                <?php $__empty_1 = true; $__currentLoopData = $menus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $menu): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="col-lg-6">
                        <div class="d-flex align-items-center bg-white p-3 rounded shadow-sm h-100 border">
                            <img class="flex-shrink-0 img-fluid rounded" src="<?php echo e(asset($menu->image ?? 'img/menu-1.jpg')); ?>" alt="<?php echo e($menu->name); ?>" style="width: 90px; height: 90px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column text-start ps-4">
                                <h5 class="d-flex justify-content-between border-bottom pb-2">
                                    <span><?php echo e($menu->name); ?></span>
                                    <span class="text-primary"><?php echo e($menu->formatted_price); ?></span>
                                </h5>
                                <small class="text-muted mb-2"><?php echo e($menu->description ?? 'Olahan bumbu rempah autentik khas CV. Kedai Agung.'); ?></small>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-light text-dark border"><?php echo e($menu->category->name); ?></span>
                                        <?php if($menu->is_daily): ?>
                                            <span class="badge bg-info text-dark">Menu Harian</span>
                                        <?php endif; ?>
                                        <?php if($menu->is_popular): ?>
                                            <span class="badge bg-warning text-dark"><i class="fa fa-star me-1"></i>Favorit</span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="<?php echo e(route('order.form')); ?>" class="btn btn-sm btn-outline-primary py-1 px-3">
                                        Pesan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="col-12 text-center py-5">
                        <i class="fa fa-search fa-3x text-muted mb-3"></i>
                        <h5>Menu tidak ditemukan</h5>
                        <p class="text-muted">Coba gunakan kata kunci pencarian yang lain.</p>
                        <a href="<?php echo e(route('menu')); ?>" class="btn btn-primary">Lihat Seluruh Menu</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-5">
                <?php echo e($menus->links('pagination::bootstrap-5')); ?>

            </div>
        </div>
    </div>
</div>
<!-- Menu Section End -->

<!-- Daily Menu Highlight Section -->
<?php if($dailyMenus->count() > 0): ?>
<div class="container-xxl py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge bg-primary px-3 py-2 text-uppercase mb-2">Selalu Tersedia</span>
            <h2 class="fw-bold">Menu Ampera Harian</h2>
            <p class="text-muted">Menu siap saji yang selalu tersedia setiap hari mulai pukul 08.00 pagi</p>
        </div>
        <div class="row g-3">
            <?php $__currentLoopData = $dailyMenus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $daily): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card h-100 border-0 shadow-sm rounded-3 text-center p-3">
                        <img src="<?php echo e(asset($daily->image ?? 'img/menu-1.jpg')); ?>" class="rounded mx-auto mb-3" style="width: 80px; height: 80px; object-fit: cover;" alt="<?php echo e($daily->name); ?>">
                        <h6 class="fw-bold mb-1"><?php echo e($daily->name); ?></h6>
                        <strong class="text-primary mb-2 d-block"><?php echo e($daily->formatted_price); ?></strong>
                        <span class="badge bg-success bg-opacity-10 text-success small">Tersedia Setiap Hari</span>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\laragon\www\restaurnat_projeck\resources\views/public/menu.blade.php ENDPATH**/ ?>