# Infrangible Free Shipping

Offers the free shipping method of Magento depending on the attributes of the products in the cart, and hides the other
delivery methods if it is available.

## Configuration

Stores > Configuration > Sales > Delivery Methods > Free Shipping:

- **Check Product Attributes**: switches the conditions on. With "No", the method works like in Magento.
- **Product Attributes**: the conditions, each with a product attribute, a value and **Any**. All conditions must be
  met.
  - **Any** = "No": all products in the cart must have the value.
  - **Any** = "Yes": one product with the value is enough.
- **Disable other delivery methods**: only free shipping is offered if it is available.

The minimum order amount of the method applies as well; set it to 0 if only the attributes should decide. Free shipping
that is granted by a cart price rule does not depend on the attributes.

## Values

- Attributes with options are compared with the label of the option in the store view. If the labels are translated, set
  the conditions per store view. For a multiple select, one of the selected values is enough.
- Yes/no attributes are compared with `1` or `0`; products without a value count as `0`. The label in the language of
  the store is possible, too.
- Numbers are compared regardless of their decimals: `5` equals `5.0000`.

## Configurable products and bundles

- Configurable products meet a condition if the main product or the selected variant has the value.
- Bundles meet it if the bundle or all of its selected products have the value. With "Any", one of them is enough.

If an attribute of the conditions does not exist anymore, free shipping is not offered and an error is logged.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-free-shipping
bin/magento module:enable Infrangible_FreeShipping
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Free Shipping is licensed under the MIT License - see the LICENSE file for details.
