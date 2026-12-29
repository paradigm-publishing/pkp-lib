<?php

/**
 * @file classes/components/form/context/PKPRevisionsSetupForm.php
 *
 * Copyright (c) 2014-2026 Simon Fraser University
 * Copyright (c) 2000-2026 John Willinsky
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class PKPRevisionsSetupForm
 *
 * @ingroup classes_controllers_form
 *
 * @brief A preset form for configuring the default due dates and reminders of
 *  author revisions, for revisions not going back to review (minor) and
 *  revisions going back to review (major).
 */

namespace PKP\components\forms\context;

use PKP\components\forms\decision\RevisionsDueDateForm;
use PKP\components\forms\FieldSlider;
use PKP\components\forms\FieldText;
use PKP\components\forms\FormComponent;
use PKP\context\Context;
use PKP\submission\reviewRound\RevisionsDefaults;

class PKPRevisionsSetupForm extends FormComponent
{
    public const FORM_REVISIONS_SETUP = 'revisionsSetup';
    public $id = self::FORM_REVISIONS_SETUP;
    public $method = 'PUT';

    protected const MINOR_REVISIONS_GROUP = 'minorRevisionsGroup';
    protected const MAJOR_REVISIONS_GROUP = 'majorRevisionsGroup';

    /**
     * Constructor
     *
     * @param string $action URL to submit the form to
     * @param array $locales Supported locales
     * @param Context $context Journal or Press to change settings for
     */
    public function __construct($action, $locales, $context)
    {
        $this->action = $action;
        $this->locales = $locales;

        $this
            ->addRevisionsGroup(
                $context,
                self::MINOR_REVISIONS_GROUP,
                __('manager.setup.revisions.minor'),
                __('manager.setup.revisions.minor.hint'),
                RevisionsDefaults::SETTING_MINOR_DUE,
                RevisionsDefaults::SETTING_MINOR_REMINDER_BEFORE,
                RevisionsDefaults::SETTING_MINOR_REMINDER_AFTER
            )
            ->addRevisionsGroup(
                $context,
                self::MAJOR_REVISIONS_GROUP,
                __('manager.setup.revisions.major'),
                __('manager.setup.revisions.major.hint'),
                RevisionsDefaults::SETTING_MAJOR_DUE,
                RevisionsDefaults::SETTING_MAJOR_REMINDER_BEFORE,
                RevisionsDefaults::SETTING_MAJOR_REMINDER_AFTER
            );
    }

    /**
     * Add a group with the default due date and reminder fields of one kind of revisions
     */
    protected function addRevisionsGroup(
        Context $context,
        string $groupId,
        string $label,
        string $labelHint,
        string $dueSetting,
        string $reminderBeforeSetting,
        string $reminderAfterSetting
    ): static {
        $this
            ->addGroup([
                'id' => $groupId,
                'label' => $label,
                'labelHint' => $labelHint,
                'isStacked' => true,
            ])
            ->addField(new FieldText($dueSetting, [
                'label' => __('manager.setup.revisions.numDaysDue'),
                'description' => __('manager.setup.revisions.numDaysDue.description'),
                'inputType' => 'number',
                'size' => 'small',
                'suffix' => __('manager.setup.revisions.days'),
                'isRequired' => true,
                'value' => RevisionsDefaults::getSetting($context, $dueSetting),
                'groupId' => $groupId,
            ]))
            ->addField($this->getReminderField(
                $context,
                $reminderBeforeSetting,
                __('editor.submission.decision.requestRevisions.reminderBefore'),
                $groupId
            ))
            ->addField($this->getReminderField(
                $context,
                $reminderAfterSetting,
                __('editor.submission.decision.requestRevisions.reminderAfter'),
                $groupId
            ));

        return $this;
    }

    /**
     * Get a slider to choose the number of days of a reminder
     */
    protected function getReminderField(Context $context, string $setting, string $label, string $groupId): FieldSlider
    {
        return new FieldSlider($setting, [
            'label' => $label,
            'value' => RevisionsDefaults::getSetting($context, $setting),
            'min' => RevisionsDueDateForm::MIN_REMINDER_DAYS,
            'max' => RevisionsDueDateForm::MAX_REMINDER_DAYS,
            'minLabel' => __('manager.setup.reviewOptions.reminders.min.label'),
            'maxLabel' => __('manager.setup.revisions.reminder.days', ['value' => RevisionsDueDateForm::MAX_REMINDER_DAYS]),
            'valueLabel' => __('manager.setup.revisions.reminder.days'),
            'valueLabelMin' => __('manager.setup.reviewOptions.reminders.disbale.label'),
            'groupId' => $groupId,
        ]);
    }
}
