<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps new recovery codes in the customer session under a key of this module
 */
class NewRecoveryCodesFlash implements NewRecoveryCodesFlashInterface
{
    /**
     * The customer session key that holds the codes
     */
    private const SESSION_KEY = 'hryvinskyi_customer_sign_in_new_recovery_codes';

    /**
     * @param Session $session Started here, which binds its storage
     * @param Storage $storage The customer session's data: the session writes only through magic methods
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage
    ) {
    }

    /**
     * @inheritDoc
     */
    public function put(array $codes): void
    {
        $this->session->start();
        $this->storage->setData(self::SESSION_KEY, $codes);
    }

    /**
     * @inheritDoc
     */
    public function take(): array
    {
        $this->session->start();
        $codes = $this->storage->getData(self::SESSION_KEY);
        $this->storage->unsetData(self::SESSION_KEY);

        return is_array($codes) ? array_values(array_filter($codes, 'is_string')) : [];
    }
}
