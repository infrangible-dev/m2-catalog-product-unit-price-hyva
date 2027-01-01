/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
/**
 * Updates the unit price and the contents of products when Hyvä shows another price: after selecting a variant (product
 * page and product lists), custom options or a quantity with a tier price.
 */
(function () {
    'use strict';

    /**
     * The unit price and the contents of a product or of a variant.
     *
     * @typedef {Object} UnitPriceVariant
     * @property {Number|null} factor the factor of the price that gives the unit price
     * @property {String} reference the reference quantity of the unit price, for example 1 kg
     * @property {String} contents the text of the contents
     */

    /**
     * The settings of the unit price, which the base module writes for the script of Luma.
     *
     * @typedef {Object} UnitPriceConfig
     * @property {Object<String, UnitPriceVariant>} variants the unit price and contents by product ID
     * @property {String} template with the placeholders %price and %reference
     */

    const configKey = 'Infrangible_CatalogProductUnitPrice/js/unit-price';

    /**
     * Returns the text of the unit price of a price, like the server for the first price.
     *
     * @param {UnitPriceConfig} config
     * @param {UnitPriceVariant} variant
     * @param {Number} price
     * @returns {String}
     */
    function getText(config, variant, price) {
        if (!variant.factor || !(price > 0)) {
            return '';
        }

        return config.template
            .replace('%price', function () {
                // eslint-disable-next-line infrangible/known-window-properties -- Hyvä writes it into its pages
                return window.hyva.formatPrice(price * variant.factor);
            })
            .replace('%reference', function () {
                return variant.reference;
            });
    }

    /**
     * Returns a function that shows the unit price and contents of a variant, or of the product without a selection.
     *
     * @param {HTMLElement} element
     * @param {String} productId
     * @returns {function(String, Number): void}
     */
    function createUpdate(element, productId) {
        const config = JSON.parse(element.dataset.mageInit)[configKey],
            unitPrice = element.querySelector('[data-role="unit-price"]'),
            contents = element.querySelector('[data-role="product-contents"]');

        return function (variantId, price) {
            const variant = config.variants[variantId] || config.variants[productId];

            if (!variant) {
                return;
            }

            unitPrice.textContent = getText(config, variant, price);

            if (contents) {
                contents.textContent = variant.contents;
            }
        };
    }

    /**
     * The component of Hyvä for the options of a configurable product.
     *
     * @typedef {Object} OptionsComponent
     * @property {String|Number} productId
     * @property {String|Number} productIndexForPrice the ID of the variant whose price is shown
     */

    /**
     * Returns the ID of the variant whose price is shown, empty if it is unknown.
     *
     * As long as the selection fits several variants, Hyvä shows the price of the cheapest one, but its event contains
     * another one. Only the component of the options knows the cheapest one.
     *
     * @param {String} productId
     * @returns {String}
     */
    function getPricedVariantId(productId) {
        // eslint-disable-next-line infrangible/known-window-properties -- Hyvä writes it into its pages
        const alpine = window.Alpine,
            components = Array.from(document.querySelectorAll('[x-data]')).map(function (element) {
                return /** @type {OptionsComponent} */ alpine.$data(element);
            }),
            options = components.find(function (component) {
                return String(component.productId) === productId &&
                    component.productIndexForPrice !== undefined;
            });

        return options ? String(options.productIndexForPrice || '') : '';
    }

    /**
     * Listens to the selection of a variant. Hyvä reports the price first and the variant afterwards.
     *
     * @param {String} eventName
     * @param {String} productId
     * @param {function(String): void} callback
     */
    function onVariantSelected(eventName, productId, callback) {
        window.addEventListener(eventName, function (event) {
            if (String(event.detail.productId) === productId) {
                callback(getPricedVariantId(productId));
            }
        });
    }

    /**
     * Follows the price of a product in a list.
     *
     * @param {HTMLElement} element
     * @param {String} productId
     */
    function followListPrice(element, productId) {
        const update = createUpdate(element, productId);

        let price = 0;

        window.addEventListener('update-prices-' + productId, function (event) {
            price = event.detail.finalPrice.amount;
        });
        onVariantSelected('listing-configurable-selection-changed', productId, function (variantId) {
            update(variantId, price);
        });
    }

    /**
     * Follows the price of the product page.
     *
     * @param {HTMLElement} element
     * @param {DOMStringMap} product the data of the product
     */
    function followProductPrice(element, product) {
        const productId = product.unitPriceProduct,
            update = createUpdate(element, productId),
            activeOptions = new Set();

        let variantId = '',
            finalPrice = Number(product.finalPrice),
            optionPrices = {};

        /**
         * Shows the unit price of the current price with the selected options.
         */
        function updatePrice() {
            let price = finalPrice;

            activeOptions.forEach(function (optionId) {
                price += Number(optionPrices[optionId]) || 0;
            });

            update(variantId, price);
        }

        onVariantSelected('configurable-selection-changed', productId, function (selectedId) {
            variantId = selectedId;
            updatePrice();
        });
        window.addEventListener('update-product-final-price', function (event) {
            finalPrice = Number(event.detail) || finalPrice;
            updatePrice();
        });
        window.addEventListener('update-custom-option-prices', function (event) {
            optionPrices = event.detail || {};
            updatePrice();
        });
        window.addEventListener('update-custom-option-active', function (event) {
            activeOptions[event.detail.active ? 'add' : 'delete'](event.detail.customOptionId);
            updatePrice();
        });
    }

    document.querySelectorAll('[data-role="unit-price-box"]').forEach(function (element) {
        const product = element.closest('[data-unit-price-product]'),
            form = element.closest('form'),
            input = form ? form.querySelector('input[name="product"]') : null;

        if (product) {
            followProductPrice(element, product.dataset);
        } else if (input) {
            followListPrice(element, input.value);
        }
    });
}());
