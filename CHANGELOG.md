# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0 and `infrangible/m2-core` 5.0.
- Free shipping is offered for configurable products and bundles in more cases, and no longer if an attribute of the
  conditions does not exist, see below.
- The class `Infrangible\FreeShipping\Block\Adminhtml\Form\Field\ProductAttribute` is replaced by the one of
  `infrangible/m2-core`.

### Fixed

- Configurable products and bundles were refused if only the main product had the value, because the selected variant or
  the bundled products had to have it, too. The main product or the selected variant is enough now; for a bundle, either
  the bundle or all of its selected products must have the value.
- Yes/no attributes could only be compared with their label in the language of the store, not with 1 and 0. Both are
  possible now, and products without a value count as "No".
- Free shipping was granted if an attribute of the conditions had been deleted.
- "Disable other delivery methods" was read for the current store view instead of the one of the cart, which can be
  different for orders in the admin.
- `composer.json` did not require `fewedev/base`, `psr/log` and the used Magento modules.

### Changed

- If the conditions are met, the rates are calculated by the method of Magento instead of a copy of it.

### Added

- Attributes with a multiple select can be used in the conditions; one of the selected values is enough.
- Hints in the configuration.
- Translations into 24 languages and regions.
- Unit tests.
