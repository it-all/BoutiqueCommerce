<?php
declare(strict_types=1);
namespace BoutiqueCommerce\Domain;
/*

2 properties are initialized in the constructor rather than _init, as they are set after customer has entered shipping data. This should be refactored to make those properties immutable.

12/29/19 remove concept of amountDueAtCheckout (spc items are to be charged full deposit)

>new visitor (no cid cookie)
    no cart
>visitor adds item to cart
    insert carts record
    set cid cookie with 180 day exp
    insert item into cart
>visitor with item(s) in cart visits more pages
    set cid cookie to keep increasing exp
>removes all items
    leave cookie and db record intact.
>completes purchase
    empty cart, remove cookie, leave db record for historical purposes

notes:

UNAVAILABLE AND PARTIALLY AVAILABLE ITEMS
unavailable items have been sold out, deactivated, or taken off AIS (not special orderable).
partially available items are no longer available in the quantity selected, but in a reduced quantity.

if either UN or PA items are in the cart, a bold notification message of items no longer / partially available will appear at the top of the cart (handled on shopping_bag page)
unavailable items in the cart will have a special sorry msg displayed the first time they are viewed and then will be deleted.
partially available items will have the item_qty updated to the reduced avail qty, and a sorry msg displayed the first time they are viewed.
if items become unavailable during the checkout process (ship, payment pages), the page will redirect to the cart (with notification message on top and details in the item rows).

*/

class Cart
{
    private $Promotion; // ?Promotion if not null must be current. note, can be not null but still not apply because of stipulations.
    private $promotionCodeError; // ?string set when checking code. possible errors are blank, invalid (no record), expired
    private $id;
    /** @var  both the database record id and cookie value */
    private $data;
    /** @var  carts record. this is set in the constructor. there is no way to have a cart object without this property being set. */
    private $items;
    /** @var array of cart items */
    private $numItems;
    /** @var int number of line items incl all avail and unavail.  */
    private $qtyItems;
    /** @var int qty of items (carts.item_qty) incl all avail and unavail  */
    private $amountItems;
    /** @var float incl all avail and unavail  */
    private $numAvailItems;
    /** @var int avail are active web, in-stock, special orderable, and gc items. unavail have been sold out, deactivated, or taken off AIS (not special orderable), and a message should be displayed in the cart  */
    private $qtyAvailItems;
    /** @var  int partially available items are accounted for here. includes gc */
    private $amountAvailItems;
    /** @var  float partially available items are accounted for here */
    private $qtyInstockItems;
    /** @var int ni unavail includes GC. note, numInstockItems, numSpcItems does not apply as items can be both instock and spc if purchase qty > instoc qty*/
    private $amountInstockItems;
    private $amountInstockItemsTax;
    private $numSaleItems;
    /** @var int ni unavail. incl sale colors */
    private $qtySaleItems;
    /** @var  int ni unavail. */
    private $amountSaleItems;
    /** @var  float ni unavail. */
    private $numGCItems;
    /** @var int ni unavail */
    private $qtyGCItems;
    /** @var int ni unavail */
    private $amountGCItems;
    /** @var float ni unavail */
    private $amountPromotionSavings;
    private $amountSaleSavings;
    private $amountShipping;
    private $qtyLightweightItems;
    private $isTaxable;
    /** @var  bool */
    private $amountTax; // on available items
    private $designerIds; // array or null
    public $crossSellHtml;
    private $promotionDiscountDollars; // only if meets promotion minimum $amountNonGcAvailItems
    private $amountNonGcAvailItems;
    private $amountAvailItemsTotal; // $amountAvailItems - $promotionDiscountDollars
    private $amountTotal; // $amountAvailItems - $promotionDiscountDollars + $amountShipping + $amountTax

    /** @var  array of bd: items, tax, gc, deposit, shipping
     * items is only instock items amount N/I gcs (different than other properties here)
     * tax is only instock items tax amount
     * gc is all gc amounts
     * shipping is shipping amount [even if all items are spc- not technically correct but otherwise would be difficult to track / convert a shipping deposit later]
     * deposit is spc items + spc items tax [never includes shpping amount]
     */
    private $amountTotalBd;

    private const COOKIE_NAME = 'cid'; // do not allow other classes to set / unset
    const COOKIE_DAYS_TO_LIVE = 180;
    const FREE_SHIPPING_PROMO_TEXT = 'Free Shipping in the US!';
    const LIGHTWEIGHT_ITEM_LIMIT = 1;
    const CODE_ERROR_BLANK = 'blank';
    const CODE_ERROR_INVALID = 'invalid';
    const CODE_ERROR_EXPIRED = 'expired';
    const PROMOTION_SESSION_VARNAME = 'promotionId';

