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
<title>FAQ — Readify</title>
<style>
  .page-hero { background:linear-gradient(135deg,#1E293B,#0F172A); padding:64px 0; text-align:center; color:#fff; }
  .page-hero h1 { font-size:2.5rem; font-family:var(--font-serif); margin-bottom:8px; }
  .page-hero p { opacity:0.8; font-size:1rem; max-width:600px; margin:0 auto; }
  .faq-content { padding:64px 0; }
  .faq-wrapper { max-width:800px; margin:0 auto; }
  .faq-category { margin-bottom:32px; }
  .faq-category h2 { font-size:1.2rem; margin-bottom:16px; display:flex; align-items:center; gap:10px; padding-bottom:10px; border-bottom:2px solid var(--border-color); }
  .faq-category h2 i { color:var(--primary); width:24px; text-align:center; }
  .faq-item { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); margin-bottom:10px; overflow:hidden; }
  .faq-question { padding:18px 24px; cursor:pointer; display:flex; align-items:center; justify-content:space-between; font-size:0.92rem; font-weight:600; color:var(--text-primary); transition:all 0.2s; }
  .faq-question:hover { background:var(--primary-50); color:var(--primary); }
  .faq-question i { transition:transform 0.3s; color:var(--text-muted); font-size:0.8rem; }
  .faq-question.open i { transform:rotate(180deg); color:var(--primary); }
  .faq-answer { padding:0 24px; max-height:0; overflow:hidden; transition:all 0.3s ease; }
  .faq-answer.open { padding:0 24px 18px; max-height:300px; }
  .faq-answer p { font-size:0.88rem; color:var(--text-secondary); line-height:1.8; }
  .faq-cta { text-align:center; margin-top:48px; padding:40px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); }
  .faq-cta h3 { font-size:1.1rem; margin-bottom:8px; }
  .faq-cta p { color:var(--text-muted); font-size:0.88rem; margin-bottom:16px; }
  @media(max-width:576px) { .page-hero h1 { font-size:2rem; } }
</style>
</head>
<body>

<section class="page-hero">
  <div class="container">
    <h1>Frequently Asked Questions</h1>
    <p>Find answers to common questions about ordering, delivery, payments, returns, and your account.</p>
  </div>
</section>

<section class="faq-content">
  <div class="container">
    <div class="faq-wrapper">

      <!-- Orders -->
      <div class="faq-category">
        <h2><i class="fas fa-shopping-bag"></i> Orders</h2>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I place an order? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Browse our book catalog, add your desired books to the cart, then click "Checkout." Fill in your delivery details, choose your payment method (Cash on Delivery or UPI), and click "Place Order." You'll receive a confirmation email with your order details.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">Can I modify or cancel my order after placing it? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>You can request order modifications or cancellations by contacting our support team at support@readify.com within 2 hours of placing your order. Once the order status changes to "Shipped," modifications and cancellations are no longer possible.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I track my order? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Go to your profile page and click "My Orders." Each order has a "Track" button that shows real-time delivery progress with live map tracking. You'll also receive email notifications when your order status changes.</p></div>
        </div>
      </div>

      <!-- Delivery -->
      <div class="faq-category">
        <h2><i class="fas fa-truck"></i> Delivery</h2>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How long does delivery take? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Standard delivery takes 3-7 business days depending on your location. Metro cities typically receive orders within 3-4 days, while other areas may take 5-7 days. Delivery is free on all orders.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">Do you deliver to all locations in India? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>We deliver to most pin codes across India. During checkout, enter your pincode to verify if delivery is available in your area. If your area is not yet serviceable, we're constantly expanding our delivery network.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">Is shipping free? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Yes! Readify offers free shipping on all orders, regardless of the order value. No minimum purchase required.</p></div>
        </div>
      </div>

      <!-- Payments -->
      <div class="faq-category">
        <h2><i class="fas fa-credit-card"></i> Payments</h2>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">What payment methods do you accept? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>We accept Cash on Delivery (COD) and UPI payments (Google Pay, PhonePe, Paytm, and all other UPI apps). All online payments are processed securely through trusted payment gateways.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">Is online payment secure? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Absolutely. All online transactions are processed through PCI-DSS compliant payment gateways. We never store your card or bank details on our servers. Your financial information is always encrypted and secure.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">What if my payment fails but money is deducted? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>If money is deducted but the payment fails, the amount will be automatically refunded to your original payment method within 5-7 business days. If you don't receive the refund within this period, contact our support team.</p></div>
        </div>
      </div>

      <!-- Returns -->
      <div class="faq-category">
        <h2><i class="fas fa-undo"></i> Returns & Refunds</h2>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I return a book? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Contact our support team at support@readify.com within 7 days of delivery with your order ID and reason for return. We'll arrange a pickup or provide return instructions. The book must be in its original, undamaged condition.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How long do refunds take? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Once your return is approved, refunds are processed within 5-7 business days. For online payments, the refund goes back to your original payment method. For COD orders, refunds are issued via bank transfer.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">Can I return digital books (PDFs)? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Unfortunately, digital products (PDFs) cannot be returned once they have been accessed or downloaded due to the nature of digital content. Please review the book details carefully before purchasing.</p></div>
        </div>
      </div>

      <!-- Account -->
      <div class="faq-category">
        <h2><i class="fas fa-user-circle"></i> Account Help</h2>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I create an account? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Click "Sign Up" in the top-right corner. Enter your name, email, mobile number, and create a password. You can also sign up quickly using your Google account for one-click registration.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">I forgot my password. How do I reset it? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>On the login page, click "Forgot Password." Enter your registered email address, and we'll send you a password reset link. Follow the link to create a new password. The reset link expires after 1 hour.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I update my profile information? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Log in to your account, go to "My Profile," and click "Edit Profile." You can update your name, mobile number, profile photo, and other details. Changes are saved instantly.</p></div>
        </div>
      </div>

      <!-- General -->
      <div class="faq-category">
        <h2><i class="fas fa-info-circle"></i> General</h2>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How can I become a writer on Readify? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Click "Become a Writer" from the navigation menu or footer. Complete the registration form with your name, email, bio, and profile image. Once approved by our admin team, you'll receive an email with login details to access the writer dashboard where you can upload and manage your books.</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I use the AI chatbot? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>Click the chat icon at the bottom-right corner of any page. You can ask about books, authors, prices, categories, order status, and more. The chatbot understands natural language, so feel free to ask in your own way — even in mixed languages!</p></div>
        </div>
        <div class="faq-item">
          <div class="faq-question" onclick="toggleFaq(this)">How do I contact customer support? <i class="fas fa-chevron-down"></i></div>
          <div class="faq-answer"><p>You can reach us through email at support@readify.com, call us at +91 98765 43210 (Mon-Sat, 9AM-6PM IST), or use the AI chatbot for instant help. We typically respond to emails within 24 hours.</p></div>
        </div>
      </div>

      <div class="faq-cta">
        <h3><i class="fas fa-headset" style="color:var(--primary);"></i> Still Have Questions?</h3>
        <p>Our support team is always here to help you.</p>
        <a href="contact.php" class="btn btn-primary"><i class="fas fa-envelope"></i> Contact Us</a>
      </div>

    </div>
  </div>
</section>

<script>
function toggleFaq(el) {
  const answer = el.nextElementSibling;
  const isOpen = el.classList.contains('open');
  // Close all
  document.querySelectorAll('.faq-question.open').forEach(q => { q.classList.remove('open'); q.nextElementSibling.classList.remove('open'); });
  // Toggle current
  if (!isOpen) { el.classList.add('open'); answer.classList.add('open'); }
}
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>
