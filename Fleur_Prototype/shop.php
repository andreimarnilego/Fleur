<?php
require_once __DIR__ . '/includes/functions.php';
$source = $source ?? 'website';
$isKiosk = $source === 'kiosk';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $isKiosk ? 'Fleur Self-Service Kiosk' : 'Fleur | Flower Shop' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=2">
</head>
<body class="<?= $isKiosk ? 'kiosk-body' : '' ?>" data-source="<?= e($source) ?>" data-api-base="<?= BASE_URL ?>/api/v1" data-base-url="<?= BASE_URL ?>">
<?php if ($isKiosk): ?>
  <div class="kiosk-top"><div class="container-fluid px-4 d-flex justify-content-between align-items-center"><div class="d-flex align-items-center gap-2"><div class="brand-mark">🌷</div><div><div class="brand-name">Fleur</div><div class="small text-secondary">Self-Service Flower Kiosk</div></div></div><button class="btn btn-outline-fleur" id="kioskRestart" type="button">Start over</button></div></div>
  <main class="kiosk-shell">
    <div class="kiosk-banner"><div><strong class="fs-5">Welcome! Create a bouquet that's uniquely yours.</strong><br><small>Touch the screen to browse, customize, and place your order.</small></div><span class="badge rounded-pill text-bg-light text-dark px-3 py-2">Customer self-service</span></div>
<?php else: ?>
  <nav class="navbar navbar-expand-lg navbar-fleur"><div class="container"><a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php"><span class="brand-mark">🌷</span><span class="brand-name">Fleur</span></a><button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button><div class="collapse navbar-collapse" id="mainNav"><ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3"><li class="nav-item"><a class="nav-link" href="#catalog">Flowers & Bouquets</a></li><li class="nav-item"><a class="nav-link" href="#builder">Customize</a></li><li class="nav-item"><a class="nav-link" href="#track">Track Order</a></li><li class="nav-item"><a class="btn btn-outline-fleur ms-lg-2" href="<?= BASE_URL ?>/kiosk.php">Kiosk Demo ↗</a></li></ul></div></div></nav>
  <section class="hero"><div class="container"><div class="row align-items-center g-5"><div class="col-lg-6"><span class="eyebrow">✿ Made with meaning</span><h1>Flowers for<br><span>every feeling.</span></h1><p>Discover ready-made arrangements or design a bouquet that feels personal. Choose your flowers, colors, wrapping, and finishing touches - then see your estimated total before ordering.</p><div class="d-flex gap-2 flex-wrap mt-4"><a href="#catalog" class="btn btn-fleur">Explore flowers <span class="ms-1">→</span></a><a href="#builder" class="btn btn-outline-fleur">Create a bouquet</a></div><div class="d-flex flex-wrap gap-4 mt-4 small text-secondary"><span>✿ Custom arrangements</span><span>✿ Pickup or delivery</span><span>✿ Order updates</span></div></div><div class="col-lg-6"><div class="hero-art"><span class="float-tag one">Made just for you ♡</span><div class="hero-bouquet">💐</div><span class="float-tag two">A little joy, delivered.</span></div></div></div></div></section>
