<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductUnitPriceHyva\Test\Unit\Plugin\Catalog\Block\Product;

use Hyva\Theme\Service\CurrentTheme;
use Hyva\Theme\ViewModel\ProductPrice;
use Infrangible\CatalogProductUnitPrice\Helper\Data;
use Infrangible\CatalogProductUnitPrice\Model\ProductUnitPrice;
use Infrangible\CatalogProductUnitPriceHyva\Plugin\Catalog\Block\Product\Price;
use Magento\Catalog\Block\Product\Price as Subject;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the unit price after the price of the product page.
 */
class PriceTest extends TestCase
{
    /**
     * Returns the type of the product, the block, its HTML, whether the theme is a Hyvä theme, whether the unit price
     * is shown on the product page, and whether it is added.
     *
     * @return array
     * @phpstan-return array<string, array{string, string, string, bool, bool, bool}>
     */
    public static function getCases(): array
    {
        return [
            'simple'       => ['simple', 'product.info.price', 'PRICE', true, true, true],
            'configurable' => ['configurable', 'product.info.price', 'PRICE', true, true, true],
            'bundle'       => ['bundle', 'product.info.price', 'PRICE', true, true, false],
            'grouped'      => ['grouped', 'product.info.price', 'PRICE', true, true, false],
            'other block'  => ['simple', 'other', 'PRICE', true, true, false],
            'hidden price' => ['simple', 'product.info.price', '<div data-role="priceBox">', true, true, false],
            'other theme'  => ['simple', 'product.info.price', 'PRICE', false, true, false],
            'not enabled'  => ['simple', 'product.info.price', 'PRICE', true, false, false],
            'empty price'  => ['simple', 'product.info.price', '', true, true, false]
        ];
    }

    /**
     * The unit price follows the price with the data for the script, other prices stay the same.
     *
     * @param string $type
     * @param string $blockName
     * @param string $html
     * @param bool $isHyva
     * @param bool $isShown
     * @param bool $isAdded
     *
     * @return void
     *
     * @dataProvider getCases
     */
    #[DataProvider('getCases')]
    public function testAddsUnitPrice(
        string $type,
        string $blockName,
        string $html,
        bool $isHyva,
        bool $isShown,
        bool $isAdded
    ): void {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('7');
        $product->method('getTypeId')->willReturn($type);
        $product->method('getStoreId')->willReturn(1);

        $subject = $this->createStub(Subject::class);
        $subject->method('getNameInLayout')->willReturn($blockName);
        $subject->method('getProduct')->willReturn($product);

        $currentTheme = $this->createStub(CurrentTheme::class);
        $currentTheme->method('isHyva')->willReturn($isHyva);

        $productPrice = $this->createStub(ProductPrice::class);
        $productPrice->method('getPriceValue')->willReturn(4.5);

        $helper = $this->createStub(Data::class);
        $helper->method('isShownAt')->willReturn($isShown);

        $productUnitPrice = $this->createStub(ProductUnitPrice::class);
        $productUnitPrice->method('renderProductPage')->willReturn('UNIT');

        $this->assertSame(
            $html . ($isAdded ? '<div data-unit-price-product="7" data-final-price="4.5">UNIT</div>' : ''),
            (new Price($currentTheme, $productPrice, $helper, $productUnitPrice))->afterToHtml($subject, $html)
        );
    }
}
