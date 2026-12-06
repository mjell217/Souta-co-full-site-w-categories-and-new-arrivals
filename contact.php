<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact — Souta.co</title>
  <style><?php @readfile(__DIR__ . '/style.css'); ?></style>
</head>
<body>

<nav>
  <div class="nav-container">
    <a href="index.php" class="logo">SOUTA.CO</a>
    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="shop.php">Shop</a>
      <a href="new_arrivals.php">New Arrivals</a>
      <a href="contact.php" class="active">Contact</a>
      <a href="login.php" class="btn btn-sm" style="margin-left:8px;">Login</a>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>Get in Touch</h1>
  <p>We'd love to hear from you</p>
</div>

<div class="contact-wrap">
  <!-- Social Icons -->
  <div class="contact-icons-grid">
    <!-- Email -->
    <div class="contact-icon-card" style="cursor:default;">
      <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
        <rect width="40" height="40" rx="8" fill="#f0f0ee"/>
        <path d="M8 14a2 2 0 012-2h20a2 2 0 012 2v12a2 2 0 01-2 2H10a2 2 0 01-2-2V14z" stroke="#0a0a0a" stroke-width="1.5" fill="none"/>
        <path d="M8 14l12 9 12-9" stroke="#0a0a0a" stroke-width="1.5" stroke-linecap="round"/>
      </svg>
      <h3>Email</h3>
      <span>support@souta.co</span>
    </div>

    <!-- Facebook -->
    <a href="https://www.facebook.com/suota.co" target="_blank" rel="noopener" class="contact-icon-card">
      <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
        <rect width="40" height="40" rx="8" fill="#f0f0ee"/>
        <path d="M22.5 8h-3A5 5 0 0014.5 13v3H12v4h2.5v8h4v-8H21l.5-4h-3v-3a1 1 0 011-1h2.5V8z" stroke="#0a0a0a" stroke-width="1.5" fill="none" stroke-linejoin="round"/>
      </svg>
      <h3>Facebook</h3>
      <span>facebook.com/suota.co</span>
    </a>

    <!-- Instagram -->
    <a href="https://www.instagram.com/suota.co" target="_blank" rel="noopener" class="contact-icon-card">
      <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
        <rect width="40" height="40" rx="8" fill="#f0f0ee"/>
        <rect x="9" y="9" width="22" height="22" rx="6" stroke="#0a0a0a" stroke-width="1.5" fill="none"/>
        <circle cx="20" cy="20" r="5" stroke="#0a0a0a" stroke-width="1.5" fill="none"/>
        <circle cx="27" cy="13" r="1.2" fill="#0a0a0a"/>
      </svg>
      <h3>Instagram</h3>
      <span>instagram.com/suota.co</span>
    </a>
  </div>

  <!-- Contact Form -->
  <div class="contact-form-box">
    <h2>Send us a message</h2>
    <div id="contactMsg"></div>
    <form id="contactForm">
      <div class="form-group">
        <label>Your Name</label>
        <input type="text" name="name" required placeholder="Juan Dela Cruz">
      </div>
      <div class="form-group">
        <label>Your Email</label>
        <input type="email" name="email" required placeholder="your@email.com">
      </div>
      <div class="form-group">
        <label>Subject</label>
        <input type="text" name="subject" required placeholder="How can we help?">
      </div>
      <div class="form-group">
        <label>Message</label>
        <textarea name="message" required placeholder="Tell us more…" style="min-height:130px;"></textarea>
      </div>
      <button type="submit" class="btn btn-full">Send Message</button>
    </form>
  </div>
</div>

<footer>© <?php echo date('Y'); ?> Souta.co — Pre-loved treasures, unbeatable prices.</footer>

<script>
document.getElementById('contactForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const fd  = new FormData(this);
  const msg = document.getElementById('contactMsg');
  const btn = this.querySelector('button[type=submit]');
  btn.disabled = true; btn.textContent = 'Sending…';
  try{
    const r = await fetch('contact_process.php', {method:'POST', body:fd});
    const d = await r.json();
    if(d.success){
      msg.innerHTML = '<div class="alert alert-success">'+d.message+'</div>';
      this.reset();
    } else {
      msg.innerHTML = '<div class="alert alert-error">'+d.message+'</div>';
    }
  } catch {
    msg.innerHTML = '<div class="alert alert-error">An error occurred. Please try again.</div>';
  }
  btn.disabled = false; btn.textContent = 'Send Message';
});
</script>
</body>
</html>
