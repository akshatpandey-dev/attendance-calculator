<?php
require_once __DIR__ . '/includes/calculate.php';

$dialogues = require __DIR__ . '/includes/dialogues.php';

$result = null;
$error  = null;

// ---------- Handle main calculation ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $previousTotal    = (int) ($_POST['previousTotal'] ?? 0);
    $previousAttended = (int) ($_POST['previousAttended'] ?? 0);
    $newHeld          = (int) ($_POST['newHeld'] ?? 0);
    $newAttended      = (int) ($_POST['newAttended'] ?? 0);
    $target           = (int) ($_POST['target'] ?? 75);

    $errors = [];
    if ($previousTotal < 0)    $errors[] = 'Previous total negative nahi ho sakta.';
    if ($previousAttended < 0) $errors[] = 'Previous attended negative nahi ho sakta.';
    if ($newHeld < 0)          $errors[] = 'New classes negative nahi ho sakte.';
    if ($newAttended < 0)      $errors[] = 'New attended negative nahi ho sakta.';
    if ($previousAttended > $previousTotal) $errors[] = 'Attended, total se zyada nahi ho sakta.';
    if ($newAttended > $newHeld)            $errors[] = 'New attended, new held se zyada nahi ho sakta.';
    if ($target < 1 || $target > 100)       $errors[] = 'Target 1–100% ke beech hona chahiye.';

    if (empty($errors)) {
        $result = calculateAttendance($previousTotal, $previousAttended, $newHeld, $newAttended, $target);
        if ($result === null) {
            $error = 'Koi class nahi? Toh attendance kahan se aayegi? 😭';
        } else {
            $pool = $dialogues[$result['status']] ?? [];
            $result['meme'] = $pool ? $pool[array_rand($pool)] : null;
        }
    } else {
        $error = implode(' ', $errors);
    }
}

// ---------- Target planner (GET) ----------
$targetResult = null;
if (($_GET['action'] ?? '') === 'target') {
    $target           = (int) ($_GET['target'] ?? 75);
    $previousTotal    = (int) ($_GET['previousTotal'] ?? 0);
    $previousAttended = (int) ($_GET['previousAttended'] ?? 0);
    $newHeld          = (int) ($_GET['newHeld'] ?? 0);
    $newAttended      = (int) ($_GET['newAttended'] ?? 0);

    $data = calculateAttendance($previousTotal, $previousAttended, $newHeld, $newAttended, $target);
    if ($data) {
        if ((float) $data['final']['percentage'] >= $target) {
            $targetResult = "Already above {$target}%. Safe bunk: <strong>{$data['safeBunk']}</strong> class" . ($data['safeBunk'] != 1 ? 'es' : '') . ".";
        } else {
            $targetResult = "Need <strong>{$data['requiredToReachTarget']}</strong> consecutive attended class" . ($data['requiredToReachTarget'] != 1 ? 'es' : '') . " to reach <strong>{$target}%</strong>.";
        }
    }
}

