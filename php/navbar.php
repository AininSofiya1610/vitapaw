<?php
// Shared sidebar navigation for all authenticated pages
// Usage: include 'php/navbar.php';
// Required variables: $cat_id (optional), $current_page

if (!isset($current_page)) $current_page = '';
$nav_cat_id = isset($cat_id) ? $cat_id : (isset($_GET['id']) ? (int)$_GET['id'] : null);
$nav_username = $_SESSION['username'] ?? 'User';
$nav_initial = strtoupper(substr($nav_username, 0, 1));
?>
<!-- Mobile Toggle -->
<button class="vp-mobile-toggle" onclick="document.querySelector('.vp-sidebar').classList.toggle('open')" aria-label="Toggle menu">
  <i class="fas fa-bars"></i>
</button>

<nav class="vp-sidebar">
  <a class="vp-sidebar-brand" href="owner.php">
    <img src="images/vitapaws.png" alt="Vitapaw">
    <span>Vitapaw</span>
  </a>

  <!-- Main Navigation -->
  <div class="vp-sidebar-section">
    <div class="vp-sidebar-label">Main</div>
    <a href="owner.php" class="vp-sidebar-link <?php echo $current_page === 'owner' ? 'active' : ''; ?>">
      <i class="fas fa-th-large"></i> Dashboard
    </a>
    <?php if ($nav_cat_id): ?>
    <a href="cat_dashboard.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'authuser' ? 'active' : ''; ?>">
      <i class="fas fa-cat"></i> Cat Overview
    </a>
    <?php endif; ?>
  </div>

  <?php if ($nav_cat_id): ?>
  <!-- Health Tracking -->
  <div class="vp-sidebar-section">
    <div class="vp-sidebar-label">Health Tracking</div>
    <a href="consult.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'consult' ? 'active' : ''; ?>">
      <i class="fas fa-stethoscope"></i> Consultations
    </a>
    <a href="vacc.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'vacc' ? 'active' : ''; ?>">
      <i class="fas fa-syringe"></i> Vaccinations
    </a>
    <a href="medication.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'medication' ? 'active' : ''; ?>">
      <i class="fas fa-pills"></i> Medication
    </a>
    <a href="symptom_checker.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'symptom' ? 'active' : ''; ?>">
      <i class="fas fa-heartbeat"></i> Symptom Checker
    </a>
  </div>

  <!-- Diet & Growth -->
  <div class="vp-sidebar-section">
    <div class="vp-sidebar-label">Diet & Growth</div>
    <a href="weight.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'weight' ? 'active' : ''; ?>">
      <i class="fas fa-weight"></i> Weight Tracking
    </a>
    <a href="food.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'food' ? 'active' : ''; ?>">
      <i class="fas fa-utensils"></i> Food & Drink
    </a>
    <a href="nutrition_plans.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'nutrition' ? 'active' : ''; ?>">
      <i class="fas fa-clipboard-list"></i> Nutrition Plans
    </a>
    <a href="feeding_calculator.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'feeding' ? 'active' : ''; ?>">
      <i class="fas fa-calculator"></i> Feeding Calculator
    </a>
  </div>

  <!-- Tools -->
  <div class="vp-sidebar-section">
    <div class="vp-sidebar-label">Tools</div>
    <a href="visualization.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'visualization' ? 'active' : ''; ?>">
      <i class="fas fa-chart-line"></i> Health Charts
    </a>
    <a href="toxic_foods.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'toxic' ? 'active' : ''; ?>">
      <i class="fas fa-skull-crossbones"></i> Toxic Foods Guide
    </a>
    <a href="emergency.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'emergency' ? 'active' : ''; ?>">
      <i class="fas fa-exclamation-triangle"></i> Emergency Help
    </a>
    <a href="all_reminders.php?id=<?php echo $nav_cat_id; ?>" class="vp-sidebar-link <?php echo $current_page === 'reminders' ? 'active' : ''; ?>">
      <i class="fas fa-bell"></i> Reminders
    </a>
    <a href="all_articles.php" class="vp-sidebar-link <?php echo $current_page === 'articles' ? 'active' : ''; ?>">
      <i class="fas fa-newspaper"></i> Articles
    </a>
  </div>
  <?php endif; ?>

  <!-- User Footer -->
  <div class="vp-sidebar-footer">
    <div class="vp-sidebar-user">
      <div class="avatar"><?php echo $nav_initial; ?></div>
      <div>
        <div style="font-weight:600;color:#fff;font-size:14px;"><?php echo htmlspecialchars($nav_username); ?></div>
        <a href="logout.php" style="color:var(--vp-gray-400);font-size:12px;text-decoration:none;">Sign Out</a>
      </div>
    </div>
  </div>
</nav>
