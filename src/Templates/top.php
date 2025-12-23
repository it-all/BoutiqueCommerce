<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="/css/<?= $template->getStylesheet() ?>">
        <title><?= $template->getTitle() ?></title>
    </head>
    <body<?= $template->getBodyOnload() ?>>
        <header id="logoRow">
            <div id="logoRowContainer">
                <input type="checkbox" id="navToggle" class="navToggle">
                <label for="navToggle" id="navToggleLabel" class="navPopLabel" aria-label="Navigation Menu" tabindex="0">&#9776;</label>
                <div id="logoRowJoin">
                    <a href="/join"><img src="/images/joinemail_brownbg.jpg" width="180" height="59" alt="stay in the know, join our email list"></a>
                </div>
                <div id="logoRowLogo"><?= $template->getLogoHtml() ?></div>
                <div id="logoRowShop">
                    <a href="/shopping_bag/" id="cartLink"><img src="/images/<?= $template->getCartImage() ?>" alt="Shopping Bag" width="154" height="32"></a>
                    <div id="logoRowShopPhone"><?= $template->getPhone() ?></div>
                </div>
                <div id="logoRowShopMinimal">
                    <a href="/shopping_bag/" id="cartLinkMinimal"><img src="/images/sbag.gif" alt="Shopping Bag" width="42" height="38"></a>
                </div>
                <nav id="navPop">
                    <ul class="navList">
                        <li>
                            <form class="searchForm" name="searchNavPop" id="searchNavPop" method="get" action="/showroom/" onsubmit="return validateSearch('searchInput');">
                                <input type="search" id="searchInputNavPop" placeholder="search" title="enter search term here" name="term" size="16" maxlength="150" onfocus="this.placeholder=''" onblur="this.placeholder='search'" required aria-label="Search through site content" />
                                <button type="submit"><img src="/images/search-icon.svg" width="28" height="28" alt="search"></button>
                            </form>
                        </li>
                        <li>
                            <input type="checkbox" id="navPopShopToggle">
                            <label for="navPopShopToggle" class="navPopLabel navPopSubPop" id="navPopShopToggleLabel" aria-label="Shop Navigation SubMenu" tabindex="0">Shop &#9776;</label>
                            <ul id="navPopShopList" class="navList">
                                <li><a href="/news/">What's New?</a></li>
                                <li><a href="/designers/">Designers</a></li>
                                <li><a href="/clothing/">Clothing</a></li>
                                <li><a href="/accessories/">Accessories</a></li>
                                <li><a href="/popular">Best Sellers!</a></li>
                                <li><a href="/sale">On Sale!</a></li>
                            </ul>
                        </li>
                        <li><a href="/join/">Join Our Email List</a></li>
                        <li>
                            <input type="checkbox" id="navPopServiceToggle">
                            <label for="navPopServiceToggle" class="navPopLabel navPopSubPop" id="navPopServiceToggleLabel" aria-label="Shop Navigation SubMenu" tabindex="0">Customer Service &#9776;</label>
                            <ul id="navPopServiceList" class="navList">
                                <li id="navPopServiceEmail">Email Us: <a href="mailto:<?= $template->getServiceEmail() ?>"><?= $template->getServiceEmail() ?></a></li>
                                <li>Call Us: <?= $template->getPhone() ?></li>
                                <li><a href="/service/?s=shipping">Shipping</a></li>
                                <li><a href="/service/?s=returns/">Returns</a></li>
                                <li><a href="/service/?s=specialorders/">Special Orders</a></li>
                                <li><a href="/service/?s=security">Security</a></li>
                                <li><a href="/service/?s=privacy">Privacy</a></li>
                            </ul>
                        </li>
                        <li><a href="/gift_certificate/">Gift Certificates</a></li>
                        <li><a href="/about/">About Us</a></li>
                        <!-- <li class="navPopMedia"><?= $template->getSocialMediaLinks() ?></li> -->
                    </ul>
                </nav>
            </div>
        </header>
        <nav id="navBar">
            <ul class="navList">
                <li><a href="/designers/">designers</a></li>
                <li><a href="/clothing/">clothing</a></li>
                <li><a href="/accessories/">accessories</a></li>
                <li><a href="/showroom/">best sellers!</a></li>
                <li><a href="/sale/">on sale!</a></li>
                <li><a href="/news/">what's new?</a></li>
                <li>
                    <form class="searchForm" name="search" id="search" method="get" action="/showroom/" onsubmit="return validateSearch('searchInput');">
                        <input type="search" id="searchInput" placeholder="search" title="enter search term here" name="term" size="10" maxlength="150" onfocus="this.placeholder=''" onblur="this.placeholder='search'" required aria-label="Search through site content" />
                        <button type="submit" form="search"><img src="/images/search-icon.svg" width="24" height="24" alt="search"></button>
                    </form>
                </li>
            </ul>
        </nav>