// ---------- Bunk simulator (GET) ----------
$bunkResult = null;
if (($_GET['action'] ?? '') === 'bunk') {
    $upcoming         = (int) ($_GET['upcoming'] ?? 0);
    $bunks            = (int) ($_GET['bunks'] ?? 0);
    $previousTotal    = (int) ($_GET['previousTotal'] ?? 0);
    $previousAttended = (int) ($_GET['previousAttended'] ?? 0);
    $newHeld          = (int) ($_GET['newHeld'] ?? 0);
    $newAttended      = (int) ($_GET['newAttended'] ?? 0);

    if ($bunks > $upcoming) {
        $bunkResult = "Bunk count upcoming classes se zyada nahi ho sakta.";
    } else {
        $data = calculateAttendance($previousTotal, $previousAttended, $newHeld + $upcoming, $newAttended + ($upcoming - $bunks), 75);
        if ($data) {
            $pct = (float) $data['final']['percentage'];
            $bunkResult = "After <strong>{$bunks}</strong> bunk(s): <strong>" . number_format($pct, 2) . "%</strong><br>"
                . ($pct >= 75 ? "Mathematically safe. Ab overconfidence mat karna 😎" : "BUNK CANCELLED 🚨 Attendance neeche chali jayegi.");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0A1B2E">
  <title>Attendance Calculator</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="top">
  <div class="brand">
    <div class="brand-icon"><i class="fas fa-calculator"></i></div>
    <span>Attendance Calculator</span>
  </div>
  <nav class="nav">
    <a href="#calculator" title="Calculator"><i class="fas fa-calculator"></i><span>Calculator</span></a>
    <a href="#customise" title="Customise"><i class="fas fa-palette"></i><span>Customise</span></a>
    <button id="soundBtn" title="Toggle sound" aria-pressed="true"><i class="fas fa-volume-up"></i></button>
    <button id="themeBtn" title="Toggle dark mode"><i class="fas fa-moon"></i></button>
  </nav>
</header>

<div class="banner"><span id="bannerText">Attendance calculate kar lo — bunk karne se pehle maths zaroori hai.</span></div>

<main id="calculator">
  <h1 class="hero-title">Attendance<br>Calculator</h1>
  <p class="intro">Calculate your updated attendance after adding new classes, check your safe bunk limit, or find out how many classes you need to attend.</p>
  <div class="line"></div>

  <?php if ($result): ?>
  <section class="result-panel <?= (float) $result['final']['percentage'] >= 75 ? 'success' : 'danger' ?>" id="resultPanel" aria-live="polite" style="display:block">
    <div class="result-top">
      <div class="result-heading">
        <div class="result-icon">
          <?php if ((float) $result['final']['percentage'] >= 75): ?>
            <i class="fas fa-check-circle"></i>
          <?php else: ?>
            <i class="fas fa-exclamation-triangle"></i>
          <?php endif; ?>
        </div>
        <div>
          <div class="result-title">Calculated Result</div>
          <div class="result-sub">Updated just now</div>
        </div>
      </div>
      <div class="status <?= (float) $result['final']['percentage'] >= 75 ? 'safe' : 'danger' ?>">
        <?= (float) $result['final']['percentage'] >= 75 ? 'Safe zone' : 'Needs attention' ?>
      </div>
    </div>

    <div class="result-main">
      <div class="percent"><?= $result['final']['percentage'] ?><small>%</small></div>
      <div class="result-message">
        <?php if ((float) $result['final']['percentage'] >= 75): ?>
          <?php if ($result['safeBunk'] > 0): ?>
            You can miss <strong><?= $result['safeBunk'] ?></strong> more class<?= $result['safeBunk'] != 1 ? 'es' : '' ?> and stay at or above 75%.
          <?php else: ?>
            You are exactly on the safe line. Don't push your luck!
          <?php endif; ?>
        <?php else: ?>
          You need to attend <strong><?= $result['requiredToReachTarget'] ?></strong> consecutive class<?= $result['requiredToReachTarget'] != 1 ? 'es' : '' ?> to reach 75%.
        <?php endif; ?>
      </div>
    </div>

    <div class="result-stats">
      <div class="stat"><div class="stat-label">Attended</div><div class="stat-value"><?= $result['final']['attended'] ?></div></div>
      <div class="stat"><div class="stat-label">Total</div><div class="stat-value"><?= $result['final']['total'] ?></div></div>
      <div class="stat"><div class="stat-label">Safe Bunk</div><div class="stat-value"><?= $result['safeBunk'] ?></div></div>
      <div class="stat"><div class="stat-label">Need To Attend</div><div class="stat-value"><?= $result['requiredToReachTarget'] ?></div></div>
    </div>

    <?php if (!empty($result['meme'])): ?>
    <div class="meme-box">
      <div class="reaction"><?= (float) $result['final']['percentage'] >= 75 ? 'Safe zone — Enjoy.' : 'Danger zone — bunk ka button filhaal uninstall karo.' ?></div>
      <div class="meme"><?= htmlspecialchars($result['meme']) ?></div>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="error-box"><strong>Oops!</strong> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="field">
      <label>Previous Total Classes</label>
      <div class="input"><div class="input-label">Previous Total</div>
        <input name="previousTotal" type="number" min="0" step="1" inputmode="numeric" placeholder="334" value="<?= htmlspecialchars($_POST['previousTotal'] ?? '') ?>">
      </div>
    </div>
    <div class="field">
      <label>Previously Attended</label>
      <div class="input"><div class="input-label">Previously Attended</div>
        <input name="previousAttended" type="number" min="0" step="1" inputmode="numeric" placeholder="283" value="<?= htmlspecialchars($_POST['previousAttended'] ?? '') ?>">
      </div>
    </div>
    <div class="field">
      <label>New Classes Held</label>
      <div class="input"><div class="input-label">New Classes</div>
        <input name="newHeld" type="number" min="0" step="1" inputmode="numeric" placeholder="102" value="<?= htmlspecialchars($_POST['newHeld'] ?? '') ?>">
      </div>
    </div>
    <div class="field">
      <label>New Classes Attended</label>
      <div class="input"><div class="input-label">New Attended</div>
        <input name="newAttended" type="number" min="0" step="1" inputmode="numeric" placeholder="54" value="<?= htmlspecialchars($_POST['newAttended'] ?? '') ?>">
      </div>
    </div>
    <button type="submit" class="calculate"><i class="fas fa-calculator"></i> Calculate</button>
  </form>

  <section class="tools" id="customise">
    <details open>
      <summary><span class="summary-left">Customise Appearance</span><i class="fas fa-chevron-down chevron"></i></summary>
      <div class="tool">
        <div style="margin-bottom:7px">Choose a palette</div>
        <div class="palette-grid">
          <button class="palette active" data-palette="ocean">
            <div class="palette-colors"><span style="background:#0A1B2E"></span><span style="background:#112A46"></span><span style="background:#1B3B5A"></span><span style="background:#557392"></span><span style="background:#C4D2E1"></span></div>
            <div class="palette-name">Ocean Blue</div><div class="palette-code">#0A1B2E</div>
          </button>
          <button class="palette" data-palette="teal">
            <div class="palette-colors"><span style="background:#0D1F23"></span><span style="background:#132E35"></span><span style="background:#2D4A53"></span><span style="background:#69818D"></span><span style="background:#AFB3B7"></span></div>
            <div class="palette-name">Deep Teal</div><div class="palette-code">#0D1F23</div>
          </button>
          <button class="palette" data-palette="plum">
            <div class="palette-colors"><span style="background:#1C1E3A"></span><span style="background:#40263A"></span><span style="background:#6D324F"></span><span style="background:#B85C4A"></span><span style="background:#F7E6C4"></span></div>
            <div class="palette-name">Plum Sunset</div><div class="palette-code">#1C1E3A</div>
          </button>
        </div>
        <div style="margin:15px 0 7px">Appearance</div>
        <div class="mode-row">
          <button class="mode-btn active" data-mode="light">Light</button>
          <button class="mode-btn" data-mode="dark">Dark</button>
          <button class="mode-btn" data-mode="system">System</button>
        </div>
      </div>
    </details>

    <details>
      <summary><span class="summary-left">Target Attendance</span><i class="fas fa-chevron-down chevron"></i></summary>
      <div class="tool">
        <div>Target percentage</div>
        <input class="tool-input" id="target" type="number" min="1" max="100" value="75">
        <button class="tool-btn" id="targetBtn">Calculate Target</button>
        <div id="targetResult" style="margin-top:9px"><?= $targetResult ?></div>
      </div>
    </details>

    <details>
      <summary><span class="summary-left">Bunk Simulator</span><i class="fas fa-chevron-down chevron"></i></summary>
      <div class="tool">
        <div>Upcoming classes</div>
        <input class="tool-input" id="upcoming" type="number" min="0" value="10">
        <div>Classes to bunk</div>
        <input class="tool-input" id="bunks" type="number" min="0" value="4">
        <button class="tool-btn" id="bunkBtn">Simulate</button>
        <div id="bunkResult" style="margin-top:9px"><?= $bunkResult ?></div>
      </div>
    </details>

    <details>
      <summary><span class="summary-left">Result Actions</span><i class="fas fa-chevron-down chevron"></i></summary>
      <div class="tool">
        <div class="actions-row">
          <button class="action-btn" id="copy">Copy</button>
          <button class="action-btn" id="share">Share</button>
          <button class="action-btn" id="print">Print</button>
          <button class="action-btn" id="reset">Reset</button>
        </div>
      </div>
    </details>
  </section>
</main>

<footer class="footer">
  <div class="footer-inner">
    <span>Developed with <i class="ti ti-coffee" style="color:#e74c3c;"></i></span>
    <span>by <strong>Akshat Pandey</strong></span>
  </div>
</footer>

<div class="toast" id="toast"></div>
<script src="assets/script.js"></script>
</body>
</html>