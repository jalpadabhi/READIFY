<!-- ========== READIFY FOOTER ========== -->
<style>
  .site-footer {
    background: var(--gray-900);
    color: #CBD5E1;
    padding: 64px 0 0;
    margin-top: 64px;
  }
  .footer-grid {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 24px;
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 40px;
  }
  .footer-brand .footer-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
    text-decoration: none;
  }
  .footer-brand .footer-logo-icon {
    width: 36px; height: 36px;
    background: var(--primary);
    border-radius: var(--radius-md);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 1rem;
  }
  .footer-brand .footer-logo-text {
    font-family: var(--font-serif);
    font-size: 1.3rem;
    font-weight: 700;
    color: #F1F5F9;
  }
  .footer-brand .footer-logo-text span { color: var(--primary-light); }
  .footer-brand p {
    font-size: 0.88rem;
    line-height: 1.7;
    color: #94A3B8;
    margin-bottom: 20px;
  }
  .footer-social {
    display: flex;
    gap: 10px;
  }
  .footer-social a {
    width: 36px; height: 36px;
    border-radius: var(--radius-full);
    background: rgba(255,255,255,0.08);
    display: flex; align-items: center; justify-content: center;
    color: #94A3B8;
    font-size: 0.9rem;
    transition: all var(--transition-fast);
    text-decoration: none;
  }
  .footer-social a:hover {
    background: var(--primary);
    color: #fff;
    transform: translateY(-2px);
  }
  .footer-col h5 {
    font-family: var(--font-sans);
    font-size: 0.9rem;
    font-weight: 700;
    color: #F1F5F9;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .footer-col ul {
    list-style: none;
    padding: 0; margin: 0;
  }
  .footer-col ul li {
    margin-bottom: 12px;
  }
  .footer-col ul li a {
    font-size: 0.85rem;
    color: #94A3B8;
    text-decoration: none;
    transition: all var(--transition-fast);
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .footer-col ul li a:hover {
    color: var(--primary-light);
    transform: translateX(3px);
  }
  .footer-newsletter p {
    font-size: 0.85rem;
    color: #94A3B8;
    margin-bottom: 16px;
    line-height: 1.6;
  }
  .footer-newsletter-form {
    display: flex;
    gap: 8px;
  }
  .footer-newsletter-form input {
    flex: 1;
    padding: 10px 16px;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: var(--radius-md);
    background: rgba(255,255,255,0.05);
    color: #F1F5F9;
    font-size: 0.85rem;
    font-family: var(--font-sans);
    outline: none;
    transition: border-color var(--transition-fast);
  }
  .footer-newsletter-form input::placeholder { color: #64748B; }
  .footer-newsletter-form input:focus { border-color: var(--primary); }
  .footer-newsletter-form button {
    padding: 10px 18px;
    border: none;
    border-radius: var(--radius-md);
    background: var(--primary);
    color: #fff;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: background var(--transition-fast);
    white-space: nowrap;
    font-family: var(--font-sans);
  }
  .footer-newsletter-form button:hover { background: var(--primary-dark); }
  .footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.08);
    margin-top: 48px;
    padding: 20px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    max-width: 1280px;
    margin-left: auto;
    margin-right: auto;
    flex-wrap: wrap;
    gap: 12px;
  }
  .footer-bottom p {
    font-size: 0.8rem;
    color: #64748B;
    margin: 0;
  }
  .footer-bottom-links {
    display: flex;
    gap: 20px;
  }
  .footer-bottom-links a {
    font-size: 0.8rem;
    color: #64748B;
    text-decoration: none;
    transition: color var(--transition-fast);
  }
  .footer-bottom-links a:hover { color: var(--primary-light); }

  @media (max-width: 992px) {
    .footer-grid { grid-template-columns: 1fr 1fr; gap: 32px; }
    .footer-brand { grid-column: 1 / -1; }
  }
  @media (max-width: 576px) {
    .footer-grid { grid-template-columns: 1fr; }
    .footer-bottom { flex-direction: column; text-align: center; }
    .footer-newsletter-form { flex-direction: column; }
  }
</style>

<footer class="site-footer">
  <div class="footer-grid">
    <!-- Brand -->
    <div class="footer-brand">
      <a href="../pages/home.php" class="footer-logo">
        <div class="footer-logo-icon"><i class="fas fa-book-open"></i></div>
        <div class="footer-logo-text">Read<span>ify</span></div>
      </a>
      <p>Your ultimate destination for books — from timeless classics to the latest bestsellers. Discover, read, and share stories that inspire.</p>
      <div class="footer-social">
        <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
        <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
      </div>
    </div>

    <!-- Discover -->
    <div class="footer-col">
      <h5>Discover</h5>
      <ul>
        <li><a href="../pages/home.php">Home</a></li>
        <li><a href="../pages/books.php">All Books</a></li>
        <li><a href="../pages/books.php?category=Fiction">Fiction</a></li>
        <li><a href="../pages/books.php?category=Novel">Novel</a></li>
        <li><a href="../pages/books.php?category=Horror">Horror</a></li>
        <li><a href="../pages/books.php?category=Mystery">Mystery</a></li>
      </ul>
    </div>

    <!-- Company -->
    <div class="footer-col">
      <h5>Company</h5>
      <ul>
        <li><a href="../pages/about_us.php">About Us</a></li>
        <li><a href="../pages/contact.php">Contact</a></li>
        <li><a href="../pages/careers.php">Careers</a></li>
        <li><a href="../pages/blog.php">Blog</a></li>
        <li><a href="#">Press</a></li>
      </ul>
    </div>

    <!-- Support -->
    <div class="footer-col">
      <h5>Support</h5>
      <ul>
        <li><a href="../pages/privacy-policy.php">Privacy Policy</a></li>
        <li><a href="../pages/terms.php">Terms of Service</a></li>
        <li><a href="../pages/faq.php">FAQ</a></li>
        <li><a href="../writer/login.php">Become a Writer</a></li>
        <li><a href="../pages/feedback.php">Feedback</a></li>
      </ul>
    </div>
  </div>

  <!-- Bottom bar -->
  <div class="footer-bottom">
    <p>© 2019–2026 Readify. All Rights Reserved.</p>
    <div class="footer-bottom-links">
      <a href="../pages/privacy-policy.php">Privacy</a>
      <a href="../pages/terms.php">Terms</a>
      <a href="#">Cookies</a>
    </div>
  </div>
</footer>
