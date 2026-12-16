<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Controller\Adminhtml\Member;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterfaceFactory;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_B2BCompany::members';

    public function __construct(
        Context $context,
        private readonly CompanyMemberRepositoryInterface $memberRepository,
        private readonly CompanyMemberInterfaceFactory $memberFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();

        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }

        $memberId = isset($data['member_id']) ? (int) $data['member_id'] : null;

        try {
            $member = $memberId
                ? $this->memberRepository->get($memberId)
                : $this->memberFactory->create();

            $member->addData($this->normalize($data));
            $member = $this->memberRepository->save($member);

            $this->messageManager->addSuccessMessage(__('The member has been saved.'));

            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['member_id' => $member->getMemberId()]);
            }

            return $resultRedirect->setPath('*/*/');
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This member no longer exists.'));

            return $resultRedirect->setPath('*/*/');
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $memberId
                ? $resultRedirect->setPath('*/*/edit', ['member_id' => $memberId])
                : $resultRedirect->setPath('*/*/new');
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        unset($data['form_key']);

        if (empty($data['member_id'])) {
            unset($data['member_id']);
        }

        foreach ([CompanyMemberInterface::CUSTOMER_ID] as $nullableInt) {
            if (isset($data[$nullableInt]) && $data[$nullableInt] === '') {
                $data[$nullableInt] = null;
            }
        }

        return $data;
    }
}
