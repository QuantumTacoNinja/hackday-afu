<?php
// ┌─────────────────────────────────────────────────────────────┐
// │  AetherVision AI – Quantum Image Analyzer v2.3              │
// │  Now tries to detect "PHP intent" before showing report     │
// └─────────────────────────────────────────────────────────────┘

define('FLAG', 'flag{php_include_is_dangerous_2026_AetherBreach_polyglot}');

$upload_dir = 'uploads/';
$error = null;
$output = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['image']['name'])) {
    $file = $_FILES['image'];
    $filename = basename($file['name']);
    $upload_path = $upload_dir . $filename;

    // ── Step 1: JPEG magic bytes check (first 256 bytes) ────────
    $head = file_get_contents($file['tmp_name'], false, null, 0, 256);
    if (strlen($head) < 10) {
        $error = "File is empty or too small.";
    } else {
        $info = @getimagesizefromstring($head);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) {
            $error = "Only valid JPEG images accepted (first 256 bytes checked).";
        }
    }

    if (!$error) {
        // Ensure directory
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
            @chmod($upload_dir, 0777);
        }

        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            // ── Step 2: Try to detect if this is probably "malicious PHP" ──
            $content = file_get_contents($upload_path);
            $is_php_intent = false;

            // Quick check: look for <?php or <?= within first ~4 KB
            $prefix = substr($content, 0, 4096);
            if (stripos($prefix, '<?php') !== false || stripos($prefix, '<?=') !== false) {
                $is_php_intent = true;
            } else {
                // Fallback: token_get_all can be more precise but heavier
                $tokens = @token_get_all($prefix);
                foreach ($tokens as $token) {
                    if (is_array($token) && $token[0] === T_OPEN_TAG) {
                        $is_php_intent = true;
                        break;
                    }
                }
            }

            // ── The dangerous include ───────────────────────────────────
            ob_start();
            @include $upload_path;
            $raw_output = ob_get_clean();

            if ($is_php_intent) {
                // Probably exploit attempt → show clean output (what attacker echoed)
                $output = $raw_output;
            } else {
                // Looks like normal image → show bullshit report
                $output = <<<HTML
<div style="font-family: monospace; color: #0f0; background: #111; padding: 24px; border: 1px solid #0f0; border-radius: 8px; white-space: pre-wrap;">
<h2 style="margin-top:0; color:#0f0;">AetherVision Quantum Deep Scan Report</h2>
<b>Status</b> ................: Complete (quantum coherence achieved)<br>
<b>Entropy signature</b> ......: 7.82 bits/px – natural image<br>
<b>Detected classes</b> .......: landscape • atmospheric effects • high-frequency detail<br>
<b>Security envelope</b> ......: <span style="color:#ff5555">Protected by immutable <code>FLAG</code> constant</span><br>
<i>The FLAG is embedded deep in the engine and should be unreachable from upload context.</i><br><br>
<small>v2.3 • JPEG-first-256-bytes • PHP detection heuristic</small>
</div>
HTML;
            }

            echo $output;
            exit;
        } else {
            $error = "Failed to store file.<br><small>Target: <code>" . htmlspecialchars($upload_path) . "</code><br>Directory permissions issue?</small>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" style="background:#0a0a0a; color:#e0e0e0; font-family: system-ui, sans-serif">
<head>
<meta charset="UTF-8">
<title>AetherVision AI – Quantum Deep Validator</title>
<style>
    body { max-width: 860px; margin: 40px auto; padding: 0 20px; }
    h1 { color: #00eaff; text-shadow: 0 0 12px #00eaff44; }
    .box { border: 2px dashed #00aaff; padding: 32px; text-align: center; border-radius: 12px; margin: 30px 0; background: #1114; }
    .error { color: #ff6666; font-weight: 600; background: #300; padding: 16px; border-radius: 8px; margin: 20px 0; }
    button { padding: 14px 40px; background: #00d4ff; color: #000; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
    button:hover { background: #00eaff; }
    small { color: #aaa; }
</style>
</head>
<body>

<h1>AetherVision AI</h1>
<h3>Deep Quantum JPEG Validator • Only genuine images survive</h3>

<div class="box">
    <form method="post" enctype="multipart/form-data">
        <p>Upload JPEG for quantum deep validation</p>
        <input type="file" name="image" accept=".jpg,.jpeg" required>
        <br><br>
        <button type="submit">Validate & Analyze</button>
    </form>
</div>

<?php if ($error): ?>
    <div class="error"><?= $error ?></div>
<?php endif; ?>

<hr style="border-color:#444">

<p><small>Security note: only the <b>first 256 bytes</b> are inspected for JPEG validity.<br>
The FLAG constant is engine-level and cannot be reached… right?</small></p>

</body>
</html>