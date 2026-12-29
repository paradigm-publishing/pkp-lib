<?php

/**
 * @file classes/submission/reviewRound/RevisionsReminder.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class RevisionsReminder
 *
 * @brief Send reminders to the authors about the due date of requested revisions
 */

namespace PKP\submission\reviewRound;

use APP\decision\Decision;
use APP\facades\Repo;
use APP\submission\Submission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use PKP\context\Context;
use PKP\core\Core;
use PKP\decision\Collector as DecisionCollector;
use PKP\log\SubmissionEmailLogEventType;
use PKP\mail\mailables\DecisionRequestRevisionsNotifyAuthor;
use PKP\mail\mailables\DecisionResubmitNotifyAuthor;
use PKP\mail\mailables\RevisionsDueReminder;
use PKP\mail\mailables\RevisionsOverdueReminder;
use PKP\security\Role;
use PKP\stageAssignment\StageAssignment;
use PKP\submission\reviewAssignment\ReviewAssignment;
use PKP\user\User;

class RevisionsReminder
{
    /** Review round statuses that wait for the revisions of the author */
    public const AWAITING_REVISIONS_STATUSES = [
        ReviewRound::REVIEW_ROUND_STATUS_REVISIONS_REQUESTED,
        ReviewRound::REVIEW_ROUND_STATUS_RESUBMIT_FOR_REVIEW,
    ];

    public function __construct(
        public Context $context,
        public Submission $submission,
        public ReviewRound $reviewRound,
    ) {
    }

    /**
     * Whether the revisions have been requested and are not yet submitted
     */
    public function isAwaitingRevisions(): bool
    {
        return in_array($this->reviewRound->determineStatus(), self::AWAITING_REVISIONS_STATUSES)
            && !empty($this->reviewRound->getData('revisionsDueDate'));
    }

    /**
     * Whether the revisions will be taken to a new review round
     */
    public function isNewReviewRound(): bool
    {
        return $this->reviewRound->determineStatus() === ReviewRound::REVIEW_ROUND_STATUS_RESUBMIT_FOR_REVIEW;
    }

    /**
     * Whether the due date of the revisions has passed
     */
    public function isOverdue(): bool
    {
        $dueDate = $this->reviewRound->getData('revisionsDueDate');
        return $dueDate && Carbon::parse($dueDate)->startOfDay()->lt(Carbon::today());
    }

    /**
     * Get the authors assigned to the review stage of the submission
     *
     * @return User[]
     */
    public function getAuthors(): array
    {
        $userIds = StageAssignment::withSubmissionIds([$this->submission->getId()])
            ->withRoleIds([Role::ROLE_ID_AUTHOR])
            ->withStageIds([$this->reviewRound->getStageId()])
            ->get()
            ->pluck('user_id')
            ->unique()
            ->all();

        return array_values(array_filter(array_map(fn (int $userId) => Repo::user()->get($userId), $userIds)));
    }

    /**
     * Send a reminder to the authors
     *
     * @param string $mailableClass RevisionsDueReminder::class or RevisionsOverdueReminder::class
     * @param ?User $sender The editor sending the reminder, or null when it is sent automatically
     *
     * @return bool Whether the reminder was sent
     */
    public function send(string $mailableClass, ?User $sender = null): bool
    {
        $authors = $this->getAuthors();
        if (empty($authors)) {
            return false;
        }

        /** @var RevisionsDueReminder|RevisionsOverdueReminder $mailable */
        $mailable = new $mailableClass($this->context, $this->submission, $this->reviewRound);
        $emailTemplate = Repo::emailTemplate()->getByKey($this->context->getId(), $mailable::getEmailTemplateKey());
        if (!$emailTemplate) {
            return false;
        }

        $locale = $this->context->getPrimaryLocale();
        $mailable
            ->subject($emailTemplate->getLocalizedData('subject', $locale))
            ->body($emailTemplate->getLocalizedData('body', $locale))
            ->recipients($authors, $locale);

        // Sent by the editor when reminded manually, by the journal when reminded automatically
        if ($sender) {
            $mailable->from($sender->getEmail(), $sender->getFullName(true, false, $locale));
        } else {
            $mailable->from($this->context->getData('contactEmail'), $this->context->getData('contactName'));
        }

        $mailable->setLocale($locale);

        Mail::send($mailable);

        Repo::emailLogEntry()->logMailable(
            $sender ? SubmissionEmailLogEventType::EDITOR_REMIND_AUTHOR_REVISIONS : SubmissionEmailLogEventType::REVISIONS_REMIND_AUTO,
            $mailable,
            $this->submission,
            $sender
        );

        return true;
    }

