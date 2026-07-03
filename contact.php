<?php
include 'inc/init.php';
include 'inc/header.php';
?>
<main class="main-content">
    <header class="page-header">
        <div>
            <h1>Contact</h1>
            <p class="muted"><?php echo e($arContactgegevens['kruidenier']); ?></p>
        </div>
    </header>

    <section class="card">
        <p><?php echo e($arContactgegevens['contactpersoon']); ?></p>
        <p><?php echo e($arContactgegevens['adres']); ?></p>
        <p><?php echo e($arContactgegevens['postcode'] . ' ' . $arContactgegevens['plaats']); ?></p>
        <p><a href="mailto:<?php echo e($arContactgegevens['mailadres']); ?>"><?php echo e($arContactgegevens['mailadres']); ?></a></p>
    </section>
</main>
<?php include 'inc/footer.php'; ?>
