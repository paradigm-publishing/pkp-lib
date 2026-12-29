<?php

/**
 * @file classes/task/RevisionsReminder.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class RevisionsReminder
 *
 * @ingroup tasks
 *
 * @brief Send the planned reminders to authors before and after the due date of requested revisions
 */

namespace PKP\task;

use APP\core\Application;
use APP\facades\Repo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PKP\core\Core;
use PKP\db\DAORegistry;
use PKP\mail\mailables\RevisionsDueReminder;
use PKP\mail\mailables\RevisionsOverdueReminder;
use PKP\scheduledTask\ScheduledTask;
use PKP\submission\PKPSubmission;
use PKP\submission\reviewRound\ReviewRound;
use PKP\submission\reviewRound\ReviewRoundDAO;
use PKP\submission\reviewRound\RevisionsReminder as RevisionsReminderSender;

class RevisionsReminder extends ScheduledTask
{
    /**
     * Get the name of the task shown in the scheduled task logs
     */
    public function getName(): string
    {
        return __('admin.scheduledTask.revisionsReminder');
    }

    /**
     * Send the reminders that are due today to the authors of revisions with a due date
     *
     * @return bool Whether the task ran successfully
     */
    public function executeActions(): bool
    {
        /** @var ReviewRoundDAO $reviewRoundDao */
        $reviewRoundDao = DAORegistry::getDAO('ReviewRoundDAO');
        $contextDao = Application::getContextDAO();
        $today = Carbon::today();

        $reviewRoundIds = DB::table('review_rounds as rr')
            ->join('review_round_settings as rrs', 'rrs.review_round_id', '=', 'rr.review_round_id')
            ->whereIn('rr.status', RevisionsReminderSender::AWAITING_REVISIONS_STATUSES)
            ->where('rrs.setting_name', 'revisionsDueDate')
            ->whereNotNull('rrs.setting_value')
            ->pluck('rr.review_round_id');

        foreach ($reviewRoundIds as $reviewRoundId) {
            $reviewRound = $reviewRoundDao->getById($reviewRoundId);
            $submission = $reviewRound ? Repo::submission()->get($reviewRound->getSubmissionId()) : null;
            if (!$submission
                || $submission->getData('status') != PKPSubmission::STATUS_QUEUED
                || $submission->getData('stageId') != $reviewRound->getStageId()
            ) {
                continue;
            }

            // Only the current round of the submission
            $lastReviewRound = $reviewRoundDao->getLastReviewRoundBySubmissionId($submission->getId(), $reviewRound->getStageId());
            if ($lastReviewRound?->getId() !== $reviewRound->getId()) {
                continue;
            }

            $context = $contextDao->getById($submission->getData('contextId'));
            $sender = new RevisionsReminderSender($context, $submission, $reviewRound);
            if (!$context || !$sender->isAwaitingRevisions()) {
                continue;
            }

            $mailableClass = $this->getReminderToSend($reviewRound, $today);
            if ($mailableClass && $sender->send($mailableClass)) {
                $reviewRound->setData('dateRevisionsReminded', Core::getCurrentDate());
                $reviewRoundDao->updateObject($reviewRound);
            }
        }

        return true;
    }

    /**
     * Get the reminder that should be sent today, if any
     *
     * At most one reminder is sent before the due date and one after it.
     * Changing the due date resets `dateRevisionsReminded`, so the
     * reminders are planned again from the new date.
     */
    protected function getReminderToSend(ReviewRound $reviewRound, Carbon $today): ?string
    {
        $dueDate = Carbon::parse($reviewRound->getData('revisionsDueDate'))->startOfDay();
        $numDaysBefore = (int) $reviewRound->getData('numDaysBeforeRevisionsReminder');
        $numDaysAfter = (int) $reviewRound->getData('numDaysAfterRevisionsReminder');
        $dateReminded = $reviewRound->getData('dateRevisionsReminded')
            ? Carbon::parse($reviewRound->getData('dateRevisionsReminded'))->startOfDay()
            : null;

        if ($today->lte($dueDate)) {
            if ($numDaysBefore > 0
                && !$dateReminded
                && (int) $today->diffInDays($dueDate, true) <= $numDaysBefore
            ) {
                return RevisionsDueReminder::class;
            }
            return null;
        }

        if ($numDaysAfter > 0
            && (!$dateReminded || $dateReminded->lte($dueDate))
            && (int) $dueDate->diffInDays($today, true) >= $numDaysAfter
        ) {
            return RevisionsOverdueReminder::class;
        }

        return null;
    }
}
