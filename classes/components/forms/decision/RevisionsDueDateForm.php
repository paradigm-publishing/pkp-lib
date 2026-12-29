<?php

/**
 * @file classes/components/form/decision/RevisionsDueDateForm.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class RevisionsDueDateForm
 *
 * @ingroup classes_controllers_form
 *
 * @brief A form to set the due date and reminders for requested revisions
 */

namespace PKP\components\forms\decision;

use PKP\components\forms\FieldDate;
use PKP\components\forms\FieldSlider;
use PKP\components\forms\FormComponent;

class RevisionsDueDateForm extends FormComponent
{
    public const MIN_REMINDER_DAYS = 0;
    public const MAX_REMINDER_DAYS = 20;

    public $action = FormComponent::ACTION_EMIT;
    public $method = 'PUT';

    /**
     * @param string $id The form id. Must match the id of the decision step that shows this form.
     */
    public function __construct(
        string $id,
        ?string $dueDate = null,
        int $numDaysBeforeReminder = 0,
        int $numDaysAfterReminder = 0,
    ) {
        $this->id = $id;

        $this->addField(new FieldDate('revisionsDueDate', [
            'label' => __('editor.submission.decision.requestRevisions.dueDate'),
            'description' => __('editor.submission.decision.requestRevisions.dueDate.description'),
            'min' => 'tomorrow',
            'isRequired' => true,
            'value' => $dueDate,
        ]))
            ->addField(new FieldSlider('numDaysBeforeRevisionsReminder', [
                'label' => __('editor.submission.decision.requestRevisions.reminderBefore'),
                'description' => __('editor.submission.decision.requestRevisions.reminderBefore.description'),
                'value' => $numDaysBeforeReminder,
                'min' => self::MIN_REMINDER_DAYS,
                'max' => self::MAX_REMINDER_DAYS,
                'minLabel' => __('manager.setup.reviewOptions.reminders.min.label'),
                'maxLabel' => __('manager.setup.reviewOptions.reminders.label.before.days', ['value' => self::MAX_REMINDER_DAYS]),
                'valueLabel' => __('manager.setup.reviewOptions.reminders.label.before.days'),
                'valueLabelMin' => __('manager.setup.reviewOptions.reminders.disbale.label'),
            ]))
            ->addField(new FieldSlider('numDaysAfterRevisionsReminder', [
                'label' => __('editor.submission.decision.requestRevisions.reminderAfter'),
                'description' => __('editor.submission.decision.requestRevisions.reminderAfter.description'),
                'value' => $numDaysAfterReminder,
                'min' => self::MIN_REMINDER_DAYS,
                'max' => self::MAX_REMINDER_DAYS,
                'minLabel' => __('manager.setup.reviewOptions.reminders.min.label'),
                'maxLabel' => __('manager.setup.reviewOptions.reminders.label.after.days', ['value' => self::MAX_REMINDER_DAYS]),
                'valueLabel' => __('manager.setup.reviewOptions.reminders.label.after.days'),
                'valueLabelMin' => __('manager.setup.reviewOptions.reminders.disbale.label'),
            ]));
    }
}
