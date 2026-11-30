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
<title>Contact Us — Readify</title>
<style>
  .contact-hero { background:linear-gradient(135deg,#1E293B,#0F172A); padding:64px 0; text-align:center; color:#fff; }
  .contact-hero h1 { font-size:2.5rem; font-family:var(--font-serif); margin-bottom:8px; }
  .contact-hero p { opacity:0.8; font-size:1rem; }

  .contact-section { padding:64px 0; }
  .contact-grid { display:grid; grid-template-columns:1fr 1fr; gap:40px; }

  .contact-info { display:flex; flex-direction:column; gap:20px; }
  .info-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:24px; display:flex; align-items:flex-start; gap:16px; transition:all 0.3s; }
  .info-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
  .info-card .icon { width:48px; height:48px; border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0; }
  .info-card h3 { font-size:0.95rem; margin-bottom:4px; }
  .info-card p { font-size:0.85rem; color:var(--text-muted); line-height:1.6; }
  .info-card a { color:var(--primary); text-decoration:none; font-weight:500; }

  .about-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:32px; }
  .about-card h2 { font-family:var(--font-sans); font-size:1.3rem; margin-bottom:4px; }
  .about-card .subtitle { color:var(--text-muted); font-size:0.85rem; margin-bottom:24px; }
  .about-card p { font-size:0.9rem; line-height:1.8; color:var(--text-secondary); margin-bottom:16px; }
  .about-card ul { padding-left:20px; margin-bottom:16px; }
  .about-card ul li { font-size:0.88rem; color:var(--text-secondary); line-height:1.8; margin-bottom:4px; }

  .faq-section { padding:0 0 64px; }
  .faq-section h2 { font-size:1.5rem; text-align:center; margin-bottom:32px; }
  .faq-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; max-width:900px; margin:0 auto; }
  .faq-item { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:20px 24px; cursor:pointer; transition:all 0.3s; }
  .faq-item:hover { box-shadow:var(--shadow-md); transform:translateY(-2px); }
  .faq-item h4 { font-size:0.9rem; margin-bottom:8px; display:flex; align-items:center; gap:8px; color:var(--text-primary); }
  .faq-item h4 i { color:var(--primary); font-size:0.8rem; }
  .faq-item p { font-size:0.82rem; color:var(--text-muted); line-height:1.6; }

  .social-row { display:flex; gap:12px; margin-top:16px; }
  .social-row a { width:40px; height:40px; border-radius:50%; background:var(--gray-100); display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:1rem; transition:all 0.2s; text-decoration:none; }
  .social-row a:hover { background:var(--primary); color:#fff; transform:translateY(-2px); }

  .map-section { padding:0 0 64px; }
  .map-container { border-radius:var(--radius-lg); overflow:hidden; border:1px solid var(--border-color); height:350px; }
  .map-container iframe { width:100%; height:100%; border:0; }

  @media(max-width:992px) { .contact-grid { grid-template-columns:1fr; } .faq-grid { grid-template-columns:1fr; } }
  @media(max-width:576px) { .contact-hero h1 { font-size:2rem; } }
</style>
</head>
<body>

<section class="contact-hero">
  <div class="container">
    <h1>Contact Us</h1>
    <p>Have a question or feedback? We'd love to hear from you.</p>
  </div>
</section>

<section class="contact-section">
  <div class="container">
    <div class="contact-grid">
      <div class="contact-info">
        <div class="info-card">
          <div class="icon" style="background:#EFF6FF;color:#2563EB;"><i class="fas fa-map-marker-alt"></i></div>
          <div><h3>Our Office</h3><p>Plot No. 29 <br>1st Floor, Shop No.116 & 116, VR Mall, Dumas Road, Magdalla, Surat, Gujarat 395007, India</p></div>
        </div>
        <div class="info-card">
          <div class="icon" style="background:#F0FDF4;color:#16A34A;"><i class="fas fa-envelope"></i></div>
          <div><h3>Email Us</h3><p><a href="mailto:support@readify.com">support@readify.com</a><br><a href="mailto:writers@readify.com">writers@readify.com</a></p></div>
        </div>
        <div class="info-card">
          <div class="icon" style="background:#FEF3C7;color:#D97706;"><i class="fas fa-phone"></i></div>
          <div><h3>Call Us</h3><p>+91 98765 43210<br>Mon-Sat: 9AM - 6PM IST</p></div>
        </div>
        <div class="info-card">
          <div class="icon" style="background:#F3E8FF;color:#7C3AED;"><i class="fas fa-clock"></i></div>
          <div><h3>Business Hours</h3><p>Monday - Saturday<br>9:00 AM - 6:00 PM IST</p></div>
        </div>
        <div>
          <h3 style="font-size:0.95rem;margin-bottom:8px;">Follow Us</h3>
          <div class="social-row">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-linkedin-in"></i></a>
            <a href="#"><i class="fab fa-youtube"></i></a>
          </div>
        </div>
      </div>

      <div class="about-card">
        <h2><i class="fas fa-book-open" style="color:var(--primary);margin-right:8px;"></i> About Readify</h2>
        <p class="subtitle">India's growing online book marketplace</p>
        <p>Readify is your ultimate destination for discovering, buying, and reading books from a wide range of categories including Fiction, Horror, Mystery, Novel, Education, and more. We connect readers with thousands of titles from both established and independent authors.</p>
        <p>Whether you're looking for the latest bestsellers or hidden literary gems, Readify makes it easy to find your next great read with features like:</p>
        <ul>
          <li><strong>Extensive Catalog:</strong> Thousands of books across 10+ categories</li>
          <li><strong>Writer Platform:</strong> Authors can publish and sell their books directly</li>
          <li><strong>Online Reading:</strong> Buy books and read them instantly in your browser</li>
          <li><strong>Smart Recommendations:</strong> AI-powered book suggestions tailored to your tastes</li>
          <li><strong>Secure Payments:</strong> Cash on Delivery and UPI payment options</li>
          <li><strong>Order Tracking:</strong> Real-time delivery tracking for every order</li>
        </ul>
        <p>We're committed to making reading accessible, affordable, and enjoyable for everyone. Join our community of readers and writers today!</p>

        <div style="margin-top:24px;padding:20px;background:var(--primary-50);border-radius:var(--radius-md);">
          <h4 style="font-size:0.9rem;margin-bottom:6px;"><i class="fas fa-headset" style="color:var(--primary);"></i> Need Help?</h4>
          <p style="font-size:0.82rem;color:var(--text-muted);margin:0;">For order issues, account problems, or general questions, email us at <a href="mailto:support@readify.com" style="color:var(--primary);font-weight:600;">support@readify.com</a> or call <strong>+91 98765 43210</strong>. We typically respond within 24 hours.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FAQ Section -->
<section class="faq-section">
  <div class="container">
    <h2><i class="fas fa-question-circle" style="color:var(--primary);"></i> Frequently Asked Questions</h2>
    <div class="faq-grid">
      <div class="faq-item">
        <h4><i class="fas fa-shopping-cart"></i> How do I place an order?</h4>
        <p>Browse our catalog, add books to your cart, and proceed to checkout. Choose Cash on Delivery or UPI payment. Your order will be confirmed with an email notification.</p>
      </div>
      <div class="faq-item">
        <h4><i class="fas fa-truck"></i> How long does delivery take?</h4>
        <p>Standard delivery takes 3-7 business days depending on your location. You can track your order in real-time from your profile page.</p>
      </div>
      <div class="faq-item">
        <h4><i class="fas fa-undo"></i> What is the return policy?</h4>
        <p>We accept returns within 7 days of delivery if the book is in its original condition. Refunds are processed within 5-7 business days.</p>
      </div>
      <div class="faq-item">
        <h4><i class="fas fa-pen-nib"></i> How can I become a writer?</h4>
        <p>Click "Become a Writer" from the navigation menu. Fill out the registration form, and once approved by our admin team, you can start publishing books.</p>
      </div>
      <div class="faq-item">
        <h4><i class="fas fa-credit-card"></i> What payment methods are accepted?</h4>
        <p>We currently accept Cash on Delivery (COD) and UPI payments. All online payments are securely processed.</p>
      </div>
      <div class="faq-item">
        <h4><i class="fas fa-book-reader"></i> Can I read books online?</h4>
        <p>Yes! Many of our books come with PDF files that you can read directly in your browser after purchase. Check the "Downloads" tab in your profile.</p>
      </div>
    </div>
  </div>
</section>

<section class="map-section">
  <div class="container">
    <div class="map-container">
      <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3501.8737456060975!2d77.21641031508254!3d28.63286178241915!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390cfd36b1a1e4e7%3A0x4a0e6b25a0e9f7e2!2sConnaught%20Place%2C%20New%20Delhi!5e0!3m2!1sen!2sin!4v1710000000000!5m2!1sen!2sin" allowfullscreen loading="lazy"></iframe>
    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
