# Infrangible Unit Price Hyvä

Shows the unit price of products, for example "9,98 € / 1 kg", in stores with a Hyvä theme, like
[Unit Price](https://www.infrangible.dev/modules/catalog-product-unit-price) in Luma.

## Features

- **Product page**: unit price, contents, drained weight and number of items. They follow the selected variant, custom
  options and the tier price of the quantity.
- **Product lists**: the unit price follows the variant that is selected with the swatches.
- **Cart and mini cart**: unit price at each item.

## How it works

The contents of the products, the calculation and all settings are in the base module. This module adds the unit price to
the product page of Hyvä, the script for both pages and the styles. It replaces no template of Hyvä and works with the
CSP version of the theme, too.

## Configuration

Stores > Configuration > Infrangible Solutions > Unit Price, see the base module.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer
- Hyvä Theme 1.3.11 or newer
- `infrangible/m2-catalog-product-unit-price` 1.1

## Installation

```bash
composer require infrangible/m2-catalog-product-unit-price-hyva
bin/magento module:enable Infrangible_CatalogProductUnitPriceHyva
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

Generate the styles of the Hyvä theme again afterwards (`bin/magento hyva:config:generate`, then `npm run build` in the
folder `web/tailwind` of the theme).

## License

Infrangible Unit Price Hyvä is licensed under the MIT License - see the LICENSE file for details.