    /**
     * Notify the authors and the reviewers that the due date of the revisions has changed
     *
     * Uses the same email template as the one used to notify the authors
     * when the revisions were requested, or when the submission was sent
     * to be resubmitted for review, with the new due date.
     * The authors receive one email and each reviewer receives their own email,
     * so that the recipients do not see each other.
     */
    public function sendDueDateUpdated(User $editor): void
    {
        $decision = $this->getRequestRevisionsDecision($editor);
        $reviewAssignments = $this->getCompletedReviewAssignments();
        $mailableClass = $this->isNewReviewRound() ? DecisionResubmitNotifyAuthor::class : DecisionRequestRevisionsNotifyAuthor::class;
        $emailTemplate = Repo::emailTemplate()->getByKey($this->context->getId(), $mailableClass::getEmailTemplateKey());
        if (!$emailTemplate) {
            return;
        }

        $locale = $this->context->getPrimaryLocale();
        $dueDate = $this->reviewRound->getData('revisionsDueDate');

        $createMailable = function (array $recipients) use ($mailableClass, $editor, $decision, $reviewAssignments, $emailTemplate, $locale, $dueDate): DecisionRequestRevisionsNotifyAuthor|DecisionResubmitNotifyAuthor {
            /** @var DecisionRequestRevisionsNotifyAuthor|DecisionResubmitNotifyAuthor $mailable */
            $mailable = new $mailableClass($this->context, $this->submission, $decision, $reviewAssignments);
            $mailable
                ->setRevisionsDueDate($dueDate, $this->context)
                ->sender($editor, $locale)
                ->recipients($recipients, $locale)
                ->subject($emailTemplate->getLocalizedData('subject', $locale))
                ->body($emailTemplate->getLocalizedData('body', $locale))
                ->setLocale($locale);
            return $mailable;
        };

        $authors = $this->getAuthors();
        if (!empty($authors)) {
            $mailable = $createMailable($authors);
            Mail::send($mailable);
            Repo::emailLogEntry()->logMailable(SubmissionEmailLogEventType::EDITOR_NOTIFY_AUTHOR, $mailable, $this->submission, $editor);
        }

        // A reviewer who is also an author has already been notified
        $authorIds = array_map(fn (User $author) => $author->getId(), $authors);
        $reviewerIds = array_diff(
            array_unique(array_map(fn (ReviewAssignment $reviewAssignment) => $reviewAssignment->getReviewerId(), $reviewAssignments)),
            $authorIds
        );
        foreach ($reviewerIds as $reviewerId) {
            $reviewer = Repo::user()->get($reviewerId);
            if (!$reviewer) {
                continue;
            }
            $mailable = $createMailable([$reviewer]);
            Mail::send($mailable);
            Repo::emailLogEntry()->logMailable(SubmissionEmailLogEventType::REVIEW_EDIT_NOTIFY_REVIEWER, $mailable, $this->submission, $editor);
        }
    }

    /**
     * Get the decision that requested the revisions or the resubmission in this review round
     *
     * Falls back to an unsaved decision when none is found, so that the email can still be sent.
     */
    protected function getRequestRevisionsDecision(User $editor): Decision
    {
        $decisionType = $this->isNewReviewRound() ? Decision::RESUBMIT : Decision::PENDING_REVISIONS;
        $decision = Repo::decision()->getCollector()
            ->filterBySubmissionIds([$this->submission->getId()])
            ->filterByReviewRoundIds([$this->reviewRound->getId()])
            ->filterByDecisionTypes([$decisionType])
            ->orderBy(DecisionCollector::ORDERBY_DATE_DECIDED, DecisionCollector::ORDER_DIR_DESC)
            ->getMany()
            ->first();

        return $decision ?? Repo::decision()->newDataObject([
            'dateDecided' => Core::getCurrentDate(),
            'decision' => $decisionType,
            'editorId' => $editor->getId(),
            'reviewRoundId' => $this->reviewRound->getId(),
            'round' => $this->reviewRound->getRound(),
            'stageId' => $this->reviewRound->getStageId(),
            'submissionId' => $this->submission->getId(),
        ]);
    }

    /**
     * Get the completed review assignments of this review round,
     * the same reviewers that are notified when the revisions are requested
     *
     * @return ReviewAssignment[]
     */
    protected function getCompletedReviewAssignments(): array
    {
        return Repo::reviewAssignment()->getCollector()
            ->filterBySubmissionIds([$this->submission->getId()])
            ->filterByReviewRoundIds([$this->reviewRound->getId()])
            ->getMany()
            ->filter(fn (ReviewAssignment $reviewAssignment) => in_array($reviewAssignment->getStatus(), ReviewAssignment::REVIEW_COMPLETE_STATUSES))
            ->values()
            ->all();
    }
}
