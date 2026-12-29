<?php

/**
 * @file classes/mail/mailables/RevisionsOverdueReminder.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class RevisionsOverdueReminder
 *
 * @brief An email sent to the author(s) when the due date of requested revisions has passed.
 *   It is sent automatically or by an editor from the workflow.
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

class RevisionsOverdueReminder extends Mailable
{
    use Configurable;
    use Recipient;
    use RevisionsDueDate;

    protected static ?string $name = 'mailable.revisionsOverdueReminder.name';
    protected static ?string $description = 'mailable.revisionsOverdueReminder.description';
    protected static ?string $emailTemplateKey = 'REVISIONS_OVERDUE_REMINDER';
    protected static array $groupIds = [self::GROUP_REVIEW];
    protected static array $fromRoleIds = [self::FROM_SYSTEM, Role::ROLE_ID_SUB_EDITOR];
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
