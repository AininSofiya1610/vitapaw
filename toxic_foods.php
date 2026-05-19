<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$current_page = 'toxic';
$cat_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toxic Foods Guide | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .search-box {
            position: relative;
            margin-bottom: var(--vp-space-lg);
        }
        .search-box input {
            width: 100%;
            padding: 14px 20px 14px 48px;
            font-size: 16px;
            border: 2px solid var(--vp-gray-200);
            border-radius: var(--vp-radius-lg);
            background: #fff;
            font-family: var(--vp-font);
            transition: var(--vp-transition-fast);
        }
        .search-box input:focus { border-color: var(--vp-slate); outline: none; box-shadow: 0 0 0 3px rgba(51,78,136,0.15); }
        .search-box i { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: var(--vp-gray-400); font-size: 18px; }

        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: var(--vp-space-lg);
            flex-wrap: wrap;
        }
        .filter-tab {
            padding: 8px 16px;
            border-radius: var(--vp-radius-full);
            border: 2px solid var(--vp-gray-200);
            background: #fff;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            font-family: var(--vp-font);
            transition: var(--vp-transition-fast);
        }
        .filter-tab:hover { border-color: var(--vp-slate); }
        .filter-tab.active { background: var(--vp-slate); color: #fff; border-color: var(--vp-slate); }
        .filter-tab.active-danger { background: #dc2626; color: #fff; border-color: #dc2626; }
        .filter-tab.active-warning { background: #ea580c; color: #fff; border-color: #ea580c; }
        .filter-tab.active-safe { background: #16a34a; color: #fff; border-color: #16a34a; }

        .food-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }

        .food-card {
            background: #fff;
            border-radius: var(--vp-radius-md);
            padding: 20px;
            border: 1px solid var(--vp-gray-200);
            transition: var(--vp-transition);
            position: relative;
            overflow: hidden;
        }
        .food-card:hover { transform: translateY(-2px); box-shadow: var(--vp-shadow-lg); }
        .food-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px; }
        .food-card.deadly::before { background: #dc2626; }
        .food-card.toxic::before { background: #ea580c; }
        .food-card.caution::before { background: #eab308; }
        .food-card.safe::before { background: #22c55e; }

        .food-card h3 { font-size: 16px; color: var(--vp-navy); margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
        .food-card .food-category { font-size: 12px; color: var(--vp-gray-400); margin-bottom: 8px; }
        .food-card .food-desc { font-size: 13px; color: var(--vp-gray-600); line-height: 1.6; margin-bottom: 8px; }
        .food-card .food-symptoms { font-size: 12px; color: var(--vp-gray-500); }
        .food-card .food-symptoms strong { color: var(--vp-gray-700); }

        .count-display { font-size: 14px; color: var(--vp-gray-500); margin-bottom: var(--vp-space-md); }
        .no-results { text-align: center; padding: 48px; color: var(--vp-gray-400); font-size: 15px; }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="vp-page-header">
            <h1><i class="fas fa-skull-crossbones" style="color:var(--vp-red);"></i> Toxic Foods & Plants Guide</h1>
            <p>Know what's dangerous for your cat. Search any food or plant to check if it's safe.</p>
        </div>

        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search any food, plant, or substance..." autofocus>
        </div>

        <div class="filter-tabs">
            <button class="filter-tab active" data-filter="all" onclick="filterItems('all', this)">All</button>
            <button class="filter-tab" data-filter="deadly" onclick="filterItems('deadly', this)">☠️ Deadly</button>
            <button class="filter-tab" data-filter="toxic" onclick="filterItems('toxic', this)">⚠️ Toxic</button>
            <button class="filter-tab" data-filter="caution" onclick="filterItems('caution', this)">⚡ Caution</button>
            <button class="filter-tab" data-filter="safe" onclick="filterItems('safe', this)">✅ Safe</button>
        </div>

        <div class="count-display" id="countDisplay"></div>
        <div class="food-grid" id="foodGrid"></div>
        <div class="no-results hidden" id="noResults"><i class="fas fa-search" style="font-size:32px;display:block;margin-bottom:12px;"></i>No items found matching your search.</div>
    </main>

<script>
const FOODS = [
    // DEADLY
    { name: 'Lilies (all types)', level: 'deadly', category: 'Plants', desc: 'Even small amounts (pollen, water from vase) can cause fatal kidney failure within 24-72 hours.', symptoms: 'Vomiting, lethargy, kidney failure, death' },
    { name: 'Antifreeze (Ethylene Glycol)', level: 'deadly', category: 'Chemicals', desc: 'Sweet-tasting liquid that causes rapid kidney failure. Even 1 teaspoon can be fatal.', symptoms: 'Vomiting, wobbling, seizures, kidney failure' },
    { name: 'Paracetamol / Acetaminophen', level: 'deadly', category: 'Medications', desc: 'ONE tablet can kill a cat. Cats cannot metabolize this drug. NEVER give human painkillers to cats.', symptoms: 'Swollen face, blue gums, liver failure, death' },
    { name: 'Ibuprofen / Aspirin', level: 'deadly', category: 'Medications', desc: 'NSAIDs are extremely toxic to cats. Even small doses cause stomach ulcers and kidney failure.', symptoms: 'Vomiting blood, kidney failure, seizures' },
    { name: 'Rat Poison / Rodenticides', level: 'deadly', category: 'Chemicals', desc: 'Causes internal bleeding or kidney failure depending on type. Also dangerous if cat eats a poisoned rodent.', symptoms: 'Bleeding, weakness, difficulty breathing' },

    // TOXIC
    { name: 'Onions & Garlic', level: 'toxic', category: 'Vegetables', desc: 'Damages red blood cells causing anemia. All forms dangerous: raw, cooked, powdered, in sauces.', symptoms: 'Weakness, pale gums, red/brown urine, lethargy' },
    { name: 'Chocolate', level: 'toxic', category: 'Sweets', desc: 'Contains theobromine. Dark chocolate is most dangerous. Milk chocolate also harmful.', symptoms: 'Vomiting, diarrhea, rapid breathing, seizures' },
    { name: 'Grapes & Raisins', level: 'toxic', category: 'Fruits', desc: 'Can cause sudden kidney failure. Even small amounts are dangerous.', symptoms: 'Vomiting, diarrhea, lethargy, kidney failure' },
    { name: 'Xylitol (Sweetener)', level: 'toxic', category: 'Sweets', desc: 'Found in sugar-free gum, candy, toothpaste. Causes liver failure and hypoglycemia.', symptoms: 'Vomiting, lethargy, seizures, liver failure' },
    { name: 'Alcohol', level: 'toxic', category: 'Beverages', desc: 'Even small amounts cause serious intoxication. Beer, wine, spirits, and foods cooked with alcohol.', symptoms: 'Vomiting, disorientation, tremors, coma' },
    { name: 'Caffeine (Coffee/Tea)', level: 'toxic', category: 'Beverages', desc: 'Coffee, tea, energy drinks, and caffeine pills can cause heart arrhythmia.', symptoms: 'Restlessness, rapid breathing, heart palpitations, tremors' },
    { name: 'Raw Dough (Yeast)', level: 'toxic', category: 'Baked Goods', desc: 'Yeast dough expands in the stomach and produces alcohol as it ferments.', symptoms: 'Bloating, abdominal pain, alcohol poisoning' },
    { name: 'Essential Oils (Tea Tree, etc)', level: 'toxic', category: 'Chemicals', desc: 'Tea tree, eucalyptus, citrus, peppermint oils. Even diffusing near cats can cause toxicity.', symptoms: 'Drooling, wobbling, tremors, liver damage' },
    { name: 'Aloe Vera', level: 'toxic', category: 'Plants', desc: 'The latex layer under the skin contains saponins that are toxic to cats.', symptoms: 'Vomiting, diarrhea, lethargy, tremors' },
    { name: 'Tulips & Daffodils', level: 'toxic', category: 'Plants', desc: 'Bulbs are most toxic. Can cause cardiac issues and severe gastrointestinal distress.', symptoms: 'Vomiting, diarrhea, drooling, heart irregularities' },
    { name: 'Sago Palm', level: 'toxic', category: 'Plants', desc: 'All parts are toxic, especially seeds. Causes liver failure.', symptoms: 'Vomiting, diarrhea, seizures, liver failure' },
    { name: 'Mushrooms (wild)', level: 'toxic', category: 'Vegetables', desc: 'Many wild mushroom species are extremely toxic. Keep cats away from garden mushrooms.', symptoms: 'Varies: vomiting, jaundice, seizures, organ failure' },

    // CAUTION
    { name: 'Raw Fish', level: 'caution', category: 'Proteins', desc: 'Contains thiaminase which destroys vitamin B1. Occasional small amounts OK, but not as regular diet.', symptoms: 'Thiamine deficiency over time: seizures, neurological issues' },
    { name: 'Raw Eggs', level: 'caution', category: 'Proteins', desc: 'Risk of Salmonella and avidin (destroys biotin). Cooked eggs are safe and nutritious.', symptoms: 'Digestive upset, skin/coat problems long-term' },
    { name: 'Milk & Dairy', level: 'caution', category: 'Dairy', desc: 'Most adult cats are lactose intolerant. Small amounts of cheese may be OK. Avoid regular milk.', symptoms: 'Diarrhea, stomach upset, gas' },
    { name: 'Tuna (canned, human)', level: 'caution', category: 'Proteins', desc: 'Occasional treat is fine. Regular feeding can cause mercury buildup and malnutrition.', symptoms: 'Mercury poisoning over time, vitamin E deficiency' },
    { name: 'Liver (excessive)', level: 'caution', category: 'Proteins', desc: 'Small amounts are nutritious. Too much causes vitamin A toxicity.', symptoms: 'Bone deformities, lethargy, weight loss' },
    { name: 'Salt (excessive)', level: 'caution', category: 'Seasonings', desc: 'High-salt foods like chips, pretzels can cause sodium ion poisoning in large amounts.', symptoms: 'Vomiting, diarrhea, tremors, elevated temperature' },
    { name: 'Dog Food', level: 'caution', category: 'Pet Food', desc: 'Not toxic but lacks taurine and nutrients cats need. Should never replace cat food.', symptoms: 'Nutritional deficiencies over time' },
    { name: 'Bones (cooked)', level: 'caution', category: 'Proteins', desc: 'Cooked bones can splinter and cause choking or internal damage. Raw bones are safer but supervised.', symptoms: 'Choking, internal punctures, constipation' },

    // SAFE
    { name: 'Cooked Chicken', level: 'safe', category: 'Proteins', desc: 'Excellent protein source. Plain, boneless, skinless. No seasoning. Great for treats or bland diet.', symptoms: '' },
    { name: 'Cooked Salmon', level: 'safe', category: 'Proteins', desc: 'Rich in omega-3. Must be fully cooked, no bones, no seasoning.', symptoms: '' },
    { name: 'Pumpkin (plain)', level: 'safe', category: 'Vegetables', desc: 'Great for digestion. 1-2 teaspoons of plain canned pumpkin helps with constipation and diarrhea.', symptoms: '' },
    { name: 'Blueberries', level: 'safe', category: 'Fruits', desc: 'Safe in small amounts. Good source of antioxidants and vitamins.', symptoms: '' },
    { name: 'Watermelon (seedless)', level: 'safe', category: 'Fruits', desc: 'Safe treat in small amounts. Remove seeds and rind. Good for hydration.', symptoms: '' },
    { name: 'Cooked Carrots', level: 'safe', category: 'Vegetables', desc: 'Safe and nutritious. Cut into small pieces to prevent choking. Good source of fiber.', symptoms: '' },
    { name: 'Cooked Eggs', level: 'safe', category: 'Proteins', desc: 'Excellent protein source. Fully cooked only (scrambled or boiled). No seasoning.', symptoms: '' },
    { name: 'Catnip', level: 'safe', category: 'Plants', desc: 'Completely safe and non-addictive. Not all cats respond to it (sensitivity is genetic).', symptoms: '' },
    { name: 'Cat Grass (Wheatgrass)', level: 'safe', category: 'Plants', desc: 'Safe and beneficial. Aids digestion and provides fiber. Easy to grow at home.', symptoms: '' },
    { name: 'Bananas', level: 'safe', category: 'Fruits', desc: 'Safe in small amounts. High in sugar so give sparingly. Some cats enjoy the texture.', symptoms: '' },
    { name: 'Rice (cooked)', level: 'safe', category: 'Grains', desc: 'Safe and gentle on stomach. Often used with chicken for bland diet when cat has digestive issues.', symptoms: '' },
    { name: 'Sweet Potato (cooked)', level: 'safe', category: 'Vegetables', desc: 'Safe in small amounts. Good source of fiber and vitamins. Must be plain, cooked, no seasoning.', symptoms: '' },
];

let currentFilter = 'all';

function renderCards(items) {
    const grid = document.getElementById('foodGrid');
    const noResults = document.getElementById('noResults');
    const countDisplay = document.getElementById('countDisplay');

    if (items.length === 0) {
        grid.innerHTML = '';
        noResults.classList.remove('hidden');
        countDisplay.textContent = '';
        return;
    }

    noResults.classList.add('hidden');
    countDisplay.textContent = `Showing ${items.length} item${items.length !== 1 ? 's' : ''}`;

    const levelIcons = { deadly: '☠️', toxic: '⚠️', caution: '⚡', safe: '✅' };
    grid.innerHTML = items.map(f => `
        <div class="food-card ${f.level}">
            <h3>${levelIcons[f.level]} ${f.name}</h3>
            <div class="food-category">${f.category}</div>
            <div class="food-desc">${f.desc}</div>
            ${f.symptoms ? `<div class="food-symptoms"><strong>Symptoms if ingested:</strong> ${f.symptoms}</div>` : '<div class="food-symptoms" style="color:#16a34a;"><strong>✓ Safe for cats</strong> in moderation</div>'}
        </div>
    `).join('');
}

function filterItems(filter, btn) {
    currentFilter = filter;
    document.querySelectorAll('.filter-tab').forEach(t => t.className = 'filter-tab');
    if (btn) {
        const cls = filter === 'deadly' ? 'active-danger' : filter === 'toxic' ? 'active-warning' : filter === 'safe' ? 'active-safe' : 'active';
        btn.classList.add('filter-tab', cls);
    }
    applyFilters();
}

function applyFilters() {
    const query = document.getElementById('searchInput').value.toLowerCase().trim();
    let items = FOODS;
    if (currentFilter !== 'all') items = items.filter(f => f.level === currentFilter);
    if (query) items = items.filter(f => f.name.toLowerCase().includes(query) || f.category.toLowerCase().includes(query) || f.desc.toLowerCase().includes(query));
    renderCards(items);
}

document.getElementById('searchInput').addEventListener('input', applyFilters);
renderCards(FOODS);
</script>
</body>
</html>
