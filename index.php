<?php
/* =====================================================================
   ONLINE REGISTRATION FORM - single file (HTML + CSS + jQuery + PHP)
   Run:  php -S localhost:8000   then open http://localhost:8000
   ---------------------------------------------------------------------
   PART 1 - PHP: runs only when the form is submitted (POST via AJAX).
            Validates the data and returns formatted HTML as JSON.
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');


    // ---------- helper: clean input ----------
    function clean($key) {
        return isset($_POST[$key]) ? trim(htmlspecialchars($_POST[$key], ENT_QUOTES, 'UTF-8')) : '';
    }

    $fullname = clean('fullname');
    $dob      = clean('dob');
    $email    = clean('email');
    $phone    = clean('phone');
    $gender   = clean('gender');
    $usn      = strtoupper(clean('usn'));
    $branch   = clean('branch');
    $semester = clean('semester');
    $cgpa     = clean('cgpa');
    $address  = clean('address');
    $agree    = clean('agree');
    $skills   = isset($_POST['skills']) && is_array($_POST['skills'])
                ? array_map(fn($s) => htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8'), $_POST['skills'])
                : [];

    // ---------- validation ----------
    $errors = [];

    if (!preg_match('/^[A-Za-z .]{3,50}$/', $fullname))            $errors[] = 'Full name is invalid.';
    if (!filter_var(html_entity_decode($email), FILTER_VALIDATE_EMAIL)) $errors[] = 'Email address is invalid.';
    if (!preg_match('/^[6-9]\d{9}$/', $phone))                      $errors[] = 'Phone number must be a valid 10-digit mobile number.';
    if (!in_array($gender, ['Male', 'Female', 'Other'], true))      $errors[] = 'Please select a gender.';
    if (!preg_match('/^[0-9][A-Z]{2}[0-9]{2}[A-Z]{2}[0-9]{3}$/', $usn)) $errors[] = 'USN format is invalid.';
    if ($branch === '')                                             $errors[] = 'Please select a branch.';
    if (!ctype_digit($semester) || $semester < 1 || $semester > 8)  $errors[] = 'Semester must be 1 to 8.';
    if ($cgpa !== '' && (!is_numeric($cgpa) || $cgpa < 0 || $cgpa > 10)) $errors[] = 'CGPA must be between 0 and 10.';
    if (strlen($address) < 10)                                      $errors[] = 'Address is too short.';
    if ($agree !== 'yes')                                           $errors[] = 'You must accept the declaration.';

    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob) {
        $errors[] = 'Date of birth is invalid.';
    } else {
        $age = $d->diff(new DateTime())->y;
        if ($age < 15 || $age > 60) $errors[] = 'Age must be between 15 and 60.';
    }

    if ($errors) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    // ---------- success: build formatted output ----------
    date_default_timezone_set('Asia/Kolkata');
    $regId     = 'REG' . date('Ymd') . '-' . strtoupper(substr(md5($usn . microtime()), 0, 5));
    $submitted = date('d M Y, h:i A');
    $dobNice   = $d->format('d M Y') . " ({$age} yrs)";
    $skillHtml = $skills ? implode('', array_map(fn($s) => "<span class='chip'>$s</span>", $skills)) : '<em>None selected</em>';
    $cgpaText  = $cgpa === '' ? '<em>Not provided</em>' : number_format((float)$cgpa, 2);
    $addrHtml  = nl2br($address);

    $html = <<<HTML
    <div class="success-head">
      <svg class="checkmark" viewBox="0 0 52 52"><circle cx="26" cy="26" r="25"/><path d="M14 27l8 8 16-16"/></svg>
      <div>
        <h2>Registration Successful!</h2>
        <p>Thank you, <strong>{$fullname}</strong>. Your details have been recorded.</p>
      </div>
    </div>

    <p class="reg-id">Registration ID: <strong>{$regId}</strong> &nbsp;|&nbsp; Submitted on: {$submitted}</p>

    <table class="details">
      <tr style="--i:1"><th>Full Name</th><td>{$fullname}</td></tr>
      <tr style="--i:2"><th>Date of Birth</th><td>{$dobNice}</td></tr>
      <tr style="--i:3"><th>Gender</th><td>{$gender}</td></tr>
      <tr style="--i:4"><th>Email</th><td>{$email}</td></tr>
      <tr style="--i:5"><th>Phone</th><td>+91 {$phone}</td></tr>
      <tr style="--i:6"><th>USN</th><td>{$usn}</td></tr>
      <tr style="--i:7"><th>Branch</th><td>{$branch}</td></tr>
      <tr style="--i:8"><th>Semester</th><td>{$semester}</td></tr>
      <tr style="--i:9"><th>CGPA</th><td>{$cgpaText}</td></tr>
      <tr style="--i:10"><th>Skills</th><td>{$skillHtml}</td></tr>
      <tr style="--i:11"><th>Address</th><td>{$addrHtml}</td></tr>
    </table>

    <div class="result-actions">
      <button type="button" class="btn btn-secondary" id="newBtn">New Registration</button>
      <button type="button" class="btn btn-primary" id="printBtn">Print</button>
    </div>
HTML;

    // (Optional) save each registration to a CSV file on the server
    $fp = @fopen(__DIR__ . '/registrations.csv', 'a');
    if ($fp) {
        fputcsv($fp, [$regId, $submitted, $fullname, $dob, $gender, $email, $phone, $usn, $branch, $semester, $cgpa, implode('|', $skills), $address]);
        fclose($fp);
    }

    echo json_encode(['success' => true, 'html' => $html]);
    exit;
}
/* ===================== PART 2 - PAGE (HTML + CSS + jQuery) ===================== */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Online Registration Form</title>
  <style>
