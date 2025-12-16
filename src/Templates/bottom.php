    <footer id="footerBar">
      <ul class="navList">
        <li class="fNormal"><a href="/about/">about us</a></li>
        <li class="fNormal"><a href="/gift_certificate/">gift certificates</a></li>
        <li class="fNormal"><a href="/testimonials/">testimonials</a></li>
        <li class="fNormal" id="footerBarSocialMedia"><?= $template->getSocialMediaLinks() ?></li>
        <li class="fNormal"><a href="/join/">join email</a></li>
        <li class="fImportant"><a href="/service/">customer service</a></li>
      </ul>
    </footer>
    <?= $template->getJsBottomHtml() ?>
  </body>    
</html>