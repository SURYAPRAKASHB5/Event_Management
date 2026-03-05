<?php
// ============================================================
// POST HANDLER — must be at top before ANY HTML output
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input  = json_decode(file_get_contents('php://input'), true);
    $host   = $input['host']   ?? 'localhost';
    $user   = $input['user']   ?? 'root';
    $pass   = $input['pass']   ?? '';
    $dbname = $input['dbname'] ?? 'event_management';

    $steps = [];

    // Step 1: Test connection
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $steps[] = ['ok' => true,  'msg' => 'Connected'];
    } catch (PDOException $e) {
        $steps[] = ['ok' => false, 'error' => $e->getMessage()];
        echo json_encode(['success' => false, 'message' => 'Cannot connect to MySQL: ' . $e->getMessage(), 'steps' => $steps]);
        exit;
    }

    // Step 2: Create DB & tables
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $pdo->exec("USE `$dbname`");

        $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_name VARCHAR(150) NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(200) NOT NULL,
            username VARCHAR(100) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','staff','student','participant') NOT NULL DEFAULT 'student',
            department_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_email (email),
            UNIQUE KEY uq_username (username)
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_name VARCHAR(200) NOT NULL,
            description TEXT,
            event_date DATE NOT NULL,
            location VARCHAR(200),
            department_id INT NULL,
            staff_id INT NULL,
            capacity INT DEFAULT 100,
            registration_deadline DATE,
            status ENUM('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS event_registrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            event_id INT NOT NULL,
            registration_status ENUM('confirmed','pending','cancelled') DEFAULT 'confirmed',
            attendance_status ENUM('present','absent','not_marked') DEFAULT 'not_marked',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_registration (user_id, event_id)
        ) ENGINE=InnoDB");

        $steps[] = ['ok' => true, 'msg' => 'Tables created'];
    } catch (PDOException $e) {
        $steps[] = ['ok' => false, 'error' => $e->getMessage()];
        echo json_encode(['success' => false, 'message' => 'Table creation failed: ' . $e->getMessage(), 'steps' => $steps]);
        exit;
    }

    // Step 3: Seed demo data
    try {
        $existing = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($existing == 0) {
            $hash = password_hash('password', PASSWORD_DEFAULT);

            $pdo->exec("INSERT INTO departments (department_name, description) VALUES
                ('Computer Science', 'CS department handling tech events'),
                ('Management Studies', 'Business and management department'),
                ('Arts & Design', 'Creative arts and design department'),
                ('Civil Engineering', 'Infrastructure and engineering department'),
                ('Electronics', 'Electronics and communication department')");

            $stmt = $pdo->prepare("INSERT INTO users (name,email,username,password,role,department_id) VALUES(?,?,?,?,?,?)");
            foreach ([
                ['Super Admin',   'admin@ems.com',     'admin',  $hash, 'admin',       null],
                ['John Staff',    'staff@ems.com',     'staff1', $hash, 'staff',       1],
                ['Jane Staff',    'jane@ems.com',      'staff2', $hash, 'staff',       2],
                ['Alice Student', 'alice@ems.com',     'alice',  $hash, 'student',     1],
                ['Bob Student',   'bob@ems.com',       'bob',    $hash, 'student',     2],
                ['Carol Student', 'carol@ems.com',     'carol',  $hash, 'student',     1],
                ['Dave Extern',   'dave@external.com', 'dave',   $hash, 'participant', null],
                ['Eva Extern',    'eva@external.com',  'eva',    $hash, 'participant', null],
            ] as $u) $stmt->execute($u);

            $pdo->exec("INSERT INTO events (event_name,description,event_date,location,department_id,staff_id,capacity,registration_deadline,status) VALUES
                ('Tech Symposium 2026','Annual technology conference','2026-03-15','Main Auditorium',1,2,200,'2026-03-10','upcoming'),
                ('Business Case Study','MBA case study competition','2026-03-20','Seminar Hall B',2,3,80,'2026-03-18','upcoming'),
                ('Design Hackathon','24-hour design sprint competition','2026-04-05','Innovation Lab',3,2,60,'2026-04-01','upcoming'),
                ('Civil Expo 2026','Infrastructure project exhibition','2026-04-12','Exhibition Ground',4,3,150,'2026-04-08','upcoming'),
                ('Electronics Workshop','IoT and embedded systems workshop','2026-02-28','Lab 201',5,2,40,'2026-02-25','ongoing'),
                ('AI & ML Summit','Artificial Intelligence summit','2026-01-20','Conference Hall',1,2,120,'2026-01-15','completed')");

            $pdo->exec("INSERT INTO event_registrations (user_id,event_id,registration_status,attendance_status) VALUES
                (4,1,'confirmed','not_marked'),(5,1,'confirmed','not_marked'),(4,3,'confirmed','not_marked'),
                (6,2,'confirmed','not_marked'),(7,1,'confirmed','not_marked'),(8,2,'confirmed','not_marked'),
                (4,6,'confirmed','present'),(5,6,'confirmed','absent'),(6,6,'confirmed','present'),(7,6,'confirmed','present')");

            $steps[] = ['ok' => true, 'msg' => 'Demo data seeded (8 users, 6 events, 10 registrations)'];
        } else {
            $steps[] = ['ok' => true, 'msg' => "Skipped — already has $existing users"];
        }
    } catch (PDOException $e) {
        $steps[] = ['ok' => false, 'error' => $e->getMessage()];
        echo json_encode(['success' => false, 'message' => 'Seeding failed: ' . $e->getMessage(), 'steps' => $steps]);
        exit;
    }

    // Step 4: Write credentials into config/db.php
    try {
        $configPath = __DIR__ . '/config/db.php';
        $hHost   = var_export($host,   true);
        $hUser   = var_export($user,   true);
        $hPass   = var_export($pass,   true);
        
        $hDbname = var_export($dbname, true);

        $config = <<<PHP
<?php
// Database Configuration — auto-generated by setup.php
define('DB_HOST', $hHost);
define('DB_USER', $hUser);
define('DB_PASS', $hPass);
define('DB_NAME', $hDbname);

function getDBConnection() {
    try {
        \$pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        return \$pdo;
    } catch (PDOException \$e) {
        http_response_code(500);
        die(json_encode(['success' => false, 'message' => 'DB connection failed: ' . \$e->getMessage()]));
    }
}

if (session_status() === PHP_SESSION_NONE) { session_start(); }

function sendJSON(\$data, \$code = 200) {
    http_response_code(\$code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode(\$data);
    exit;
}

function requireAuth(\$roles = []) {
    if (!isset(\$_SESSION['user_id'])) {
        sendJSON(['success' => false, 'message' => 'Unauthorized. Please login.'], 401);
    }
    if (!empty(\$roles) && !in_array(\$_SESSION['role'], \$roles)) {
        sendJSON(['success' => false, 'message' => 'Forbidden. Insufficient permissions.'], 403);
    }
}

if (\$_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
PHP;
        file_put_contents($configPath, $config);
        $steps[] = ['ok' => true, 'msg' => 'config/db.php updated with your credentials'];
    } catch (Exception $e) {
        $steps[] = ['ok' => false, 'error' => 'Could not write config: ' . $e->getMessage()];
    }

    echo json_encode(['success' => true, 'message' => 'Setup complete!', 'steps' => $steps]);
    exit;
}
// ============================================================
// GET — render the setup wizard HTML
// ============================================================
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EMS Setup Wizard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',sans-serif;background:#060b18;color:#f1f5f9;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background-image:radial-gradient(ellipse at 20% 50%,rgba(79,142,247,.08) 0,transparent 60%),radial-gradient(ellipse at 80% 20%,rgba(168,85,247,.08) 0,transparent 60%)}
    .card{background:rgba(15,21,37,.85);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.08);border-radius:24px;padding:44px;width:100%;max-width:660px;box-shadow:0 30px 80px rgba(0,0,0,.6)}
    h1{font-size:30px;font-weight:800;background:linear-gradient(135deg,#e2e8f0,#a5b4fc);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:6px}
    .sub{color:#64748b;font-size:14px;margin-bottom:32px}
    .steps-grid{display:flex;flex-direction:column;gap:6px;margin-bottom:28px}
    .step{display:flex;align-items:center;gap:12px;padding:11px 16px;border-radius:10px;font-size:13px;font-weight:500;background:rgba(255,255,255,.03);transition:.3s}
    .step.ok{background:rgba(34,197,94,.08);color:#4ade80}
    .step.fail{background:rgba(239,68,68,.08);color:#f87171}
    .step.pending{color:#64748b}
    .step .badge{margin-left:auto;font-size:11px;padding:2px 10px;border-radius:20px;font-weight:700}
    .step.ok .badge{background:rgba(34,197,94,.2);color:#4ade80}
    .step.fail .badge{background:rgba(239,68,68,.2);color:#f87171}
    .step.pending .badge{background:rgba(255,255,255,.05);color:#64748b}
    .section-label{font-size:12px;font-weight:700;color:#4f8ef7;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px}
    .field{margin-bottom:14px}
    label{display:block;font-size:12px;font-weight:600;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
    input{width:100%;padding:11px 16px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;color:#f1f5f9;font-size:14px;font-family:inherit;transition:.2s}
    input:focus{outline:none;border-color:#4f8ef7;background:rgba(79,142,247,.06)}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .btn{width:100%;padding:14px;border-radius:12px;background:linear-gradient(135deg,#4f8ef7,#a855f7);color:#fff;font-size:15px;font-weight:700;border:none;cursor:pointer;transition:.2s;font-family:inherit;position:relative;overflow:hidden}
    .btn::after{content:'';position:absolute;inset:0;background:rgba(255,255,255,0);transition:.2s}
    .btn:hover::after{background:rgba(255,255,255,.06)}
    .btn:disabled{opacity:.6;cursor:not-allowed}
    .msg{margin-top:20px;padding:16px 20px;border-radius:12px;font-size:14px;display:none;line-height:1.6}
    .msg.error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.2);color:#f87171}
    .msg.success{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.2);color:#e2e8f0}
    .creds{margin-top:16px;background:rgba(79,142,247,.08);border:1px solid rgba(79,142,247,.15);border-radius:10px;padding:16px}
    .creds-title{font-size:12px;font-weight:700;color:#4f8ef7;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px}
    .cred-row{display:flex;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:1px solid rgba(255,255,255,.04);font-size:13px}
    .cred-row:last-child{border:none}
    .cred-role{color:#94a3b8}
    code{background:rgba(79,142,247,.15);padding:2px 8px;border-radius:6px;font-family:monospace;color:#93c5fd;font-size:12px}
    a{color:#4f8ef7;text-decoration:none;font-weight:600}
    .spinner{width:16px;height:16px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:inline-block;vertical-align:middle;margin-right:8px}
    @keyframes spin{to{transform:rotate(360deg)}}
  </style>
</head>
<body>
<div class="card">
  <h1>🎪 EMS Setup Wizard</h1>
  <p class="sub">Configure your database and initialize the Event Management System</p>

  <div class="steps-grid">
    <div class="step pending" id="s1">🔌 Testing database connection <span class="badge">Pending</span></div>
    <div class="step pending" id="s2">📦 Creating tables <span class="badge">Pending</span></div>
    <div class="step pending" id="s3">🌱 Seeding demo data <span class="badge">Pending</span></div>
    <div class="step pending" id="s4">✅ Updating config/db.php <span class="badge">Pending</span></div>
  </div>

  <form id="setupForm">
    <div class="section-label">🗄️ Database Configuration</div>
    <div class="field"><label>MySQL Host</label><input type="text" id="host" value="localhost" /></div>
    <div class="grid2">
      <div class="field"><label>Username</label><input type="text" id="user" value="root" /></div>
      <div class="field"><label>Password</label><input type="password" id="pass" placeholder="(blank if none)" /></div>
    </div>
    <div class="field"><label>Database Name</label><input type="text" id="dbname" value="event_management" /></div>
    <button type="submit" class="btn" id="setupBtn">🚀 Run Setup</button>
  </form>

  <div class="msg" id="result"></div>
</div>

<script>
function setStep(i, ok, label) {
  const el = document.getElementById('s'+i);
  el.className = 'step ' + (ok ? 'ok' : ok === false ? 'fail' : 'pending');
  el.querySelector('.badge').textContent = ok === true ? '✓ Done' : ok === false ? '✗ Failed' : label || 'Pending';
}

document.getElementById('setupForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('setupBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Setting up…';

  // Reset steps
  [1,2,3,4].forEach(i => setStep(i, null, 'Working…'));

  const body = {
    host:   document.getElementById('host').value.trim(),
    user:   document.getElementById('user').value.trim(),
    pass:   document.getElementById('pass').value,
    dbname: document.getElementById('dbname').value.trim(),
  };

  try {
    const res  = await fetch('setup.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    });

    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch {
      throw new Error('Server returned invalid response: ' + text.substring(0, 120));
    }

    (data.steps || []).forEach((step, i) => setStep(i+1, step.ok, step.error));

    const msg = document.getElementById('result');
    msg.style.display = 'block';

    if (data.success) {
      msg.className = 'msg success';
      msg.innerHTML = `
        <strong>🎉 Setup Complete!</strong> Your EMS database is ready.<br>
        <a href="login.html" style="margin-top:8px;display:inline-block;">→ Go to Login Page</a>
        <div class="creds">
          <div class="creds-title">📋 Demo Credentials — password: <code>password</code></div>
          <div class="cred-row"><span class="cred-role">👑 Admin</span>    <code>admin</code></div>
          <div class="cred-row"><span class="cred-role">👩‍🏫 Staff</span>    <code>staff1</code></div>
          <div class="cred-row"><span class="cred-role">🎓 Student</span>  <code>alice</code></div>
          <div class="cred-row"><span class="cred-role">🌍 Participant</span><code>dave</code></div>
        </div>`;
      btn.innerHTML = '✅ Setup Complete!';
    } else {
      msg.className = 'msg error';
      msg.innerHTML = '<strong>❌ Setup failed:</strong> ' + data.message;
      btn.disabled = false;
      btn.innerHTML = '🔄 Retry Setup';
    }
  } catch(err) {
    const msg = document.getElementById('result');
    msg.style.display = 'block';
    msg.className = 'msg error';
    msg.innerHTML = '<strong>❌ Error:</strong> ' + err.message;
    btn.disabled = false;
    btn.innerHTML = '🔄 Retry Setup';
  }
});
</script>
</body>
</html>
