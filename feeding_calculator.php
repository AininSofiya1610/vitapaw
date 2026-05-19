<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$current_page = 'feeding';
$cat_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
$cat_name = 'Your Cat'; $cat_weight = ''; $cat_age = '';

if ($cat_id) {
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    $stmt = $conn->prepare("SELECT pet_name, age, weight FROM cat_profiles WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cat_id, $_SESSION['user_id']);
    $stmt->execute();
    $cat = $stmt->get_result()->fetch_assoc();
    if ($cat) { $cat_name = htmlspecialchars($cat['pet_name']); $cat_weight = $cat['weight']; $cat_age = $cat['age']; }
    $stmt->close(); $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feeding Calculator - <?php echo $cat_name; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .calc-hero {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            border-radius: var(--vp-radius-lg);
            padding: var(--vp-space-xl);
            color: #fff;
            margin-bottom: var(--vp-space-xl);
        }
        .calc-form { display: grid; grid-template-columns: 1fr 1fr; gap: var(--vp-space-md); }
        .result-section { margin-top: var(--vp-space-xl); }
        .portion-card {
            background: #fff;
            border-radius: var(--vp-radius-md);
            padding: var(--vp-space-lg);
            border: 1px solid var(--vp-gray-200);
            text-align: center;
        }
        .portion-card .portion-value { font-size: 36px; font-weight: 800; color: var(--vp-navy); }
        .portion-card .portion-unit { font-size: 14px; color: var(--vp-gray-500); }
        .portion-card .portion-label { font-size: 13px; font-weight: 600; color: var(--vp-gray-600); margin-top: 4px; }
        .portion-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
        .meal-schedule {
            background: var(--vp-gray-50);
            border-radius: var(--vp-radius-md);
            padding: var(--vp-space-lg);
            margin-top: var(--vp-space-lg);
        }
        .meal-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 0; border-bottom: 1px solid var(--vp-gray-200);
        }
        .meal-item:last-child { border-bottom: none; }
        .tips-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
        .tip-item {
            padding: 16px;
            background: var(--vp-gray-50);
            border-radius: var(--vp-radius-sm);
            font-size: 13px;
            color: var(--vp-gray-600);
            line-height: 1.5;
        }
        .tip-item strong { color: var(--vp-navy); display: block; margin-bottom: 4px; }
        .hidden { display: none; }
        @media (max-width: 768px) {
            .calc-form { grid-template-columns: 1fr; }
            .tips-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="calc-hero">
            <h1><i class="fas fa-calculator"></i> Feeding Calculator</h1>
            <p>Calculate exactly how much to feed <?php echo $cat_name; ?> based on weight, age, and activity level.</p>
        </div>

        <div class="vp-card">
            <h3 class="vp-card-title" style="margin-bottom:20px;">Enter <?php echo $cat_name; ?>'s Details</h3>
            <div class="calc-form">
                <div class="vp-form-group">
                    <label class="vp-form-label">Weight (kg) <span class="required">*</span></label>
                    <input type="number" class="vp-form-input" id="catWeight" step="0.1" min="0.5" max="15" placeholder="e.g., 4.5" value="<?php echo $cat_weight; ?>">
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Age (years)</label>
                    <select class="vp-form-select" id="catAge">
                        <option value="kitten" <?php echo ($cat_age && $cat_age < 1) ? 'selected' : ''; ?>>Kitten (0-12 months)</option>
                        <option value="adult" <?php echo ($cat_age && $cat_age >= 1 && $cat_age < 7) ? 'selected' : ''; ?> selected>Adult (1-6 years)</option>
                        <option value="mature" <?php echo ($cat_age && $cat_age >= 7 && $cat_age < 11) ? 'selected' : ''; ?>>Mature (7-10 years)</option>
                        <option value="senior" <?php echo ($cat_age && $cat_age >= 11) ? 'selected' : ''; ?>>Senior (11+ years)</option>
                    </select>
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Activity Level</label>
                    <select class="vp-form-select" id="activityLevel">
                        <option value="indoor">Indoor / Low activity</option>
                        <option value="moderate" selected>Moderate activity</option>
                        <option value="active">Very active / Outdoor</option>
                    </select>
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Body Condition</label>
                    <select class="vp-form-select" id="bodyCondition">
                        <option value="underweight">Underweight (ribs very visible)</option>
                        <option value="ideal" selected>Ideal (ribs felt, slight waist)</option>
                        <option value="overweight">Overweight (ribs hard to feel)</option>
                        <option value="obese">Obese (no waist, belly sags)</option>
                    </select>
                </div>
                <div class="vp-form-group">
                    <label class="vp-form-label">Spayed/Neutered?</label>
                    <select class="vp-form-select" id="neutered">
                        <option value="yes" selected>Yes</option>
                        <option value="no">No (intact)</option>
                    </select>
                </div>
                <div class="vp-form-group" style="display:flex;align-items:flex-end;">
                    <button class="vp-btn vp-btn-gold vp-btn-lg vp-btn-block" onclick="calculateFeeding()">
                        <i class="fas fa-calculator"></i> Calculate
                    </button>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div id="results" class="result-section hidden">
            <div class="vp-card">
                <h3 class="vp-card-title" style="margin-bottom:20px;">📊 Daily Feeding Recommendation for <?php echo $cat_name; ?></h3>

                <div class="portion-grid" id="portionGrid"></div>

                <div class="meal-schedule" id="mealSchedule"></div>
            </div>

            <div class="vp-card vp-mt-lg">
                <h3 class="vp-card-title">💡 Feeding Tips for <?php echo $cat_name; ?></h3>
                <div class="tips-grid" id="tipsGrid"></div>
            </div>

            <div class="vp-card vp-mt-lg">
                <h3 class="vp-card-title">⚖️ Weight Assessment</h3>
                <div id="weightAssessment"></div>
            </div>
        </div>
    </main>

<script>
function calculateFeeding() {
    const weight = parseFloat(document.getElementById('catWeight').value);
    if (!weight || weight < 0.5 || weight > 15) {
        alert('Please enter a valid weight between 0.5 and 15 kg.');
        return;
    }

    const age = document.getElementById('catAge').value;
    const activity = document.getElementById('activityLevel').value;
    const condition = document.getElementById('bodyCondition').value;
    const neutered = document.getElementById('neutered').value;

    // Calculate Resting Energy Requirement (RER)
    // RER = 70 × (body weight in kg)^0.75
    const rer = 70 * Math.pow(weight, 0.75);

    // Calculate Maintenance Energy Requirement (MER) with multipliers
    let multiplier = 1.0;

    // Age multiplier
    const ageMultipliers = { kitten: 2.5, adult: 1.2, mature: 1.1, senior: 1.0 };
    multiplier = ageMultipliers[age];

    // Activity adjustment
    if (activity === 'indoor') multiplier *= 0.85;
    else if (activity === 'active') multiplier *= 1.2;

    // Neutered adjustment
    if (neutered === 'yes') multiplier *= 0.9;

    // Body condition adjustment
    if (condition === 'overweight') multiplier *= 0.85;
    else if (condition === 'obese') multiplier *= 0.75;
    else if (condition === 'underweight') multiplier *= 1.15;

    const dailyCalories = Math.round(rer * multiplier);

    // Convert to food amounts
    const dryFoodGrams = Math.round(dailyCalories / 3.5); // ~3.5 kcal/g for dry food
    const wetFoodGrams = Math.round(dailyCalories / 0.85); // ~0.85 kcal/g for wet food
    const wetFoodCans = (wetFoodGrams / 156).toFixed(1); // standard 156g can
    const waterMl = Math.round(weight * 50); // ~50ml per kg body weight

    // Determine meals per day
    let mealsPerDay = 2;
    let mealSchedule = '';
    if (age === 'kitten') {
        mealsPerDay = 4;
        mealSchedule = `
            <h4 style="margin-bottom:12px;color:var(--vp-navy);">🕐 Recommended Meal Schedule (${mealsPerDay} meals/day)</h4>
            <div class="meal-item"><span><strong>7:00 AM</strong> — Breakfast</span><span>${Math.round(dryFoodGrams/mealsPerDay)}g dry OR ${Math.round(wetFoodGrams/mealsPerDay)}g wet</span></div>
            <div class="meal-item"><span><strong>11:00 AM</strong> — Mid-morning</span><span>${Math.round(dryFoodGrams/mealsPerDay)}g dry OR ${Math.round(wetFoodGrams/mealsPerDay)}g wet</span></div>
            <div class="meal-item"><span><strong>3:00 PM</strong> — Afternoon</span><span>${Math.round(dryFoodGrams/mealsPerDay)}g dry OR ${Math.round(wetFoodGrams/mealsPerDay)}g wet</span></div>
            <div class="meal-item"><span><strong>7:00 PM</strong> — Dinner</span><span>${Math.round(dryFoodGrams/mealsPerDay)}g dry OR ${Math.round(wetFoodGrams/mealsPerDay)}g wet</span></div>`;
    } else {
        mealSchedule = `
            <h4 style="margin-bottom:12px;color:var(--vp-navy);">🕐 Recommended Meal Schedule (${mealsPerDay} meals/day)</h4>
            <div class="meal-item"><span><strong>7:00 AM</strong> — Morning meal</span><span>${Math.round(dryFoodGrams/mealsPerDay)}g dry OR ${Math.round(wetFoodGrams/mealsPerDay)}g wet</span></div>
            <div class="meal-item"><span><strong>6:00 PM</strong> — Evening meal</span><span>${Math.round(dryFoodGrams/mealsPerDay)}g dry OR ${Math.round(wetFoodGrams/mealsPerDay)}g wet</span></div>`;
    }

    // Render portions
    document.getElementById('portionGrid').innerHTML = `
        <div class="portion-card"><div class="portion-value">${dailyCalories}</div><div class="portion-unit">kcal</div><div class="portion-label">Daily Calories</div></div>
        <div class="portion-card"><div class="portion-value">${dryFoodGrams}g</div><div class="portion-unit">per day</div><div class="portion-label">Dry Food (Kibble)</div></div>
        <div class="portion-card"><div class="portion-value">${wetFoodGrams}g</div><div class="portion-unit">≈ ${wetFoodCans} cans</div><div class="portion-label">Wet Food</div></div>
        <div class="portion-card"><div class="portion-value">${waterMl}ml</div><div class="portion-unit">minimum</div><div class="portion-label">Daily Water</div></div>`;

    document.getElementById('mealSchedule').innerHTML = mealSchedule;

    // Age-specific tips
    const ageTips = {
        kitten: [
            { title: '🍼 Kitten Nutrition', text: 'Kittens need food specifically formulated for growth. Never feed adult cat food — it lacks essential nutrients for development.' },
            { title: '📏 Growth Monitoring', text: 'Weigh weekly. Kittens should gain about 100g per week. Slow weight gain may indicate health issues.' },
        ],
        adult: [
            { title: '⚖️ Portion Control', text: 'Use a kitchen scale for accurate portions. "Eyeballing" food amounts is the #1 cause of overweight cats.' },
            { title: '🔄 Mixed Feeding', text: 'Combining wet and dry food provides hydration benefits of wet food and dental benefits of kibble.' },
        ],
        mature: [
            { title: '🧬 Metabolism Changes', text: 'Cats 7+ start losing muscle mass. Consider higher-protein senior formula to maintain lean body mass.' },
            { title: '💊 Joint Support', text: 'Omega-3 supplements can help joint health. Consult your vet about adding fish oil to meals.' },
        ],
        senior: [
            { title: '🫘 Kidney Health', text: 'Senior cats are prone to kidney disease. Wet food helps with hydration. Ask vet about renal-support diets.' },
            { title: '🦷 Dental Considerations', text: 'Older cats may have dental issues. If struggling with kibble, switch to softer wet food or add warm water to dry food.' },
        ],
    };

    const generalTips = [
        { title: '🚰 Hydration', text: 'Place multiple water bowls around the house. Many cats prefer running water — consider a cat water fountain.' },
        { title: '🚫 Free Feeding', text: 'Avoid leaving food out all day. Scheduled meals help control weight and let you monitor appetite changes.' },
    ];

    const tips = [...(ageTips[age] || []), ...generalTips];
    document.getElementById('tipsGrid').innerHTML = tips.map(t => `<div class="tip-item"><strong>${t.title}</strong>${t.text}</div>`).join('');

    // Weight assessment
    const idealWeightRanges = { kitten: [0.5, 5], adult: [3.5, 5.5], mature: [3.5, 6], senior: [3, 5.5] };
    const range = idealWeightRanges[age];
    let assessment = '';

    if (weight < range[0]) {
        assessment = `<div class="vp-alert vp-alert-warning"><i class="fas fa-exclamation-triangle"></i> At ${weight}kg, your cat appears <strong>underweight</strong> for ${age === 'kitten' ? 'a kitten' : 'an ' + age + ' cat'}. Typical healthy range: ${range[0]}-${range[1]}kg. Consider consulting your vet about a weight gain plan.</div>`;
    } else if (weight > range[1]) {
        assessment = `<div class="vp-alert vp-alert-warning"><i class="fas fa-exclamation-triangle"></i> At ${weight}kg, your cat may be <strong>overweight</strong> for ${age === 'kitten' ? 'a kitten' : 'an ' + age + ' cat'}. Typical healthy range: ${range[0]}-${range[1]}kg. The calculated portions above are adjusted to help with gradual, safe weight loss.</div>`;
    } else {
        assessment = `<div class="vp-alert vp-alert-success"><i class="fas fa-check-circle"></i> At ${weight}kg, your cat is within a <strong>healthy weight range</strong> for ${age === 'kitten' ? 'a kitten' : 'an ' + age + ' cat'} (${range[0]}-${range[1]}kg). Keep up the good work!</div>`;
    }
    document.getElementById('weightAssessment').innerHTML = assessment;

    document.getElementById('results').classList.remove('hidden');
    document.getElementById('results').scrollIntoView({ behavior: 'smooth' });
}

// Auto-calculate if weight is pre-filled
if (document.getElementById('catWeight').value) {
    setTimeout(calculateFeeding, 500);
}
</script>
</body>
</html>
