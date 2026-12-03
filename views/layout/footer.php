<?php
if (! is_page(['contact', 'confirm', 'thanks'])) {
  the_layout('footer-contact');
}
?>

<?php
the_component('totop');
// the_cookie_modal(30, url('privacypolicy'));
?>

<footer class="l-footer">
  <div class="c-inner">
    <div class="l-footer__inner">
      <div class="l-footer__info">
        <div class="l-footer__logo">
          <a href="<?= home(); ?>">
            <img src="<?= config('seo.logo_ft') ?>" alt="<?= config('seo.name'); ?>">
            <!-- <img src="<?= config('seo.logo_white') ?>" alt="<?= config('seo.name'); ?>" class="logo_white"> -->
          </a>
        </div>
        <div class="l-footer__address">
          <?= config('seo.zip'); ?><br>
          <?= config('seo.address'); ?>
        </div>
        <div class="l-footer__tel">
          TEL：<a href="tel:<?= config('seo.tel'); ?>" class="num"><?= config('seo.tel'); ?></a>
          <?php if (!empty(config('seo.fax'))): ?>
            <br>FAX：<a href="tel:<?= config('seo.fax'); ?>" class="num"><?= config('seo.fax'); ?></a>
          <?php endif; ?>
          <div class="txt"><?= config('seo.business_hours'); ?></div>
        </div>
      </div>
      <?php the_layout('footer-navi'); ?>
    </div>
    <div class="l-footer__copyright"><?= config('seo.copy') ?></div>
  </div>
</footer>

<?php wp_footer(); ?>
</body>

</html>
