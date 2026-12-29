<?php

/**
 * @file classes/mail/mailables/RevisionsDueReminder.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class RevisionsDueReminder
 *
 * @brief An automatic email sent to the author(s) before the due date of requested revisions
 */

namespace PKP\mail\mailables;

use APP\submission\Submission;
use PKP\context\Context;
use PKP\mail\Mailable;
use PKP\mail\traits\Configurable;
use PKP\mail\traits\Recipient;
use PKP\mail\traits\RevisionsDueDate;
use PKP\security\Role;
use PKP\submission\reviewRound\ReviewRound;

class RevisionsDueReminder extends Mailable
{
    use Configurable;
    use Recipient;
    use RevisionsDueDate;

    protected static ?string $name = 'mailable.revisionsDueReminder.name';
    protected static ?string $description = 'mailable.revisionsDueReminder.description';
    protected static ?string $emailTemplateKey = 'REVISIONS_DUE_REMINDER';
    protected static array $groupIds = [self::GROUP_REVIEW];
    protected static array $fromRoleIds = [self::FROM_SYSTEM];
    protected static array $toRoleIds = [Role::ROLE_ID_AUTHOR];

    public function __construct(Context $context, Submission $submission, ReviewRound $reviewRound)
    {
        parent::__construct([$context, $submission]);
        $this->setRevisionsDueDate($reviewRound->getData('revisionsDueDate'), $context);
    }

    public static function getDataDescriptions(): array
    {
        return self::addRevisionsDueDateDescription(parent::getDataDescriptions());
    }
}