    public function __construct(?Promotion $Promotion = null)
    {
        $this->Promotion = $Promotion;
        $this->isTaxable = false; // must be initialized here, not _init(), as gets set afterward
        $this->amountShipping = 0; // must be initialized here, not _init(), as gets set afterward
        if (null !== $cartCookieId = $this->getValidCookieId()) { // $this->data is set
            $this->id = $cartCookieId; // int
            $this->checkContact();
            $this->setCookie(); // update exp
            $this->setContents(); // calls $this->_init(). populate $this->items and other num/qty/amount properties
        } else {
            $this->_init();
        }
    }

    private function _init()
    {
        $this->items = array();
        $this->promotionCodeError = null;
        $this->numItems = 0;
        $this->qtyItems = 0;
        $this->amountItems = 0;
        $this->numAvailItems = 0;
        $this->qtyAvailItems = 0;
        $this->amountAvailItems = 0;
        $this->numSaleItems = 0;
        $this->qtySaleItems = 0;
        $this->amountSaleItems = 0;
        $this->numGCItems = 0;
        $this->qtyGCItems = 0;
        $this->amountGCItems = 0;
        $this->qtyInstockItems = 0;
        $this->amountInstockItems = 0;
        $this->amountInstockItemsTax = 0;
        $this->amountPromotionSavings = 0;
        $this->amountSaleSavings = 0;
        $this->amountTax = 0;
        $this->qtyLightweightItems = 0;
        $this->amountTotalBd = array('items' => 0, 'tax' => 0, 'deposit' => 0, 'gc' => 0, 'shipping' => 0);
        $this->designerIds = null;
    }

    private function checkContact()
    {
        // update carts.contact_id or create new cart if nec.
        if ($contactCookie = $this->getContactCookie()) {
            if ($this->data['contact_id'] != $contactCookie) {
                $this->updateContact($contactCookie);
            }
        }
    }

    /**
     * return int of cart cookie value 
     * return null if no cookie exists or invalid cookie exists
     * if invalid cookie exists remove it
     */
    private function getValidCookieId(): ?int
    {
        if (!isset($_COOKIE[self::COOKIE_NAME])) {
            return null;
        }
        $cartCookieId = $_COOKIE[self::COOKIE_NAME];
        // be sure there is a cart record
        if (!Utilities::is_inte($cartCookieId) || !$this->data = Database::get_row("SELECT * FROM carts WHERE id=?", array($cartCookieId))) {
            $this->removeCookie();
            return null;
        }
        return (int) $cartCookieId;
    }

    private function setCookie()
    {
        setcookie(self::COOKIE_NAME, $this->id, time() + 60 * 60 * 24 * self::COOKIE_DAYS_TO_LIVE, '/');
    }

    private function setPromotion(Promotion $promotion)
    {
        $this->Promotion = $promotion;
        $promotions = new Promotions();
        $promotions->setCookie($this->Promotion->getId());
    }

    public function removePromotion()
    {
        $promotions = new Promotions();
        $promotions->removeCookie();
        $this->Promotion = null;
        $this->setContents();
    }

    /**
     * this should be called when customer manually removes promo code
     * when called, must be called prior to removePromotion
     * if ad code param set and ad code promo is same as this promo block ad code promo from being auto set
     * sets a cookie which disables this promotion from being set based on an ad code cookie
     * cookie ttl is 30 days
     * TODO TEST
     */
    public function overrideAdCodePromo(AdCode $adCode)
    {
        if ($this->Promotion !== null && $adCode->getPromotionId() === $this->getPromotionId()) {
            $adCode->blockPromotionCookie();
        }
    }

    public function getDesignerIds(bool $unique = true): ?array
    {
        if ($unique) {
            return is_array($this->designerIds) ? array_unique($this->designerIds) : null;
        }
        return $this->designerIds;
    }

    private function removeCookie()
    {
        Utilities::removeCookie(self::COOKIE_NAME);
    }

    /**
     * this fn can potentially be used externally to refresh the cart items / numbers / qtys / amounts
     * note item prices can depend on quantity of items in cart, and quantity of sale items in cart, so the item quantities have to be set first then prices / amounts
     */
    private function setContents()
    {
        $this->_init();
        $this->setNumQty(); // loops through cart items RS and populates $this->items
        $this->setPricesAmounts(); // loops through $this->items (inefficient)
        $this->setAmountBds();
    }

    private function getItemsRS()
    {
        if (!isset($this->id)) {
            return false;
        }
        return Database::Execute("SELECT * FROM cart_items WHERE cart_id=? ORDER BY enter_dt DESC", array($this->id));
    }

