<?php
$year = date('Y');
?>
<footer class="site-footer" role="contentinfo">
  <div class="footer-inner container">
    <div class="brand-col">
      <a class="brand" href="index.php">Energix</a>
      <p class="tag">Smart energy monitoring & analytics.</p>
    </div>

    <nav class="footer-nav" aria-label="Footer navigation">
      <a href="about.php">About</a>
      <a href="contact.php">Contact</a>
      <a href="price.php">Pricing</a>
    </nav>

    <div class="legal-col">
      <p>&copy; <?= $year ?> Energix. All rights reserved.</p>
      <div class="links">
        <a href="privacy.php">Privacy</a>
        <a href="terms.php">Terms</a>
      </div>
    </div>
  </div>

  <button id="backToTop" class="back-to-top" aria-label="Back to top">↑</button>
</footer>

<style>
.site-footer{
  background: linear-gradient(180deg,#0f3b45,#0b2b31);
  color: #e6f7f7;
  padding: 1.25rem 0;
  margin-top: 2rem;
  border-top: 1px solid rgba(255,255,255,0.03);
}
.footer-inner{
  max-width:1100px;
  margin:0 auto;
  padding:0 1rem;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:1rem;
  flex-wrap:wrap;
}
.brand-col .brand{
  color:#fff;
  font-weight:700;
  text-decoration:none;
  font-size:1.05rem;
  display:inline-block;
}
.brand-col .tag{
  color:rgba(230,247,247,0.85);
  margin-top:.35rem;
  font-size:.9rem;
}
.footer-nav{
  display:flex;
  gap:1rem;
  align-items:center;
}
.footer-nav a{
  color:rgba(230,247,247,0.95);
  text-decoration:none;
  padding:.35rem .6rem;
  border-radius:6px;
  font-weight:600;
}
.footer-nav a:hover{ background: rgba(255,255,255,0.04); color:#fff; }
.legal-col{ text-align:right; font-size:.9rem; color:rgba(230,247,247,0.9); }
.legal-col .links{ margin-top:.4rem; display:flex; gap:.6rem; justify-content:flex-end; }
.legal-col a{ color:rgba(230,247,247,0.85); text-decoration:none; font-weight:600; }

/* Back to top button */
.back-to-top{
  position:fixed;
  right:20px;
  bottom:20px;
  width:44px;
  height:44px;
  border-radius:10px;
  border:0;
  background:#00b3be;
  color:#fff;
  font-weight:700;
  cursor:pointer;
  box-shadow:0 6px 18px rgba(0,0,0,0.15);
  display:none;
  align-items:center;
  justify-content:center;
  z-index:1100;
}

/* Responsive */
@media (max-width:720px){
  .footer-inner{ flex-direction:column; align-items:flex-start; gap:.75rem; }
  .legal-col{ text-align:left; width:100%; }
  .footer-nav{ order:3; width:100%; justify-content:flex-start; flex-wrap:wrap; gap:.5rem; }
}
</style>

<script>
(function(){
  const btn = document.getElementById('backToTop');
  function toggle(){
    btn.style.display = window.scrollY > 300 ? 'flex' : 'none';
  }
  btn.addEventListener('click', ()=> window.scrollTo({top:0,behavior:'smooth'}));
  window.addEventListener('scroll', toggle);
  toggle();
})();
</script>