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
<title>Privacy Policy — Readify</title>
<style>
  .page-hero { background:linear-gradient(135deg,#1E293B,#0F172A); padding:64px 0; text-align:center; color:#fff; }
  .page-hero h1 { font-size:2.5rem; font-family:var(--font-serif); margin-bottom:8px; }
  .page-hero p { opacity:0.8; font-size:1rem; }
  .page-content { padding:64px 0; }
  .content-wrapper { max-width:800px; margin:0 auto; }
  .content-section { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:32px; margin-bottom:24px; }
  .content-section h2 { font-size:1.2rem; margin-bottom:16px; display:flex; align-items:center; gap:10px; }
  .content-section h2 i { color:var(--primary); }
  .content-section p { font-size:0.9rem; line-height:1.8; color:var(--text-secondary); margin-bottom:12px; }
  .content-section ul { padding-left:20px; margin-bottom:16px; }
  .content-section ul li { font-size:0.88rem; color:var(--text-secondary); line-height:1.8; margin-bottom:4px; }
  .updated-date { text-align:center; color:var(--text-muted); font-size:0.82rem; margin-bottom:32px; }
  @media(max-width:576px) { .page-hero h1 { font-size:2rem; } }
</style>
</head>
<body>

<section class="page-hero">
  <div class="container">
    <h1>Privacy Policy</h1>
    <p>Your privacy matters to us. Learn how we collect, use, and protect your data.</p>
  </div>
</section>

<section class="page-content">
  <div class="container">
    <div class="content-wrapper">
      <p class="updated-date"><i class="fas fa-calendar-alt"></i> Last updated: March 1, 2026</p>

      <div class="content-section">
        <h2><i class="fas fa-database"></i> Information We Collect</h2>
        <p>At Readify, we collect only the information necessary to provide you with a seamless book-buying experience. This includes:</p>
        <ul>
          <li><strong>Account Information:</strong> When you register, we collect your name, email address, mobile number, and password (stored securely in encrypted form).</li>
          <li><strong>Order Information:</strong> When you place an order, we collect your delivery address, city, pincode, and payment preferences.</li>
          <li><strong>Browsing Data:</strong> We track pages you visit, books you view, and search queries to improve our recommendations and user experience.</li>
          <li><strong>Device Information:</strong> Basic information about your browser, device type, and IP address for security and analytics purposes.</li>
        </ul>
        <p>We do not collect sensitive financial information directly. All online payments are processed securely through third-party payment gateways.</p>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-shield-alt"></i> How We Protect Your Data</h2>
        <p>We take data security seriously and implement multiple layers of protection:</p>
        <ul>
          <li><strong>Encryption:</strong> All passwords are hashed using bcrypt encryption. We never store plaintext passwords.</li>
          <li><strong>Secure Connections:</strong> Our website uses HTTPS to encrypt all data transmitted between your browser and our servers.</li>
          <li><strong>Access Controls:</strong> Only authorized personnel have access to user data, and access is logged and audited regularly.</li>
          <li><strong>Regular Backups:</strong> We maintain regular database backups to prevent data loss in case of system failures.</li>
          <li><strong>Payment Security:</strong> Online payments are handled through Razorpay's PCI-DSS compliant infrastructure. We never store your card details.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-user-shield"></i> Your Privacy Rights</h2>
        <p>As a Readify user, you have the following rights regarding your personal data:</p>
        <ul>
          <li><strong>Access:</strong> You can view all your personal information from your profile page at any time.</li>
          <li><strong>Correction:</strong> You can update your profile information, including name, email, and mobile number.</li>
          <li><strong>Deletion:</strong> You can request account deletion by contacting our support team at support@readify.com.</li>
          <li><strong>Data Portability:</strong> You can request a copy of your order history and account data.</li>
          <li><strong>Opt-Out:</strong> You can unsubscribe from email notifications and marketing communications at any time.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-cookie-bite"></i> Cookies & Tracking</h2>
        <p>Readify uses cookies and similar technologies to enhance your browsing experience:</p>
        <ul>
          <li><strong>Essential Cookies:</strong> Required for basic functionality like maintaining your login session and shopping cart.</li>
          <li><strong>Preference Cookies:</strong> Store your settings such as dark mode preference and language selection.</li>
          <li><strong>Analytics Cookies:</strong> Help us understand how visitors interact with our website so we can improve the user experience.</li>
        </ul>
        <p>You can manage cookie preferences through your browser settings. Note that disabling essential cookies may affect website functionality.</p>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-share-alt"></i> Third-Party Sharing</h2>
        <p>We respect your privacy and limit sharing of your data to the following scenarios:</p>
        <ul>
          <li><strong>Payment Processors:</strong> Payment information is shared with Razorpay to process your transactions securely.</li>
          <li><strong>Email Services:</strong> We use SMTP services to send order confirmations and notifications.</li>
          <li><strong>Legal Requirements:</strong> We may disclose information if required by law or to protect our legal rights.</li>
        </ul>
        <p>We <strong>never</strong> sell your personal data to advertisers, data brokers, or any third parties for marketing purposes.</p>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-envelope"></i> Contact Us About Privacy</h2>
        <p>If you have any questions or concerns about our privacy practices, or if you'd like to exercise any of your privacy rights, please contact us:</p>
        <ul>
          <li><strong>Email:</strong> <a href="mailto:privacy@readify.com" style="color:var(--primary);">privacy@readify.com</a></li>
          <li><strong>Phone:</strong> +91 98765 43210 (Mon-Sat, 9AM-6PM IST)</li>
          <li><strong>Address:</strong> 123 Book Street, Connaught Place, New Delhi 110001</li>
        </ul>
        <p>We aim to respond to all privacy-related inquiries within 48 hours.</p>
      </div>

    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