    /**
     * sets the items property as well as the num, qty properties 
     */
    private function setNumQty()
    {
        $Sizes = new Sizes();
        $Items = new Items();
        if (!isset($this->id)) {
            return false;
        }
        $itemsRS = $this->getItemsRS();
        $removeCartItems = []; // gets filled with cart_items that are not to be added, then they are removed from the db

        while ($row = $itemsRS->FetchRow()) {
            $addToItems = true; // cart_items to add to items property. will be set false if the size field is not null but doesn't exist for the item
            $Item = new ItemAdmin($row['item_id']);
            $Item->set_data();
            $Item->set_colors();
            $Item->set_sizes($Sizes);
            $Item->set_in_stock($Sizes);
            $Item->set_web_colors_and_sizes($Sizes);
            $isGC = $Item->is_gc();
            $isLightweight = false; // default. not currently conisdering gc items as lightweight.

            // note: $instockQty + $spcQty + $unavailQty = $row['item_qty']
            if ($isGC) {
                $GC = new GiftCert($row['gift_certificate_id']);
                $gcData = $GC->get_data();
                $isAvailable = true;
                $this->numAvailItems++;
                $this->qtyAvailItems++;
                $this->qtyInstockItems++;
                $this->numGCItems++;
                $this->qtyGCItems++; // always unique - qty 1
                $instockQty = 1;
                $spcQty = 0;
                $unavailQty = 0;
                // maybe GC can be on sale. if not now, future...
                if ($Item->get_on_sale('web')) {
                    $this->numSaleItems++;
                    $this->qtySaleItems++;
                    $onSale = true;
                } else {
                    $onSale = false;
                }
                $sizeText = '';
                $itemColorText = '';
            } else {
                $gcData = null;
                $onSale = false;
                if ($Item->is_lightweight()) {
                    $this->qtyLightweightItems += $row['item_qty'];
                    $isLightweight = true;
                }
                if (!$Item->is_available_web($Sizes, $Items, $row['item_color_id'], $row['size_id'])) {
                    $isAvailable = false;
                    $instockQty = 0;
                    $spcQty = 0;
                    $unavailQty = $row['item_qty'];
                } else {
                    $isAvailable = true; // may be partially avail
                    $this->numAvailItems++;
                    if (!$bdQty = $Item->get_breakdown_qty_instock($row['item_color_id'], $row['size_id'])) {
                        $bdQty = 0;
                    }
                    if ($bdQty >= $row['item_qty']) {
                        $instockQty = $row['item_qty'];
                        $spcQty = 0;
                        $unavailQty = 0;
                    } else {
                        $instockQty = ($bdQty > 0) ? $bdQty : 0;
                        if ($Item->is_ais_color($row['item_color_id'], 'web')) {
                            $spcQty = $row['item_qty'] - $instockQty;
                            $unavailQty = 0;
                        } else {
                            $unavailQty = $row['item_qty'] - $instockQty;
                            $spcQty = 0;
                        }
                    }
                    $this->qtyAvailItems += $instockQty + $spcQty;
                    $this->qtyInstockItems += $instockQty;
                    if ($Item->get_on_sale('web') || $Item->is_sale_color($row['item_color_id'])) {
                        $onSale = true;
                        $this->numSaleItems++;
                        $this->qtySaleItems += $instockQty;
                    } else {
                        $onSale = false;
                    }
                } // available item

                // determine sizeText
                if (is_null($row['size_id'])) {
                    $sizeText = '';
                } elseif (isset($Item->sizes[$row['size_id']])) {
                    $sizeText = $Item->sizes[$row['size_id']];
                } else {
                    // the size does not exist for the item. remove from cart and send notification email
                    $addToItems = false; // do not add to items property
                    $removeCartItems[] = $row['id'];
                    $sizeText = '';
                    $notifyBody = "Removing Cart Item\n";
                    $notifyBody .= "cartItemsId: " . $row['id'] . "\n";
                    $notifyBody .= "itemId: " . $row['item_id'] . "\n";
                    $notifyBody .= "sizeId: " . $row['size_id'] . "\n";
                    Utilities::notify(config::$tech_email, "Item Size Does Not Exist For Cart Item", $notifyBody);
                }

                $itemColorText = (is_null($row['item_color_id'])) ? '' : $Item->colors[$row['item_color_id']]['name'];

                if ($Item->data['designer_id'] != null) {
                    $this->designerIds[] = $Item->data['designer_id'];
                }
            } // non-gc item
            $availQty = $row['item_qty'] - $unavailQty;

            if ($addToItems) {
                $this->numItems++;
                $this->qtyItems += $row['item_qty'];

                $this->items[] = array(
                    'cartItemsId' => (int) $row['id'],
                    'itemId' => (int) $row['item_id'],
                    'itemOrderedQty' => (int) $row['item_qty'],
                    'isAvailable' => $isAvailable,
                    'isLightweight' => $isLightweight,
                    'instockQty' => (int) $instockQty,
                    'spcQty' => (int) $spcQty,
                    'unavailQty' => (int) $unavailQty,
                    'availQty' => (int) $availQty,
                    'isGC' => $isGC,
                    'giftCertificateId' => $row['gift_certificate_id'],
                    'gcData' => $gcData,
                    'itemColorId' => (int) $row['item_color_id'],
                    'itemColorText' => $itemColorText,
                    'sizeId' => (int) $row['size_id'],
                    'sizeText' => $sizeText,
                    'itemObject' => $Item,
                    'onSale' => $onSale,
                    'itemOrderedAmount' => '',
                    'itemAvailAmount' => '',
                    'itemUnitTaxAmount' => '',
                    'itemAvailTaxAmount' => '',
                    'onPromo' => '',
                    'unitPromotionSavings' => '',
                    'price' => '',
                    'listPrice' => '',
                    'salePrice' => '',
                    'purePrice' => ''
                ); // blanks get completed in setPricesAmounts
            }
        } // end loop through cart items query results

        if (isset($removeCartItems) && count($removeCartItems) > 0) {
            foreach ($removeCartItems as $cartItemsId) {
                $this->removeItem($cartItemsId);
            }
        }
    }

