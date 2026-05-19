<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$current_page = 'symptom';
$cat_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
$cat_name = 'Your Cat';

if ($cat_id) {
    $conn = new mysqli("localhost", "root", "", "cat_wellness");
    $stmt = $conn->prepare("SELECT pet_name, age, breed, weight FROM cat_profiles WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cat_id, $_SESSION['user_id']);
    $stmt->execute();
    $cat = $stmt->get_result()->fetch_assoc();
    if ($cat) {
        $cat_name = htmlspecialchars($cat['pet_name']);
        $cat_age = $cat['age'];
        $cat_breed = $cat['breed'];
        $cat_weight = $cat['weight'];
    }
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Symptom Checker - <?php echo $cat_name; ?> | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .symptom-hero {
            background: linear-gradient(135deg, #0f172a 0%, #334e88 100%);
            border-radius: var(--vp-radius-lg);
            padding: var(--vp-space-xl);
            color: #fff;
            margin-bottom: var(--vp-space-xl);
        }
        .symptom-hero h1 { font-size: 24px; margin-bottom: 6px; }
        .symptom-hero p { color: var(--vp-gray-300); font-size: 14px; }

        .step-indicator {
            display: flex;
            gap: var(--vp-space-md);
            margin-bottom: var(--vp-space-xl);
        }
        .step {
            flex: 1;
            padding: 12px;
            border-radius: var(--vp-radius-sm);
            background: var(--vp-gray-100);
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            color: var(--vp-gray-400);
            transition: var(--vp-transition);
        }
        .step.active { background: var(--vp-slate); color: #fff; }
        .step.done { background: #dcfce7; color: #15803d; }

        .symptom-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }
        .symptom-option {
            padding: 16px;
            border: 2px solid var(--vp-gray-200);
            border-radius: var(--vp-radius-md);
            cursor: pointer;
            transition: var(--vp-transition-fast);
            text-align: center;
            background: #fff;
        }
        .symptom-option:hover { border-color: var(--vp-slate); transform: translateY(-2px); }
        .symptom-option.selected { border-color: var(--vp-slate); background: #eef2ff; }
        .symptom-option i { font-size: 24px; display: block; margin-bottom: 8px; color: var(--vp-slate); }
        .symptom-option span { font-size: 13px; font-weight: 600; color: var(--vp-gray-700); }

        .result-card {
            border-radius: var(--vp-radius-lg);
            padding: var(--vp-space-xl);
            margin-top: var(--vp-space-lg);
        }
        .result-card h2 { font-size: 22px; margin-bottom: 8px; }
        .result-card .actions-list { margin-top: 16px; }
        .result-card .actions-list li {
            padding: 8px 0;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .result-card .actions-list li i { margin-top: 3px; }

        .hidden { display: none; }

        .duration-options {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .duration-btn {
            padding: 10px 20px;
            border: 2px solid var(--vp-gray-200);
            border-radius: var(--vp-radius-sm);
            background: #fff;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            font-family: var(--vp-font);
            transition: var(--vp-transition-fast);
        }
        .duration-btn:hover, .duration-btn.selected { border-color: var(--vp-slate); background: #eef2ff; }

        .disclaimer {
            margin-top: var(--vp-space-xl);
            padding: var(--vp-space-md);
            background: #fef9c3;
            border-radius: var(--vp-radius-sm);
            font-size: 12px;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>

    <main class="vp-main">
        <div class="symptom-hero">
            <h1><i class="fas fa-heartbeat"></i> Symptom Checker for <?php echo $cat_name; ?></h1>
            <p>Select your cat's symptoms to get guidance on severity and recommended actions.</p>
        </div>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step active" id="stepLabel1">1. Select Symptoms</div>
            <div class="step" id="stepLabel2">2. Duration & Details</div>
            <div class="step" id="stepLabel3">3. Assessment</div>
        </div>

        <!-- Step 1: Symptom Selection -->
        <div id="step1" class="vp-card">
            <div class="vp-card-header">
                <h3 class="vp-card-title">What symptoms is <?php echo $cat_name; ?> showing?</h3>
                <span class="vp-badge vp-badge-blue" id="selectedCount">0 selected</span>
            </div>
            <p style="font-size:14px;color:var(--vp-gray-500);margin-bottom:16px;">Select all that apply. You can pick multiple symptoms.</p>

            <div class="symptom-grid" id="symptomGrid">
                <!-- Symptoms are populated by JS -->
            </div>

            <div style="margin-top:24px;display:flex;justify-content:flex-end;">
                <button class="vp-btn vp-btn-primary vp-btn-lg" onclick="goToStep(2)" id="nextBtn" disabled>
                    Next: Duration & Details <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <!-- Step 2: Duration -->
        <div id="step2" class="vp-card hidden">
            <div class="vp-card-header">
                <h3 class="vp-card-title">How long has this been going on?</h3>
            </div>
            <div class="duration-options" id="durationOptions">
                <button class="duration-btn" data-value="just_now">Just started (today)</button>
                <button class="duration-btn" data-value="1-2_days">1-2 days</button>
                <button class="duration-btn" data-value="3-5_days">3-5 days</button>
                <button class="duration-btn" data-value="1_week">About a week</button>
                <button class="duration-btn" data-value="2_weeks_plus">2+ weeks</button>
            </div>

            <div class="vp-form-group vp-mt-lg">
                <label class="vp-form-label">Any additional notes? (optional)</label>
                <textarea class="vp-form-textarea" id="additionalNotes" placeholder="e.g., Only happens after eating, worse at night, etc."></textarea>
            </div>

            <div style="margin-top:24px;display:flex;justify-content:space-between;">
                <button class="vp-btn vp-btn-outline" onclick="goToStep(1)"><i class="fas fa-arrow-left"></i> Back</button>
                <button class="vp-btn vp-btn-primary vp-btn-lg" onclick="runAssessment()" id="assessBtn" disabled>
                    Get Assessment <i class="fas fa-search"></i>
                </button>
            </div>
        </div>

        <!-- Step 3: Results -->
        <div id="step3" class="hidden">
            <div id="resultContent"></div>

            <div style="margin-top:24px;display:flex;gap:12px;flex-wrap:wrap;">
                <button class="vp-btn vp-btn-outline" onclick="resetChecker()"><i class="fas fa-redo"></i> Check Again</button>
                <?php if ($cat_id): ?>
                <a href="consult.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-primary"><i class="fas fa-calendar-plus"></i> Log Consultation</a>
                <a href="emergency.php?id=<?php echo $cat_id; ?>" class="vp-btn vp-btn-danger"><i class="fas fa-phone"></i> Emergency Help</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="disclaimer">
            <strong>⚠️ Disclaimer:</strong> This symptom checker provides general guidance only and is NOT a substitute for professional veterinary advice. Always consult a qualified veterinarian if you are concerned about your cat's health. In emergencies, contact your nearest emergency vet clinic immediately.
        </div>
    </main>

<script>
// Comprehensive symptom database with severity mappings
const SYMPTOMS = [
    { id: 'vomiting', name: 'Vomiting', icon: 'fa-face-dizzy', category: 'digestive' },
    { id: 'diarrhea', name: 'Diarrhea', icon: 'fa-poop', category: 'digestive' },
    { id: 'not_eating', name: 'Not Eating', icon: 'fa-utensils', category: 'appetite' },
    { id: 'excessive_thirst', name: 'Drinking A Lot', icon: 'fa-glass-water', category: 'appetite' },
    { id: 'lethargy', name: 'Lethargy / Weakness', icon: 'fa-bed', category: 'behavior' },
    { id: 'hiding', name: 'Hiding / Withdrawn', icon: 'fa-eye-slash', category: 'behavior' },
    { id: 'aggression', name: 'Unusual Aggression', icon: 'fa-hand', category: 'behavior' },
    { id: 'excessive_meowing', name: 'Excessive Meowing', icon: 'fa-volume-high', category: 'behavior' },
    { id: 'sneezing', name: 'Sneezing / Runny Nose', icon: 'fa-head-side-cough', category: 'respiratory' },
    { id: 'coughing', name: 'Coughing', icon: 'fa-lungs', category: 'respiratory' },
    { id: 'breathing_difficulty', name: 'Difficulty Breathing', icon: 'fa-wind', category: 'respiratory' },
    { id: 'weight_loss', name: 'Weight Loss', icon: 'fa-arrow-down', category: 'physical' },
    { id: 'limping', name: 'Limping', icon: 'fa-person-walking', category: 'physical' },
    { id: 'hair_loss', name: 'Hair Loss / Bald Patches', icon: 'fa-scissors', category: 'skin' },
    { id: 'scratching', name: 'Excessive Scratching', icon: 'fa-hand-dots', category: 'skin' },
    { id: 'litter_issues', name: 'Litter Box Problems', icon: 'fa-box', category: 'urinary' },
    { id: 'blood_urine', name: 'Blood in Urine', icon: 'fa-droplet', category: 'urinary' },
    { id: 'straining', name: 'Straining to Urinate', icon: 'fa-triangle-exclamation', category: 'urinary' },
    { id: 'eye_discharge', name: 'Eye Discharge', icon: 'fa-eye', category: 'head' },
    { id: 'ear_scratching', name: 'Ear Scratching / Discharge', icon: 'fa-ear-listen', category: 'head' },
    { id: 'bad_breath', name: 'Bad Breath', icon: 'fa-tooth', category: 'head' },
    { id: 'swelling', name: 'Swelling / Lumps', icon: 'fa-circle', category: 'physical' },
    { id: 'seizures', name: 'Seizures / Tremors', icon: 'fa-bolt', category: 'neurological' },
    { id: 'collapse', name: 'Collapse / Fainting', icon: 'fa-person-falling', category: 'neurological' },
];

// Severity rules - which symptom combinations indicate what level
const SEVERITY_RULES = {
    emergency: {
        single: ['breathing_difficulty', 'seizures', 'collapse', 'straining'],
        combos: [
            ['vomiting', 'lethargy', 'not_eating'],
            ['blood_urine', 'straining'],
            ['collapse', 'lethargy'],
        ],
        durationModifiers: { 'just_now': true, '1-2_days': true }
    },
    urgent: {
        single: ['blood_urine', 'not_eating'],
        combos: [
            ['vomiting', 'diarrhea'],
            ['lethargy', 'not_eating'],
            ['excessive_thirst', 'weight_loss'],
            ['coughing', 'breathing_difficulty'],
        ],
        durationModifiers: { '3-5_days': true, '1_week': true }
    },
    monitor: {
        single: ['vomiting', 'diarrhea', 'sneezing', 'coughing', 'limping', 'weight_loss', 'excessive_thirst', 'lethargy'],
    },
    normal: {
        single: ['scratching', 'hair_loss', 'hiding', 'excessive_meowing', 'ear_scratching', 'bad_breath', 'eye_discharge', 'aggression', 'litter_issues'],
    }
};

const ADVICE = {
    emergency: {
        title: '🚨 EMERGENCY — Seek Veterinary Care Immediately',
        color: '#dc2626',
        bg: '#fee2e2',
        actions: [
            'Contact your nearest emergency veterinary clinic RIGHT NOW',
            'Do NOT wait to see if symptoms improve',
            'Keep your cat calm and warm during transport',
            'Do not give any food or medication unless instructed by a vet',
            'Bring any substances your cat may have ingested',
        ]
    },
    urgent: {
        title: '⚠️ URGENT — See a Vet Within 24 Hours',
        color: '#ea580c',
        bg: '#ffedd5',
        actions: [
            'Schedule a veterinary appointment as soon as possible (within 24 hours)',
            'Monitor symptoms closely — if they worsen, treat as emergency',
            'Ensure your cat has access to fresh water',
            'Note the time and frequency of symptoms to share with the vet',
            'Avoid any dietary changes until after the vet visit',
        ]
    },
    monitor: {
        title: '👀 MONITOR — Watch Closely for 24-48 Hours',
        color: '#ca8a04',
        bg: '#fef9c3',
        actions: [
            'Keep a close eye on your cat over the next 24-48 hours',
            'Ensure they are eating, drinking, and using the litter box',
            'If symptoms persist beyond 48 hours, schedule a vet visit',
            'If symptoms worsen at any point, escalate to urgent/emergency care',
            'Keep your cat comfortable in a quiet, warm space',
        ]
    },
    normal: {
        title: '✅ LOW CONCERN — Likely Minor Issue',
        color: '#16a34a',
        bg: '#dcfce7',
        actions: [
            'This is likely a minor or behavioral issue',
            'Try basic home care and environmental adjustments',
            'Schedule a routine vet check-up if symptoms persist beyond a week',
            'Ensure good grooming, clean litter box, and enrichment activities',
            'Monitor for any new or worsening symptoms',
        ]
    }
};

let selectedSymptoms = [];
let selectedDuration = null;

// Build symptom grid
function buildGrid() {
    const grid = document.getElementById('symptomGrid');
    grid.innerHTML = SYMPTOMS.map(s => `
        <div class="symptom-option" data-id="${s.id}" onclick="toggleSymptom(this, '${s.id}')">
            <i class="fas ${s.icon}"></i>
            <span>${s.name}</span>
        </div>
    `).join('');
}

function toggleSymptom(el, id) {
    el.classList.toggle('selected');
    if (selectedSymptoms.includes(id)) {
        selectedSymptoms = selectedSymptoms.filter(s => s !== id);
    } else {
        selectedSymptoms.push(id);
    }
    document.getElementById('selectedCount').textContent = selectedSymptoms.length + ' selected';
    document.getElementById('nextBtn').disabled = selectedSymptoms.length === 0;
}

function goToStep(step) {
    document.getElementById('step1').classList.toggle('hidden', step !== 1);
    document.getElementById('step2').classList.toggle('hidden', step !== 2);
    document.getElementById('step3').classList.toggle('hidden', step !== 3);
    document.getElementById('stepLabel1').className = 'step ' + (step === 1 ? 'active' : (step > 1 ? 'done' : ''));
    document.getElementById('stepLabel2').className = 'step ' + (step === 2 ? 'active' : (step > 2 ? 'done' : ''));
    document.getElementById('stepLabel3').className = 'step ' + (step === 3 ? 'active' : '');
}

// Duration selection
document.getElementById('durationOptions').addEventListener('click', function(e) {
    const btn = e.target.closest('.duration-btn');
    if (!btn) return;
    document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    selectedDuration = btn.dataset.value;
    document.getElementById('assessBtn').disabled = false;
});

function assessSeverity() {
    // Check emergency
    for (let s of selectedSymptoms) {
        if (SEVERITY_RULES.emergency.single.includes(s)) return 'emergency';
    }
    for (let combo of SEVERITY_RULES.emergency.combos) {
        if (combo.every(c => selectedSymptoms.includes(c))) return 'emergency';
    }

    // Duration escalation
    if (selectedDuration === '2_weeks_plus' && selectedSymptoms.length >= 2) return 'urgent';

    // Check urgent
    for (let s of selectedSymptoms) {
        if (SEVERITY_RULES.urgent.single.includes(s) && ['3-5_days','1_week','2_weeks_plus'].includes(selectedDuration)) return 'urgent';
    }
    for (let combo of SEVERITY_RULES.urgent.combos) {
        if (combo.every(c => selectedSymptoms.includes(c))) return 'urgent';
    }

    // Multiple symptoms escalate
    if (selectedSymptoms.length >= 3) return 'urgent';

    // Check monitor
    for (let s of selectedSymptoms) {
        if (SEVERITY_RULES.monitor.single.includes(s)) return 'monitor';
    }

    return 'normal';
}

function runAssessment() {
    const severity = assessSeverity();
    const advice = ADVICE[severity];
    const symptomNames = selectedSymptoms.map(id => SYMPTOMS.find(s => s.id === id)?.name).filter(Boolean);
    const durationLabel = document.querySelector('.duration-btn.selected')?.textContent || 'Not specified';

    const html = `
        <div class="result-card" style="background:${advice.bg};border-left:6px solid ${advice.color};">
            <h2 style="color:${advice.color};">${advice.title}</h2>
            <p style="font-size:14px;color:var(--vp-gray-600);margin-bottom:12px;">
                Based on: <strong>${symptomNames.join(', ')}</strong> — Duration: <strong>${durationLabel}</strong>
            </p>
            <h4 style="margin-bottom:8px;color:var(--vp-gray-700);">Recommended Actions:</h4>
            <ul class="actions-list" style="list-style:none;padding:0;">
                ${advice.actions.map(a => `<li><i class="fas fa-check-circle" style="color:${advice.color};"></i> ${a}</li>`).join('')}
            </ul>
        </div>

        <div class="vp-card vp-mt-lg">
            <h4 class="vp-card-title" style="margin-bottom:12px;">📋 Symptom-Specific Tips</h4>
            <div style="display:grid;gap:8px;">
                ${symptomNames.map(name => `
                    <div style="padding:12px;background:var(--vp-gray-50);border-radius:8px;font-size:14px;">
                        <strong>${name}:</strong> ${getSymptomTip(selectedSymptoms[symptomNames.indexOf(name)])}
                    </div>
                `).join('')}
            </div>
        </div>
    `;

    document.getElementById('resultContent').innerHTML = html;
    goToStep(3);
}

function getSymptomTip(id) {
    const tips = {
        vomiting: 'Occasional vomiting (once) can be normal (hairballs). Repeated vomiting or vomiting blood requires immediate vet attention.',
        diarrhea: 'Ensure hydration. Bland diet (boiled chicken + rice) for 24hrs. Persistent diarrhea or blood = vet visit.',
        not_eating: 'Cats should not go more than 24-48 hours without eating. Hepatic lipidosis (fatty liver) can develop quickly.',
        excessive_thirst: 'Can indicate diabetes, kidney disease, or hyperthyroidism. Track water intake and consult a vet.',
        lethargy: 'Could be pain, infection, or illness. If combined with other symptoms, seek veterinary care promptly.',
        hiding: 'Cats hide when stressed or in pain. Check for environmental changes. Persistent hiding = possible illness.',
        sneezing: 'May be upper respiratory infection, allergens, or foreign body. Watch for colored discharge.',
        coughing: 'Less common in cats than dogs. Can indicate asthma, heartworm, or respiratory infection.',
        breathing_difficulty: 'ALWAYS an emergency. Can indicate fluid in lungs, asthma attack, or heart failure.',
        weight_loss: 'Gradual weight loss over weeks may indicate thyroid issues, diabetes, or organ disease.',
        limping: 'Could be injury, arthritis, or ingrown nail. Check paw pads for foreign objects.',
        hair_loss: 'Can be allergies, parasites (fleas/mites), ringworm, or stress-related over-grooming.',
        scratching: 'Check for fleas first. Could also be allergies, dry skin, or mites.',
        litter_issues: 'Rule out medical causes first (UTI, crystals). Could be behavioral (stress, dirty litter box).',
        blood_urine: 'Can indicate UTI, bladder stones, or feline lower urinary tract disease (FLUTD). Needs vet attention.',
        straining: 'EMERGENCY in male cats — could be urinary blockage which is life-threatening within hours.',
        eye_discharge: 'Clear discharge may be minor. Yellow/green discharge suggests infection requiring antibiotics.',
        ear_scratching: 'Check for dark waxy buildup (ear mites) or redness (infection). Vet can prescribe ear drops.',
        bad_breath: 'Often indicates dental disease. Could also be kidney disease or diabetes.',
        seizures: 'EMERGENCY. Keep cat away from objects, don\'t restrain. Time the seizure and get to vet ASAP.',
        collapse: 'EMERGENCY. Can indicate heart disease, poisoning, or severe illness. Rush to emergency vet.',
        swelling: 'Could be abscess (from fight), tumor, or allergic reaction. Needs vet examination.',
        aggression: 'Sudden aggression often indicates pain. Could also be redirected aggression or hormonal.',
        excessive_meowing: 'In older cats, may indicate cognitive decline or hyperthyroidism. In younger cats, often behavioral.',
    };
    return tips[id] || 'Monitor this symptom and consult your vet if it persists.';
}

function resetChecker() {
    selectedSymptoms = [];
    selectedDuration = null;
    document.querySelectorAll('.symptom-option').forEach(o => o.classList.remove('selected'));
    document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('selected'));
    document.getElementById('selectedCount').textContent = '0 selected';
    document.getElementById('nextBtn').disabled = true;
    document.getElementById('assessBtn').disabled = true;
    document.getElementById('additionalNotes').value = '';
    goToStep(1);
}

buildGrid();
</script>
</body>
</html>
