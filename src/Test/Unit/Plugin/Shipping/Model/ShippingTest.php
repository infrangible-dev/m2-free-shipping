<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Test\Unit\Plugin\Shipping\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\FreeShipping\Plugin\Shipping\Model\Shipping;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\AbstractResult;
use Magento\Quote\Model\Quote\Address\RateResult\Error;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Shipping as ShippingModel;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests removing the other delivery methods.
 */
class ShippingTest extends TestCase
{
    /**
     * Only free shipping is left in the store that is configured that way (2).
     *
     * @return void
     */
    public function testRemovesOtherMethods(): void
    {
        $this->assertSame(['freeshipping'], $this->getCarriers(2, true));
        $this->assertSame(['flatrate', 'freeshipping'], $this->getCarriers(1, true));
    }

    /**
     * The other methods stay if free shipping is not available and only its message is shown.
     *
     * @return void
     */
    public function testKeepsOtherMethods(): void
    {
        $this->assertSame(['flatrate', 'freeshipping'], $this->getCarriers(2, false));
    }

    /**
     * Returns the carriers that are left in the store.
     *
     * @param int $storeId
     * @param bool $isFree
     *
     * @return array
     * @phpstan-return array<int, mixed>
     */
    private function getCarriers(int $storeId, bool $isFree): array
    {
        $priceCurrency = $this->createStub(PriceCurrencyInterface::class);

        $freeShipping = $isFree ? new Method($priceCurrency) : new Error();
        $freeShipping->setData('carrier', 'freeshipping');

        $rates = new Result($this->createStub(StoreManagerInterface::class));
        $rates->append(new Method($priceCurrency, ['carrier' => 'flatrate']));
        $rates->append($freeShipping);

        $shipping = $this->createStub(ShippingModel::class);
        $shipping->method('getResult')->willReturn($rates);
        $shipping->method('resetResult')->willReturnCallback(
            function () use ($shipping, $rates): ShippingModel {
                $rates->reset();

                return $shipping;
            }
        );

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfigFlag')->willReturnCallback(
            fn (string $path, bool $default, ?int $configStoreId): bool => $configStoreId === 2
        );

        $plugin = new Shipping($storeHelper, new Variables());

        $plugin->afterCollectRates($shipping, $shipping, new RateRequest(['store_id' => (string)$storeId]));

        return array_map(
            fn (AbstractResult $rate): mixed => $rate->getData('carrier'),
            array_values($rates->getAllRates())
        );
    }
}
