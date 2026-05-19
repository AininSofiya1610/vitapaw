<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$current_page = 'articles';

$conn = new mysqli("localhost", "root", "", "cat_wellness");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
mysqli_report(MYSQLI_REPORT_OFF);

// Fetch user-submitted approved articles
$user_articles = [];
$stmt = $conn->prepare("SELECT article_link, notes, submitted_at FROM pending_articles WHERE status = 'approved' ORDER BY submitted_at DESC");
if ($stmt) { $stmt->execute(); $user_articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

// Fetch approved wellness tips
$tips = [];
$stmt = $conn->prepare("SELECT title, description, submitted_at FROM wellness_tips WHERE status = 'approved' ORDER BY submitted_at DESC");
if ($stmt) { $stmt->execute(); $tips = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }

$conn->close();

// Curated expert articles — real, useful content for cat owners
$expert_articles = [
    [
        'title' => 'Complete Cat Vaccination Schedule',
        'desc' => 'A year-by-year guide to core and non-core vaccines every cat needs, including FVRCP, Rabies, and FeLV.',
        'category' => 'Health',
        'icon' => 'fa-syringe',
        'color' => '#7c3aed',
        'url' => 'https://www.avma.org/resources-tools/pet-owners/petcare/vaccinations',
        'img' => 'https://images.unsplash.com/photo-1592194996308-7b43878e84a6?w=600'
    ],
    [
        'title' => 'Understanding Cat Body Language',
        'desc' => 'Learn to read your cat\'s tail positions, ear movements, and eye signals to understand how they really feel.',
        'category' => 'Behavior',
        'icon' => 'fa-cat',
        'color' => '#2563eb',
        'url' => 'https://www.humanesociety.org/resources/understanding-cat-body-language',
        'img' => 'https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=600'
    ],
    [
        'title' => 'Best Diet for Indoor Cats',
        'desc' => 'Indoor cats need specific nutrition. Learn about calorie control, protein requirements, and hydration tips.',
        'category' => 'Nutrition',
        'icon' => 'fa-utensils',
        'color' => '#ca8a04',
        'url' => 'https://www.vet.cornell.edu/departments-centers-and-institutes/cornell-feline-health-center/health-information/feline-health-topics/feeding-your-cat',
        'img' => 'https://images.unsplash.com/photo-1518791841217-8f162f1e1131?w=600'
    ],
    [
        'title' => 'Stress-Free Vet Visits',
        'desc' => 'Practical tips to reduce your cat\'s anxiety during car rides and veterinary checkups.',
        'category' => 'Care',
        'icon' => 'fa-heart',
        'color' => '#dc2626',
        'url' => 'https://icatcare.org/advice/cat-friendly-visits-to-the-vet/',
        'img' => 'https://images.unsplash.com/photo-1495360010541-f48722b34f7d?w=600'
    ],
    [
        'title' => 'Common Cat Diseases & Warning Signs',
        'desc' => 'Recognize early symptoms of kidney disease, diabetes, hyperthyroidism, and UTIs in cats.',
        'category' => 'Health',
        'icon' => 'fa-stethoscope',
        'color' => '#059669',
        'url' => 'https://www.aspca.org/pet-care/cat-care/common-cat-diseases',
        'img' => 'https://images.unsplash.com/photo-1519052537078-e6302a4968d4?w=600'
    ],
    [
        'title' => 'How Much Water Should Cats Drink?',
        'desc' => 'Dehydration is dangerous. Learn the daily water requirements and how to encourage your cat to drink more.',
        'category' => 'Nutrition',
        'icon' => 'fa-droplet',
        'color' => '#3b82f6',
        'url' => 'https://www.vet.cornell.edu/departments-centers-and-institutes/cornell-feline-health-center/health-information/feline-health-topics/hydration',
        'img' => 'https://images.unsplash.com/photo-1529778873920-4da4926a72c2?w=600'
    ],
    [
        'title' => 'Cat Dental Care: Why It Matters',
        'desc' => 'Over 70% of cats develop dental disease by age 3. Learn about prevention, signs, and home care.',
        'category' => 'Health',
        'icon' => 'fa-tooth',
        'color' => '#0891b2',
        'url' => 'https://www.avma.org/resources-tools/pet-owners/petcare/pet-dental-care',
        'img' => 'https://images.unsplash.com/photo-1570824104453-508955ab713e?w=600'
    ],
    [
        'title' => 'Creating a Cat-Friendly Home',
        'desc' => 'Environmental enrichment, safe spaces, scratching posts, and vertical territory — design your home for your cat.',
        'category' => 'Lifestyle',
        'icon' => 'fa-home',
        'color' => '#ea580c',
        'url' => 'https://icatcare.org/advice/making-your-home-cat-friendly/',
        'img' => 'https://images.unsplash.com/photo-1606214174585-fe315211e824?w=600'
    ],
    [
        'title' => 'Safe Plants & Toxic Plants for Cats',
        'desc' => 'Lilies, poinsettias, and aloe vera can be deadly. Know which household plants are safe for your feline.',
        'category' => 'Safety',
        'icon' => 'fa-leaf',
        'color' => '#15803d',
        'url' => 'https://www.aspca.org/pet-care/animal-poison-control/cats-702',
        'img' => 'https://images.unsplash.com/photo-1574158622682-e40e69881006?w=600'
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles & Resources | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .page-icon { color: var(--vp-slate); }

        /* Filter tabs */
        .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: var(--vp-space-lg); }
        .filter-tab { padding: 8px 18px; border-radius: var(--vp-radius-full); border: 1.5px solid var(--vp-gray-300); background: #fff; color: var(--vp-gray-600); font-size: 13px; font-weight: 600; cursor: pointer; transition: var(--vp-transition-fast); font-family: var(--vp-font); }
        .filter-tab:hover, .filter-tab.active { background: var(--vp-navy); color: #fff; border-color: var(--vp-navy); }

        /* Article cards grid */
        .article-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: var(--vp-space-lg); }

        .article-card {
            background: #fff; border-radius: var(--vp-radius-lg); overflow: hidden;
            border: 1px solid var(--vp-gray-200); transition: var(--vp-transition);
            text-decoration: none; color: inherit; display: flex; flex-direction: column;
        }
        .article-card:hover { transform: translateY(-6px); box-shadow: var(--vp-shadow-xl); }

        .article-card-img {
            height: 180px; background-size: cover; background-position: center;
            position: relative;
        }
        .article-card-img::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(to bottom, transparent 50%, rgba(0,0,0,0.4));
        }
        .article-cat-tag {
            position: absolute; top: 12px; left: 12px; z-index: 1;
            padding: 4px 12px; border-radius: var(--vp-radius-full);
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.5px; color: #fff;
        }
        .article-card-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .article-card-body h3 { font-size: 16px; font-weight: 700; color: var(--vp-navy); margin-bottom: 6px; line-height: 1.4; }
        .article-card-body p { font-size: 13px; color: var(--vp-gray-500); line-height: 1.6; flex: 1; }
        .article-card-footer { display: flex; align-items: center; justify-content: space-between; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--vp-gray-100); }
        .article-card-footer .source { font-size: 12px; color: var(--vp-gray-400); }
        .article-card-footer .read-more { font-size: 13px; font-weight: 600; color: var(--vp-slate); display: flex; align-items: center; gap: 4px; }

        /* Community section */
        .community-card { padding: 16px; background: var(--vp-gray-50); border-radius: var(--vp-radius-md); border: 1px solid var(--vp-gray-200); margin-bottom: 10px; }
        .community-card h4 { font-size: 14px; font-weight: 700; color: var(--vp-navy); margin-bottom: 4px; }
        .community-card p { font-size: 13px; color: var(--vp-gray-600); margin: 0; line-height: 1.5; }
        .community-card .meta { font-size: 11px; color: var(--vp-gray-400); margin-top: 6px; }
        .community-link { display: flex; align-items: center; gap: 8px; padding: 12px; background: #fff; border-radius: 8px; border: 1px solid var(--vp-gray-200); margin-bottom: 8px; text-decoration: none; color: var(--vp-gray-700); font-size: 14px; font-weight: 500; transition: var(--vp-transition-fast); }
        .community-link:hover { border-color: var(--vp-slate); color: var(--vp-slate); transform: translateX(4px); }
        .community-link i { color: var(--vp-gray-400); width: 20px; text-align: center; }

        .content-layout { display: grid; grid-template-columns: 1fr 320px; gap: var(--vp-space-xl); }
        @media (max-width: 900px) { .content-layout { grid-template-columns: 1fr; } .article-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-newspaper page-icon"></i> Articles & Resources</h1>
            <p>Expert guides, wellness tips, and community-shared content for cat owners</p>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-bar">
            <button class="filter-tab active" data-filter="all">All</button>
            <button class="filter-tab" data-filter="Health">Health</button>
            <button class="filter-tab" data-filter="Nutrition">Nutrition</button>
            <button class="filter-tab" data-filter="Behavior">Behavior</button>
            <button class="filter-tab" data-filter="Care">Care</button>
            <button class="filter-tab" data-filter="Safety">Safety</button>
            <button class="filter-tab" data-filter="Lifestyle">Lifestyle</button>
        </div>

        <div class="content-layout">
            <!-- Main Article Grid -->
            <div>
                <div class="article-grid" id="articleGrid">
                    <?php foreach ($expert_articles as $art): ?>
                    <a href="<?php echo htmlspecialchars($art['url']); ?>" target="_blank" class="article-card" data-category="<?php echo $art['category']; ?>">
                        <div class="article-card-img" style="background-image: url('<?php echo $art['img']; ?>');">
                            <span class="article-cat-tag" style="background:<?php echo $art['color']; ?>;"><?php echo $art['category']; ?></span>
                        </div>
                        <div class="article-card-body">
                            <h3><?php echo htmlspecialchars($art['title']); ?></h3>
                            <p><?php echo htmlspecialchars($art['desc']); ?></p>
                            <div class="article-card-footer">
                                <span class="source"><i class="fas fa-<?php echo $art['icon']; ?>" style="color:<?php echo $art['color']; ?>;"></i> Expert Guide</span>
                                <span class="read-more">Read <i class="fas fa-arrow-right"></i></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right Sidebar -->
            <div>
                <!-- Submit Content CTA -->
                <div class="vp-card vp-mb-lg" style="background:linear-gradient(135deg,var(--vp-navy),var(--vp-slate));color:#fff;border:none;">
                    <h3 style="font-size:18px;font-weight:700;margin-bottom:8px;"><i class="fas fa-pen-to-square"></i> Share Knowledge</h3>
                    <p style="font-size:13px;color:var(--vp-gray-300);margin-bottom:16px;">Found a helpful article or have a wellness tip? Submit it for the community!</p>
                    <a href="submit_content.php" class="vp-btn vp-btn-gold vp-btn-block"><i class="fas fa-plus"></i> Submit Content</a>
                </div>

                <!-- Community Tips -->
                <div class="vp-card vp-mb-lg">
                    <div class="vp-card-header">
                        <h3 class="vp-card-title"><i class="fas fa-lightbulb" style="color:var(--vp-gold);"></i> Wellness Tips</h3>
                    </div>
                    <?php if (empty($tips)): ?>
                        <p style="font-size:13px;color:var(--vp-gray-400);">No community tips yet. Be the first to submit!</p>
                    <?php else: ?>
                        <?php foreach (array_slice($tips, 0, 5) as $tip): ?>
                        <div class="community-card">
                            <h4><?php echo htmlspecialchars($tip['title']); ?></h4>
                            <p><?php echo htmlspecialchars(substr($tip['description'], 0, 120)); ?></p>
                            <div class="meta"><i class="fas fa-clock"></i> <?php echo date('M j, Y', strtotime($tip['submitted_at'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Community Submitted Articles -->
                <?php if (!empty($user_articles)): ?>
                <div class="vp-card">
                    <div class="vp-card-header">
                        <h3 class="vp-card-title"><i class="fas fa-users" style="color:var(--vp-teal);"></i> Community Links</h3>
                    </div>
                    <?php foreach (array_slice($user_articles, 0, 5) as $ua): ?>
                    <a href="<?php echo htmlspecialchars($ua['article_link']); ?>" target="_blank" class="community-link">
                        <i class="fas fa-external-link-alt"></i>
                        <div>
                            <div><?php echo htmlspecialchars(substr($ua['notes'], 0, 50)); ?></div>
                            <small style="color:var(--vp-gray-400);"><?php echo date('M j', strtotime($ua['submitted_at'])); ?></small>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

<script>
// Category filter
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        const filter = this.dataset.filter;
        document.querySelectorAll('.article-card').forEach(card => {
            if (filter === 'all' || card.dataset.category === filter) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    });
});
</script>
</body>
</html>