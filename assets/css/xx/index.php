<?php
require_once 'config/db.php';

// If already logged in, redirect to their dashboard
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    if ($role === 'admin') header('Location: admin/dashboard.php');
    elseif ($role === 'staff') header('Location: staff/dashboard.php');
    else header('Location: user/dashboard.php');
    exit;
}

$error = '';
$success = '';
$mode = $_GET['mode'] ?? 'signin'; // signin | register

// ─── HANDLE SIGN IN ───────────────────────
if ($_POST['action'] ?? '' === 'signin') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (!$email || !$password || !$role) {
        $error = 'Please fill in all fields and select your role.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role=? AND is_active=1");
        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department'] = $user['department'];

            logActivity('Login', 'User logged in successfully');

            if ($role === 'admin') header('Location: admin/dashboard.php');
            elseif ($role === 'staff') header('Location: staff/dashboard.php');
            else header('Location: user/dashboard.php');
            exit;
        } else {
            $error = 'Invalid email, password, or role. Please try again.';
        }
    }
}

// ─── HANDLE REGISTER ─────────────────────
if ($_POST['action'] ?? '' === 'register') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $department = sanitize($_POST['department'] ?? '');

    if (!$name || !$email || !$password || !$role) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!in_array($role, ['staff', 'user'])) {
        $error = 'Invalid role selected. Admin accounts require approval.';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password, role, department) VALUES (?,?,?,?,?)");
            $stmt->bind_param("sssss", $name, $email, $hashed, $role, $department);
            if ($stmt->execute()) {
                addNotification("New Registration: $name", "A new $role account has been created.", 'info', 'admin');
                $success = 'Account created successfully! You can now sign in.';
                $mode = 'signin';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ElectroLab Pro — Sign In / Register</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
  :root{--navy:#0a1628;--navy-light:#1a3355;--gold:#c9a84c;--gold-light:#e8c96e;--white:#fff;--off-white:#f8f6f1;--light-gray:#e8edf5;--text-dark:#0d1f33;--text-mid:#4a6080;}
  html{scroll-behavior:smooth;}
  body{font-family:'DM Sans',sans-serif;background:var(--navy);min-height:100vh;display:flex;flex-direction:column;}

  .bg{position:fixed;inset:0;background:radial-gradient(ellipse at 15% 50%,rgba(201,168,76,0.07) 0%,transparent 55%),linear-gradient(135deg,#06101f 0%,#0a1628 50%,#0c1e3a 100%);}
  .grid-bg{position:fixed;inset:0;background-image:linear-gradient(rgba(201,168,76,0.035) 1px,transparent 1px),linear-gradient(90deg,rgba(201,168,76,0.035) 1px,transparent 1px);background-size:48px 48px;}
  .orb{position:fixed;border-radius:50%;filter:blur(80px);pointer-events:none;}
  .orb1{width:500px;height:500px;background:rgba(201,168,76,0.055);top:-150px;right:-80px;animation:f1 9s ease-in-out infinite;}
  .orb2{width:350px;height:350px;background:rgba(26,51,85,0.45);bottom:-80px;left:-80px;animation:f2 11s ease-in-out infinite;}
  @keyframes f1{0%,100%{transform:translate(0,0);}50%{transform:translate(-25px,35px);}}
  @keyframes f2{0%,100%{transform:translate(0,0);}50%{transform:translate(25px,-25px);}}

  nav{position:relative;z-index:10;padding:0 5%;height:68px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(201,168,76,0.1);background:rgba(10,22,40,0.5);backdrop-filter:blur(16px);}
  .logo{display:flex;align-items:center;gap:12px;text-decoration:none;}
  .logo-icon{width:42px;height:42px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;color:var(--navy);font-weight:700;}
  .logo-name{font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:var(--white);}
  .logo-sub{font-size:10px;color:var(--gold);letter-spacing:2px;text-transform:uppercase;}
  .home-btn{display:flex;align-items:center;gap:7px;padding:9px 18px;background:transparent;color:rgba(255,255,255,0.6);border:1px solid rgba(255,255,255,0.12);border-radius:8px;font-size:13px;cursor:pointer;transition:all .25s;text-decoration:none;font-family:'DM Sans',sans-serif;}
  .home-btn:hover{color:var(--gold);border-color:rgba(201,168,76,0.4);}

  .main{position:relative;z-index:10;flex:1;display:flex;align-items:center;justify-content:center;padding:40px 20px;}

  .auth-container{width:100%;max-width:1000px;display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center;}

  /* LEFT PANEL */
  .left-panel{}
  .auth-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.22);padding:6px 15px;border-radius:30px;color:var(--gold);font-size:11px;font-weight:500;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:22px;}
  .auth-title{font-family:'Playfair Display',serif;font-size:clamp(28px,3.5vw,42px);font-weight:700;color:var(--white);margin-bottom:14px;line-height:1.15;}
  .auth-title span{color:var(--gold);}
  .auth-desc{font-size:15px;color:rgba(255,255,255,0.52);line-height:1.7;margin-bottom:28px;}
  .feature-list{display:flex;flex-direction:column;gap:12px;}
  .feature-item{display:flex;align-items:center;gap:12px;font-size:14px;color:rgba(255,255,255,0.65);}
  .feature-item i{width:32px;height:32px;background:rgba(201,168,76,0.12);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:14px;flex-shrink:0;}

  /* RIGHT PANEL - FORM CARD */
  .form-card{background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.09);border-radius:22px;padding:36px;backdrop-filter:blur(20px);box-shadow:0 24px 60px rgba(0,0,0,0.35);}

  /* TABS */
  .tabs{display:flex;background:rgba(255,255,255,0.06);border-radius:10px;padding:4px;margin-bottom:28px;gap:4px;}
  .tab{flex:1;padding:10px;border-radius:8px;text-align:center;font-size:13.5px;font-weight:500;cursor:pointer;transition:all .25s;color:rgba(255,255,255,0.45);border:none;background:none;font-family:'DM Sans',sans-serif;}
  .tab.active{background:var(--white);color:var(--text-dark);box-shadow:0 2px 8px rgba(0,0,0,0.12);}

  /* ROLE SELECT */
  .role-tabs{display:flex;gap:8px;margin-bottom:18px;}
  .role-tab{flex:1;padding:10px 8px;border-radius:10px;border:1.5px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.03);cursor:pointer;text-align:center;transition:all .25s;}
  .role-tab:hover{border-color:rgba(201,168,76,0.35);}
  .role-tab.sel{border-color:var(--gold);background:rgba(201,168,76,0.1);}
  .role-tab i{font-size:18px;margin-bottom:5px;display:block;}
  .role-tab span{font-size:12px;font-weight:500;color:rgba(255,255,255,0.6);}
  .role-tab.sel span{color:var(--gold);}
  .rt-staff i{color:#6aadff;}
  .rt-admin i{color:var(--gold);}
  .rt-user i{color:#5dd88a;}
  .role-tab.sel .rt-staff-i{color:#6aadff;}

  /* INPUT */
  .fl{display:flex;flex-direction:column;gap:7px;margin-bottom:15px;}
  .fl label{font-size:12.5px;font-weight:500;color:rgba(255,255,255,0.58);letter-spacing:.3px;}
  .fi{width:100%;padding:12px 14px;background:rgba(255,255,255,0.06);border:1.5px solid rgba(255,255,255,0.1);border-radius:9px;font-size:14px;color:var(--white);font-family:'DM Sans',sans-serif;outline:none;transition:all .25s;}
  .fi::placeholder{color:rgba(255,255,255,0.22);}
  .fi:focus{border-color:var(--gold);background:rgba(201,168,76,0.06);box-shadow:0 0 0 3px rgba(201,168,76,0.1);}
  .fi-icon{position:relative;}
  .fi-icon i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:rgba(255,255,255,0.3);font-size:13px;pointer-events:none;}
  .fi-icon .fi{padding-left:38px;}
  .fi-icon .tog{position:absolute;right:13px;top:50%;transform:translateY(-50%);background:none;border:none;color:rgba(255,255,255,0.3);cursor:pointer;font-size:13px;}
  .fi-icon .tog:hover{color:var(--gold);}

  .form-row2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}

  .submit-btn{width:100%;padding:14px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);border:none;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;box-shadow:0 6px 20px rgba(201,168,76,0.4);transition:all .3s;display:flex;align-items:center;justify-content:center;gap:9px;}
  .submit-btn:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(201,168,76,0.52);}

  .err{display:flex;align-items:center;gap:8px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.25);border-radius:9px;padding:12px 14px;color:#fca5a5;font-size:13px;margin-bottom:16px;}
  .suc{display:flex;align-items:center;gap:8px;background:rgba(34,197,94,0.1);border:1px solid rgba(34,197,94,0.25);border-radius:9px;padding:12px 14px;color:#86efac;font-size:13px;margin-bottom:16px;}

  .sec-note{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:20px;font-size:11.5px;color:rgba(255,255,255,0.22);}
  .sec-note i{color:rgba(201,168,76,0.45);}

  @media(max-width:820px){.auth-container{grid-template-columns:1fr;}.left-panel{display:none;}}
</style>
</head>
<body>
<div class="bg"></div><div class="grid-bg"></div>
<div class="orb orb1"></div><div class="orb orb2"></div>

<nav>
  <a href="index.php" class="logo">
    <div class="logo-icon">⚡</div>
    <div>
      <div class="logo-name">ElectroLab Pro</div>
      <div class="logo-sub">Precision Testing Systems</div>
    </div>
  </a>
  <a href="#" class="home-btn"><i class="fas fa-home"></i> Home</a>
</nav>

<div class="main">
  <div class="auth-container">

    <!-- LEFT PANEL -->
    <div class="left-panel">
      <div class="auth-badge"><i class="fas fa-bolt"></i>ISO 17025 Certified Lab</div>
      <h1 class="auth-title">Welcome to <span>ElectroLab</span> Pro</h1>
      <p class="auth-desc">Pakistan's leading electrical testing management system. Digital records, automated tracking, and full quality control — all in one platform.</p>
      <div class="feature-list">
        <div class="feature-item"><i class="fas fa-shield-alt"></i>Secure role-based access control</div>
        <div class="feature-item"><i class="fas fa-database"></i>Real-time MySQL database records</div>
        <div class="feature-item"><i class="fas fa-search"></i>Advanced search & filtering system</div>
        <div class="feature-item"><i class="fas fa-chart-bar"></i>Reports & analytics dashboard</div>
        <div class="feature-item"><i class="fas fa-bell"></i>Live notifications & activity logs</div>
      </div>
    </div>

    <!-- FORM CARD -->
    <div class="form-card">

      <!-- TABS -->
      <div class="tabs">
        <button class="tab <?= $mode==='signin'?'active':'' ?>" onclick="switchTab('signin')">
          <i class="fas fa-sign-in-alt" style="margin-right:6px;"></i>Sign In
        </button>
        <button class="tab <?= $mode==='register'?'active':'' ?>" onclick="switchTab('register')">
          <i class="fas fa-user-plus" style="margin-right:6px;"></i>Create Account
        </button>
      </div>

      <?php if ($error): ?>
      <div class="err"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="suc"><i class="fas fa-check-circle"></i><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <!-- ─── SIGN IN FORM ─── -->
      <form id="signinForm" method="POST" style="display:<?= $mode==='signin'?'block':'none' ?>">
        <input type="hidden" name="action" value="signin">
        <input type="hidden" name="role" id="signinRole" value="staff">

        <p style="font-size:13px;color:rgba(255,255,255,0.5);margin-bottom:14px;font-weight:500;">Select your role:</p>
        <div class="role-tabs">
          <div class="role-tab rt-staff sel" onclick="setRole('staff','signin')">
            <i class="fas fa-hard-hat rt-staff-i"></i>
            <span>Lab Staff</span>
          </div>
          <div class="role-tab rt-admin" onclick="setRole('admin','signin')">
            <i class="fas fa-shield-alt" style="color:var(--gold);"></i>
            <span>Admin</span>
          </div>
          <div class="role-tab rt-user" onclick="setRole('user','signin')">
            <i class="fas fa-user-tie" style="color:#5dd88a;"></i>
            <span>Client</span>
          </div>
        </div>

        <div class="fl">
          <label>Email Address</label>
          <div class="fi-icon">
            <i class="fas fa-envelope"></i>
            <input type="email" name="email" class="fi" placeholder="you@electrolab.pk" required>
          </div>
        </div>
        <div class="fl">
          <label>Password</label>
          <div class="fi-icon">
            <i class="fas fa-lock"></i>
            <input type="password" name="password" class="fi" id="siPass" placeholder="Enter your password" required>
            <button type="button" class="tog" onclick="togglePass('siPass',this)"><i class="fas fa-eye"></i></button>
          </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
          <label style="display:flex;align-items:center;gap:7px;font-size:13px;color:rgba(255,255,255,0.5);cursor:pointer;">
            <input type="checkbox" style="accent-color:var(--gold);"> Remember me
          </label>
          <a href="#" style="font-size:13px;color:var(--gold);text-decoration:none;">Forgot password?</a>
        </div>
        <button type="submit" class="submit-btn"><i class="fas fa-sign-in-alt"></i> Sign In</button>
        <p style="text-align:center;margin-top:16px;font-size:12px;color:rgba(255,255,255,0.3);">
          Don't have an account? <a href="#" onclick="switchTab('register')" style="color:var(--gold);text-decoration:none;">Create one</a>
        </p>
      </form>

      <!-- ─── REGISTER FORM ─── -->
      <form id="registerForm" method="POST" style="display:<?= $mode==='register'?'block':'none' ?>">
        <input type="hidden" name="action" value="register">
        <input type="hidden" name="role" id="regRole" value="user">

        <p style="font-size:13px;color:rgba(255,255,255,0.5);margin-bottom:14px;font-weight:500;">Register as:</p>
        <div class="role-tabs" style="margin-bottom:16px;">
          <div class="role-tab rt-staff" onclick="setRole('staff','register')">
            <i class="fas fa-hard-hat rt-staff-i"></i>
            <span>Lab Staff</span>
          </div>
          <div class="role-tab rt-user sel" onclick="setRole('user','register')">
            <i class="fas fa-user-tie" style="color:#5dd88a;"></i>
            <span>Client</span>
          </div>
        </div>

        <div class="form-row2">
          <div class="fl">
            <label>Full Name *</label>
            <div class="fi-icon"><i class="fas fa-user"></i><input type="text" name="name" class="fi" placeholder="Ahmed Khan" required></div>
          </div>
          <div class="fl">
            <label>Department</label>
            <div class="fi-icon"><i class="fas fa-building"></i><input type="text" name="department" class="fi" placeholder="HV Division"></div>
          </div>
        </div>
        <div class="fl">
          <label>Email Address *</label>
          <div class="fi-icon"><i class="fas fa-envelope"></i><input type="email" name="email" class="fi" placeholder="you@electrolab.pk" required></div>
        </div>
        <div class="form-row2">
          <div class="fl">
            <label>Password *</label>
            <div class="fi-icon">
              <i class="fas fa-lock"></i>
              <input type="password" name="password" class="fi" id="regPass" placeholder="Min 6 characters" required>
              <button type="button" class="tog" onclick="togglePass('regPass',this)"><i class="fas fa-eye"></i></button>
            </div>
          </div>
          <div class="fl">
            <label>Confirm Password *</label>
            <div class="fi-icon"><i class="fas fa-lock"></i><input type="password" name="confirm_password" class="fi" placeholder="Repeat password" required></div>
          </div>
        </div>
        <button type="submit" class="submit-btn"><i class="fas fa-user-plus"></i> Create Account</button>
        <p style="text-align:center;margin-top:16px;font-size:12px;color:rgba(255,255,255,0.3);">
          Already have an account? <a href="#" onclick="switchTab('signin')" style="color:var(--gold);text-decoration:none;">Sign In</a>
        </p>
      </form>

      <div class="sec-note"><i class="fas fa-shield-alt"></i> SSL Encrypted · Secure Authentication · ISO 27001</div>
    </div>
  </div>
</div>

<script>
function switchTab(tab) {
  document.getElementById('signinForm').style.display = tab==='signin' ? 'block' : 'none';
  document.getElementById('registerForm').style.display = tab==='register' ? 'block' : 'none';
  document.querySelectorAll('.tab').forEach((t,i) => t.classList.toggle('active', (tab==='signin'&&i===0)||(tab==='register'&&i===1)));
}

function setRole(role, form) {
  document.getElementById(form==='signin' ? 'signinRole' : 'regRole').value = role;
  const container = form==='signin' ? document.getElementById('signinForm') : document.getElementById('registerForm');
  container.querySelectorAll('.role-tab').forEach(t => t.classList.remove('sel'));
  event.currentTarget.classList.add('sel');
}

function togglePass(id, btn) {
  const inp = document.getElementById(id);
  if (inp.type==='password') { inp.type='text'; btn.innerHTML='<i class="fas fa-eye-slash"></i>'; }
  else { inp.type='password'; btn.innerHTML='<i class="fas fa-eye"></i>'; }
}
</script>
</body>
</html>