    /**
     * loops through items and sets amounts and cart totals amounts
     * also sets $promotionDiscountDollars prop, $amountAvailItemsTotal, $amountTotal
     */
    private function setPricesAmounts()
    {
        foreach ($this->items as $index => $itemInfo) {
            if ($itemInfo['isGC']) {
                $listPrice = (float) $itemInfo['gcData']['original_amount'];
                $salePrice = null;
                $priceBeforePromo = $listPrice;
                if (null !== $priceAfterPromo = $this->getGiftCertificatePromoPrice($listPrice)) {
                    $price = $priceAfterPromo;
                    $isItemOnPromo = true;
                } else {
                    $price = $listPrice;
                    $isItemOnPromo = false;
                }
                $itemUnitTaxAmount = 0;
            } else {
                $Item = $itemInfo['itemObject'];
                $listPrice = $Item->data['price_web'];
                $salePrice = $Item->getSalePriceWeb($itemInfo['itemColorId']); // ?float
                $priceBeforePromo = $salePrice ?? $listPrice;
                if (null !== $priceAfterPromo = $this->getItemPromoPrice($priceBeforePromo, $Item, $itemInfo['itemOrderedQty'], $itemInfo['instockQty'], $itemInfo['onSale'])) {
                    $price = $priceAfterPromo;
                    $isItemOnPromo = true;
                } else {
                    $price = $priceBeforePromo;
                    $isItemOnPromo = false;
                }
                $itemUnitTaxAmount = ($this->isTaxable) ? round(Config::$CT_sales_tax_rate * $price, 2) : 0;
            }
            if ($itemInfo['onSale']) {
                $this->amountSaleSavings += round(($listPrice - $salePrice) * $itemInfo['itemOrderedQty'], 2);
            }

            // This should be rewritten for the case of a split between in stock and special order where the special ordered quantity do not qualify for the promo. this will probably best be handled by creating separate line items for the in stock and special orders, at least in the case of an in stock only promo.
            if ($isItemOnPromo) {
                $unitPromotionSavings = round($priceBeforePromo - $price, 2);
                $itemPromotionSavings =  round($unitPromotionSavings * $itemInfo['itemOrderedQty'], 2);
                $this->amountPromotionSavings += $itemPromotionSavings;
            } else {
                $unitPromotionSavings = 0;
            }

            $itemOrderedAmount = $itemInfo['itemOrderedQty'] * $price; // incl unavail
            $itemAvailAmount = $itemInfo['availQty'] * $price;
            $this->amountItems += $itemOrderedAmount;
            $itemAvailTaxAmount = $itemUnitTaxAmount * $itemInfo['availQty'];
            $this->amountTax += $itemAvailTaxAmount;
            $this->items[$index]['itemOrderedAmount'] = $itemOrderedAmount;
            $this->items[$index]['itemAvailAmount'] = $itemAvailAmount;
            $this->items[$index]['itemUnitTaxAmount'] = $itemUnitTaxAmount;
            $this->items[$index]['itemAvailTaxAmount'] = $itemAvailTaxAmount;
            $this->items[$index]['onPromo'] = $isItemOnPromo;
            $this->items[$index]['unitPromotionSavings'] = $unitPromotionSavings; // for entire quantity in cart, not per unit
            $this->items[$index]['listPrice'] = $listPrice;
            $this->items[$index]['salePrice'] = $salePrice; // ?float
            $this->items[$index]['price'] = $price;

            if ($itemInfo['isAvailable']) {
                // amountAvailItems, amountSaleItems, amountGCItems has to take unavail qty into account for partially avail items
                $this->amountAvailItems += $itemAvailAmount;
                $instockAmount = round($itemInfo['instockQty'] * $price, 2);
                $this->amountInstockItems += $instockAmount;
                if ($itemInfo['onSale']) {
                    $this->amountSaleItems += $itemAvailAmount;
                }
                if ($itemInfo['isGC']) {
                    $this->amountGCItems += $itemAvailAmount;
                } else {
                    $instockTaxAmount = round($itemInfo['instockQty'] * $itemUnitTaxAmount, 2);
                    $this->amountInstockItemsTax += $instockTaxAmount;
                }
            }
        }
        // set $promotionDiscountDollars prop
        $this->amountNonGcAvailItems = $this->amountAvailItems - $this->amountGCItems;
        if ($this->Promotion !== null && $this->Promotion->getDiscountDollars() > 0 && $this->doesPromotionDiscountDollarsMeetMinimum()) {
            $this->promotionDiscountDollars = $this->Promotion->getDiscountDollars();
            $this->amountPromotionSavings += $this->promotionDiscountDollars;
        } else {
            $this->promotionDiscountDollars = 0;
        }
        $this->amountAvailItemsTotal = round($this->amountAvailItems - $this->promotionDiscountDollars, 2);
        $this->amountTotal = round($this->amountAvailItemsTotal + $this->amountShipping + $this->amountTax, 2);
    }

