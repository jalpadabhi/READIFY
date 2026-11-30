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
<title>Careers — Readify</title>
<style>
  .page-hero { background:linear-gradient(135deg,#1E293B,#0F172A); padding:64px 0; text-align:center; color:#fff; }
  .page-hero h1 { font-size:2.5rem; font-family:var(--font-serif); margin-bottom:8px; }
  .page-hero p { opacity:0.8; font-size:1rem; max-width:600px; margin:0 auto; }
  .page-content { padding:64px 0; }
  .content-wrapper { max-width:900px; margin:0 auto; }
  .content-section { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:32px; margin-bottom:24px; }
  .content-section h2 { font-size:1.3rem; margin-bottom:16px; display:flex; align-items:center; gap:10px; color:var(--text-primary); }
  .content-section h2 i { color:var(--primary); }
  .content-section p { font-size:0.92rem; line-height:1.8; color:var(--text-secondary); margin-bottom:12px; }
  .content-section ul { padding-left:20px; margin-bottom:16px; }
  .content-section ul li { font-size:0.9rem; color:var(--text-secondary); line-height:1.8; margin-bottom:6px; }
  .content-section ul li strong { color:var(--text-primary); }
  .roles-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; }
  .role-card { background:var(--bg-secondary); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:20px; transition:all 0.3s; }
  .role-card:hover { transform:translateY(-3px); box-shadow:var(--shadow-md); }
  .role-card h4 { font-size:0.95rem; margin-bottom:6px; }
  .role-card .department { font-size:0.78rem; color:var(--primary); font-weight:600; margin-bottom:8px; }
  .role-card p { font-size:0.82rem; color:var(--text-muted); line-height:1.5; margin:0; }
  .highlight-box { background:linear-gradient(135deg,var(--primary-50),rgba(124,58,237,0.05)); border:1px solid var(--primary); border-radius:var(--radius-md); padding:24px; margin-top:16px; }
  .highlight-box h4 { font-size:0.95rem; margin-bottom:8px; color:var(--primary); }
  .highlight-box p { font-size:0.85rem; margin:0; }
  @media(max-width:768px) { .roles-grid { grid-template-columns:1fr; } .page-hero h1 { font-size:2rem; } }
</style>
</head>
<body>

<section class="page-hero">
  <div class="container">
    <h1>Careers at Readify</h1>
    <p>Join our mission to make reading accessible to everyone. Explore exciting opportunities across technology, content, and operations.</p>
  </div>
</section>

<section class="page-content">
  <div class="container">
    <div class="content-wrapper">

      <div class="content-section">
        <h2><i class="fas fa-heart"></i> Our Culture</h2>
        <p>At Readify, we believe that great books can change lives. Our team is united by a shared passion for literature, technology, and making knowledge more accessible. We foster a culture of creativity, collaboration, and continuous learning.</p>
        <p>We value diversity of thought and encourage every team member to bring their unique perspectives to the table. Our workplace is built on mutual respect, open communication, and a genuine commitment to our mission of connecting readers with the books they love.</p>
        <p>Whether you're a developer, a content curator, a designer, or a marketing strategist, you'll find a welcoming community that celebrates both individual excellence and collective achievement.</p>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-route"></i> Our Hiring Process</h2>
        <p>We believe in a transparent and fair hiring process that allows both candidates and our team to make well-informed decisions. Here's what to expect:</p>
        <ul>
          <li><strong>Step 1 — Application Review:</strong> Submit your resume and cover letter through our portal. Our HR team reviews every application carefully within 3-5 business days.</li>
          <li><strong>Step 2 — Initial Screening:</strong> A 30-minute phone call with our recruiter to discuss your background, expectations, and alignment with our values.</li>
          <li><strong>Step 3 — Technical/Skill Assessment:</strong> Depending on the role, you may receive a practical assignment or participate in a technical interview with team leads.</li>
          <li><strong>Step 4 — Culture Fit Interview:</strong> A conversation with our team to ensure mutual fit. We want you to love working here as much as we'd love having you.</li>
          <li><strong>Step 5 — Offer:</strong> We aim to make offers within 48 hours of the final interview. Our offers are competitive and transparent.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-briefcase"></i> Open Positions</h2>
        <p>We're growing fast and always looking for talented individuals. Here are some of our current openings:</p>
        <div class="roles-grid">
          <div class="role-card">
            <h4>Full Stack Developer</h4>
            <div class="department">Engineering • Remote</div>
            <p>Build and maintain our web platform using PHP, MySQL, and modern JavaScript. Experience with APIs and responsive design preferred.</p>
          </div>
          <div class="role-card">
            <h4>Content Curator</h4>
            <div class="department">Editorial • New Delhi</div>
            <p>Curate book collections, write descriptions, and manage categories. Strong knowledge of literary genres and publishing trends required.</p>
          </div>
          <div class="role-card">
            <h4>UI/UX Designer</h4>
            <div class="department">Design • Remote</div>
            <p>Design intuitive interfaces for our readers and writers. Proficiency in Figma, user research, and responsive design essential.</p>
          </div>
          <div class="role-card">
            <h4>Digital Marketing Specialist</h4>
            <div class="department">Marketing • Hybrid</div>
            <p>Drive user acquisition and engagement through SEO, social media, email campaigns, and content marketing strategies.</p>
          </div>
        </div>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-gift"></i> Benefits & Perks</h2>
        <p>We offer a comprehensive benefits package designed to support your professional growth and personal well-being:</p>
        <ul>
          <li><strong>Competitive Salary:</strong> Industry-standard compensation with annual performance-based increments</li>
          <li><strong>Remote Flexibility:</strong> Work from home or our office — we trust you to deliver your best work wherever you are</li>
          <li><strong>Free Books:</strong> Every team member gets a monthly book allowance — because we practice what we preach!</li>
          <li><strong>Health Insurance:</strong> Comprehensive health coverage for you and your family</li>
          <li><strong>Learning Budget:</strong> Annual allowance for courses, conferences, and skill development</li>
          <li><strong>Paid Time Off:</strong> Generous PTO policy including mental health days</li>
          <li><strong>Team Events:</strong> Regular book clubs, hackathons, and team outings</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-star"></i> Why Join Readify?</h2>
        <p>Readify isn't just a company — it's a movement to make reading a part of everyone's daily life. By joining us, you'll be part of a team that:</p>
        <ul>
          <li>Impacts thousands of readers and writers across India every day</li>
          <li>Works with cutting-edge technology including AI-powered recommendations</li>
          <li>Values creativity and encourages innovative thinking at every level</li>
          <li>Provides clear career growth paths with mentorship from industry experts</li>
          <li>Maintains a healthy work-life balance with flexible schedules</li>
        </ul>
        <div class="highlight-box">
          <h4><i class="fas fa-paper-plane"></i> Ready to Apply?</h4>
          <p>Send your resume and a brief cover letter to <a href="mailto:careers@readify.com" style="color:var(--primary);font-weight:600;">careers@readify.com</a>. We review all applications and respond within 5 business days.</p>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