<?php endif; ?>

  <section class="section-pad pt-<?= $isKiosk ? '4' : '2' ?>" id="catalog"><div class="container-fluid <?= $isKiosk ? 'px-0' : '' ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><div class="section-kicker">The flower bar</div><h2 class="section-title">Find your flowers</h2><p class="section-copy mb-0">Browse available stems, ready-made bouquets, and finishing touches. Availability and prices are shared by the website and kiosk.</p></div><div class="category-tabs" id="categoryTabs"><button class="category-btn active" data-category="all">All</button><button class="category-btn" data-category="bouquet">Ready-made</button><button class="category-btn" data-category="flower">Flowers</button><button class="category-btn" data-category="wrapping">Wrapping</button><button class="category-btn" data-category="ribbon">Ribbons</button><button class="category-btn" data-category="decoration">Decor</button></div></div>
    <div class="row g-3" id="productGrid"><div class="col-12"><div class="empty-state">Loading the flower catalog...</div></div></div>
  </div></section>

  <section class="section-pad" id="builder"><div class="container-fluid <?= $isKiosk ? 'px-0' : '' ?>"><div class="mb-4"><div class="section-kicker">Your arrangement, your way</div><h2 class="section-title">Build your bouquet</h2><p class="section-copy">Add flowers and finishing touches. The preview is illustrative; your final arrangement will be prepared by the flower shop team.</p></div>
    <div class="builder-wrap">
      <div class="soft-panel builder-panel"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><h3 class="h4 mb-0">1. Choose your pieces</h3><span class="small text-secondary">Select items below to add them to your design</span></div>
        <div id="builderOptions"><div class="empty-state mt-3">Loading available options...</div></div>
        <div class="mt-4"><label class="form-label" for="budgetInput">Optional budget (₱)</label><div class="input-group"><span class="input-group-text bg-white border-end-0">₱</span><input type="number" min="0" step="50" class="form-control border-start-0" id="budgetInput" placeholder="e.g. 1000"></div><div class="small text-secondary mt-1" id="budgetMessage">Set a budget to check whether your current arrangement fits.</div></div>
      </div>
      <aside class="soft-panel builder-panel" id="cartPanel"><div class="d-flex justify-content-between align-items-center"><h3 class="h4 mb-0">2. Your bouquet</h3><button class="btn btn-sm btn-link text-danger text-decoration-none" id="clearCart">Clear</button></div>
        <div class="preview-card my-3"><div class="preview-flowers" id="previewFlowers"><span>🌷</span><span>🌹</span><span>🌼</span></div><strong class="mt-2">Your floral preview</strong><div class="preview-caption">A visual guide to your selections</div></div>
        <div id="cartItems"><div class="empty-state">Your selection is empty. Add flowers or a bouquet to begin.</div></div>
        <div class="total-row"><span>Estimated total</span><span id="cartTotal">₱0.00</span></div>
        <div class="small text-secondary">Final price is recalculated by the server at checkout using current shop prices.</div>
      </aside>
    </div>
  </div></section>

  <section class="section-pad pt-0" id="checkout"><div class="container-fluid <?= $isKiosk ? 'px-0' : '' ?>"><div class="soft-panel p-4 p-lg-5"><div class="row g-4"><div class="col-lg-5"><div class="section-kicker">Almost yours</div><h2 class="section-title">Place your order</h2><p class="section-copy">Enter your contact details and choose pickup or delivery. This demo records the order for shop approval; it does not process online payments.</p><div class="alert alert-soft small mb-0"><strong>Demo note:</strong> Please use sample contact details only. No payment card information is collected.</div></div><div class="col-lg-7"><form id="checkoutForm"><div class="checkout-grid"><div><label class="form-label" for="customerName">Full name *</label><input class="form-control" id="customerName" maxlength="120" required placeholder="Your name"></div><div><label class="form-label" for="customerPhone">Mobile number *</label><input class="form-control" id="customerPhone" maxlength="30" required placeholder="09XX XXX XXXX"></div><div><label class="form-label" for="customerEmail">Email (optional)</label><input type="email" class="form-control" id="customerEmail" maxlength="190" placeholder="you@example.com"></div><div><label class="form-label" for="fulfillment">Fulfillment *</label><select class="form-select" id="fulfillment"><option value="pickup">Store pickup</option><option value="delivery">Delivery</option></select></div><div class="d-none" id="addressWrap"><label class="form-label" for="deliveryAddress">Delivery address *</label><input class="form-control" id="deliveryAddress" maxlength="500" placeholder="House / street / barangay / city"></div><div><label class="form-label" for="scheduleDate">Preferred date *</label><input type="date" class="form-control" id="scheduleDate" required></div><div><label class="form-label" for="scheduleTime">Preferred time window *</label><select class="form-select" id="scheduleTime" required disabled><option value="">Loading available times...</option></select><div class="small text-secondary mt-1" id="scheduleMessage">Available time windows are checked before you submit the order.</div></div><div class="checkout-grid-item"><label class="form-label" for="orderNotes">Message / special instructions (optional)</label><textarea class="form-control" id="orderNotes" rows="2" maxlength="500" placeholder="Include a card message or request"></textarea></div></div><div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-4"><div class="small text-secondary">Order status begins as <strong>Pending</strong>.</div><button class="btn btn-fleur" id="submitOrder" type="submit">Submit order <span class="ms-1">→</span></button></div></form><div id="orderResult" class="mt-3" aria-live="polite"></div></div></div></div></div></section>

<?php if (!$isKiosk): ?>
  <section class="section-pad pt-0" id="track"><div class="container"><div class="soft-panel p-4 p-lg-5"><div class="row align-items-center g-4"><div class="col-lg-5"><div class="section-kicker">Keep in the loop</div><h2 class="section-title">Track your order</h2><p class="section-copy mb-0">Enter the reference shown after checkout to see the latest order status.</p></div><div class="col-lg-7"><form id="trackForm" class="d-flex gap-2 flex-wrap"><input class="form-control flex-grow-1" id="trackCode" placeholder="FLR-YYMMDD-1234567890ABCDEF" required><button class="btn btn-outline-fleur" type="submit">Check status</button></form><div id="trackResult" class="mt-3" aria-live="polite"></div></div></div></div></div></section>
  <footer class="site-footer"><div class="container d-flex flex-wrap justify-content-between gap-2"><span>© <?= date('Y') ?> Fleur Flower Shop · Prototype demonstration</span><span><a href="<?= BASE_URL ?>/admin/login.php">Shop administration</a> · <a href="<?= BASE_URL ?>/kiosk.php">Kiosk demo</a></span></div></footer>
<?php else: ?>
  </main><footer class="site-footer"><div class="container-fluid d-flex flex-wrap justify-content-between"><span>Fleur Self-Service Kiosk</span><span>For assistance, please ask a shop staff member.</span></div></footer>
<?php endif; ?>
<div class="toast-area" id="toastArea"></div>
<script>window.FLEUR_CONFIG={source:<?= json_encode($source) ?>,apiBase:<?= json_encode(BASE_URL . '/api/v1') ?>,baseUrl:<?= json_encode(BASE_URL) ?>};</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/shop.js"></script>
</body></html>
