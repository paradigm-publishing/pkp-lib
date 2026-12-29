<?php

/**
 * @file classes/migration/upgrade/v3_6_0/I2687_RevisionsDueDateReminderEmails.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class I2687_RevisionsDueDateReminderEmails
 *
 * @brief Install the email templates to remind authors about the due date of requested revisions
 */

namespace PKP\migration\upgrade\v3_6_0;

use APP\facades\Repo;
use PKP\install\DowngradeNotSupportedException;
use PKP\migration\Migration;

class I2687_RevisionsDueDateReminderEmails extends Migration
{
    /**
     * @inheritDoc
     */
    public function up(): void
    {
        foreach (['REVISIONS_DUE_REMINDER', 'REVISIONS_OVERDUE_REMINDER'] as $emailKey) {
            Repo::emailTemplate()->dao->installEmailTemplates(
                templatesFile: Repo::emailTemplate()->dao->getMainEmailTemplatesFilename(),
                emailKey: $emailKey,
                skipExisting: true,
            );
        }
    }

    /**
     * @inheritDoc
     *
     * @throws DowngradeNotSupportedException
     */
    public function down(): void
    {
        throw new DowngradeNotSupportedException();
    }
}
