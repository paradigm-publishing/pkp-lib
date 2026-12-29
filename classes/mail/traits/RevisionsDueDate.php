<?php

/**
 * @file classes/mail/traits/RevisionsDueDate.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @trait RevisionsDueDate
 *
 * @ingroup mail_traits
 *
 * @brief Mailable trait to add the due date of requested revisions as an email template variable
 */

namespace PKP\mail\traits;

use Carbon\Carbon;
use PKP\context\Context;
use PKP\core\PKPString;
use PKP\facades\Locale;

trait RevisionsDueDate
{
    protected static string $revisionsDueDateVariable = 'revisionsDueDate';

    /**
     * Set the due date for the requested revisions
     *
     * @param ?string $dueDate Date in Y-m-d format. When empty, the variable is left in the email.
     */
    public function setRevisionsDueDate(?string $dueDate, Context $context): static
    {
        $this->addData([
            static::$revisionsDueDateVariable => $this->formatRevisionsDueDate($dueDate, $context) ?? '{$' . static::$revisionsDueDateVariable . '}',
        ]);

        return $this;
    }

    protected static function addRevisionsDueDateDescription(array $variables): array
    {
        $variables[static::$revisionsDueDateVariable] = __('emailTemplate.variable.revisionsDueDate');
        return $variables;
    }

    protected function formatRevisionsDueDate(?string $dueDate, Context $context): ?string
    {
        $time = $dueDate ? strtotime($dueDate) : false;
        if ($time === false) {
            return null;
        }

        $locale = Locale::getLocale();
        $format = PKPString::convertStrftimeFormat($context->getLocalizedDateFormatShort($locale));

        return (new Carbon($time))->locale($locale)->translatedFormat($format);
    }
}