    public function doesPromotionDiscountDollarsMeetMinimum(): bool
    {
        return $this->amountNonGcAvailItems > $this->Promotion->getMinimumAmount();
    }

    /**
     * returns 0 if does not meet minimum
     */
    public function getPromotionDiscountDollars(): float
    {
        return $this->promotionDiscountDollars;
    }

    /**
     * utility to make sure promotion is set and has a discount
     */
    private function validateDiscountForItemOrGc(): bool
    {
        return $this->Promotion !== null && $this->Promotion->getDiscountPercent() > 0;
    }

    /**
     * if promo is not null, applies to GCs, and has a discount,
     * calculate discount and return promo price
     * note that both discount % and discount $ should not be set, but if they are,
     * discount % takes precedence
     * if discount dollars is >= amount return 0 (free)
     * otherwise return null
     */
    public function getGiftCertificatePromoPrice(float $amount): ?float
    {
        if (!$this->validateDiscountForItemOrGc() || !$this->Promotion->getIsGiftCertificatesOnly()) {
            return null;
        }
        return Utilities::calculatePercentageDiscount($amount, $this->Promotion->getDiscountPercent());
    }

    /**
     * if promo set and has a discount and applies to this item based on all possible stipulations,
     * calculate discount and return promo price
     * note that both discount % and discount $ should not be set, but if they are,
     * discount % takes precedence
     * return null if promo doesn't apply 
     * not that promo price must be less than price before promo
     */
    public function getItemPromoPrice(float $priceBeforePromo, ItemAdmin $item, int $quantity, int $instockQuantity, bool $isOnSale): ?float
    {
        if (!$this->validateDiscountForItemOrGc() || $this->Promotion->getIsGiftCertificatesOnly() || !$this->isPromotionAppliesToItem($item, $quantity, $instockQuantity, $isOnSale)) {
            return null;
        }
        return Utilities::calculatePercentageDiscount($priceBeforePromo, $this->Promotion->getDiscountPercent());
    }

    /**
     * possible item stipulations
     * -in-stock only
     * -full price only*
     * -on sale only*
     * -limited designers
     * -limited categories
     * -limited groups
     */
    public function isPromotionAppliesToItem(ItemAdmin $item, int $quantity, int $instockQuantity, bool $isOnSale): bool
    {
        if ($this->Promotion->getIsInStockOnly() && $instockQuantity == 0) {
            return false;
        }
        if ($this->Promotion->getIsFullPriceOnly() && $isOnSale) {
            return false;
        }
        if ($this->Promotion->getIsOnSaleOnly() && !$isOnSale) {
            return false;
        }
        if (null !== $designerIds = $this->Promotion->getDesignerIds()) {
            if (!in_array($item->getDesignerId(), $designerIds)) {
                return false;
            }
        }
        if (null !== $promotionCategoryIds = $this->Promotion->getCategoryIds()) {
            $notInPromotionsCategories = true;
            foreach ($item->getCategoryIds() as $itemCategoryId) {
                if (in_array($itemCategoryId, $promotionCategoryIds)) {
                    $notInPromotionsCategories = false;
                    break;
                }
            }
            if ($notInPromotionsCategories) {
                return false;
            }
        }
        if (null !== $promotionGroupingIds = $this->Promotion->getGroupingIds()) {
            $notInPromotionsGroupings = true;
            foreach ($item->getGroupingIds() as $itemGroupingId) {
                if (in_array($itemGroupingId, $promotionGroupingIds)) {
                    $notInPromotionsGroupings = false;
                    break;
                }
            }
            if ($notInPromotionsGroupings) {
                return false;
            }
        }
        return true;
    }

