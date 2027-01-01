<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductUnitPriceHyva\Plugin\Catalog\Block\Product;

use Hyva\Theme\Service\CurrentTheme;
use Hyva\Theme\ViewModel\ProductPrice;
use Infrangible\CatalogProductUnitPrice\Helper\Data;
use Infrangible\CatalogProductUnitPrice\Model\ProductUnitPrice;
use Magento\Catalog\Block\Product\Price as Subject;
use Magento\Catalog\Pricing\Price\FinalPrice;

/**
 * Adds the unit price after the price of the product page, which Hyvä renders without the price box of Magento.
 */
class Price
{
    /** The block with the price of the product page. */
    private const BLOCK_NAME = 'product.info.price';

    /** The types of products without contents of their own: bundle and grouped products. */
    private const TYPES_WITHOUT_CONTENTS = ['bundle', 'grouped'];

    /**
     * @param CurrentTheme $currentTheme
     * @param ProductPrice $productPrice
     * @param Data $helper
     * @param ProductUnitPrice $productUnitPrice
     */
    public function __construct(
        protected CurrentTheme $currentTheme,
        protected ProductPrice $productPrice,
        protected Data $helper,
        protected ProductUnitPrice $productUnitPrice
    ) {
    }

    /**
     * Adds the unit price and the contents with the data of the product that the script needs.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     */
    public function afterToHtml(Subject $subject, string $result): string
    {
        // Hyvä uses the price box of Magento for hidden prices (minimum advertised price)
        if ($subject->getNameInLayout() !== self::BLOCK_NAME || trim($result) === '' ||
            str_contains($result, 'data-role="priceBox"') || ! $this->currentTheme->isHyva()) {
            return $result;
        }

        $product = $subject->getProduct();
        $storeId = $product->getStoreId();

        if (in_array($product->getTypeId(), self::TYPES_WITHOUT_CONTENTS, true) ||
            ! $this->helper->isShownAt(Data::PLACE_PRODUCT_PAGE, $storeId)) {
            return $result;
        }

        $price = $this->productPrice->getPriceValue(FinalPrice::PRICE_CODE, $product);

        return $result . sprintf(
            '<div data-unit-price-product="%d" data-final-price="%s">%s</div>',
            (int)$product->getId(),
            $price,
            $this->productUnitPrice->renderProductPage($product, $price, $storeId)
        );
    }
}
