<?php

namespace app\Modules\Onboarding\Infrastructure\YiiActiveRecord;

use yii\db\ActiveRecord;

final class OnboardingRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%sw_onboardings}}';
    }

    public function rules(): array
    {
        return [
            [['public_key', 'title'], 'required'],
            [['public_key', 'timeout', 'type', 'sort_order'], 'integer'],
            [['is_blur', 'auto_start', 'is_active', 'requires_before_step', 'invitation_enabled'], 'boolean'],
            [['invitation_text'], 'string', 'max' => 2000],
            [['title'], 'string', 'max' => 255],
            [['interaction_mode'], 'in', 'range' => ['informational', 'interactive']],
            [['interaction_mode'], 'validateInteractiveSteps'],
        ];
    }

    public function validateInteractiveSteps(): void
    {
        if ($this->interaction_mode !== 'interactive' || $this->isNewRecord) {
            return;
        }
        $sections = OnboardingSectionRecord::find()->select('id')->where(['onboarding_id' => $this->id, 'is_active' => true]);
        foreach (OnboardingStepRecord::find()->where(['section_id' => $sections, 'is_active' => true])->all() as $step) {
            if (!\app\Modules\Onboarding\Domain\CompletionCondition::valid((string)$step->completion_selector, (string)$step->completion_attribute, (string)$step->completion_value)) {
                $this->addError('interaction_mode', 'Задайте условия выполнения всех включённых шагов перед включением интерактивного тура.');
                return;
            }
        }
    }
}
