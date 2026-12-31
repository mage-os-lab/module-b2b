<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Controller\Context;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use MageOS\B2BSales\Model\ApplyBuyingContextSelection;

/**
 * Applies a chosen buying option from the selector page. POST only, form-key
 * protected. `company_id` empty (or absent) means the personal option; an
 * optional `unit_id` picks a unit, otherwise the company default is used. The
 * domain service validates the choice and throws if the customer may not buy as
 * it; either way the customer is returned to the page they came from with a
 * message.
 */
class Apply implements HttpPostActionInterface
{
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly RequestInterface $request,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly ManagerInterface $messageManager,
        private readonly ApplyBuyingContextSelection $applySelection
    ) {
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Framework\Controller\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $redirect->setRefererOrBaseUrl();

        if (!$this->formKeyValidator->validate($this->request)) {
            $this->messageManager->addErrorMessage(
                __('Your session has expired. Please try choosing a buying context again.')
            );
            return $redirect;
        }

        $companyId = $this->nullableInt('company_id');
        try {
            $this->applySelection->apply($companyId, $this->nullableInt('unit_id'));
            $this->messageManager->addSuccessMessage(
                $companyId === null
                    ? __('You are now buying personally.')
                    : __('Your buying context has been updated.')
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $redirect;
    }

    private function nullableInt(string $key): ?int
    {
        $value = $this->request->getParam($key);

        return ($value === null || $value === '') ? null : (int) $value;
    }
}
