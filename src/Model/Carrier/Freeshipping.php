<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Model\Carrier;

use FeWeDev\Base\Variables;
use Infrangible\FreeShipping\Model\ProductAttributeConditions;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\OfflineShipping\Model\Carrier\Freeshipping as OfflineFreeshipping;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\Error;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Free shipping that also depends on the attributes of the products in the cart.
 */
class Freeshipping extends OfflineFreeshipping
{
    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param ErrorFactory $rateErrorFactory
     * @param LoggerInterface $logger
     * @param ResultFactory $rateResultFactory
     * @param MethodFactory $rateMethodFactory
     * @param ProductAttributeConditions $conditions
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        ResultFactory $rateResultFactory,
        MethodFactory $rateMethodFactory,
        protected ProductAttributeConditions $conditions,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $rateResultFactory, $rateMethodFactory, $data);
    }

    /**
     * Offers free shipping if the conditions of Magento and those of the product attributes are met.
     *
     * Free shipping of a cart price rule does not depend on the product attributes.
     *
     * @param RateRequest $request
     *
     * @return Result|Error|bool
     */
    public function collectRates(RateRequest $request): Result|Error|bool
    {
        if ($this->getConfigFlag('active') && $this->getConfigFlag('check_product_attributes')) {
            $this->_updateFreeMethodQuote($request);

            if (! $request->getData('free_shipping') && ! $this->hasProductAttributes($request)) {
                return $this->getNotApplicableResult();
            }
        }

        return parent::collectRates($request);
    }

    /**
     * Checks the attributes of the products in the cart.
     *
     * @param RateRequest $request
     *
     * @return bool
     */
    private function hasProductAttributes(RateRequest $request): bool
    {
        $items = $request->getData('all_items');

        return $this->conditions->areMet(
            $this->getConfigData('product_attributes'),
            is_array($items) ? $items : [],
            $this->variables->intValue($request->getData('store_id') ?? 0)
        );
    }

    /**
     * Returns the same result as Magento if the minimum order amount is not reached.
     *
     * @return Result|Error
     */
    private function getNotApplicableResult(): Result|Error
    {
        if (! $this->getConfigFlag('showmethod')) {
            return $this->_rateResultFactory->create();
        }

        $message = $this->variables->stringValueOrDefault($this->getConfigData('specificerrmsg'));

        $error = $this->_rateErrorFactory->create();

        $error->setData('carrier', $this->_code);
        $error->setData('carrier_title', $this->getConfigData('title'));
        $error->setData(
            'error_message',
            $message !== '' ? $message :
                __('Sorry, but we can\'t deliver to the destination country with this shipping module.')
        );

        return $error;
    }
}
