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
            [['advance_on'], 'in', 'range' => ['next', 'target_link']],
            [['advance_on'], 'validateLinkTransition'],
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

    public function validateLinkTransition(): void
    {
        if ($this->advance_on !== 'target_link') return;
        $section = OnboardingSectionRecord::findOne($this->section_id);
        $tour = $section ? OnboardingRecord::findOne($section->onboarding_id) : null;
        $next = $section ? (new \yii\db\Query())->from(['s' => 'sw_onboarding_sections'])
            ->innerJoin(['p' => 'sw_onboarding_steps'], 'p.section_id=s.id')
            ->where(['s.onboarding_id' => $section->onboarding_id, 's.is_active' => true, 'p.is_active' => true])
            ->andWhere(['or', ['>', 's.sort_order', $section->sort_order], ['and', ['s.sort_order' => $section->sort_order], ['>', 's.id', $section->id]]])->exists() : false;
        $laterStep = self::find()->where(['section_id' => $this->section_id, 'is_active' => true])
            ->andWhere(['or', ['>', 'sort_order', $this->sort_order], ['and', ['sort_order' => $this->sort_order], ['>', 'id', $this->id ?? 0]]])->exists();
        if (!$next || $laterStep || !$tour || $tour->interaction_mode === 'interactive' || trim((string)$this->selector) === '') {
            $this->addError('advance_on', 'Переход по ссылке доступен в последнем шаге ознакомительного раздела. Добавьте следующий раздел с адресом страницы и укажите селектор ссылки или списка ссылок.');
        }
    }
}
