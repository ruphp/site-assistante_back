<?php

namespace app\Modules\Onboarding\Infrastructure\YiiActiveRecord;

use app\Modules\Onboarding\Domain\CompletionCondition;
use yii\db\ActiveRecord;

final class OnboardingStepRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%sw_onboarding_steps}}';
    }

    public function rules(): array
    {
        return [
            [['section_id'], 'required'],
            [['section_id', 'hint_id', 'position', 'sort_order'], 'integer'],
            [['text'], 'string'],
            [['is_active'], 'boolean'],
            [['selector'], 'string', 'max' => 1000],
            [['completion_selector', 'completion_attribute', 'completion_value'], 'trim'],
            [['completion_selector'], 'string', 'max' => 1000],
            [['completion_attribute', 'completion_value'], 'string', 'max' => 64],
            [['completion_attribute'], 'validateCompletion', 'skipOnEmpty' => false],
        ];
    }

    public function validateCompletion(): void
    {
        $section = OnboardingSectionRecord::findOne($this->section_id);
        $tour = $section ? OnboardingRecord::findOne($section->onboarding_id) : null;
        $required = $tour && $tour->interaction_mode === 'interactive';
        $present = $this->completion_selector || $this->completion_attribute || $this->completion_value;
        if (($required || $present) && !CompletionCondition::valid((string)$this->completion_selector, (string)$this->completion_attribute, (string)$this->completion_value)) {
            $this->addError('completion_attribute', 'Укажите селектор состояния, data-атрибут и ожидаемое значение (буквы, цифры, дефис или подчёркивание).');
        }
    }
}
