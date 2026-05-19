<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$current_page = 'emergency';
$cat_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Help | Vitapaw</title>
    <link rel="icon" type="image/png" href="images/catfav.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/design_system.css">
    <style>
        .emergency-hero {
            background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%);
            border-radius: var(--vp-radius-lg);
            padding: var(--vp-space-xl);
            color: #fff;
            margin-bottom: var(--vp-space-xl);
            text-align: center;
        }
        .emergency-hero h1 { font-size: 28px; margin-bottom: 8px; }
        .emergency-hero p { color: #fca5a5; font-size: 15px; }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-bottom: var(--vp-space-xl);
        }
        .quick-action {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            background: #fff;
            border-radius: var(--vp-radius-md);
            border: 2px solid var(--vp-gray-200);
            text-decoration: none;
            color: var(--vp-gray-800);
            transition: var(--vp-transition);
        }
        .quick-action:hover { border-color: var(--vp-red); transform: translateY(-2px); box-shadow: var(--vp-shadow-lg); color: var(--vp-gray-800); }
        .quick-action i { font-size: 28px; color: var(--vp-red); flex-shrink: 0; }
        .quick-action strong { display: block; font-size: 15px; margin-bottom: 2px; }
        .quick-action span { font-size: 13px; color: var(--vp-gray-500); }

        .first-aid-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 16px;
        }
        .first-aid-card {
            background: #fff;
            border-radius: var(--vp-radius-md);
            border: 1px solid var(--vp-gray-200);
            overflow: hidden;
        }
        .first-aid-card-header {
            padding: 16px 20px;
            background: var(--vp-gray-50);
            font-weight: 700;
            font-size: 15px;
            color: var(--vp-navy);
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            justify-content: space-between;
        }
        .first-aid-card-body {
            padding: 16px 20px;
            font-size: 13px;
            color: var(--vp-gray-600);
            line-height: 1.7;
            display: none;
        }
        .first-aid-card.open .first-aid-card-body { display: block; }
        .first-aid-card-body ol { padding-left: 20px; }
        .first-aid-card-body li { margin-bottom: 6px; }
        .first-aid-card-body .warning { background: #fef2f2; padding: 10px; border-radius: 6px; border-left: 3px solid #ef4444; margin-top: 8px; font-weight: 500; color: #991b1b; }
    </style>
</head>
<body class="vp-body">
    <?php include 'php/navbar.php'; ?>
    <main class="vp-main">
        <div class="emergency-hero">
            <h1><i class="fas fa-exclamation-triangle"></i> Emergency Help</h1>
            <p>Quick access to emergency resources and first aid guidance for your cat.</p>
        </div>

        <div class="quick-actions">
            <a href="https://www.google.com/maps/search/emergency+vet+clinic+near+me" target="_blank" class="quick-action">
                <i class="fas fa-map-marker-alt"></i>
                <div><strong>Find Emergency Vet Near You</strong><span>Opens Google Maps with nearby emergency vet clinics</span></div>
            </a>
            <a href="https://www.google.com/maps/search/24+hour+vet+clinic+near+me" target="_blank" class="quick-action">
                <i class="fas fa-clock"></i>
                <div><strong>24-Hour Vet Clinics</strong><span>Find clinics open right now</span></div>
            </a>
            <?php if ($cat_id): ?>
            <a href="symptom_checker.php?id=<?php echo $cat_id; ?>" class="quick-action">
                <i class="fas fa-heartbeat"></i>
                <div><strong>Symptom Checker</strong><span>Assess your cat's symptoms for severity</span></div>
            </a>
            <a href="toxic_foods.php?id=<?php echo $cat_id; ?>" class="quick-action">
                <i class="fas fa-skull-crossbones"></i>
                <div><strong>Toxic Foods Guide</strong><span>Check if something your cat ate is dangerous</span></div>
            </a>
            <?php endif; ?>
        </div>

        <div class="vp-card vp-mb-lg">
            <h3 class="vp-card-title" style="margin-bottom:12px;"><i class="fas fa-phone" style="color:var(--vp-red);"></i> Emergency Hotlines</h3>
            <p style="font-size:14px;color:var(--vp-gray-500);margin-bottom:16px;">Save these numbers in your phone for quick access.</p>
            <div style="display:grid;gap:8px;">
                <div style="padding:14px;background:var(--vp-gray-50);border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <div><strong>ASPCA Animal Poison Control</strong><br><span style="font-size:13px;color:var(--vp-gray-500);">24/7 emergency poison helpline (US)</span></div>
                    <a href="tel:+18884264435" class="vp-btn vp-btn-danger vp-btn-sm"><i class="fas fa-phone"></i> (888) 426-4435</a>
                </div>
                <div style="padding:14px;background:var(--vp-gray-50);border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <div><strong>Pet Poison Helpline</strong><br><span style="font-size:13px;color:var(--vp-gray-500);">24/7 worldwide animal poison control</span></div>
                    <a href="tel:+18555647625" class="vp-btn vp-btn-danger vp-btn-sm"><i class="fas fa-phone"></i> (855) 764-7661</a>
                </div>
                <div style="padding:14px;background:var(--vp-gray-50);border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <div><strong>Malaysia Emergency Vet</strong><br><span style="font-size:13px;color:var(--vp-gray-500);">Search for nearest vet in Malaysia</span></div>
                    <a href="https://www.google.com/maps/search/klinik+haiwan+24+jam+berdekatan" target="_blank" class="vp-btn vp-btn-primary vp-btn-sm"><i class="fas fa-map"></i> Find Nearby</a>
                </div>
            </div>
        </div>

        <h3 style="font-size:20px;font-weight:700;color:var(--vp-navy);margin-bottom:16px;"><i class="fas fa-first-aid" style="color:var(--vp-red);"></i> First Aid Guide</h3>
        <div class="first-aid-grid">
            <div class="first-aid-card">
                <div class="first-aid-card-header" onclick="this.parentElement.classList.toggle('open')">
                    <span>🤮 Suspected Poisoning</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="first-aid-card-body">
                    <ol>
                        <li>Remove your cat from the source immediately</li>
                        <li>Try to identify what was ingested and how much</li>
                        <li><strong>Do NOT induce vomiting</strong> unless specifically told to by a vet</li>
                        <li>Call your vet or poison helpline immediately</li>
                        <li>Bring a sample of what was ingested to the vet</li>
                    </ol>
                    <div class="warning">⚠️ Never give your cat milk to "neutralize" poison — this is a myth and can worsen the situation.</div>
                </div>
            </div>

            <div class="first-aid-card">
                <div class="first-aid-card-header" onclick="this.parentElement.classList.toggle('open')">
                    <span>🩸 Bleeding / Wounds</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="first-aid-card-body">
                    <ol>
                        <li>Apply gentle pressure with a clean cloth</li>
                        <li>If bleeding is severe, wrap firmly but not too tight</li>
                        <li>Do NOT apply antiseptic — cats can have reactions to many products</li>
                        <li>Keep your cat calm and still</li>
                        <li>Get to a vet as soon as possible for proper treatment</li>
                    </ol>
                    <div class="warning">⚠️ Cat bites from other cats easily become infected. Even small bite wounds need vet attention within 24 hours.</div>
                </div>
            </div>

            <div class="first-aid-card">
                <div class="first-aid-card-header" onclick="this.parentElement.classList.toggle('open')">
                    <span>⚡ Seizures</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="first-aid-card-body">
                    <ol>
                        <li>Stay calm — don't try to hold or restrain your cat</li>
                        <li>Clear the area of objects your cat could hit</li>
                        <li>Do NOT put anything in your cat's mouth</li>
                        <li>Time the seizure — note the start time and duration</li>
                        <li>After the seizure, keep the room quiet and dim</li>
                        <li>Rush to emergency vet immediately</li>
                    </ol>
                    <div class="warning">⚠️ A seizure lasting more than 5 minutes is a life-threatening emergency.</div>
                </div>
            </div>

            <div class="first-aid-card">
                <div class="first-aid-card-header" onclick="this.parentElement.classList.toggle('open')">
                    <span>😮‍💨 Choking</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="first-aid-card-body">
                    <ol>
                        <li>Open the mouth carefully and look for visible obstruction</li>
                        <li>If you can see the object, try to gently remove with tweezers</li>
                        <li>Do NOT reach blindly into the throat — you could push the object further</li>
                        <li>If you cannot remove it, hold the cat with head pointing down</li>
                        <li>Give 5 sharp blows between the shoulder blades</li>
                        <li>Rush to emergency vet</li>
                    </ol>
                    <div class="warning">⚠️ If your cat is still able to breathe (even with difficulty), go straight to the vet. Only attempt removal if breathing has stopped.</div>
                </div>
            </div>

            <div class="first-aid-card">
                <div class="first-aid-card-header" onclick="this.parentElement.classList.toggle('open')">
                    <span>🌡️ Heatstroke</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="first-aid-card-body">
                    <ol>
                        <li>Move your cat to a cool, shaded area immediately</li>
                        <li>Apply cool (NOT cold/ice) water to paws, ears, and belly</li>
                        <li>Place damp towels on the cat</li>
                        <li>Offer small amounts of cool water to drink</li>
                        <li>Get to a vet immediately — heatstroke can cause organ damage</li>
                    </ol>
                    <div class="warning">⚠️ Signs of heatstroke: panting, drooling, bright red gums, vomiting, uncoordination. Cats regulate heat poorly — never leave a cat in a hot car or enclosed space.</div>
                </div>
            </div>

            <div class="first-aid-card">
                <div class="first-aid-card-header" onclick="this.parentElement.classList.toggle('open')">
                    <span>🚗 Hit by Car / Trauma</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="first-aid-card-body">
                    <ol>
                        <li>Approach carefully — injured cats may bite out of pain/fear</li>
                        <li>Gently slide a board or blanket under the cat to move them</li>
                        <li>Do NOT try to set broken bones or push anything back in place</li>
                        <li>Keep the cat warm and still during transport</li>
                        <li>Rush to emergency vet — internal injuries may not be visible</li>
                    </ol>
                    <div class="warning">⚠️ A cat that appears "fine" after being hit can have serious internal bleeding or injuries. Always get a vet checkup.</div>
                </div>
            </div>
        </div>

        <div class="vp-card vp-mt-lg" style="background:#fef2f2;border:1px solid #fca5a5;">
            <h4 style="color:#991b1b;margin-bottom:8px;">⚠️ Important Reminder</h4>
            <p style="font-size:13px;color:#991b1b;line-height:1.6;">This first aid guide is for immediate stabilization only. It is NOT a substitute for professional veterinary care. Always seek veterinary attention as soon as possible in any emergency situation.</p>
        </div>
    </main>
</body>
</html>
