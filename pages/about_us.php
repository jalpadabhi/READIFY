<?php
session_start();
include("../includes/db.php");
include "../includes/header.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us — Readify</title>
<style>
  .about-hero { background:linear-gradient(135deg,#1E293B 0%,#0F172A 100%); padding:80px 0; text-align:center; color:#fff; position:relative; overflow:hidden; }
  .about-hero::after { content:''; position:absolute; top:0; left:0; right:0; bottom:0; background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
  .about-hero h1 { font-size:2.8rem; font-family:var(--font-serif); margin-bottom:12px; position:relative; z-index:1; }
  .about-hero p { font-size:1.1rem; opacity:0.8; max-width:600px; margin:0 auto; position:relative; z-index:1; line-height:1.7; }
  .about-hero .badge-row { display:flex; justify-content:center; gap:32px; margin-top:32px; position:relative; z-index:1; }
  .about-hero .badge-row .badge-item { text-align:center; }
  .about-hero .badge-row .badge-item h3 { font-size:1.8rem; color:var(--primary); margin-bottom:2px; }
  .about-hero .badge-row .badge-item span { font-size:0.82rem; opacity:0.7; }

  .about-section { padding:64px 0; }
  .about-grid { display:grid; grid-template-columns:1fr 1fr; gap:48px; align-items:center; }
  .about-text h2 { font-size:1.8rem; font-family:var(--font-serif); margin-bottom:16px; }
  .about-text p { color:var(--text-secondary); line-height:1.8; margin-bottom:16px; font-size:0.95rem; }
  .feature-list { list-style:none; padding:0; margin:24px 0; }
  .feature-list li { display:flex; align-items:flex-start; gap:12px; padding:10px 0; }
  .feature-list li .icon { width:36px; height:36px; border-radius:var(--radius-md); background:var(--primary-50); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .feature-list li .text { font-size:0.9rem; }
  .feature-list li .text strong { display:block; margin-bottom:2px; }
  .feature-list li .text span { color:var(--text-muted); font-size:0.82rem; }

  .about-img { border-radius:var(--radius-xl); overflow:hidden; background:linear-gradient(135deg,var(--primary-50),#EDE9FE); aspect-ratio:4/3; display:flex; align-items:center; justify-content:center; }
  .about-img .icon-display { font-size:6rem; opacity:0.3; }

  .values-section { padding:64px 0; background:var(--gray-50); }
  .values-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:24px; margin-top:40px; }
  .value-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:32px; text-align:center; transition:all 0.3s; }
  .value-card:hover { transform:translateY(-6px); box-shadow:var(--shadow-lg); }
  .value-card .value-icon { width:60px; height:60px; border-radius:var(--radius-lg); background:var(--primary-50); color:var(--primary); margin:0 auto 16px; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
  .value-card h3 { font-size:1rem; margin-bottom:8px; }
  .value-card p { color:var(--text-muted); font-size:0.85rem; line-height:1.6; }

  .team-section { padding:64px 0; }
  .team-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:24px; margin-top:40px; }
  .team-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:24px; text-align:center; transition:all 0.3s; }
  .team-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
  .team-card .avatar { width:80px; height:80px; border-radius:50%; background:linear-gradient(135deg,var(--primary),#7C3AED); margin:0 auto 16px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.8rem; font-weight:700; }
  .team-card h4 { font-size:0.95rem; margin-bottom:4px; }
  .team-card p { font-size:0.78rem; color:var(--primary); font-weight:600; margin-bottom:8px; }
  .team-card .social { display:flex; justify-content:center; gap:8px; }
  .team-card .social a { width:32px; height:32px; border-radius:50%; background:var(--gray-100); display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:0.85rem; transition:all 0.2s; text-decoration:none; }
  .team-card .social a:hover { background:var(--primary); color:#fff; }

  .cta-section { padding:80px 0; background:linear-gradient(135deg,#2563EB,#7C3AED); text-align:center; color:#fff; }
  .cta-section h2 { font-size:2rem; margin-bottom:12px; color:#fff; }
  .cta-section p { opacity:0.85; font-size:1rem; margin-bottom:24px; }
  .cta-btns { display:flex; justify-content:center; gap:12px; }
  .cta-btns .btn-white { background:#fff; color:#2563EB; padding:12px 28px; border-radius:var(--radius-full); font-weight:600; text-decoration:none; transition:all 0.2s; }
  .cta-btns .btn-white:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(0,0,0,0.2); }
  .cta-btns .btn-outline { border:2px solid rgba(255,255,255,0.4); color:#fff; padding:12px 28px; border-radius:var(--radius-full); font-weight:600; text-decoration:none; transition:all 0.2s; }
  .cta-btns .btn-outline:hover { background:rgba(255,255,255,0.1); }

  @media(max-width:992px) { .about-grid { grid-template-columns:1fr; } .values-grid { grid-template-columns:repeat(2,1fr); } .team-grid { grid-template-columns:repeat(2,1fr); } }
  @media(max-width:576px) { .about-hero h1 { font-size:2rem; } .values-grid,.team-grid { grid-template-columns:1fr; } .about-hero .badge-row { flex-direction:column; gap:16px; } }
</style>
</head>
<body>

<section class="about-hero">
  <div class="container">
    <h1>About Readify</h1>
    <p>We're building the world's most reader-friendly book marketplace — where every page turns into an experience.</p>
    <div class="badge-row">
      <div class="badge-item"><h3>10K+</h3><span>Books</span></div>
      <div class="badge-item"><h3>5K+</h3><span>Happy Readers</span></div>
      <div class="badge-item"><h3>200+</h3><span>Authors</span></div>
      <div class="badge-item"><h3>50+</h3><span>Categories</span></div>
    </div>
  </div>
</section>

<section class="about-section">
  <div class="container">
    <div class="about-grid">
      <div class="about-text">
        <h2>Our Mission</h2>
        <p>At Readify, we believe that every book deserves a reader and every reader deserves an accessible platform. We connect passionate writers with eager readers in a seamless digital marketplace.</p>
        <p>Whether you're an avid reader looking for your next favorite book or an aspiring author ready to share your story with the world, Readify is your home.</p>
        <ul class="feature-list">
          <li><div class="icon"><i class="fas fa-book-open"></i></div><div class="text"><strong>Vast Collection</strong><span>Thousands of books across 50+ categories</span></div></li>
          <li><div class="icon"><i class="fas fa-pen-nib"></i></div><div class="text"><strong>Writer Platform</strong><span>Publish your book and earn up to 70% royalties</span></div></li>
          <li><div class="icon"><i class="fas fa-truck"></i></div><div class="text"><strong>Fast Delivery</strong><span>Track your orders with live delivery updates</span></div></li>
          <li><div class="icon"><i class="fas fa-shield-alt"></i></div><div class="text"><strong>Secure Payments</strong><span>Powered by Razorpay with OTP verification</span></div></li>
        </ul>
      </div>
      <div class="about-img"><div class="icon-display">📚</div></div>
    </div>
  </div>
</section>

<section class="values-section">
  <div class="container">
    <div style="text-align:center;"><h2>Our Values</h2><p style="color:var(--text-muted);margin-top:8px;">What drives us every day</p></div>
    <div class="values-grid">
      <div class="value-card"><div class="value-icon"><i class="fas fa-heart"></i></div><h3>Passion for Reading</h3><p>We're readers first. Every feature we build is designed to enhance the reading experience.</p></div>
      <div class="value-card"><div class="value-icon"><i class="fas fa-hands-helping"></i></div><h3>Empowering Authors</h3><p>We give writers the tools and platform to publish, sell, and grow their readership globally.</p></div>
      <div class="value-card"><div class="value-icon"><i class="fas fa-lock"></i></div><h3>Trust & Security</h3><p>Your data, payments, and personal information are protected with enterprise-grade security.</p></div>
      <div class="value-card"><div class="value-icon"><i class="fas fa-rocket"></i></div><h3>Innovation</h3><p>AI recommendations, smart search, and an immersive reading experience — always evolving.</p></div>
      <div class="value-card"><div class="value-icon"><i class="fas fa-globe"></i></div><h3>Accessibility</h3><p>Books should be available to everyone. We offer affordable prices and digital reading options.</p></div>
      <div class="value-card"><div class="value-icon"><i class="fas fa-users"></i></div><h3>Community</h3><p>Building a community of readers and writers who inspire and support each other.</p></div>
    </div>
  </div>
</section>

<section class="team-section">
  <div class="container">
    <div style="text-align:center;"><h2>Our Team</h2><p style="color:var(--text-muted);margin-top:8px;">Meet the people behind Readify</p></div>
    <div class="team-grid">
      <div class="team-card"><div class="avatar">A</div><h4>Arjun Sharma</h4><p>Founder & CEO</p><div class="social"><a href="#"><i class="fab fa-twitter"></i></a><a href="#"><i class="fab fa-linkedin"></i></a></div></div>
      <div class="team-card"><div class="avatar">P</div><h4>Priya Patel</h4><p>Head of Content</p><div class="social"><a href="#"><i class="fab fa-twitter"></i></a><a href="#"><i class="fab fa-linkedin"></i></a></div></div>
      <div class="team-card"><div class="avatar">R</div><h4>Rahul Verma</h4><p>Lead Developer</p><div class="social"><a href="#"><i class="fab fa-github"></i></a><a href="#"><i class="fab fa-linkedin"></i></a></div></div>
      <div class="team-card"><div class="avatar">S</div><h4>Sneha Gupta</h4><p>UX Designer</p><div class="social"><a href="#"><i class="fab fa-dribbble"></i></a><a href="#"><i class="fab fa-linkedin"></i></a></div></div>
    </div>
  </div>
</section>

<section class="cta-section">
  <div class="container">
    <h2>Ready to start your reading journey?</h2>
    <p>Join thousands of readers and writers on Readify today.</p>
    <div class="cta-btns">
      <a href="books.php" class="btn-white"><i class="fas fa-book"></i> Browse Books</a>
      <a href="../writer/register.php" class="btn-outline"><i class="fas fa-pen-nib"></i> Become a Writer</a>
    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
