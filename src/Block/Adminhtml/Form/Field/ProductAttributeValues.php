<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\FreeShipping\Block\Adminhtml\Form\Field;

use FeWeDev\Base\Variables;
use Infrangible\Core\Block\Adminhtml\View\Element\Html\ProductAttributeCode;
use Infrangible\Core\Helper\Block;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Html\Select;

/**
 * Table of the configuration with the required values of product attributes.
 */
class ProductAttributeValues extends AbstractFieldArray
{
    /** @var array<class-string<Select>, Select> */
    private array $renderers = [];

    /**
     * @param Context $context
     * @param Block $blockHelper
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Block $blockHelper,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareToRender(): void
    {
        $this->addColumn(
            'product_attribute',
            ['label' => __('Product Attribute'), 'renderer' => $this->getRenderer(ProductAttributeCode::class)]
        );
        $this->addColumn('value', ['label' => __('Value'), 'style' => 'width:150px;', 'class' => 'required-entry']);
        $this->addColumn('any', ['label' => __('Any'), 'renderer' => $this->getRenderer(Any::class)]);

        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add')->render();
    }

    /**
     * Selects the values of the row in the select fields.
     *
     * @param DataObject $row
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareArrayRow(DataObject $row): void
    {
        $options = [];

        foreach (['product_attribute' => ProductAttributeCode::class, 'any' => Any::class] as $column => $className) {
            $value = $this->variables->stringValueOrDefault($row->getData($column));

            $options['option_' . $this->getRenderer($className)->calcOptionHash($value)] = 'selected="selected"';
        }

        $row->setData('option_extra_attrs', $options);
    }

    /**
     * Returns the block that renders the select field.
     *
     * @param string $className
     * @phpstan-param class-string<Select> $className
     *
     * @return Select
     * @throws LocalizedException
     */
    private function getRenderer(string $className): Select
    {
        if (! isset($this->renderers[$className])) {
            $renderer = $this->blockHelper->createChildBlock(
                $this,
                $className,
                ['is_render_to_js_template' => true, 'extra_params' => 'style="width:150px;"']
            );

            if (! $renderer instanceof Select) {
                throw new LocalizedException(__('Could not create the select field.'));
            }

            $this->renderers[$className] = $renderer;
        }

        return $this->renderers[$className];
    }
}