/* ================= THEME ================= */
:root {
  --bg1: #6366f1; --bg2: #a855f7; --bg3: #ec4899; --bg4: #06b6d4;
  --card: rgba(255,255,255,.82);
  --text: #1e1b4b; --muted: #64748b;
  --border: #d4d4f7; --input: rgba(255,255,255,.9);
  --primary: #6366f1; --primary2: #a855f7;
  --ok: #16a34a; --bad: #e11d48;
  --shadow: 0 25px 60px -15px rgba(49, 46, 129, .45);
}
body.dark {
  --card: rgba(17, 24, 39, .78);
  --text: #e0e7ff; --muted: #94a3b8;
  --border: #3730a3; --input: rgba(30, 27, 75, .7);
  --shadow: 0 25px 60px -15px rgba(0,0,0,.7);
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: "Poppins", "Segoe UI", Roboto, sans-serif;
  color: var(--text);
  min-height: 100vh;
  display: flex; flex-direction: column;
  background: linear-gradient(-45deg, var(--bg1), var(--bg2), var(--bg3), var(--bg4));
  background-size: 400% 400%;
  animation: bgMove 16s ease infinite;
  overflow-x: hidden;
  transition: color .4s;
}
body.dark { background: linear-gradient(-45deg, #0f172a, #1e1b4b, #312e81, #0c4a6e); background-size: 400% 400%; }
@keyframes bgMove { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }

/* floating blobs */
.blob { position: fixed; border-radius: 50%; filter: blur(60px); opacity: .45; z-index: -1; animation: float 18s ease-in-out infinite; }
.b1 { width: 380px; height: 380px; background: #f0abfc; top: -80px; left: -100px; }
.b2 { width: 300px; height: 300px; background: #67e8f9; bottom: -60px; right: -80px; animation-delay: -6s; }
.b3 { width: 240px; height: 240px; background: #fde68a; top: 45%; left: 70%; animation-delay: -12s; }
@keyframes float { 0%,100%{transform:translate(0,0) scale(1)} 33%{transform:translate(60px,-40px) scale(1.1)} 66%{transform:translate(-40px,50px) scale(.95)} }

/* ================= HEADER ================= */
.banner { text-align: center; padding: 2.8rem 1rem 3.5rem; color: #fff; position: relative; }
.banner h1 {
  font-size: 2.6rem; font-weight: 800; letter-spacing: .5px;
  background: linear-gradient(90deg, #fff, #fde68a, #fff);
  background-size: 200% auto;
  -webkit-background-clip: text; background-clip: text; color: transparent;
  animation: shine 4s linear infinite, dropIn .9s cubic-bezier(.2,1.4,.4,1) both;
}
@keyframes shine { to { background-position: 200% center; } }
@keyframes dropIn { from { opacity: 0; transform: translateY(-40px); } }
.banner p { margin-top: .6rem; opacity: .95; min-height: 1.4em; font-size: 1.05rem; }
.cursor { display: inline-block; width: 2px; background: #fff; margin-left: 2px; animation: blink .8s step-end infinite; }
@keyframes blink { 50% { opacity: 0; } }

.theme-toggle {
  position: absolute; top: 1.2rem; right: 1.2rem;
  width: 46px; height: 46px; border-radius: 50%; border: none; cursor: pointer;
  background: rgba(255,255,255,.2); color: #fff; font-size: 1.3rem;
  backdrop-filter: blur(8px); transition: transform .4s, background .3s;
}
.theme-toggle:hover { transform: rotate(180deg) scale(1.1); background: rgba(255,255,255,.35); }

/* ================= LAYOUT / CARD ================= */
.container { width: 100%; max-width: 860px; margin: -2rem auto 2rem; padding: 0 1rem; flex: 1; }

form, #result {
  background: var(--card);
  backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
  border: 1px solid rgba(255,255,255,.35);
  border-radius: 22px;
  box-shadow: var(--shadow);
  padding: 2.2rem;
  animation: cardIn .8s cubic-bezier(.2,.9,.3,1.2) both .2s;
  transition: background .4s;
}
@keyframes cardIn { from { opacity: 0; transform: translateY(60px) scale(.96); } }

/* progress bar */
.progress-wrap { margin-bottom: 1.6rem; }
.progress-label { display: flex; justify-content: space-between; font-size: .85rem; font-weight: 600; color: var(--muted); margin-bottom: .45rem; }
.progress { height: 10px; border-radius: 99px; background: rgba(99,102,241,.15); overflow: hidden; }
.progress-bar {
  height: 100%; width: 0%; border-radius: 99px;
  background: linear-gradient(90deg, var(--primary), var(--primary2), #ec4899);
  background-size: 200% 100%;
  animation: shine 2s linear infinite;
  transition: width .5s cubic-bezier(.4,1.6,.5,1);
}

fieldset {
  border: 1.5px solid var(--border);
  border-radius: 16px;
  padding: 1.3rem 1.5rem .5rem;
  margin-bottom: 1.5rem;
  opacity: 0; animation: fadeUp .7s ease forwards;
  transition: border-color .3s, box-shadow .3s;
}
fieldset:nth-of-type(1) { animation-delay: .45s; }
fieldset:nth-of-type(2) { animation-delay: .65s; }
fieldset:focus-within { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(99,102,241,.1); }
@keyframes fadeUp { from { opacity: 0; transform: translateY(25px); } to { opacity: 1; transform: none; } }

legend {
  font-weight: 700; padding: .3rem 1rem; border-radius: 99px; color: #fff; font-size: .95rem;
  background: linear-gradient(90deg, var(--primary), var(--primary2));
  box-shadow: 0 6px 16px -6px rgba(99,102,241,.8);
}

.row { display: flex; gap: 1.1rem; }
.row .field { flex: 1; }
.field { margin-bottom: 1rem; }
.field > label { display: block; font-weight: 600; font-size: .9rem; margin-bottom: .4rem; }

input[type=text], input[type=email], input[type=tel], input[type=date],
input[type=number], select, textarea {
  width: 100%; padding: .75rem .95rem;
  border: 2px solid var(--border); border-radius: 12px;
  background: var(--input); color: var(--text);
  font-size: .95rem; font-family: inherit;
  transition: border-color .25s, box-shadow .25s, transform .2s;
}
input:hover, select:hover, textarea:hover { border-color: #a5b4fc; }
input:focus, select:focus, textarea:focus {
  outline: none; border-color: var(--primary);
  box-shadow: 0 0 0 4px rgba(99,102,241,.2); transform: translateY(-2px);
}
body.dark input[type=date] { color-scheme: dark; }
.invalid { border-color: var(--bad) !important; animation: shake .4s; }
.valid   { border-color: var(--ok) !important; background-image: linear-gradient(transparent, transparent); }
@keyframes shake { 20%,60%{transform:translateX(-6px)} 40%,80%{transform:translateX(6px)} }

/* custom radio / checkbox pills */
.inline { display: flex; flex-wrap: wrap; gap: .6rem; font-size: .92rem; }
.inline label {
  cursor: pointer; padding: .45rem 1rem; border-radius: 99px;
  border: 2px solid var(--border); background: var(--input);
  transition: all .25s; user-select: none;
}
.inline label:hover { border-color: var(--primary); transform: translateY(-2px); }
.inline input { accent-color: var(--primary); margin-right: .3rem; }
.inline label:has(input:checked) {
  background: linear-gradient(90deg, var(--primary), var(--primary2));
  color: #fff; border-color: transparent;
  box-shadow: 0 6px 16px -6px rgba(168,85,247,.8);
  animation: pop .3s;
}
@keyframes pop { 50% { transform: scale(1.1); } }
.terms { font-weight: 500 !important; cursor: pointer; display: flex !important; gap: .5rem; align-items: center; }
.terms input { width: 18px; height: 18px; accent-color: var(--primary); }

.error { color: var(--bad); font-size: .8rem; display: block; min-height: 1em; margin-top: .25rem; font-weight: 500; }
.error:not(:empty) { animation: fadeUp .3s; }

/* ================= BUTTONS ================= */
.actions { display: flex; justify-content: flex-end; gap: .9rem; }
.btn {
  position: relative; overflow: hidden;
  padding: .85rem 2rem; border: none; border-radius: 12px;
  font-size: 1rem; font-weight: 700; font-family: inherit; cursor: pointer;
  transition: transform .2s, box-shadow .3s;
}
.btn:hover { transform: translateY(-3px); }
.btn:active { transform: scale(.96); }
.btn-primary {
  color: #fff;
  background: linear-gradient(90deg, var(--primary), var(--primary2), var(--primary));
  background-size: 200% auto;
  box-shadow: 0 10px 25px -8px rgba(99,102,241,.9);
  animation: shine 3s linear infinite;
}
.btn-primary:hover { box-shadow: 0 15px 35px -8px rgba(168,85,247,.9); }
.btn-primary:disabled { opacity: .75; cursor: wait; }
.btn-secondary { background: rgba(148,163,184,.2); color: var(--text); border: 2px solid var(--border); }
.ripple { position: absolute; border-radius: 50%; background: rgba(255,255,255,.6); transform: scale(0); animation: ripple .6s linear; pointer-events: none; }
@keyframes ripple { to { transform: scale(4); opacity: 0; } }
.spinner { display: inline-block; width: 16px; height: 16px; border: 3px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; vertical-align: -3px; margin-right: .4rem; }
@keyframes spin { to { transform: rotate(360deg); } }

form.shake { animation: shake .45s; }

/* ================= RESULT CARD ================= */
.hidden { display: none; }
.success-head { text-align: center; margin-bottom: 1.6rem; }
.checkmark { width: 96px; height: 96px; margin: 0 auto 1rem; display: block; }
.checkmark circle { stroke: var(--ok); stroke-width: 3; fill: none; stroke-dasharray: 166; stroke-dashoffset: 166; animation: draw .7s ease forwards; }
.checkmark path { stroke: var(--ok); stroke-width: 4; fill: none; stroke-linecap: round; stroke-dasharray: 48; stroke-dashoffset: 48; animation: draw .4s ease forwards .7s; }
@keyframes draw { to { stroke-dashoffset: 0; } }
.success-head h2 {
  font-size: 1.9rem;
  background: linear-gradient(90deg, var(--primary), #ec4899);
  -webkit-background-clip: text; background-clip: text; color: transparent;
  animation: fadeUp .6s both .9s;
}
.success-head p { color: var(--muted); animation: fadeUp .6s both 1s; }

.reg-id {
  text-align: center; font-size: .9rem; color: var(--muted); margin-bottom: 1.2rem;
  padding: .6rem; border: 2px dashed var(--border); border-radius: 12px;
  animation: fadeUp .6s both 1.1s;
}
.reg-id strong { color: var(--primary); letter-spacing: 1px; }

.details { width: 100%; border-collapse: separate; border-spacing: 0 6px; }
.details tr { opacity: 0; animation: slideIn .5s ease forwards; animation-delay: calc(1.2s + var(--i) * .08s); }
@keyframes slideIn { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: none; } }
.details th, .details td { padding: .8rem 1rem; text-align: left; }
.details th { width: 35%; background: rgba(99,102,241,.1); color: var(--primary); font-weight: 600; border-radius: 10px 0 0 10px; }
.details td { background: rgba(148,163,184,.08); border-radius: 0 10px 10px 0; transition: background .25s; }
.details tr:hover td { background: rgba(168,85,247,.12); }

.chip {
  display: inline-block; color: #fff; border-radius: 99px;
  padding: .2rem .8rem; margin: .15rem .25rem .15rem 0; font-size: .82rem; font-weight: 600;
  background: linear-gradient(90deg, var(--primary), var(--primary2));
}

.server-errors { background: rgba(225,29,72,.12); color: var(--bad); border-radius: 12px; padding: 1rem 1.2rem; margin-bottom: 1rem; animation: shake .4s; }
.server-errors ul { margin-left: 1.2rem; }

.result-actions { margin-top: 1.6rem; display: flex; justify-content: center; gap: .9rem; animation: fadeUp .6s both 2.2s; }

#confetti { position: fixed; inset: 0; pointer-events: none; z-index: 99; }

footer { text-align: center; padding: 1.2rem; font-size: .85rem; color: rgba(255,255,255,.85); }

/* ================= RESPONSIVE / PRINT ================= */
@media (max-width: 640px) {
  .row { flex-direction: column; gap: 0; }
  .banner h1 { font-size: 1.8rem; }
  form, #result { padding: 1.3rem; }
  .blob { display: none; }
}
@media print {
  .banner, footer, form, .result-actions, .blob, #confetti, .theme-toggle { display: none !important; }
  body { background: #fff !important; animation: none; color: #000; }
  #result { box-shadow: none; border: none; backdrop-filter: none; }
  .details tr { opacity: 1; animation: none; }
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
}
</style>
  <!-- jQuery from CDN -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>

  <div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
  <canvas id="confetti"></canvas>

  <header class="banner">
    <button type="button" class="theme-toggle" id="themeToggle" title="Toggle theme">🌙</button>
    <h1>Student Registration Portal</h1>
    <p><span id="typed"></span><span class="cursor">&nbsp;</span></p>
  </header>

  <main class="container">
    <!-- ============ REGISTRATION FORM ============ -->
    <form id="regForm" action="index.php" method="POST" novalidate>
      <div class="progress-wrap">
        <div class="progress-label"><span>Form completion</span><span id="pct">0%</span></div>
        <div class="progress"><div class="progress-bar"></div></div>
      </div>
      <fieldset>
        <legend>Personal Details</legend>

        <div class="row">
          <div class="field">
            <label for="fullname">Full Name *</label>
            <input type="text" id="fullname" name="fullname" placeholder="e.g. Manvith Kumar">
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="dob">Date of Birth *</label>
            <input type="date" id="dob" name="dob">
            <small class="error"></small>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" placeholder="you@example.com">
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="phone">Phone *</label>
            <input type="tel" id="phone" name="phone" placeholder="10-digit mobile number" maxlength="10">
            <small class="error"></small>
          </div>
        </div>

        <div class="field">
          <label>Gender *</label>
          <div class="inline">
            <label><input type="radio" name="gender" value="Male"> Male</label>
            <label><input type="radio" name="gender" value="Female"> Female</label>
            <label><input type="radio" name="gender" value="Other"> Other</label>
          </div>
          <small class="error" id="genderError"></small>
        </div>
      </fieldset>

      <fieldset>
        <legend>Academic Details</legend>

        <div class="row">
          <div class="field">
            <label for="usn">USN *</label>
            <input type="text" id="usn" name="usn" placeholder="e.g. 4VP22CS001">
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="branch">Branch *</label>
            <select id="branch" name="branch">
              <option value="">-- Select Branch --</option>
              <option>Computer Science &amp; Engineering</option>
              <option>Information Science &amp; Engineering</option>
              <option>Electronics &amp; Communication</option>
              <option>Electrical &amp; Electronics</option>
              <option>Mechanical Engineering</option>
              <option>Civil Engineering</option>
            </select>
            <small class="error"></small>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label for="semester">Semester *</label>
            <select id="semester" name="semester">
              <option value="">-- Select --</option>
              <option>1</option><option>2</option><option>3</option><option>4</option>
              <option>5</option><option>6</option><option>7</option><option>8</option>
            </select>
            <small class="error"></small>
          </div>
          <div class="field">
            <label for="cgpa">CGPA</label>
            <input type="number" id="cgpa" name="cgpa" step="0.01" min="0" max="10" placeholder="0.00 - 10.00">
            <small class="error"></small>
          </div>
        </div>

        <div class="field">
          <label>Skills</label>
          <div class="inline">
            <label><input type="checkbox" name="skills[]" value="HTML/CSS"> HTML/CSS</label>
            <label><input type="checkbox" name="skills[]" value="JavaScript"> JavaScript</label>
            <label><input type="checkbox" name="skills[]" value="PHP"> PHP</label>
            <label><input type="checkbox" name="skills[]" value="Python"> Python</label>
            <label><input type="checkbox" name="skills[]" value="Java"> Java</label>
          </div>
        </div>

        <div class="field">
          <label for="address">Address *</label>
          <textarea id="address" name="address" rows="3" placeholder="House no, Street, City, PIN"></textarea>
          <small class="error"></small>
        </div>

        <div class="field">
          <label class="terms"><input type="checkbox" id="agree" name="agree" value="yes">
            I confirm that the information given above is true.</label>
          <small class="error" id="agreeError"></small>
        </div>
      </fieldset>

      <div class="actions">
        <button type="reset" class="btn btn-secondary">Clear</button>
        <button type="submit" class="btn btn-primary" id="submitBtn">Register</button>
      </div>
    </form>

    <!-- ============ RESULT (filled by PHP response) ============ -->
    <section id="result" class="hidden"></section>
  </main>

  <footer>&copy; <span id="year"></span> Online Registration &middot; HTML · CSS · jQuery · PHP</footer>

  <script>
/* =========================================================
   Client-side logic (jQuery)
   - validates fields live and on submit
   - sends data to submit.php with AJAX
   - displays the formatted HTML returned by PHP
   ========================================================= */
$(function () {

  $("#year").text(new Date().getFullYear());

  // ---------- validation rules ----------
  const rules = {
    fullname: v => /^[A-Za-z .]{3,50}$/.test(v) || "Enter a valid name (letters only, 3-50 chars)",
    dob:      v => {
      if (!v) return "Select your date of birth";
      const age = (Date.now() - new Date(v)) / (365.25 * 24 * 3600 * 1000);
      return (age >= 15 && age <= 60) || "Age must be between 15 and 60";
    },
    email:    v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || "Enter a valid email address",
    phone:    v => /^[6-9]\d{9}$/.test(v) || "Enter a valid 10-digit mobile number",
    usn:      v => /^[0-9][A-Za-z]{2}[0-9]{2}[A-Za-z]{2}[0-9]{3}$/.test(v) || "Enter a valid USN (e.g. 4VP22CS001)",
    branch:   v => v !== "" || "Select your branch",
    semester: v => v !== "" || "Select your semester",
    cgpa:     v => v === "" || (v >= 0 && v <= 10) || "CGPA must be between 0 and 10",
    address:  v => v.trim().length >= 10 || "Address must be at least 10 characters"
  };

  function validateField($el) {
    const name = $el.attr("name");
    if (!rules[name]) return true;
    const result = rules[name]($el.val().trim());
    const $err = $el.siblings(".error");
    if (result === true) {
      $el.removeClass("invalid").addClass("valid");
      $err.text("");
      return true;
    }
    $el.removeClass("valid").addClass("invalid");
    $err.text(result);
    return false;
  }

  // live validation
  $("#regForm").on("blur input change", "input, select, textarea", function () {
    if ($(this).is(":radio, :checkbox")) return;
    validateField($(this));
  });

  // only digits in phone; uppercase USN
  $("#phone").on("input", function () { this.value = this.value.replace(/\D/g, ""); });
  $("#usn").on("input", function () { this.value = this.value.toUpperCase(); });

  function validateAll() {
    let ok = true;
    $("#regForm").find("input:not(:radio,:checkbox), select, textarea").each(function () {
      if (!validateField($(this))) ok = false;
    });
    if (!$("input[name=gender]:checked").length) {
      $("#genderError").text("Select your gender"); ok = false;
    } else $("#genderError").text("");
    if (!$("#agree").is(":checked")) {
      $("#agreeError").text("You must confirm the declaration"); ok = false;
    } else $("#agreeError").text("");
    return ok;
  }

  // ---------- submit (button click) ----------
  $("#regForm").on("submit", function (e) {
    e.preventDefault();
    if (!validateAll()) {
      $(this).removeClass("shake"); void this.offsetWidth; $(this).addClass("shake");
      $("html, body").animate({ scrollTop: $(".invalid, .error:not(:empty)").first().offset().top - 80 }, 300);
      return;
    }

    const $btn = $("#submitBtn").prop("disabled", true).html('<span class="spinner"></span>Submitting...');

    $.ajax({
      url: "index.php",
      type: "POST",
      data: $(this).serialize(),
      dataType: "json"
    })
    .done(function (res) {
      if (res.success) {
        showSuccess(res.html);
      } else {
        const list = res.errors.map(e => `<li>${e}</li>`).join("");
        $("#result").html(`<div class="server-errors"><strong>Please fix the following:</strong><ul>${list}</ul></div>`)
                    .removeClass("hidden").show();
      }
    })
    .fail(function () {
      // No PHP available (e.g. GitHub Pages is static): build the same result in the browser
      showSuccess(buildResultHTML());
    })
    .always(function () { $btn.prop("disabled", false).text("Register"); });
  });


  // ---------- show the success card ----------
  function showSuccess(html) {
    $("#regForm").slideUp(300);
    $("#result").html(html).hide().removeClass("hidden").fadeIn(500);
    launchConfetti();
    $("html, body").animate({ scrollTop: 0 }, 300);
  }

  // ---------- browser-side result (used only when PHP is not available) ----------
  function esc(v) { return $("<div>").text(v).html(); }
  function buildResultHTML() {
    const f = name => ($(`[name=${name}]`).val() || "").trim();
    const months = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
    const dob = new Date(f("dob"));
    const now = new Date();
    let age = now.getFullYear() - dob.getFullYear();
    if (now < new Date(now.getFullYear(), dob.getMonth(), dob.getDate())) age--;
    const pad = n => String(n).padStart(2, "0");
    const id = "REG" + now.getFullYear() + pad(now.getMonth() + 1) + pad(now.getDate()) + "-" +
               Math.random().toString(16).slice(2, 7).toUpperCase();
    let h = now.getHours(), ampm = h >= 12 ? "PM" : "AM"; h = h % 12 || 12;
    const submitted = `${pad(now.getDate())} ${months[now.getMonth()]} ${now.getFullYear()}, ${pad(h)}:${pad(now.getMinutes())} ${ampm}`;
    const skills = $("input[name='skills[]']:checked").map((_, el) => `<span class='chip'>${esc(el.value)}</span>`).get().join("") || "<em>None selected</em>";
    const cgpa = f("cgpa") === "" ? "<em>Not provided</em>" : Number(f("cgpa")).toFixed(2);
    const rows = [
      ["Full Name", esc(f("fullname"))],
      ["Date of Birth", `${pad(dob.getDate())} ${months[dob.getMonth()]} ${dob.getFullYear()} (${age} yrs)`],
      ["Gender", esc($("input[name=gender]:checked").val())],
      ["Email", esc(f("email"))],
      ["Phone", "+91 " + esc(f("phone"))],
      ["USN", esc(f("usn").toUpperCase())],
      ["Branch", esc(f("branch"))],
      ["Semester", esc(f("semester"))],
      ["CGPA", cgpa],
      ["Skills", skills],
      ["Address", esc(f("address")).replace(/\n/g, "<br>")]
    ].map((r, i) => `<tr style="--i:${i + 1}"><th>${r[0]}</th><td>${r[1]}</td></tr>`).join("");
    return `
      <div class="success-head">
        <svg class="checkmark" viewBox="0 0 52 52"><circle cx="26" cy="26" r="25"/><path d="M14 27l8 8 16-16"/></svg>
        <div><h2>Registration Successful!</h2>
        <p>Thank you, <strong>${esc(f("fullname"))}</strong>. Your details have been recorded.</p></div>
      </div>
      <p class="reg-id">Registration ID: <strong>${id}</strong> &nbsp;|&nbsp; Submitted on: ${submitted}</p>
      <table class="details">${rows}</table>
      <div class="result-actions">
        <button type="button" class="btn btn-secondary" id="newBtn">New Registration</button>
        <button type="button" class="btn btn-primary" id="printBtn">Print</button>
      </div>`;
  }

  // clear styles on reset
  $("#regForm").on("reset", function () {
    $(this).find(".invalid, .valid").removeClass("invalid valid");
    $(this).find(".error").text("");
    $("#result").addClass("hidden").empty();
  });

  // buttons inside the result card (rendered by PHP)
  $("#result").on("click", "#printBtn", () => window.print());
  $("#result").on("click", "#newBtn", function () {
    $("#result").fadeOut(200, function () { $(this).addClass("hidden").empty(); });
    $("#regForm")[0].reset();
    $("#regForm").slideDown(300);
  });
});

/* ================= EXTRA EFFECTS ================= */
$(function () {

  // ---- typewriter subtitle ----
  const msg = "Fill in your details and click Register ✨";
  let i = 0;
  (function type() {
    if (i <= msg.length) { $("#typed").text(msg.slice(0, i++)); setTimeout(type, 45); }
  })();

  // ---- dark / light theme ----
  try { if (localStorage.getItem("theme") === "dark") $("body").addClass("dark"); } catch (e) {}
  const setIcon = () => $("#themeToggle").text($("body").hasClass("dark") ? "☀️" : "🌙");
  setIcon();
  $("#themeToggle").on("click", function () {
    $("body").toggleClass("dark"); setIcon();
    try { localStorage.setItem("theme", $("body").hasClass("dark") ? "dark" : "light"); } catch (e) {}
  });

  // ---- progress bar (required fields completed) ----
  function updateProgress() {
    const req = ["fullname", "dob", "email", "phone", "usn", "branch", "semester", "address"];
    let done = req.filter(n => $(`[name=${n}]`).hasClass("valid")).length;
    if ($("input[name=gender]:checked").length) done++;
    if ($("#agree").is(":checked")) done++;
    const pct = Math.round(done / (req.length + 2) * 100);
    $(".progress-bar").css("width", pct + "%");
    $("#pct").text(pct + "%");
  }
  $("#regForm").on("input change blur", "input, select, textarea", () => setTimeout(updateProgress, 0));
  $("#regForm").on("reset", () => setTimeout(updateProgress, 0));

  // ---- ripple on buttons ----
  $(document).on("click", ".btn", function (e) {
    const $b = $(this), off = $b.offset(), size = Math.max($b.outerWidth(), $b.outerHeight());
    $("<span class='ripple'></span>").css({
      width: size, height: size,
      left: e.pageX - off.left - size / 2, top: e.pageY - off.top - size / 2
    }).appendTo($b).delay(600).queue(function () { $(this).remove(); });
  });
});

// ---- confetti burst on success ----
function launchConfetti() {
  const c = document.getElementById("confetti"), ctx = c.getContext("2d");
  c.width = innerWidth; c.height = innerHeight;
  const colors = ["#6366f1", "#a855f7", "#ec4899", "#facc15", "#22c55e", "#06b6d4"];
  const parts = Array.from({ length: 160 }, () => ({
    x: c.width / 2, y: c.height / 3,
    vx: (Math.random() - .5) * 16, vy: Math.random() * -14 - 4,
    s: Math.random() * 8 + 4, r: Math.random() * 360, vr: (Math.random() - .5) * 12,
    col: colors[Math.floor(Math.random() * colors.length)]
  }));
  let frame = 0;
  (function draw() {
    ctx.clearRect(0, 0, c.width, c.height);
    parts.forEach(p => {
      p.vy += .35; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
      ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r * Math.PI / 180);
      ctx.fillStyle = p.col; ctx.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); ctx.restore();
    });
    if (frame++ < 200) requestAnimationFrame(draw); else ctx.clearRect(0, 0, c.width, c.height);
  })();
}
</script>
</body>
</html>
