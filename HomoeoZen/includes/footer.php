<?php
declare(strict_types=1);

$basePath = $basePath ?? '';
$bp = htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8');
?>
<footer class="site-footer" id="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <a class="footer-brand" href="<?= $bp ?>index.html">✿ HomoeoZen</a>
                <p class="footer-description mt-3"
                   data-en="A bilingual homeopathic reference platform designed for approved doctors."
                   data-bn="অনুমোদিত চিকিৎসকদের জন্য তৈরি একটি দ্বিভাষিক হোমিওপ্যাথিক তথ্যসূত্র প্ল্যাটফর্ম।">
                    A bilingual homeopathic reference platform designed for approved doctors.
                </p>
            </div>
            <div class="col-6 col-lg-3">
                <h5 data-en="Quick Links" data-bn="দ্রুত লিংক">Quick Links</h5>
                <a href="<?= $bp ?>index.html" data-en="Home" data-bn="হোম">Home</a><br>
                <a href="<?= $bp ?>pages/medicines.html" data-en="Medicine Library" data-bn="ওষুধের লাইব্রেরি">Medicine Library</a><br>
                <a href="<?= $bp ?>login.html" data-en="Doctor Login" data-bn="ডাক্তার লগইন">Doctor Login</a>
            </div>
            <div class="col-lg-4">
                <h5 data-en="Disclaimer" data-bn="দায়মুক্তি ঘোষণা">Disclaimer</h5>
                <p data-en="HomoeoZen is a reference and educational platform. Information provided does not replace professional medical judgment."
                   data-bn="HomoeoZen একটি তথ্যসূত্র ও শিক্ষামূলক প্ল্যাটফর্ম। এখানে দেওয়া তথ্য পেশাগত চিকিৎসা-সিদ্ধান্তের বিকল্প নয়।">
                    HomoeoZen is a reference and educational platform. Information provided does not replace professional medical judgment.
                </p>
            </div>
        </div>
        <div class="footer-bottom">
            <p data-en="© 2026 HomoeoZen. All rights reserved." data-bn="© ২০২৬ HomoeoZen। সর্বস্বত্ব সংরক্ষিত।">
                © 2026 HomoeoZen. All rights reserved.
            </p>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $bp ?>assets/js/script.js"></script>
</body>
</html>
