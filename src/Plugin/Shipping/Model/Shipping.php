<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Plugin\Shipping\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\Method;

/**
 * Removes the other delivery methods if free shipping is available.
 */
class Shipping
{
    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Keeps only free shipping if the store of the cart is configured that way.
     *
     * @param \Magento\Shipping\Model\Shipping $subject
     * @param \Magento\Shipping\Model\Shipping $result
     * @param RateRequest $request
     *
     * @return \Magento\Shipping\Model\Shipping
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterCollectRates(
        \Magento\Shipping\Model\Shipping $subject,
        \Magento\Shipping\Model\Shipping $result,
        RateRequest $request
    ): \Magento\Shipping\Model\Shipping {
        $storeId = $request->getData('store_id');
        $storeId = $storeId === null ? null : $this->variables->intValue($storeId);

        if (! $this->storeHelper->getStoreConfigFlag('carriers/freeshipping/active', false, $storeId)
            || ! $this->storeHelper->getStoreConfigFlag('carriers/freeshipping/disable_other', false, $storeId)) {
            return $result;
        }

        foreach ($result->getResult()->getAllRates() as $rate) {
            if ($rate instanceof Method && $rate->getData('carrier') === 'freeshipping') {
                $result->resetResult();
                $result->getResult()->append($rate);

                break;
            }
        }

        return $result;
    }
}
