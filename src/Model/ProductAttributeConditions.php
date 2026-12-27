<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Model;

use FeWeDev\Base\Json;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Database;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Psr\Log\LoggerInterface;

/**
 * Checks the configured conditions for the attributes of the products in the cart.
 */
class ProductAttributeConditions
{
    /**
     * @param Variables $variables
     * @param Json $json
     * @param Attribute $attributeHelper
     * @param Database $databaseHelper
     * @param LoggerInterface $logging
     */
    public function __construct(
        protected Variables $variables,
        protected Json $json,
        protected Attribute $attributeHelper,
        protected Database $databaseHelper,
        protected LoggerInterface $logging
    ) {
    }

    /**
     * Checks if the items meet all conditions. A condition that cannot be checked is not met.
     *
     * @param mixed $configuration the encoded table of the configuration
     * @param array $items
     * @phpstan-param array<int|string, mixed> $items
     * @param int $storeId
     *
     * @return bool
     */
    public function areMet(mixed $configuration, array $items, int $storeId): bool
    {
        $items = array_filter($items, fn (mixed $item): bool => $item instanceof AbstractItem);

        foreach ($this->getConditions($configuration) as $condition) {
            $attributeCode = $this->variables->stringValueOrDefault($condition['product_attribute'] ?? null);

            if ($attributeCode === '') {
                continue;
            }

            try {
                $isMet = $this->isMet(
                    $attributeCode,
                    trim($this->variables->stringValueOrDefault($condition['value'] ?? null)),
                    (bool)($condition['any'] ?? false),
                    $items,
                    $storeId
                );
            } catch (LocalizedException $exception) {
                $this->logging->error($exception);

                $isMet = false;
            }

            if (! $isMet) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the rows of the configuration.
     *
     * @param mixed $configuration
     *
     * @return array<int|string, array<int|string, mixed>>
     */
    private function getConditions(mixed $configuration): array
    {
        $configuration = $this->variables->stringValueOrDefault($configuration);

        $conditions = $configuration === '' ? [] : $this->json->decode($configuration);

        return is_array($conditions) ? array_filter($conditions, is_array(...)) : [];
    }

    /**
     * Checks if all items have the value, or at least one of them.
     *
     * @param string $attributeCode
     * @param string $value
     * @param bool $any
     * @param AbstractItem[] $items
     * @param int $storeId
     *
     * @return bool
     * @throws LocalizedException
     */
    private function isMet(string $attributeCode, string $value, bool $any, array $items, int $storeId): bool
    {
        foreach ($items as $item) {
            // the items of selected variants and bundled products are checked with their main item
            if ($item->getParentItem()) {
                continue;
            }

            if ($this->hasItemValue($item, $attributeCode, $value, $any, $storeId) === $any) {
                return $any;
            }
        }

        return ! $any;
    }

    /**
     * Checks if the product of the item has the value, or its selected variant or its bundled products.
     *
     * @param AbstractItem $item
     * @param string $attributeCode
     * @param string $value
     * @param bool $any true if one of several bundled products is enough
     * @param int $storeId
     *
     * @return bool
     * @throws LocalizedException
     */
    private function hasItemValue(
        AbstractItem $item,
        string $attributeCode,
        string $value,
        bool $any,
        int $storeId
    ): bool {
        if ($this->hasProductValue($item->getProduct(), $attributeCode, $value, $storeId)) {
            return true;
        }

        $children = $item->getChildren();

        foreach ($children as $child) {
            if ($this->hasProductValue($child->getProduct(), $attributeCode, $value, $storeId) === $any) {
                return $any;
            }
        }

        return $children !== [] && ! $any;
    }

    /**
     * Checks if the product has the value.
     *
     * Attributes with options are compared with the label in the store view, yes/no attributes also with 1 and 0.
     *
     * @param Product $product
     * @param string $attributeCode
     * @param string $value
     * @param int $storeId
     *
     * @return bool
     * @throws LocalizedException
     */
    private function hasProductValue(Product $product, string $attributeCode, string $value, int $storeId): bool
    {
        $productId = $this->variables->intValue($product->getId());
        $connection = $this->databaseHelper->getDefaultConnection();

        $productValue = $this->attributeHelper->getAttributeValue(
            $connection,
            Product::ENTITY,
            $attributeCode,
            $productId,
            $storeId
        );

        foreach (is_array($productValue) ? $productValue : [$productValue] as $singleValue) {
            if ($this->isEqual($this->variables->stringValueOrDefault($singleValue), $value)) {
                return true;
            }
        }

        $attribute = $this->attributeHelper->getAttribute(Product::ENTITY, $attributeCode);

        if ($attribute->getData('frontend_input') !== 'boolean') {
            return false;
        }

        $flag = $this->attributeHelper->getAttributeValue(
            $connection,
            Product::ENTITY,
            $attributeCode,
            $productId,
            $storeId,
            false
        );

        return $value === ($flag ? '1' : '0');
    }

    /**
     * Compares the values, numbers regardless of their decimals: 5.0000 equals 5.
     *
     * @param string $productValue
     * @param string $value
     *
     * @return bool
     */
    private function isEqual(string $productValue, string $value): bool
    {
        if (is_numeric($productValue) && is_numeric($value)) {
            return (float)$productValue === (float)$value;
        }

        return trim($productValue) === $value;
    }
}
