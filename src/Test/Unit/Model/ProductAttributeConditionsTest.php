<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Test\Unit\Model;

use FeWeDev\Base\Json;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Database;
use Infrangible\FreeShipping\Model\ProductAttributeConditions;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute as EavAttribute;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the conditions for the attributes of the products in the cart.
 */
class ProductAttributeConditionsTest extends TestCase
{
    /** Values of the attributes by product ID. */
    private const VALUES = [
        'group'  => [1 => 'Free', 2 => 'Paid', 3 => null],
        'flag'   => [1 => 'Yes', 2 => 'No', 3 => null],
        'badges' => [1 => ['New', 'Sale'], 2 => ['Sale'], 3 => []],
        'weight' => [1 => '5.0000', 2 => '7.5000', 3 => null]
    ];

    /**
     * All products must have the value, or one of them with "Any".
     *
     * @return void
     */
    public function testAllAndAny(): void
    {
        $free = $this->createItem(1);
        $paid = $this->createItem(2);

        $this->assertTrue($this->areMet([['group', 'Free', '0']], [$free, $free]));
        $this->assertFalse($this->areMet([['group', 'Free', '0']], [$free, $paid]));
        $this->assertTrue($this->areMet([['group', 'Free', '1']], [$paid, $free]));
        $this->assertFalse($this->areMet([['group', 'Free', '1']], [$paid, $paid]));
    }

    /**
     * All conditions must be met; without conditions, or with a row without an attribute, there is no restriction.
     *
     * @return void
     */
    public function testSeveralConditions(): void
    {
        $items = [$this->createItem(1)];

        $this->assertTrue($this->areMet([['group', 'Free', '0'], ['flag', '1', '0']], $items));
        $this->assertFalse($this->areMet([['group', 'Free', '0'], ['flag', '0', '0']], $items));
        $this->assertTrue($this->areMet([], $items));
        $this->assertTrue($this->areMet([['', '', '1']], $items));
    }

    /**
     * Yes/no attributes can be compared with 1 and 0 or their label, products without a value are "No".
     *
     * @return void
     */
    public function testYesNoAttribute(): void
    {
        $this->assertTrue($this->areMet([['flag', '1', '0']], [$this->createItem(1)]));
        $this->assertTrue($this->areMet([['flag', 'Yes', '0']], [$this->createItem(1)]));
        $this->assertFalse($this->areMet([['flag', '1', '0']], [$this->createItem(2)]));
        $this->assertTrue($this->areMet([['flag', '0', '0']], [$this->createItem(2), $this->createItem(3)]));
    }

    /**
     * One of the values of a multiple select is enough, and numbers are compared regardless of their decimals.
     *
     * @return void
     */
    public function testOtherAttributes(): void
    {
        $this->assertTrue($this->areMet([['badges', 'Sale', '0']], [$this->createItem(1), $this->createItem(2)]));
        $this->assertFalse($this->areMet([['badges', 'New', '0']], [$this->createItem(2)]));
        $this->assertTrue($this->areMet([['weight', '5', '0']], [$this->createItem(1)]));
        $this->assertFalse($this->areMet([['weight', '7', '0']], [$this->createItem(2)]));
    }

    /**
     * The value of a configurable product, a bundle or their selected products is checked with the main item.
     *
     * @return void
     */
    public function testItemsWithChildren(): void
    {
        $all = [['group', 'Free', '0']];
        $any = [['group', 'Free', '1']];

        $this->assertTrue($this->areMet($all, $this->createItems(1, [2])));
        $this->assertTrue($this->areMet($all, $this->createItems(3, [1])));
        $this->assertTrue($this->areMet($all, $this->createItems(3, [1, 1])));
        $this->assertFalse($this->areMet($all, $this->createItems(3, [1, 2])));
        $this->assertTrue($this->areMet($any, $this->createItems(3, [2, 1])));
        $this->assertFalse($this->areMet($any, $this->createItems(3, [2, 2])));
    }

    /**
     * A condition with a deleted attribute is not met.
     *
     * @return void
     */
    public function testDeletedAttribute(): void
    {
        $this->assertFalse($this->areMet([['deleted', 'x', '0']], [$this->createItem(1)]));
    }

    /**
     * Checks the conditions, each with the code of the attribute, the value and "Any".
     *
     * @param array<int, array<int, string>> $conditions
     * @param Item[] $items
     *
     * @return bool
     */
    private function areMet(array $conditions, array $items): bool
    {
        $rows = [];

        foreach ($conditions as $index => [$attributeCode, $value, $any]) {
            $rows['_' . $index] = ['product_attribute' => $attributeCode, 'value' => $value, 'any' => $any];
        }

        $attributeHelper = $this->createStub(Attribute::class);
        $attributeHelper->method('getAttributeValue')->willReturnCallback(
            function (
                AdapterInterface $connection,
                string $entityType,
                string $attributeCode,
                int $productId,
                int $storeId,
                bool $useOptionValue = true
            ): array|string|null {
                if (! isset(self::VALUES[$attributeCode])) {
                    throw new NoSuchEntityException(new Phrase('No attribute'));
                }

                $value = self::VALUES[$attributeCode][$productId];

                return $useOptionValue || $value === null ? $value : (string)(int)($value === 'Yes');
            }
        );
        $attributeHelper->method('getAttribute')->willReturnCallback(
            fn (string $entityType, string $attributeCode): EavAttribute => $this->createAttribute(
                $attributeCode === 'flag' ? 'boolean' : 'select'
            )
        );

        $conditions = new ProductAttributeConditions(
            new Variables(),
            new Json(),
            $attributeHelper,
            $this->createStub(Database::class),
            $this->createStub(LoggerInterface::class)
        );

        return $conditions->areMet((string)json_encode($rows), $items, 1);
    }

    /**
     * Creates the item of the main product and the ones of its selected products, like in the cart.
     *
     * @param int $productId
     * @param int[] $childProductIds
     *
     * @return Item[]
     */
    private function createItems(int $productId, array $childProductIds): array
    {
        $children = array_map(
            fn (int $childProductId): Item => $this->createItem($childProductId, [], true),
            $childProductIds
        );

        return [$this->createItem($productId, $children), ...$children];
    }

    /**
     * Creates an attribute with the input type.
     *
     * @param string $input
     *
     * @return EavAttribute
     */
    private function createAttribute(string $input): EavAttribute
    {
        $attribute = $this->createStub(EavAttribute::class);
        $attribute->method('getData')->willReturn($input);

        return $attribute;
    }

    /**
     * Creates an item of the cart.
     *
     * @param int $productId
     * @param Item[] $children
     * @param bool $hasParent
     *
     * @return Item
     */
    private function createItem(int $productId, array $children = [], bool $hasParent = false): Item
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn((string)$productId);

        $item = $this->createStub(Item::class);
        $item->method('getProduct')->willReturn($product);
        $item->method('getChildren')->willReturn($children);
        $item->method('getParentItem')->willReturn($hasParent ? $this->createStub(Item::class) : null);

        return $item;
    }
}
