<?php

/**
 * @file classes/submission/reviewRound/RevisionsDefaults.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class RevisionsDefaults
 *
 * @brief The default due date and reminders of revisions requested from the author,
 *   configured in the workflow settings of the context.
 *
 * Minor revisions are not going back to review (request revisions decision).
 * Major revisions are going back to review in a new review round (resubmit for review decision).
 */

namespace PKP\submission\reviewRound;

use Carbon\Carbon;
use PKP\context\Context;
use PKP\services\PKPSchemaService;

class RevisionsDefaults
{
    public const SETTING_MINOR_DUE = 'numDaysMinorRevisionsDue';
    public const SETTING_MINOR_REMINDER_BEFORE = 'numDaysBeforeMinorRevisionsReminder';
    public const SETTING_MINOR_REMINDER_AFTER = 'numDaysAfterMinorRevisionsReminder';
    public const SETTING_MAJOR_DUE = 'numDaysMajorRevisionsDue';
    public const SETTING_MAJOR_REMINDER_BEFORE = 'numDaysBeforeMajorRevisionsReminder';
    public const SETTING_MAJOR_REMINDER_AFTER = 'numDaysAfterMajorRevisionsReminder';

    /**
     * @param bool $isNewReviewRound Whether the revisions are going back to review (major)
     */
    public function __construct(
        public Context $context,
        public bool $isNewReviewRound,
    ) {
    }

    /**
     * Number of days from the revision decision for the author to submit the revisions
     */
    public function getNumDaysDue(): int
    {
        return self::getSetting($this->context, $this->isNewReviewRound ? self::SETTING_MAJOR_DUE : self::SETTING_MINOR_DUE);
    }

    /**
     * Number of days before the due date to remind the author, 0 for no reminder
     */
    public function getNumDaysBeforeReminder(): int
    {
        return self::getSetting($this->context, $this->isNewReviewRound ? self::SETTING_MAJOR_REMINDER_BEFORE : self::SETTING_MINOR_REMINDER_BEFORE);
    }

    /**
     * Number of days after the due date to remind the author, 0 for no reminder
     */
    public function getNumDaysAfterReminder(): int
    {
        return self::getSetting($this->context, $this->isNewReviewRound ? self::SETTING_MAJOR_REMINDER_AFTER : self::SETTING_MINOR_REMINDER_AFTER);
    }

    /**
     * The default due date in Y-m-d format, counted from today
     */
    public function getDueDate(): string
    {
        return Carbon::today()->addDays($this->getNumDaysDue())->toDateString();
    }

    /**
     * Get a setting of the context, or its default in the context schema when
     * it has not been saved yet, such as in a context created before the setting existed
     */
    public static function getSetting(Context $context, string $settingName): int
    {
        $value = $context->getData($settingName);
        if ($value === null || $value === '') {
            /** @var PKPSchemaService $schemaService */
            $schemaService = app()->get('schema');
            $value = $schemaService->get(PKPSchemaService::SCHEMA_CONTEXT)->properties->{$settingName}->default ?? 0;
        }
        return (int) $value;
    }
}
