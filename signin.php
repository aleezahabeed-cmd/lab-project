<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>ElectroLab Pro — Secure Sign In</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

  :root {
    --navy: #0a1628;
    --navy-mid: #112240;
    --navy-light: #1a3355;
    --gold: #c9a84c;
    --gold-light: #e8c96e;
    --gold-pale: #f5e6c0;
    --white: #ffffff;
    --off-white: #f8f6f1;
    --gray: #8899aa;
    --light-gray: #e8edf5;
    --text-dark: #0d1f33;
    --text-mid: #4a6080;
  }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--navy);
    min-height: 100vh;
    display: flex; flex-direction: column;
    position: relative; overflow-x: hidden;
  }

  /* animated background */
  .bg-anim {
    position: fixed; inset: 0; z-index: 0;
    background: radial-gradient(ellipse at 20% 50%, rgba(201,168,76,0.07) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 20%, rgba(26,51,85,0.8) 0%, transparent 60%),
                linear-gradient(135deg, #060e1a 0%, #0a1628 50%, #0d1e38 100%);
  }

  .grid-bg {
    position: fixed; inset: 0; z-index: 0;
    background-image: linear-gradient(rgba(201,168,76,0.04) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(201,168,76,0.04) 1px, transparent 1px);
    background-size: 50px 50px;
  }

  .orb { position: fixed; border-radius: 50%; filter: blur(80px); z-index: 0; pointer-events: none; }
  .orb-1 { width: 600px; height: 600px; background: rgba(201,168,76,0.06); top: -200px; right: -100px; animation: float1 8s ease-in-out infinite; }
  .orb-2 { width: 400px; height: 400px; background: rgba(26,51,85,0.4); bottom: -100px; left: -100px; animation: float2 10s ease-in-out infinite; }

  @keyframes float1 { 0%,100%{transform:translate(0,0);} 50%{transform:translate(-30px,40px);} }
  @keyframes float2 { 0%,100%{transform:translate(0,0);} 50%{transform:translate(30px,-30px);} }

  /* ─── NAVBAR ─── */
  nav {
    position: relative; z-index: 100;
    padding: 0 5%; height: 72px;
    display: flex; align-items: center; justify-content: space-between;
    border-bottom: 1px solid rgba(201,168,76,0.12);
    background: rgba(10,22,40,0.6); backdrop-filter: blur(16px);
  }

  .logo { display: flex; align-items: center; gap: 12px; text-decoration: none; }
  .logo-icon {
    width: 44px; height: 44px;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; color: var(--navy); font-weight: 700;
    box-shadow: 0 4px 15px rgba(201,168,76,0.3);
  }
  .logo-text span:first-child { display: block; font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 700; color: var(--white); }
  .logo-text span:last-child { display: block; font-size: 10px; font-weight: 400; color: var(--gold); letter-spacing: 2px; text-transform: uppercase; }
  .back-btn { display: flex; align-items: center; gap: 8px; padding: 10px 20px; background: transparent; color: rgba(255,255,255,0.6); border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; font-size: 14px; cursor: pointer; transition: all 0.25s; text-decoration: none; font-family: 'DM Sans', sans-serif; }
  .back-btn:hover { color: var(--gold); border-color: rgba(201,168,76,0.4); }

  /* ─── MAIN CONTENT ─── */
  .signin-wrapper { position: relative; z-index: 10; flex: 1; display: flex; align-items: center; justify-content: center; padding: 60px 20px; }
  .signin-container { width: 100%; max-width: 920px; }

  /* ─── STEP INDICATOR ─── */
  .step-indicator { display: flex; align-items: center; justify-content: center; gap: 0; margin-bottom: 48px; }
  .step { display: flex; align-items: center; gap: 10px; color: rgba(255,255,255,0.3); font-size: 13px; font-weight: 500; transition: color 0.3s; }
  .step.active { color: var(--gold); }
  .step.done { color: rgba(201,168,76,0.6); }
  .step-num { width: 28px; height: 28px; border-radius: 50%; border: 1.5px solid currentColor; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600; transition: all 0.3s; }
  .step.active .step-num { background: var(--gold); border-color: var(--gold); color: var(--navy); }
  .step.done .step-num { background: rgba(201,168,76,0.2); }
  .step-line { width: 80px; height: 1px; background: rgba(255,255,255,0.1); margin: 0 8px; }
  .step-line.done { background: rgba(201,168,76,0.4); }

  /* ─── HEADER ─── */
  .signin-header { text-align: center; margin-bottom: 48px; }
  .signin-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(201,168,76,0.1); border: 1px solid rgba(201,168,76,0.25); padding: 6px 16px; border-radius: 30px; color: var(--gold); font-size: 12px; font-weight: 500; letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 20px; }
  .signin-title { font-family: 'Playfair Display', serif; font-size: clamp(28px, 4vw, 42px); font-weight: 700; color: var(--white); margin-bottom: 12px; }
  .signin-title span { color: var(--gold); }
  .signin-sub { font-size: 16px; color: rgba(255,255,255,0.5); max-width: 460px; margin: 0 auto; line-height: 1.6; }

  /* ─── ROLE SELECTION ─── */
  #step1 { display: block; }
  #step2 { display: none; }
  .roles-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 32px; }
  .role-card {
    background: rgba(255,255,255,0.03); border: 1.5px solid rgba(255,255,255,0.08); border-radius: 20px; padding: 36px 24px;
    text-align: center; cursor: pointer; transition: all 0.35s ease; position: relative; overflow: hidden;
  }
  .role-card::after { content: ''; position: absolute; inset: 0; border-radius: 20px; background: radial-gradient(circle at center, rgba(201,168,76,0.06) 0%, transparent 70%); opacity: 0; transition: opacity 0.3s; }
  .role-card:hover { transform: translateY(-6px); border-color: rgba(201,168,76,0.35); }
  .role-card:hover::after { opacity: 1; }
  .role-card.selected { border-color: var(--gold); background: rgba(201,168,76,0.08); transform: translateY(-4px); box-shadow: 0 16px 40px rgba(201,168,76,0.2); }
  .role-card.selected::after { opacity: 1; }
  .role-icon-wrap { width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; font-size: 32px; position: relative; z-index: 1; transition: all 0.3s; }
  .role-card[data-role="staff"] .role-icon-wrap { background: rgba(26,64,125,0.3); color: #6aadff; border: 2px solid rgba(106,173,255,0.2); }
  .role-card[data-role="admin"] .role-icon-wrap { background: rgba(201,168,76,0.15); color: var(--gold); border: 2px solid rgba(201,168,76,0.2); }
  .role-card[data-role="user"] .role-icon-wrap { background: rgba(50,180,100,0.15); color: #5dd88a; border: 2px solid rgba(93,216,138,0.2); }
  .role-card.selected .role-icon-wrap { transform: scale(1.1); box-shadow: 0 8px 24px rgba(201,168,76,0.3); }
  .role-name { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 600; color: var(--white); margin-bottom: 8px; position: relative; z-index: 1; }
  .role-desc { font-size: 13px; color: rgba(255,255,255,0.45); line-height: 1.6; position: relative; z-index: 1; margin-bottom: 18px; }
  .role-perms { display: flex; flex-direction: column; gap: 6px; position: relative; z-index: 1; }
  .perm-item { display: flex; align-items: center; gap: 8px; font-size: 12px; color: rgba(255,255,255,0.4); }
  .perm-item i { font-size: 10px; color: var(--gold); opacity: 0.7; }
  .role-select-badge { position: absolute; top: 16px; right: 16px; width: 24px; height: 24px; border-radius: 50%; background: var(--gold); color: var(--navy); display: none; align-items: center; justify-content: center; font-size: 11px; z-index: 2; }
  .role-card.selected .role-select-badge { display: flex; }

  .proceed-btn { width: 100%; padding: 16px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--navy); border: none; border-radius: 12px; font-size: 16px; font-weight: 600; cursor: pointer; font-family: 'DM Sans', sans-serif; box-shadow: 0 8px 24px rgba(201,168,76,0.4); transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; opacity: 0.4; pointer-events: none; }
  .proceed-btn.enabled { opacity: 1; pointer-events: all; }
  .proceed-btn.enabled:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(201,168,76,0.5); }

  /* ─── SIGN IN / CREATE ACCOUNT FORM (unified but toggle mode) ─── */
  .form-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 48px; backdrop-filter: blur(20px); max-width: 500px; margin: 0 auto; box-shadow: 0 24px 60px rgba(0,0,0,0.4); transition: all 0.2s; }
  @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
  .form-card { animation: slideUp 0.4s ease; }

  .form-role-header { display: flex; align-items: center; gap: 16px; margin-bottom: 28px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
  .form-role-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
  .form-role-label { font-size: 12px; color: var(--gold); letter-spacing: 1px; text-transform: uppercase; font-weight: 500; }
  .form-role-name { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: var(--white); }
  .change-role { margin-left: auto; font-size: 12px; color: rgba(255,255,255,0.4); cursor: pointer; text-decoration: none; transition: color 0.2s; background: none; border: none; }
  .change-role:hover { color: var(--gold); }
  .form-group { margin-bottom: 20px; }
  .form-label { display: block; font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.6); margin-bottom: 8px; letter-spacing: 0.5px; }
  .form-input { width: 100%; padding: 14px 16px; background: rgba(255,255,255,0.06); border: 1.5px solid rgba(255,255,255,0.1); border-radius: 10px; font-size: 15px; color: var(--white); font-family: 'DM Sans', sans-serif; transition: all 0.25s; outline: none; }
  .form-input::placeholder { color: rgba(255,255,255,0.25); }
  .form-input:focus { border-color: var(--gold); background: rgba(201,168,76,0.06); box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
  .input-icon-wrap { position: relative; }
  .input-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.3); font-size: 14px; pointer-events: none; }
  .input-icon-wrap .form-input { padding-left: 44px; }
  .password-toggle { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.3); cursor: pointer; font-size: 14px; background: none; border: none; }
  .password-toggle:hover { color: var(--gold); }

  .form-options { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
  .remember-me { display: flex; align-items: center; gap: 8px; cursor: pointer; }
  .remember-me input { accent-color: var(--gold); width: 16px; height: 16px; cursor: pointer; }
  .remember-me span { font-size: 13px; color: rgba(255,255,255,0.5); }
  .forgot-link { font-size: 13px; color: var(--gold); text-decoration: none; transition: opacity 0.2s; }
  .forgot-link:hover { opacity: 0.75; }

  .action-btn { width: 100%; padding: 15px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--navy); border: none; border-radius: 10px; font-size: 15px; font-weight: 600; cursor: pointer; font-family: 'DM Sans', sans-serif; box-shadow: 0 6px 20px rgba(201,168,76,0.4); transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 6px; }
  .action-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(201,168,76,0.55); }
  .action-btn:active { transform: scale(0.98); }
  .action-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

  .toggle-auth-mode { margin-top: 24px; text-align: center; font-size: 13px; color: rgba(255,255,255,0.4); border-top: 1px solid rgba(255,255,255,0.08); padding-top: 22px; }
  .toggle-auth-mode a { color: var(--gold); text-decoration: none; font-weight: 500; cursor: pointer; margin-left: 6px; }
  .toggle-auth-mode a:hover { text-decoration: underline; }

  .security-note { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 32px; font-size: 12px; color: rgba(255,255,255,0.25); }
  .alert-message { background: rgba(220,53,69,0.2); border-left: 3px solid #dc3545; color: #ffb3b3; padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 20px; backdrop-filter: blur(8px); display: none; }
  .alert-message.show { display: block; }
  .shake-card { animation: shake 0.4s ease; }
  @keyframes shake { 0%,100%{transform:translateX(0);} 20%{transform:translateX(-8px);} 40%{transform:translateX(8px);} 60%{transform:translateX(-5px);} 80%{transform:translateX(5px);} }
  @media (max-width: 720px) { .roles-grid { grid-template-columns: 1fr; } .form-card { padding: 32px 24px; } .step-line { width: 40px; } }
</style>
</head>
<body>

<div class="bg-anim"></div>
<div class="grid-bg"></div>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<nav>
  <a href="index.html" class="logo">
    <div class="logo-icon">⚡</div>
    <div class="logo-text"><span>ElectroLab Pro</span><span>Precision Testing Systems</span></div>
  </a>
  <a href="index.html" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav>

<div class="signin-wrapper">
  <div class="signin-container">
    <div class="step-indicator">
      <div class="step active" id="stepDot1"><div class="step-num">1</div><span>Choose Role</span></div>
      <div class="step-line" id="stepLine1"></div>
      <div class="step" id="stepDot2"><div class="step-num">2</div><span>Sign In</span></div>
    </div>

    <!-- STEP 1: Role Selection -->
    <div id="step1">
      <div class="signin-header">
        <div class="signin-badge"><i class="fas fa-lock"></i>Secure Access Portal</div>
        <h1 class="signin-title">Select Your <span>Role</span></h1>
        <p class="signin-sub">Choose the role that matches your access level to proceed.</p>
      </div>
      <div class="roles-grid">
        <div class="role-card" data-role="staff" onclick="selectRole('staff')">
          <div class="role-select-badge"><i class="fas fa-check"></i></div>
          <div class="role-icon-wrap"><i class="fas fa-hard-hat"></i></div>
          <div class="role-name">Lab Staff</div>
          <div class="role-desc">Laboratory technicians and testing engineers.</div>
          <div class="role-perms"><div class="perm-item"><i class="fas fa-check-circle"></i>Add Products</div><div class="perm-item"><i class="fas fa-check-circle"></i>Testing Records</div><div class="perm-item"><i class="fas fa-check-circle"></i>View & Search</div><div class="perm-item"><i class="fas fa-times-circle" style="color:rgba(255,100,100,0.5)"></i>Admin Panel</div></div>
        </div>
        <div class="role-card" data-role="admin" onclick="selectRole('admin')">
          <div class="role-select-badge"><i class="fas fa-check"></i></div>
          <div class="role-icon-wrap"><i class="fas fa-shield-alt"></i></div>
          <div class="role-name">Admin</div>
          <div class="role-desc">System administrators with full control.</div>
          <div class="role-perms"><div class="perm-item"><i class="fas fa-check-circle"></i>Full CRUD</div><div class="perm-item"><i class="fas fa-check-circle"></i>Manage Users</div><div class="perm-item"><i class="fas fa-check-circle"></i>Analytics</div><div class="perm-item"><i class="fas fa-check-circle"></i>Settings</div></div>
        </div>
        <div class="role-card" data-role="user" onclick="selectRole('user')">
          <div class="role-select-badge"><i class="fas fa-check"></i></div>
          <div class="role-icon-wrap"><i class="fas fa-user-tie"></i></div>
          <div class="role-name">User</div>
          <div class="role-desc">External clients & stakeholders.</div>
          <div class="role-perms"><div class="perm-item"><i class="fas fa-check-circle"></i>View Own Records</div><div class="perm-item"><i class="fas fa-check-circle"></i>Download Reports</div><div class="perm-item"><i class="fas fa-times-circle"></i>Add Records</div><div class="perm-item"><i class="fas fa-times-circle"></i>Admin Access</div></div>
        </div>
      </div>
      <button class="proceed-btn" id="proceedBtn" onclick="goToStep2()"><span id="proceedText">Select a Role to Continue</span><i class="fas fa-arrow-right"></i></button>
    </div>

    <!-- STEP 2: Sign In / Create Account (for USER role we show extra toggle) -->
    <div id="step2">
      <div class="signin-header">
        <div class="signin-badge"><i class="fas fa-sign-in-alt"></i>Authentication</div>
        <h1 class="signin-title">Welcome <span>Back</span></h1>
        <p class="signin-sub" id="step2Subtext">Enter your credentials to access the system.</p>
      </div>
      <div class="form-card" id="formCard">
        <div id="loginAlert" class="alert-message"><i class="fas fa-exclamation-triangle"></i> <span id="alertMsg"></span></div>
        <div class="form-role-header">
          <div class="form-role-icon" id="formRoleIcon"></div>
          <div><div class="form-role-label">Signing in as</div><div class="form-role-name" id="formRoleName"></div></div>
          <button class="change-role" onclick="goToStep1()"><i class="fas fa-pen" style="margin-right:4px;font-size:10px;"></i>Change</button>
        </div>

        <!-- dynamic fields: name appears only when create mode active for user -->
        <div id="extraNameField" style="display: none;">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <div class="input-icon-wrap"><i class="fas fa-user input-icon"></i><input type="text" class="form-input" id="fullNameInput" placeholder="e.g., Ahmed Raza"></div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon-wrap"><i class="fas fa-envelope input-icon"></i><input type="email" class="form-input" placeholder="you@electrolabpro.pk" id="emailInput"></div>
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-icon-wrap"><i class="fas fa-lock input-icon"></i><input type="password" class="form-input" placeholder="Enter your password" id="passInput" style="padding-right:48px;"><button class="password-toggle" onclick="togglePass()" type="button" id="toggleBtn"><i class="fas fa-eye"></i></button></div>
        </div>

        <div id="signinOptionsBlock" class="form-options">
          <label class="remember-me"><input type="checkbox" id="rememberCheckbox"> <span>Remember me</span></label>
          <a href="#" class="forgot-link">Forgot password?</a>
        </div>

        <button type="button" class="action-btn" id="primaryActionBtn" onclick="handlePrimaryAction()">
  <i class="fas fa-sign-in-alt"></i>
  <span id="primaryBtnText">Sign In</span>
</button>

        <!-- special toggle for USER role: switch between Sign In and Create Account -->
        <div id="userToggleZone" class="toggle-auth-mode" style="display: none;">
          <span id="togglePrompt">Don't have an account?</span>
          <a id="toggleModeLink">Create Account</a>
        </div>

        <div class="security-note"><i class="fas fa-shield-alt"></i> 256-bit SSL · Session secured · ISO 27001 compliant</div>
      </div>
    </div>
  </div>
</div>

<script>
  async function handlePrimaryAction() {

  const email = document.getElementById('emailInput').value.trim();
  const password = document.getElementById('passInput').value.trim();
  const fullName = document.getElementById('fullNameInput').value.trim();

  if (!email || !password) {
    showAlert("Email and password required");
    shakeCard();
    return;
  }

  const btn = document.getElementById('primaryActionBtn');
  const oldHTML = btn.innerHTML;

  btn.disabled = true;

  // ================= REGISTER =================
  if (selectedRole === 'user' && isCreateMode) {

    if (!fullName) {
      showAlert("Full name required");
      shakeCard();
      btn.disabled = false;
      return;
    }

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';

    try {
      const res = await fetch("includes/auth.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body:
          "action=register" +
          "&name=" + encodeURIComponent(fullName) +
          "&email=" + encodeURIComponent(email) +
          "&password=" + encodeURIComponent(password)
      });

      const data = await res.json();

      if (data.status === "success") {
        showAlert("Account created successfully! Now login.");
        isCreateMode = false;
        updateUserInterfaceForMode();

        document.getElementById('passInput').value = "";
        document.getElementById('fullNameInput').value = "";
      } else {
        showAlert(data.message);
        shakeCard();
      }

    } catch (err) {
      console.log(err);
      showAlert("Server error");
      shakeCard();
    }

    btn.disabled = false;
    btn.innerHTML = oldHTML;
    return;
  }

  // ================= LOGIN =================
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';

  try {
    const res = await fetch("includes/auth.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body:
        "action=login" +
        "&email=" + encodeURIComponent(email) +
        "&password=" + encodeURIComponent(password)
    });

    const data = await res.json();

    if (data.status === "success") {
      window.location.href = roleConfig[selectedRole].dashboard;
    } else {
      showAlert(data.message);
      shakeCard();
    }

  } catch (err) {
    console.log(err);
    showAlert("Connection error");
    shakeCard();
  }

  btn.disabled = false;
  btn.innerHTML = oldHTML;
}
  // ---------- ROLE & UI STATE ----------
  let selectedRole = null;
  let isCreateMode = true; // USER role ke liye default Create Account

  const roleConfig = {
    staff: {
      name: 'Lab Staff',
      icon: '<i class="fas fa-hard-hat" style="font-size:22px;color:#6aadff;"></i>',
      iconBg: 'rgba(26,64,125,0.3)',
      dashboard: 'staff-dashboard.php',
      allowCreate: false
    },
    admin: {
      name: 'Administrator',
      icon: '<i class="fas fa-shield-alt" style="font-size:22px;color:#c9a84c;"></i>',
      iconBg: 'rgba(201,168,76,0.15)',
      dashboard: 'admin-dashboard.php',
      allowCreate: false
    },
    user: {
      name: 'User / Client',
      icon: '<i class="fas fa-user-tie" style="font-size:22px;color:#5dd88a;"></i>',
      iconBg: 'rgba(50,180,100,0.15)',
      dashboard: 'user-dashboard.php',
      allowCreate: true
    }
  };

  function selectRole(role) {
    selectedRole = role;

    // USER ke liye default Create Account
    isCreateMode = (role === 'user');

    document.querySelectorAll('.role-card').forEach(c =>
      c.classList.remove('selected')
    );

    document.querySelector(`[data-role="${role}"]`)
      .classList.add('selected');

    const btn = document.getElementById('proceedBtn');
    const txt = document.getElementById('proceedText');

    btn.classList.add('enabled');
    txt.textContent = `Continue as ${roleConfig[role].name}`;
  }

  function goToStep2() {
    if (!selectedRole) return;

    document.getElementById('step1').style.display = 'none';
    document.getElementById('step2').style.display = 'block';

    document.getElementById('stepDot1').classList.remove('active');
    document.getElementById('stepDot1').classList.add('done');
    document.getElementById('stepLine1').classList.add('done');
    document.getElementById('stepDot2').classList.add('active');

    const cfg = roleConfig[selectedRole];

    document.getElementById('formRoleIcon').innerHTML = cfg.icon;
    document.getElementById('formRoleIcon').style.background = cfg.iconBg;
    document.getElementById('formRoleName').textContent = cfg.name;

    updateUserInterfaceForMode();
    document.getElementById('loginAlert').classList.remove('show');

    window.scrollTo(0, 0);
  }

  function updateUserInterfaceForMode() {
    const cfg = roleConfig[selectedRole];
    const isUser = (selectedRole === 'user');

    const toggleZone = document.getElementById('userToggleZone');
    const extraNameDiv = document.getElementById('extraNameField');
    const signinOptions = document.getElementById('signinOptionsBlock');
    const step2Sub = document.getElementById('step2Subtext');
    const primaryBtn = document.getElementById('primaryActionBtn');
    const toggleLink = document.getElementById('toggleModeLink');
    const togglePromptSpan = document.getElementById('togglePrompt');

    const emailInput = document.getElementById('emailInput');
    const passInput = document.getElementById('passInput');
    const fullNameInput = document.getElementById('fullNameInput');

    if (isUser && cfg.allowCreate) {
      toggleZone.style.display = 'block';

      if (isCreateMode) {
        // CREATE ACCOUNT MODE
        extraNameDiv.style.display = 'block';
        signinOptions.style.display = 'none';

        step2Sub.innerText =
          'Create a new account to access your testing records.';

        primaryBtn.innerHTML =
          '<i class="fas fa-user-plus"></i> Create Account';

        togglePromptSpan.innerText =
          'Already have an account?';

        toggleLink.innerText = 'Sign In';

        // validation patterns
        fullNameInput.placeholder = 'Enter your full name';
        fullNameInput.pattern = "^[A-Za-z ]{3,50}$";

        emailInput.placeholder = 'Enter your email';
        emailInput.pattern = "^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$";

        passInput.placeholder = 'Create your password';
        passInput.pattern = ".{6,}";

      } else {
        // SIGN IN MODE
        extraNameDiv.style.display = 'none';
        signinOptions.style.display = 'flex';

        step2Sub.innerText =
          'Enter your credentials to access the ElectroLab Pro system.';

        primaryBtn.innerHTML =
          '<i class="fas fa-sign-in-alt"></i> Sign In';

        togglePromptSpan.innerText =
          'Have account?';

        toggleLink.innerText = 'Create Account';

        fullNameInput.value = '';
      }

    } else {
      // STAFF + ADMIN
      toggleZone.style.display = 'none';
      extraNameDiv.style.display = 'none';
      signinOptions.style.display = 'flex';

      step2Sub.innerText =
        'Enter your credentials to access the system.';

      primaryBtn.innerHTML =
        '<i class="fas fa-sign-in-alt"></i> Sign In';
    }
  }

  window.toggleAuthMode = function () {
    if (selectedRole !== 'user') return;

    isCreateMode = !isCreateMode;
    updateUserInterfaceForMode();

    document.getElementById('loginAlert')
      .classList.remove('show');
  };

  document.getElementById('toggleModeLink')?.addEventListener(
    'click',
    (e) => {
      e.preventDefault();
      toggleAuthMode();
    }
  );

  window.togglePass = () => {
    const inp = document.getElementById('passInput');
    const btn = document.getElementById('toggleBtn');

    if (inp.type === 'password') {
      inp.type = 'text';
      btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
    } else {
      inp.type = 'password';
      btn.innerHTML = '<i class="fas fa-eye"></i>';
    }
  };

  function showAlert(msg) {
    const alertBox = document.getElementById('loginAlert');
    document.getElementById('alertMsg').innerHTML = msg;

    alertBox.classList.add('show');

    setTimeout(() => {
      alertBox.classList.remove('show');
    }, 4000);
  }

  function shakeCard() {
    document.getElementById('formCard')
      .classList.add('shake-card');

    setTimeout(() => {
      document.getElementById('formCard')
        .classList.remove('shake-card');
    }, 500);
  }
</script>
</body>
</html>
