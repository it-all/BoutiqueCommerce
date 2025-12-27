<?php
declare(strict_types=1);

/**
 * The public homepage
 * see the following url for image slider tutorial
 * https://cloudinary.com/guides/image-effects/how-to-use-html-css-and-javascript-to-make-an-image-slider#making-an-automatic-image-slider-with-navigation-buttons
 */

use BoutiqueCommerce\Domain\Cart;
use BoutiqueCommerce\Templates\Template;

require '../init.php';

define('NEWS_NUMBER_MAX', 8);
// $news = new News();
// $newsArray = $news->get_array(NEWS_NUMBER_MAX, 'active', $Items, $Sizes, $Designers);
$newsArray = [];

$cart = new Cart();
$contact = null;
$template = new Template($cart, $contact, $_ENV['SITE_NAME'], 'home.css');
include '../Templates/top.php';
?>
<main>
    <section id="sliderSection">
        <div class="imageshow-container">
            <div class="sliderImage fade">
                <a href="/Alembika"><img src="/images/homepage/spring25/alembika-resort-2025.jpg" alt="Alembika Resort 2025 Collection"></a>
                <!-- <div style="text-align: center;">Image 1</div> -->
            </div>
            <div class="sliderImage fade">
                <a href="/Dresses"><img src="/images/homepage/spring25/dress-sale.jpg" alt=""></a>
                <!-- <div style="text-align: center;">Image 2</div> -->
            </div>
            <div class="sliderImage fade">
                <a href="/Alembika"><img src="/images/homepage/spring25/mar31.jpg" alt="Alembika Resort 2025 Collection"></a>
                <!-- <div style="text-align: center;">Image 3</div> -->
            </div>
        </div>
        <!-- The dots/circles for navigation -->
        <!-- <div style="text-align:center">
                <span class="dot" onclick="currentImage(1)"></span>
                <span class="dot" onclick="currentImage(2)"></span>
                <span class="dot" onclick="currentImage(3)"></span>
            </div> -->
    </section>
    <aside>
        <h1 id="newsHeader"><a href="/news/"><?= $_ENV['SITE_NAME'] ?> News!</a></h1>
        <?php foreach ($newsArray as $newsArticle) {
            $newsContent = $news->get_news_html_main($newsArticle);
        ?>
            <div class="newsBlock">
                <?= $newsContent ?>
            </div>
        <?php } ?>
        <h3 id="newsFooter"><a href="/news/">More News &raquo;</a></h3>
    </aside>
</main>
<?php
include '../Templates/bottom.php';