    /**
     * shipping amt is never part of dep, even if all items are spc
     * subtract $this->promotionDiscountDollars from items first,
     * then deposit
     */
    private function setAmountBds()
    {
        $this->amountTotalBd['deposit'] = round($this->getAmountSpcItems() + $this->getAmountSpcItemsTax(), 2);
        $this->amountTotalBd['items'] = round($this->amountInstockItems - $this->amountGCItems, 2);
        $this->amountTotalBd['gc'] = round($this->amountGCItems, 2);
        $this->amountTotalBd['tax'] = round($this->amountInstockItemsTax, 2);
        $this->amountTotalBd['shipping'] = round($this->amountShipping, 2);
        if ($this->promotionDiscountDollars > 0) {
            $this->subtractDiscountDollarsFromAmountBds();
        }
    }

    /**
     * subtract $this->promotionDiscountDollars from items first,
     * then deposit
     */
    private function subtractDiscountDollarsFromAmountBds()
    {
        $dd = $this->promotionDiscountDollars;
        extract($this->amountTotalBd);
        if ($dd <= $items) {
            $itemsSubtract = $dd;
            $this->amountTotalBd['items'] -= $itemsSubtract;
        } else {
            $ddRemaining = $dd - $items;
            $this->amountTotalBd['items'] = 0;
            if ($ddRemaining <= $deposit) {
                $depositSubtract = $ddRemaining;
                $this->amountTotalBd['deposit'] -= $depositSubtract;
            } else {
                // there should be no leftover discount. this should result in an out of balance trans bd, which will create a notification
            }
        }
    }

    private function getContactCookie()
    {
        $contacts = new Contacts();
        return $contacts->get_cookie();
    }

    /*
     * updates carts.contact_id
     */
    public function updateContact($contactId)
    {
        if (!isset($this->id)) {
            return false;
        }
        Database::Execute("UPDATE carts SET contact_id=? WHERE id=$this->id", array($contactId));
    }

    /** use to remove unavail items and reduce qty of partially avail items */
    public function fixUnavail()
    {
        $this->removeUnavailItems();
        $this->reducePartiallyAvailQtys();
        $this->setContents(); // update properties
    }

    private function removeUnavailItems()
    {
        if ($this->getQtyUnavailItems() > 0) {
            foreach ($this->items as $itemInfo) {
                if (!$itemInfo['isAvailable']) {
                    $this->removeItem($itemInfo['cartItemsId']);
                }
            }
        }
    }

    private function reducePartiallyAvailQtys()
    {
        if ($this->hasUnavailQty()) {
            foreach ($this->items as $itemInfo) {
                if ($itemInfo['unavailQty'] > 0) {
                    $availQty = $itemInfo['itemOrderedQty'] - $itemInfo['unavailQty'];
                    $this->updateItemQuantity($itemInfo['cartItemsId'], $availQty);
                }
            }
        }
    }

    public function updateItemQuantity($cartItemsId, $qty)
    {
        $upd = "update cart_items set item_qty = ? where id = ?";
        $res = Database::ado_execute_query_with_args($upd, array($qty, $cartItemsId), 'Cart::update_item_quantity');
        $this->setContents(); // update properties
        return $res;
    }

    function _insert()
    {
        if (!$contactId = $this->getContactCookie()) {
            $contactId = null;
        }
        $q = new QueryBuilder("INSERT INTO carts (enter_dt, tracker_cookie_id, contact_id) VALUES(now(), ?, ?)", Tracker::$cookie_id, $contactId);
        return $q->executeWithReturnField('id');
    }

    /**
     * returns cart item id or null
     */
    public function insertItem(int $itemId, int $itemColorId, int $sizeId, int $quantity = 1, ?int $giftCertificateId = null): ?int
    {
        if (!isset($this->id)) {
            $this->id = $this->_insert();
            $this->setCookie();
        }
        // if item already there just update qty if nec
        if ($cartItemsId = $this->itemSearch($itemId, $itemColorId, $sizeId, $giftCertificateId)) {
            return $this->updateItemQuantity($cartItemsId, $quantity);
        } else {
            // Defend against older code that passed 0 or ''
            if (!$giftCertificateId) {
                $giftCertificateId = null;
            }
            if (!$sizeId) {
                $sizeId = null;
            }
            if (!$itemColorId) {
                $itemColorId = null;
            }

            $insFields = array(
                'cart_id' => $this->id,
                'item_id' => $itemId,
                'item_qty' => $quantity,
                'item_color_id' => $itemColorId,
                'size_id' => $sizeId,
                'gift_certificate_id' => $giftCertificateId,
                'enter_dt' => 'NOW()'
            );
            $insRes = Database::_insert(Config::$db_tables['cart_items'], $insFields, 'Cart::insertItem');
            $this->setContents(); // update properties
            return $insRes;
        }
    }

    public function removeItem($cartItemsId)
    {
        $del = "DELETE FROM cart_items WHERE id = ?";
        $delRes = Database::ado_execute_query_with_args($del, array($cartItemsId), 'Cart::removeItem');
        $this->setContents(); // update properties
        return $delRes;
    }

