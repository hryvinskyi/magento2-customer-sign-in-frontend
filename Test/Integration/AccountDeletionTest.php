<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration;

use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyDataWriter;
use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyMethod;
use Hryvinskyi\CustomerSignInPasskey\Model\UserHandleStoreInterface;
use Hryvinskyi\CustomerSignInSms\Model\PhoneWriterFactoryInterface;
use Hryvinskyi\CustomerSignInSms\Model\SmsMethod;
use Hryvinskyi\CustomerSignInTotp\Model\TotpFactorWriter;
use Hryvinskyi\CustomerSignInTotp\Model\TotpMethod;
use Hryvinskyi\WebAuthn\Model\Data\RegisteredCredential;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Registry;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Deleting a customer account takes every sign-in factor of the customer with it, across the packages that own them:
 * the passkey, the authenticator app's secret, the phone number, the recovery codes and the passkey user handle
 * leave no row behind, each in the table of the package that keeps it.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class AccountDeletionTest extends TestCase
{
    private const FACTOR_TABLE = 'hryvinskyi_customer_sign_in_factor';

    /**
     * Tables whose rows belong to one factor, each with the method that keeps its rows
     */
    private const FACTOR_DATA_TABLES = [
        'hryvinskyi_customer_sign_in_passkey' => 'passkey',
        'hryvinskyi_customer_sign_in_totp' => 'authenticator app',
        'hryvinskyi_customer_sign_in_sms' => 'phone number',
        'hryvinskyi_customer_sign_in_recovery_code' => 'recovery codes',
    ];

    private const USER_HANDLE_TABLE = 'hryvinskyi_customer_sign_in_passkey_user';

    #[
        Config('customer_sign_in/sms/enabled', '1', ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer'),
    ]
    public function testDeletingACustomerLeavesNoFactorOrSecretOfTheirs(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrolPasskeyAppAndPhone($customerId);
        $factorIds = $this->factorIdsOf($customerId);
        self::assertCount(4, $factorIds, 'A passkey, an app, a phone and the recovery codes the app and phone bring');
        foreach (array_keys(self::FACTOR_DATA_TABLES) as $table) {
            self::assertGreaterThan(
                0,
                $this->rowsOfFactors($table, $factorIds),
                $table . ' holds rows before the delete'
            );
        }
        self::assertSame(1, $this->handleRowsOf($customerId));

        $this->deleteCustomerAsAnAdmin($customerId);

        self::assertSame(0, $this->rowsOfFactors(self::FACTOR_TABLE, $factorIds), 'the factors');
        foreach (self::FACTOR_DATA_TABLES as $table => $keeps) {
            self::assertSame(0, $this->rowsOfFactors($table, $factorIds), 'the ' . $keeps);
        }
        self::assertSame(0, $this->handleRowsOf($customerId), 'the passkey user handle');
    }

    /**
     * Enrol one factor of each method that keeps secrets, through the writer of its own package
     *
     * @param int $customerId
     * @return void
     */
    private function enrolPasskeyAppAndPhone(int $customerId): void
    {
        $enrolment = Container::get(FactorEnrolmentInterface::class);
        $websiteId = (int)Container::get(StoreManagerInterface::class)->getWebsite()->getId();

        Container::get(UserHandleStoreInterface::class)->add($customerId, random_bytes(32));
        $enrolment->enrol(
            $customerId,
            PasskeyMethod::CODE,
            'Laptop',
            Container::create(PasskeyDataWriter::class, [
                'websiteId' => $websiteId,
                'credential' => new RegisteredCredential(
                    random_bytes(32),
                    "-----BEGIN PUBLIC KEY-----\nMFkw\n-----END PUBLIC KEY-----",
                    0,
                    str_repeat('0', 32),
                    ['internal'],
                    true
                ),
            ])
        );
        $enrolment->enrol(
            $customerId,
            TotpMethod::CODE,
            'Authenticator app',
            Container::create(TotpFactorWriter::class, [
                'encryptor' => Container::get(EncryptorInterface::class),
                'secret' => 'JBSWY3DPEHPK3PXP',
                'acceptedStep' => 1,
            ])
        );
        $enrolment->enrol(
            $customerId,
            SmsMethod::CODE,
            '+45 •••• 5678',
            Container::get(PhoneWriterFactoryInterface::class)->create('+4512345678')
        );
    }

    /**
     * Delete the account the way the deleting code runs: in the secure area, which the framework requires of it
     *
     * @param int $customerId
     * @return void
     */
    private function deleteCustomerAsAnAdmin(int $customerId): void
    {
        $registry = Container::get(Registry::class);
        $before = $registry->registry('isSecureArea');
        $registry->unregister('isSecureArea');
        $registry->register('isSecureArea', true);
        try {
            Container::get(CustomerRepositoryInterface::class)->deleteById($customerId);
        } finally {
            $registry->unregister('isSecureArea');
            if ($before !== null) {
                $registry->register('isSecureArea', $before);
            }
        }
    }

    /**
     * @param int $customerId
     * @return list<int>
     */
    private function factorIdsOf(int $customerId): array
    {
        $connection = $this->connection();

        $found = $connection->fetchCol(
            $connection->select()
                ->from($this->table(self::FACTOR_TABLE), ['factor_id'])
                ->where('customer_id = ?', $customerId)
        );
        $ids = [];
        foreach ($found as $id) {
            $ids[] = (int)(is_numeric($id) ? $id : 0);
        }

        return $ids;
    }

    /**
     * The rows of a table that belong to the given factors
     *
     * @param string $table
     * @param list<int> $factorIds
     * @return int
     */
    private function rowsOfFactors(string $table, array $factorIds): int
    {
        $connection = $this->connection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->table($table), ['COUNT(*)'])
                ->where('factor_id IN (?)', $factorIds)
        );
    }

    /**
     * @param int $customerId
     * @return int
     */
    private function handleRowsOf(int $customerId): int
    {
        $connection = $this->connection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->table(self::USER_HANDLE_TABLE), ['COUNT(*)'])
                ->where('customer_id = ?', $customerId)
        );
    }

    /**
     * @param string $table
     * @return string
     */
    private function table(string $table): string
    {
        return Container::get(ResourceConnection::class)->getTableName($table);
    }

    /**
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return Container::get(ResourceConnection::class)->getConnection();
    }
}
