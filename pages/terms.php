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
<title>Terms of Service — Readify</title>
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
    <h1>Terms of Service</h1>
    <p>Please read these terms carefully before using Readify.</p>
  </div>
</section>

<section class="page-content">
  <div class="container">
    <div class="content-wrapper">
      <p class="updated-date"><i class="fas fa-calendar-alt"></i> Last updated: March 1, 2026</p>

      <div class="content-section">
        <h2><i class="fas fa-user-check"></i> User Rules & Account Terms</h2>
        <p>By creating an account on Readify, you agree to the following terms and conditions:</p>
        <ul>
          <li>You must be at least 13 years of age to create an account and use our services.</li>
          <li>You are responsible for maintaining the confidentiality of your account credentials. Never share your password with others.</li>
          <li>All information provided during registration must be accurate and up-to-date. We reserve the right to suspend accounts with false information.</li>
          <li>You agree not to engage in activities that harm other users, including spamming, harassment, or posting inappropriate reviews.</li>
          <li>Each individual is allowed only one account. Multiple accounts may be merged or suspended.</li>
          <li>You must not attempt to gain unauthorized access to any part of the website, other accounts, or our systems.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-shopping-cart"></i> Orders & Purchasing</h2>
        <p>When you place an order on Readify, you enter into a binding purchase agreement subject to the following conditions:</p>
        <ul>
          <li>All prices are listed in Indian Rupees (₹) and include applicable taxes unless stated otherwise.</li>
          <li>We reserve the right to modify book prices at any time. However, the price at the time of your order placement is the price you pay.</li>
          <li>Orders are confirmed once you complete the checkout process. You will receive an email confirmation with your order details.</li>
          <li>We make every effort to fulfill orders, but reserve the right to cancel orders due to stock unavailability, pricing errors, or suspected fraudulent activity.</li>
          <li>Delivery timelines are estimates and may vary based on your location and product availability. Standard delivery takes 3-7 business days.</li>
          <li>You can track your order status in real-time from your profile page or via the order tracking feature.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-credit-card"></i> Payments</h2>
        <p>Readify supports the following payment methods to ensure a convenient shopping experience:</p>
        <ul>
          <li><strong>Cash on Delivery (COD):</strong> Pay in cash when your order is delivered. Available for all orders within serviceable pin codes.</li>
          <li><strong>UPI Payment:</strong> Pay securely using any UPI app (Google Pay, PhonePe, Paytm, etc.) for instant payment confirmation.</li>
          <li>All online transactions are processed through secure, PCI-DSS compliant payment gateways. We never store your financial details on our servers.</li>
          <li>In case of payment failures during online transactions, the amount (if debited) will be refunded to your original payment method within 5-7 business days.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-undo-alt"></i> Refund & Return Policy</h2>
        <p>Customer satisfaction is our priority. Our refund and return policy is designed to be fair and transparent:</p>
        <ul>
          <li><strong>Physical Books:</strong> Returns are accepted within 7 days of delivery if the book is in its original, undamaged condition.</li>
          <li><strong>Digital Books (PDFs):</strong> Due to the nature of digital products, refunds are not available once a PDF has been accessed or downloaded.</li>
          <li>To initiate a return, contact our support team at support@readify.com with your order ID and reason for return.</li>
          <li>Approved refunds are processed within 5-7 business days. For COD orders, refunds are issued via bank transfer.</li>
          <li>Shipping costs for returns due to buyer's remorse are the customer's responsibility. Defective or wrong items are returned at our expense.</li>
          <li>We reserve the right to refuse returns if the book shows signs of use, damage, or if the return request is outside the 7-day window.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-copyright"></i> Intellectual Property</h2>
        <p>All content on Readify is protected by intellectual property laws:</p>
        <ul>
          <li>The Readify name, logo, and all related branding are trademarks of Readify. Unauthorized use is strictly prohibited.</li>
          <li>Book content, including text, cover images, and descriptions, belongs to their respective authors and publishers.</li>
          <li>Users and writers retain ownership of content they create (reviews, book uploads). By posting on Readify, you grant us a non-exclusive license to display and distribute this content.</li>
          <li>You may not copy, reproduce, or redistribute any content from Readify without explicit written permission.</li>
          <li>If you believe any content on our platform infringes your copyright, contact us at support@readify.com with details, and we will investigate promptly.</li>
        </ul>
      </div>

      <div class="content-section">
        <h2><i class="fas fa-ban"></i> Termination & Violations</h2>
        <p>Readify reserves the right to take action against users who violate these terms:</p>
        <ul>
          <li>We may suspend or permanently ban accounts that engage in fraudulent activity, abuse of services, or violation of these terms.</li>
          <li>Abusive language, fake reviews, or harassment of other users or staff will result in immediate account suspension.</li>
          <li>Repeated chargebacks or fraudulent refund claims may lead to permanent account termination and potential legal action.</li>
          <li>Users may delete their accounts at any time by contacting support. Account deletion is permanent and cannot be reversed.</li>
          <li>Upon termination, your order history will be retained for legal and accounting purposes but personal data will be anonymized within 30 days.</li>
        </ul>
        <p>For questions about these terms, contact us at <a href="mailto:legal@readify.com" style="color:var(--primary);font-weight:600;">legal@readify.com</a></p>
      </div>

    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