    // deletes cookie but not cart record. do not delete cart because it will prevent cust from being tracked
    public function _empty()
    {
        $del = "DELETE FROM cart_items WHERE cart_id='" . $this->id . "'";
        Database::ado_execute_query($del, 'Cart::_empty');
        $this->removePromotion();
        $this->removeCookie();
        $this->setContents(); // update properties
    }

    /**
     * returns cart item id or null
     */
    public function itemSearch(int $itemId, int $itemColorId, int $sizeId, int $giftCertificateId): ?int
    {
        foreach ($this->items as $itemInfo) {
            if ($itemInfo['itemId'] == $itemId && $itemInfo['itemColorId'] == $itemColorId && $itemInfo['sizeId'] == $sizeId && $itemInfo['giftCertificateId'] == $giftCertificateId) {
                return $itemInfo['cartItemsId'];
            }
        }
        return null;
    }

    /** returns 0 if not found */
    public function getSkuQuantity($itemId, $itemColorId, $sizeId): int
    {
        foreach ($this->items as $itemInfo) {
            if ($itemInfo['itemId'] == $itemId && $itemInfo['itemColorId'] == $itemColorId && $itemInfo['sizeId'] == $sizeId) {
                return (int) $itemInfo['itemOrderedQty'];
            }
        }
        return 0;
    }

    public function isItemIn($itemId)
    {
        // just checks for item in general, not specific color/size combo - see item_search
        foreach ($this->items as $itemInfo) {
            if ($itemInfo['itemId'] == $itemId) {
                return true;
            }
        }
        return false;
    }

    /**
     * queries db w/ code to find out if a valid record exists. if so, is it expired or current.
     * sets Promotion property if exists and is current
     */
    public function setPromotionFromCode(string $codeIn, ?AdCode $adCode = null)
    {
        $codeCheck = trim($codeIn);
        if (strlen($codeCheck) == 0) {
            $this->promotionCodeError = self::CODE_ERROR_BLANK;
        } else {
            $promotions = new Promotions();
            if (null === $promotionsRecord = $promotions->fetchRecordArrayByCode($codeCheck)) {
                $this->promotionCodeError = self::CODE_ERROR_INVALID;
            } else {
                $promotion = $promotions->getPromotionFromRecord($promotionsRecord);
                if (!$promotion->isCurrent()) {
                    $this->promotionCodeError = self::CODE_ERROR_EXPIRED;
                } else {
                    $this->setPromotion($promotion);
                    $this->setContents();
                    if ($adCode !== null && $this->getPromotionId() === $adCode->getPromotionId() && $adCode->isPromotionCookieBlocked()) {
                        $adCode->unblockPromotion();
                    }
                }
            }
        }
    }

    /** tests for either unavailable or partially available items */
    public function hasUnavailQty(): bool
    {
        return $this->getQtyUnavailItems() > 0;
    }

    public function hasOnlyGCItems(): bool
    {
        return $this->numAvailItems == $this->numGCItems;
    }

    public function hasSpecialOrderItems(): bool
    {
        return $this->getQtySpcItems() > 0;
    }

    public function hasOnlyInstockItems(): bool
    {
        return $this->qtyInstockItems == $this->qtyAvailItems;
    }

    public function hasOnlySpecialOrderItems(): bool
    {
        return $this->getQtySpcItems() == $this->qtyAvailItems;
    }

    public function hasOnlyLightweightItems()
    {
        return $this->qtyLightweightItems == $this->qtyItems;
    }

    /**
     * has less than x lightweight category items which are in stock
     */
    public function isLightweight()
    {
        return $this->qtyItems <= self::LIGHTWEIGHT_ITEM_LIMIT && $this->hasOnlyLightweightItems() && $this->hasOnlyInstockItems();
    }

    public function hasItems(): bool
    {
        return $this->getQtyItems() > 0;
    }

    public function setAmountShipping(string $country, string $method)
    {
        $shipping = new Shipping();
        $this->amountShipping = $shipping->getCost($country, $method, $this->getAmountAvailItems(), $this->hasOnlyGCItems(), $this->hasFreeShippingPromotion());
        $this->setContents(); // update properties
    }

    public function setIsTaxable(bool $isTaxable)
    {
        $this->isTaxable = $isTaxable;
        $this->setContents(); // update properties
    }

    public function getFreeShippingPromotionText(): string
    {
        return self::FREE_SHIPPING_PROMO_TEXT;
    }

