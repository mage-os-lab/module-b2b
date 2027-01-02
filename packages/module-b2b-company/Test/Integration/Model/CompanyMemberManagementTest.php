<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Test\Integration\Model;

use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Api\WebsiteRepositoryInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\B2BCompany\Api\CompanyMemberManagementInterface;
use MageOS\B2BCompany\Api\CompanyMemberRepositoryInterface;
use MageOS\B2BCompany\Api\CompanyRepositoryInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\Data\CompanyInterfaceFactory;
use MageOS\B2BCompany\Api\Data\CompanyMemberInterface;
use MageOS\B2BCompany\Model\MemberStatus;
use PHPUnit\Framework\TestCase;

/**
 * Database-backed regression tests for the member-invite lifecycle (PR #44).
 *
 * These exercise the behaviours the unit tests can only assert against mocks:
 * the real `(company_id, customer_id)` unique key, one row reused per address
 * across the invite/accept/disable/re-invite cycle, and the refusal to run
 * inside a caller's open transaction. The original defect was a second row being
 * written for an address that already belonged to a member, which then failed
 * acceptance with "Unique constraint violation found".
 *
 * `@magentoDbIsolation` MUST stay disabled: it wraps each test in a transaction,
 * and `invite()` deliberately refuses to run while a transaction is open (its
 * write must commit before the per-address lock is released). Rows are therefore
 * cleaned up by hand in tearDown().
 *
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 */
class CompanyMemberManagementTest extends TestCase
{
    private const PASSWORD = 'Password-123';

