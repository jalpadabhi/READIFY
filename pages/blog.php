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
<title>Blog — Readify</title>
<style>
  .page-hero { background:linear-gradient(135deg,#1E293B,#0F172A); padding:64px 0; text-align:center; color:#fff; }
  .page-hero h1 { font-size:2.5rem; font-family:var(--font-serif); margin-bottom:8px; }
  .page-hero p { opacity:0.8; font-size:1rem; max-width:600px; margin:0 auto; }
  .blog-section { padding:64px 0; }
  .blog-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; max-width:1000px; margin:0 auto; }
  .blog-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); overflow:hidden; transition:all 0.3s; }
  .blog-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
  .blog-banner { height:180px; display:flex; align-items:center; justify-content:center; font-size:3rem; }
  .blog-body { padding:24px; }
  .blog-body .blog-tag { display:inline-block; padding:4px 12px; border-radius:var(--radius-full); font-size:0.72rem; font-weight:700; text-transform:uppercase; margin-bottom:12px; }
  .blog-body h3 { font-size:1.1rem; margin-bottom:8px; line-height:1.4; }
  .blog-body p { font-size:0.85rem; color:var(--text-muted); line-height:1.7; margin-bottom:16px; }
  .blog-body .blog-meta { font-size:0.75rem; color:var(--text-muted); display:flex; align-items:center; gap:12px; }
  .blog-body .blog-meta i { color:var(--primary); }
  @media(max-width:768px) { .blog-grid { grid-template-columns:1fr; } .page-hero h1 { font-size:2rem; } }
</style>
</head>
<body>

<section class="page-hero">
  <div class="container">
    <h1>Readify Blog</h1>
    <p>Reading tips, book recommendations, author highlights, and the latest literary trends.</p>
  </div>
</section>

<section class="blog-section">
  <div class="container">
    <div class="blog-grid">

      <div class="blog-card">
        <div class="blog-banner" style="background:linear-gradient(135deg,#EFF6FF,#DBEAFE);">📚</div>
        <div class="blog-body">
          <span class="blog-tag" style="background:#EFF6FF;color:#2563EB;">Recommendations</span>
          <h3>10 Must-Read Books for 2026: Our Expert Picks</h3>
          <p>From gripping thrillers to heartwarming literary fiction, our editorial team has curated a list of the best books to add to your reading list this year. Whether you're into mysteries, romance, or non-fiction, there's something for every reader.</p>
          <p>We've considered reader reviews, author reputation, and storytelling quality to bring you titles that will keep you turning pages late into the night. Dive in and discover your next favorite book!</p>
          <div class="blog-meta"><i class="fas fa-calendar"></i> Mar 15, 2026 <i class="fas fa-clock"></i> 5 min read</div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-banner" style="background:linear-gradient(135deg,#F0FDF4,#DCFCE7);">🌟</div>
        <div class="blog-body">
          <span class="blog-tag" style="background:#F0FDF4;color:#16A34A;">Reading Tips</span>
          <h3>How to Build a Daily Reading Habit That Sticks</h3>
          <p>Struggling to find time to read? You're not alone. Building a reading habit doesn't require hours of free time — it starts with just 15 minutes a day. Learn how successful readers make books a non-negotiable part of their routine.</p>
          <p>We share practical strategies including the "two-page rule," creating a reading environment, and using Readify's bookmarking features to pick up right where you left off.</p>
          <div class="blog-meta"><i class="fas fa-calendar"></i> Mar 10, 2026 <i class="fas fa-clock"></i> 4 min read</div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-banner" style="background:linear-gradient(135deg,#FEF3C7,#FDE68A);">✍️</div>
        <div class="blog-body">
          <span class="blog-tag" style="background:#FEF3C7;color:#D97706;">Author Spotlight</span>
          <h3>Meet Our Top Authors: Stories Behind the Stories</h3>
          <p>Every book has a story behind it, and so does every author. In this feature, we sit down with some of Readify's most popular writers to learn about their creative process, inspirations, and how they turned their passion for writing into published works.</p>
          <p>From debut novelists to seasoned writers with multiple bestsellers, these conversations offer a fascinating glimpse into the world of literary creation.</p>
          <div class="blog-meta"><i class="fas fa-calendar"></i> Mar 5, 2026 <i class="fas fa-clock"></i> 6 min read</div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-banner" style="background:linear-gradient(135deg,#F3E8FF,#E9D5FF);">🔥</div>
        <div class="blog-body">
          <span class="blog-tag" style="background:#F3E8FF;color:#7C3AED;">Trends</span>
          <h3>The Rise of Digital Reading: What's Changing in 2026</h3>
          <p>Digital reading is transforming how we discover, purchase, and enjoy books. With features like online PDF readers, AI recommendations, and instant delivery, platforms like Readify are at the forefront of this revolution.</p>
          <p>We explore the latest trends in digital publishing, from indie authors finding global audiences to the growing popularity of genre-blending fiction that defies traditional categorization.</p>
          <div class="blog-meta"><i class="fas fa-calendar"></i> Feb 28, 2026 <i class="fas fa-clock"></i> 5 min read</div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-banner" style="background:linear-gradient(135deg,#FEF2F2,#FECACA);">🎯</div>
        <div class="blog-body">
          <span class="blog-tag" style="background:#FEF2F2;color:#DC2626;">For Writers</span>
          <h3>5 Tips for Self-Publishing Success on Readify</h3>
          <p>Thinking about publishing your book on Readify? Our platform has helped hundreds of authors reach new readers. In this guide, we share practical tips for crafting compelling book descriptions, choosing the right category, and pricing your work competitively.</p>
          <p>Learn from successful Readify authors who went from zero sales to becoming top sellers on our platform.</p>
          <div class="blog-meta"><i class="fas fa-calendar"></i> Feb 20, 2026 <i class="fas fa-clock"></i> 7 min read</div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-banner" style="background:linear-gradient(135deg,#ECFDF5,#A7F3D0);">📖</div>
        <div class="blog-body">
          <span class="blog-tag" style="background:#ECFDF5;color:#059669;">Genre Guide</span>
          <h3>Exploring Horror Fiction: A Beginner's Guide to the Genre</h3>
          <p>Horror fiction has evolved far beyond simple jump scares. Today's horror authors craft psychological narratives that explore the deepest fears of the human condition. If you've been curious about the genre but didn't know where to start, this guide is for you.</p>
          <p>We recommend starter books available on Readify that range from subtle psychological horror to classic supernatural tales.</p>
          <div class="blog-meta"><i class="fas fa-calendar"></i> Feb 14, 2026 <i class="fas fa-clock"></i> 4 min read</div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
