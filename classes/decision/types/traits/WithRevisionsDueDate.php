<?php

/**
 * @file classes/decision/types/traits/WithRevisionsDueDate.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @trait WithRevisionsDueDate
 *
 * @brief Helper functions for decisions that request revisions with a due date
 *   and reminders, such as the request revisions and resubmit for review decisions.
 */

namespace PKP\decision\types\traits;

use Carbon\Carbon;
use Illuminate\Validation\Validator;
use PKP\components\forms\decision\RevisionsDueDateForm;
use PKP\context\Context;
use PKP\db\DAORegistry;
use PKP\decision\steps\Form;
use PKP\submission\reviewRound\ReviewRound;
use PKP\submission\reviewRound\ReviewRoundDAO;
use PKP\submission\reviewRound\RevisionsDefaults;

trait WithRevisionsDueDate
{
    public const ACTION_SET_REVISIONS_DUE_DATE = 'setRevisionsDueDate';

    /**
     * Get the decision step to set the due date and reminders of the revisions
     *
     * The step is pre-filled with the defaults of the workflow settings, unless the
     * review round is already waiting for the same kind of revisions with a due date
     * that has not passed, in which case the current due date and reminders are kept.
     *
     * @param bool $isNewReviewRound Whether the revisions are going back to review (major)
     */
    protected function getRevisionsDueDateStep(ReviewRound $reviewRound, Context $context, bool $isNewReviewRound): Form
    {
        $awaitingStatus = $isNewReviewRound
            ? ReviewRound::REVIEW_ROUND_STATUS_RESUBMIT_FOR_REVIEW
            : ReviewRound::REVIEW_ROUND_STATUS_REVISIONS_REQUESTED;
        $currentDueDate = $reviewRound->getData('revisionsDueDate');

        if ($reviewRound->determineStatus() === $awaitingStatus && $this->isValidDueDate($currentDueDate)) {
            $dueDate = $currentDueDate;
            $numDaysBeforeReminder = (int) $reviewRound->getData('numDaysBeforeRevisionsReminder');
            $numDaysAfterReminder = (int) $reviewRound->getData('numDaysAfterRevisionsReminder');
        } else {
            $defaults = new RevisionsDefaults($context, $isNewReviewRound);
            $dueDate = $defaults->getDueDate();
            $numDaysBeforeReminder = $defaults->getNumDaysBeforeReminder();
            $numDaysAfterReminder = $defaults->getNumDaysAfterReminder();
        }

        return new Form(
            self::ACTION_SET_REVISIONS_DUE_DATE,
            __('editor.submission.decision.requestRevisions.setDueDate'),
            __('editor.submission.decision.requestRevisions.setDueDate.description'),
            new RevisionsDueDateForm(
                self::ACTION_SET_REVISIONS_DUE_DATE,
                $dueDate,
                $numDaysBeforeReminder,
                $numDaysAfterReminder
            )
        );
    }

    /**
     * Get the due date entered in the decision step, if any
     */
    protected function getRevisionsDueDateFromActions(array $actions): ?string
    {
        return collect($actions)->firstWhere('id', self::ACTION_SET_REVISIONS_DUE_DATE)['revisionsDueDate'] ?? null;
    }

    /**
     * Validate the due date and reminder settings for the requested revisions
     */
    protected function validateRevisionsDueDateAction(array $action, string $actionErrorKey, Validator $validator): void
    {
        $dueDate = $action['revisionsDueDate'] ?? null;
        if (empty($dueDate)) {
            $validator->errors()->add($actionErrorKey . '.revisionsDueDate', __('validator.required'));
        } elseif (!$this->isValidDueDate($dueDate)) {
            $validator->errors()->add($actionErrorKey . '.revisionsDueDate', __('editor.submission.decision.requestRevisions.dueDate.invalid'));
        }

        foreach (['numDaysBeforeRevisionsReminder', 'numDaysAfterRevisionsReminder'] as $field) {
            $value = $action[$field] ?? RevisionsDueDateForm::MIN_REMINDER_DAYS;
            if (filter_var($value, FILTER_VALIDATE_INT, ['options' => [
                'min_range' => RevisionsDueDateForm::MIN_REMINDER_DAYS,
                'max_range' => RevisionsDueDateForm::MAX_REMINDER_DAYS,
            ]]) === false) {
                $validator->errors()->add(
                    $actionErrorKey . '.' . $field,
                    __('validator.between.numeric', [
                        'min' => RevisionsDueDateForm::MIN_REMINDER_DAYS,
                        'max' => RevisionsDueDateForm::MAX_REMINDER_DAYS,
                    ])
                );
            }
        }
    }

    /**
     * Whether the due date is a valid Y-m-d date after today
     */
    protected function isValidDueDate(mixed $dueDate): bool
    {
        if (!is_string($dueDate)) {
            return false;
        }
        try {
            $date = Carbon::createFromFormat('!Y-m-d', $dueDate);
        } catch (\Throwable) {
            return false;
        }
        return $date && $date->format('Y-m-d') === $dueDate && $date->isAfter(Carbon::today());
    }

    /**
     * Save the due date and reminder settings for the requested revisions on the review round
     */
    protected function saveRevisionsDueDate(array $action, int $reviewRoundId): void
    {
        /** @var ReviewRoundDAO $reviewRoundDao */
        $reviewRoundDao = DAORegistry::getDAO('ReviewRoundDAO');
        $reviewRound = $reviewRoundDao->getById($reviewRoundId);
        if (!$reviewRound) {
            return;
        }

        $reviewRound->setData('revisionsDueDate', $action['revisionsDueDate']);
        $reviewRound->setData('numDaysBeforeRevisionsReminder', (int) ($action['numDaysBeforeRevisionsReminder'] ?? 0));
        $reviewRound->setData('numDaysAfterRevisionsReminder', (int) ($action['numDaysAfterRevisionsReminder'] ?? 0));
        $reviewRound->setData('dateRevisionsReminded', null);
        $reviewRoundDao->updateObject($reviewRound);
    }
}
