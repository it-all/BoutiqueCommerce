<?php
declare(strict_types=1);

namespace BoutiqueCommerce\Templates;

use BoutiqueCommerce\Domain\Cart;
use BoutiqueCommerce\Domain\Contacts\Contact;

class Template
{
    private $cart; // Cart
    private $contact; // Contact | null
    private $title; // string
    private $stylesheet; // string
    private $jsFile; // string | null
    private $onload; // string | null
    private $subscriptionOfferModal; // object

    const SOCIAL_MEDIA_OPTIONS = ['facebook', 'pinterest', 'instagram'];

    public function __construct(Cart $cart, ?Contact $contact, string $title, string $stylesheet = 'styles.css', ?string $onload = null, ?string $jsFile = null)
    {
        $this->cart = $cart;
        $this->contact = $contact;
        $this->title = $title;
        $this->stylesheet = $stylesheet . '?v=' . rand(1, 9999999);
        $this->onload = $onload;
        $this->jsFile = $jsFile;
        // $this->subscriptionOfferModal = new SubscriptionOfferModal($contact);
        // if ($this->subscriptionOfferModal->getIsDisplayable()) {
        //     $this->onloadAdd($this->subscriptionOfferModal::EMAIL_OFFER_JS_FN);
        // }
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * returns empty string if none
     */
    public function getBodyOnload(): string
    {
        return ($this->onload) ? ' onload="' . $this->onload . '"' : '';
    }

    public function getSmallNavJoinLink(): string
    {
        return $this->displaySmallNavJoinLink() ? '<li><a href="/join/">Join Our Email List</a></li>' : '';
    }

    public function getServiceEmail(): string
    {
        return $_ENV['CUSTOMER_SERVICE_EMAIL'];
    }

    public function getSmallNavCartLink(): string
    {
        list($cartImage, $displaySmallNavCartLink) = $this->getCartImages();
        return $displaySmallNavCartLink ? '<li><a href="/shopping_bag/">Shopping Bag</a></li>' : '';
    }

    private function onloadAdd(string $add)
    {
        if ($this->onload != null) {
            $this->onload .= ' $add';
        } else {
            $this->onload = $add;
        }
    }

    public function getStylesheet(): string
    {
        return $this->stylesheet;
    }

    public function getSearchFormHtml(bool $isSmallNav = false): string
    {
        if ($isSmallNav) {
            $formName = 'navSmallSearch';
            $inputId = 'navSmallSearchInput';
        } else {
            $formName = 'search';
            $inputId = 'searchInput';
        }
        return <<<EOT
<form class="searchForm" name="$formName" id="$formName" method="get" action="/showroom/" onsubmit="return validateSearch('$inputId');">
    <input type="search" id="$inputId" placeholder="search" title="enter search term here" name="term" size="10" maxlength="150" onfocus="this.placeholder=''" onblur="this.placeholder='search'" required aria-label="Search through site content" />
    <button type="submit"><img src="/images/search-icon.svg" width="22" height="22" alt="search"></button>
</form>
EOT;
    }

    /**
     * determine whether to displaySmallNavJoinLink
     * default is to show
     * do not show if contact exists and is subscribed
     */
    private function displaySmallNavJoinLink(): bool
    {
        return !is_null($this->contact) && $this->contact->isSubscribed();
    }

    private function getCartImages(): array
    {
        if ($this->cart->hasItems()) {
            $cartImage = 'shopping-bag-f.jpg';
            $displaySmallNavCartLink = true;
        } else {
            $cartImage = 'shopping-bag.jpg';
            $displaySmallNavCartLink = false;
        }
        return [$cartImage, $displaySmallNavCartLink];
    }

    public function getLogoHtml(?bool $linkLogo = true): string
    {
        $logoImage = '<img src="/images/logo.jpg" alt="' . $_ENV['SITE_NAME'] . '" width="205" height="65">';
        return $linkLogo ? '<a href="/" id="logoLink">' . $logoImage . '</a>' : $logoImage;
    }

    public function getCartImage(): string
    {
        list($cartImage, $displaySmallNavCartLink) = $this->getCartImages();
        return $cartImage;
    }

    public function getPhone(): string
    {
        return $_ENV['CUSTOMER_SERVICE_PHONE'];
    }

    /**
     * env must already be validated to exist
     */
    private function getSocialHref(string $which): string
    {
        return 'https://' . $which . '.com/' . $_ENV[strtoupper($which) . '_USERNAME'];
    }

    /**
     * images must exist
     */
    public function getSocialLink(string $which): string
    {
        if (isset($_ENV[strtoupper($which) . '_USERNAME'])) {
            return '<a href="' . $this->getSocialHref($which) . '" target="_blank"><img src="/images/social-media/' . $which . '_br.png" width="16" height="16" alt="' . $which . '"></a>';
        }
        return '';
    }


    public function getSocialMediaLinks(): string
    {
        $links = '';
        foreach (self::SOCIAL_MEDIA_OPTIONS as $option) {
            $links .= $this->getSocialLink($option);
        }
        return $links;
    }

    public function getJsBottomHtml(): string
    {
        $jsFile = $this->jsFile;
        return ($this->jsFile == null) ? '' : '<script src="/js/' . $jsFile . '"></script>';
    }

    public function getBottomHtml(): string
    {
        $socialMediaLinks = $this->getSocialMediaLinks();
        $jsFile = $this->jsFile;
        $jsHtml = ($this->jsFile == null) ? '' : '<script src="/js/' . $jsFile . '"></script>';
        $subscriptionModal = ''; //$this->subscriptionOfferModal->getSubscriptionModal();
        return <<<EOT
    <footer id="footerBar">
      <div id="footerBarContainer">
      <ul class="navList">
        <li class="fNormal"><a href="/about/">about us</a></li>
        <li class="fNormal"><a href="/join/">join email</a></li>
        <li class="fNormal"><a href="/gift_certificate/">gift certificates</a></li>
        <li class="fNormal"><a href="/testimonials/">testimonials</a></li>
        <li class="fImportant"><a href="/service/">customer service</a></li>
        <li class="fNormal" id="footerBarSocialMedia">$socialMediaLinks</li>
      </ul>
      </div>
    </footer>
    $subscriptionModal
    $jsHtml
  </body>    
</html>
EOT;
    }
}
