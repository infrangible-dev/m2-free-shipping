<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Block\Adminhtml\Form\Field;

use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Html\Select;

/**
 * Select field with yes and no.
 */
class Any extends Select
{
    /**
     * @param Context $context
     * @param Yesno $sourceYesno
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Context $context, protected Yesno $sourceYesno, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Sets the name of the select field.
     *
     * @param string $value
     *
     * @return Any
     */
    public function setInputName(string $value): Any
    {
        return $this->setData('name', $value);
    }

    /**
     * Sets the ID of the select field.
     *
     * @param string $value
     *
     * @return Any
     */
    public function setInputId(string $value): Any
    {
        return $this->setId($value);
    }

    /**
     * Adds the options, if none were set, and renders the select field.
     *
     * @return string
     */
    public function _toHtml(): string
    {
        if (! $this->getOptions()) {
            $this->setOptions($this->sourceYesno->toOptionArray());
        }

        return parent::_toHtml();
    }
}
