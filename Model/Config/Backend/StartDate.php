<?php
/**
 * SMCstylus_Reviews – Review Request Email > Start Date: an empty date becomes today (store time) when the email is
 * switched on in the same save, so orders placed before the switch are never mailed. A wrong date is refused.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-reviews
 */
declare(strict_types=1);

namespace SMCstylus\Reviews\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class StartDate extends Value
{
    public function beforeSave()
    {
        $date = trim((string)$this->getValue());
        if ($date === '' && (string)$this->getFieldsetDataValue('enabled') === '1') {
            $date = (new \DateTime('now', new \DateTimeZone((string)$this->_config->getValue('general/locale/timezone') ?: 'UTC')))->format('Y-m-d');
        }
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        if ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date)) {
            throw new LocalizedException(__('The start date must be written as YYYY-MM-DD, for example 2026-11-04.'));
        }
        $this->setValue($date);

        return parent::beforeSave();
    }
}