    private CompanyMemberManagementInterface $management;
    private CompanyRepositoryInterface $companyRepository;
    private CompanyMemberRepositoryInterface $memberRepository;
    private CustomerRepositoryInterface $customerRepository;
    private CustomerInterfaceFactory $customerFactory;
    private CompanyInterfaceFactory $companyFactory;
    private AccountManagementInterface $accountManagement;
    private SearchCriteriaBuilder $searchCriteriaBuilder;
    private ResourceConnection $resource;
    private WebsiteRepositoryInterface $websiteRepository;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->management = $objectManager->get(CompanyMemberManagementInterface::class);
        $this->companyRepository = $objectManager->get(CompanyRepositoryInterface::class);
        $this->memberRepository = $objectManager->get(CompanyMemberRepositoryInterface::class);
        $this->customerRepository = $objectManager->get(CustomerRepositoryInterface::class);
        $this->customerFactory = $objectManager->get(CustomerInterfaceFactory::class);
        $this->companyFactory = $objectManager->get(CompanyInterfaceFactory::class);
        $this->accountManagement = $objectManager->get(AccountManagementInterface::class);
        $this->searchCriteriaBuilder = $objectManager->get(SearchCriteriaBuilder::class);
        $this->resource = $objectManager->get(ResourceConnection::class);
        $this->websiteRepository = $objectManager->get(WebsiteRepositoryInterface::class);
    }

    protected function tearDown(): void
    {
        // No db-isolation transaction to roll back (see the class docblock), so
        // remove the rows these tests create. company_member first (it references
        // company), then company, then the customer accounts by email.
        $connection = $this->resource->getConnection();
        $connection->delete($this->resource->getTableName('company_member'));
        $connection->delete($this->resource->getTableName('company'));
        foreach ($this->createdCustomerEmails as $email) {
            try {
                $this->customerRepository->delete($this->customerRepository->get($email));
            } catch (\Throwable) {
                // already gone
            }
        }
        $this->createdCustomerEmails = [];
    }

    /** @var string[] */
    private array $createdCustomerEmails = [];

    public function testReInvitingAnAcceptedMemberDoesNotWriteASecondRow(): void
    {
        $companyId = $this->createCompany();
        $email = 'accepted.member@example.com';
        $customerId = $this->createCustomer($email);

        $member = $this->management->invite($companyId, $email);
        $token = $this->management->generateInviteToken($member);
        $this->management->acceptInvite((int) $member->getMemberId(), $token, $customerId);

        // The address now belongs to an active member. Re-inviting it must be
        // refused, and crucially must NOT insert a second row that would later
        // collide on (company_id, customer_id).
        try {
            $this->management->invite($companyId, $email);
            self::fail('Re-inviting an active member should have been refused.');
        } catch (LocalizedException $e) {
            self::assertStringContainsString('already an active member', $e->getMessage());
        }

        self::assertSame(1, $this->memberCount($companyId), 'exactly one membership row must exist');
    }

    public function testReInvitingADisabledMemberReusesTheirRow(): void
    {
        $companyId = $this->createCompany();
        $email = 'disabled.member@example.com';
        $customerId = $this->createCustomer($email);

        $member = $this->management->invite($companyId, $email);
        $token = $this->management->generateInviteToken($member);
        $accepted = $this->management->acceptInvite((int) $member->getMemberId(), $token, $customerId);
        $memberId = (int) $accepted->getMemberId();

        // An admin disables the membership, then the address is invited again.
        $accepted->setStatus(MemberStatus::DISABLED);
        $this->memberRepository->save($accepted);

        $reinvited = $this->management->invite($companyId, $email);

        self::assertSame($memberId, (int) $reinvited->getMemberId(), 'the disabled row is reused');
        self::assertSame(MemberStatus::INVITED, $reinvited->getStatus());
        self::assertSame(1, $this->memberCount($companyId));
    }

    public function testReInvitingADisabledPendingInviteReopensItInPlace(): void
    {
        $companyId = $this->createCompany();
        $email = 'paused.invite@example.com';

        $member = $this->management->invite($companyId, $email);
        $memberId = (int) $member->getMemberId();

        // The pending invite is disabled in Admin before it is ever accepted
        // (no customer linked yet), then the same address is invited again.
        $member->setStatus(MemberStatus::DISABLED);
        $this->memberRepository->save($member);

        $reinvited = $this->management->invite($companyId, $email);

        self::assertSame($memberId, (int) $reinvited->getMemberId(), 'the disabled invite is reopened');
        self::assertSame(MemberStatus::INVITED, $reinvited->getStatus());
        self::assertSame(1, $this->memberCount($companyId));
    }

    public function testAStaleInviteEmailDoesNotBlockTheNewOwnerOfThatAddress(): void
    {
        $companyId = $this->createCompany();
        $recycled = 'recycled.address@example.com';

        // Member A joins as the address, then moves their account to a new email,
        // freeing the address. A's row keeps the address as a stale invite_email.
        $customerA = $this->createCustomer($recycled);
        $member = $this->management->invite($companyId, $recycled);
        $token = $this->management->generateInviteToken($member);
        $accepted = $this->management->acceptInvite((int) $member->getMemberId(), $token, $customerA);
        $this->changeCustomerEmail($customerA, 'moved.on@example.com');

        // A different person B now owns the freed address and is invited. The
        // invite must resolve to B (who has no membership) and create a fresh row,
        // not match — and re-issue — A's active row by its stale invite_email.
        $this->createCustomer($recycled);
        $fresh = $this->management->invite($companyId, $recycled);

        self::assertNotSame(
            (int) $accepted->getMemberId(),
            (int) $fresh->getMemberId(),
            "A's accepted row must not be reused for the recycled address"
        );
        self::assertSame(MemberStatus::INVITED, $fresh->getStatus());
        self::assertSame(2, $this->memberCount($companyId), 'A stays active; B gets their own row');
    }

    /**
     * @magentoDataFixture Magento/Customer/_files/customer_for_second_website.php
     * @magentoConfigFixture current_store customer/account_share/scope 1
     */
    public function testAnAllWebsitesCompanyFindsAMemberScopedToAnotherWebsite(): void
    {
        // Account sharing is per-website and the member's account exists only on
        // the second website ("test"). An All-Websites company (no website id)
        // must find them there: resolving only on the default website would miss
        // the account, let the invite through, and then collide on
        // (company_id, customer_id) at acceptance.
        $websiteId = (int) $this->websiteRepository->get('test')->getId();
        $email = 'customer@example.com';
        $customerId = (int) $this->customerRepository->get($email, $websiteId)->getId();

        $companyId = $this->createCompany(); // no website id => all websites

        $member = $this->management->invite($companyId, $email);
        $token = $this->management->generateInviteToken($member);
        $this->management->acceptInvite((int) $member->getMemberId(), $token, $customerId);

        try {
            $this->management->invite($companyId, $email);
            self::fail('Re-inviting a member scoped to another website should be refused.');
        } catch (LocalizedException $e) {
            self::assertStringContainsString('already an active member', $e->getMessage());
        }

        self::assertSame(1, $this->memberCount($companyId), 'the cross-website member yields exactly one row');
    }

    public function testInviteIsRefusedInsideAnOpenTransaction(): void
    {
        $companyId = $this->createCompany();
        $connection = $this->resource->getConnection();

        $connection->beginTransaction();
        try {
            $this->management->invite($companyId, 'in.transaction@example.com');
            self::fail('invite() should be refused while a transaction is open.');
        } catch (LocalizedException $e) {
            self::assertStringContainsString('database transaction', $e->getMessage());
        } finally {
            $connection->rollBack();
        }

        self::assertSame(0, $this->memberCount($companyId), 'nothing was written');
    }

    private function createCompany(): int
    {
        /** @var CompanyInterface $company */
        $company = $this->companyFactory->create();
        $company->setName('Integration Test Co')->setStatus(1);

        return (int) $this->companyRepository->save($company)->getEntityId();
    }

    private function createCustomer(string $email, int $websiteId = 1): int
    {
        $customer = $this->customerFactory->create();
        $customer->setWebsiteId($websiteId)
            ->setEmail($email)
            ->setFirstname('Test')
            ->setLastname('Member');
        $created = $this->accountManagement->createAccount($customer, self::PASSWORD);
        $this->createdCustomerEmails[] = $email;

        return (int) $created->getId();
    }

    private function changeCustomerEmail(int $customerId, string $newEmail): void
    {
        $customer = $this->customerRepository->getById($customerId);
        $customer->setEmail($newEmail);
        $this->customerRepository->save($customer);
        $this->createdCustomerEmails[] = $newEmail;
    }

    private function memberCount(int $companyId): int
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter(CompanyMemberInterface::COMPANY_ID, $companyId)
            ->create();

        return $this->memberRepository->getList($criteria)->getTotalCount();
    }
}
