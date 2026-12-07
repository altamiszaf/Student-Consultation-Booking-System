<?php
require_once 'includes/functions.php';
$pageTitle = 'Home';
$base = '';
require 'includes/header.php';
?>
<section class="hero-panel p-4 p-lg-5 mb-4">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <span class="eyebrow">UNIVERSITY CONSULTATION PORTAL</span>
      <h1 class="display-5 fw-bold mt-3">Make every consultation count.</h1>
      <p class="lead text-secondary mt-3">A simple and organised way for students to book consultation sessions with lecturers.</p>
      <div class="d-flex gap-2 flex-wrap mt-4">
        <a class="btn btn-primary btn-lg" href="login.php">Login to SCBS</a>
        <a class="btn btn-outline-primary btn-lg" href="register.php">Register as student</a>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="hero-card">
        <div class="hero-icon">✦</div>
        <h4 class="fw-bold">Your time. Your learning.</h4>
        <p class="text-secondary mb-0">Find available slots, request a session, and keep track of every consultation in one place.</p>
      </div>
    </div>
  </div>
</section>
<div class="row g-3">
  <div class="col-md-4"><div class="feature-card"><div class="feature-symbol">▦</div><h5>Easy booking</h5><p>Browse lecturer availability and request a suitable time slot.</p></div></div>
  <div class="col-md-4"><div class="feature-card"><div class="feature-symbol">✓</div><h5>Clear updates</h5><p>Track pending, approved, rejected, and completed consultations.</p></div></div>
  <div class="col-md-4"><div class="feature-card"><div class="feature-symbol">⌁</div><h5>Online or in person</h5><p>Choose an online meeting or a face-to-face consultation.</p></div></div>
</div>
<?php require 'includes/footer.php'; ?>