    /**
     * only applies if promotion set and has stipulations
     * if so, does at least 1 item meet the stipulations?
     */
    private function meetsPromotionStipulations(): bool
    {
        if ($this->Promotion === null || !$this->Promotion->hasStipulations()) {
            return false;
        }
        foreach ($this->items as $cartItem) {
            if ($this->isPromotionAppliesToItem($cartItem['itemObject'], $cartItem['itemOrderedQty'], $cartItem['availQty'], $cartItem['onSale'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * returns true if $this->Promotion->getIsFreeShipping() is true AND
     * (there are no stipulations OR one or more items meets the stipulations)
     */
    public function hasFreeShippingPromotion(): bool
    {
        if ($this->Promotion !== null && $this->Promotion->getIsFreeShipping()) {
            if ($this->amountPromotionSavings > 0) {
                return true;
            } elseif (!$this->Promotion->hasStipulations()) {
                return true;
            } elseif ($this->meetsPromotionStipulations()) {
                return true;
            }
        }
        return false;
    }

    /**
     * does the cart promotion save the customer money?
     * either a discount on one or more items, or free shipping
     */
    public function isPromotionAppliesToOrder(): bool
    {
        return $this->getAmountPromotionSavings() > 0 || $this->hasFreeShippingPromotion();
    }

    // GETTERS

    public function getId()
    {
        return $this->id;
    }

    public function getItems()
    {
        return $this->items;
    }

    public function getNumItems(): int
    {
        return $this->numItems;
    }

    /** 
     * set private because this should not be used except for the total of available and unavailable items
     */
    private function getAmountItems(): float
    {
        return $this->amountItems;
    }

    public function getAmountAvailItemsTotal(): float
    {
        return $this->amountAvailItemsTotal;
    }

    public function getAmountTotal(): float
    {
        return $this->amountTotal;
    }

    public function getQtyItems(): int
    {
        return $this->qtyItems;
    }

    public function getNumAvailItems(): int
    {
        return $this->numAvailItems;
    }

    public function getQtyAvailItems(): int
    {
        return $this->qtyAvailItems;
    }

    public function getAmountAvailItems(): float
    {
        return $this->amountAvailItems;
    }

    public function getNumUnavailItems()
    {
        return round($this->numItems - $this->numAvailItems);
    }

    public function getQtyUnavailItems()
    {
        return round($this->qtyItems - $this->qtyAvailItems);
    }

    public function getQtyInstockItems(): int
    {
        return $this->qtyInstockItems;
    }

    public function getAmountInstockItems(): float
    {
        return round($this->amountInstockItems, 2);
    }

    public function getQtySpcItems()
    {
        return round($this->qtyAvailItems - $this->qtyGCItems - $this->qtyInstockItems);
    }

    public function getAmountSpcItems(): float
    {
        return round($this->amountAvailItems - $this->amountGCItems - $this->amountInstockItems, 2);
    }

    public function getAmountSpcItemsTax(): float
    {
        return round($this->amountTax - $this->amountInstockItemsTax, 2);
    }

    public function getNumSaleItems(): int
    {
        return $this->numSaleItems;
    }

    public function getQtySaleItems(): int
    {
        return $this->qtySaleItems;
    }

    public function getAmountSaleItems(): float
    {
        return round($this->amountSaleItems, 2);
    }

    /** incl gc */
    public function getNumNonSaleItems()
    {
        return round($this->numAvailItems - $this->numSaleItems);
    }

    /** incl gc */
    public function getQtyNonSaleItems()
    {
        return round($this->qtyAvailItems - $this->qtySaleItems);
    }

    /** incl gc */
    public function getAmountNonSaleItems(): float
    {
        return round($this->amountAvailItems - $this->amountSaleItems, 2);
    }

    public function getNumGCItems(): int
    {
        return $this->numGCItems;
    }

    public function getQtyGCItems(): int
    {
        return $this->qtyGCItems;
    }

    public function getAmountGCItems(): float
    {
        return round($this->amountGCItems, 2);
    }

    public function getNumNonGCItems()
    {
        return round($this->numAvailItems - $this->numGCItems);
    }

    public function getQtyNonGCItems()
    {
        return round($this->qtyAvailItems - $this->qtyGCItems);
    }

    public function getAmountNonGCItems(): float
    {
        return round($this->amountAvailItems - $this->amountGCItems, 2);
    }

    public function getAmountPromotionSavings(): float
    {
        return round($this->amountPromotionSavings, 2);
    }

    public function getAmountSaleSavings(): float
    {
        return round($this->amountSaleSavings, 2);
    }

    public function getIsTaxable(): bool
    {
        return $this->isTaxable;
    }

    public function getAmountShipping(): float
    {
        return round($this->amountShipping, 2);
    }

    public function getAmountTax(): float
    {
        return round($this->amountTax, 2);
    }

    public function getAmountTotalBd(): array
    {
        return $this->amountTotalBd;
    }

    public function getQtyLightweightItems()
    {
        return $this->qtyLightweightItems;
    }

    public function getPromotion(): ?Promotion
    {
        return $this->Promotion;
    }

    public function getPromotionId(): ?int
    {
        return ($this->Promotion !== null) ? $this->Promotion->getId() : null;
    }

    public function getPromotionCodeError(): ?string
    {
        return $this->promotionCodeError;
    }
}
