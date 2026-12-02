<?php

use yii\helpers\Html;

$schedule = $settings->normalizedWorkSchedule();
$scheduleDays = $schedule['days'] ?? [];
$holidaySchedule = $settings->holidaySchedule;
$weekDays = [
    'mon' => 'Понедельник',
    'tue' => 'Вторник',
    'wed' => 'Среда',
    'thu' => 'Четверг',
    'fri' => 'Пятница',
    'sat' => 'Суббота',
    'sun' => 'Воскресенье',
];
$timezones = array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers());
if ($settings->timezone !== '' && !isset($timezones[$settings->timezone])) {
    $timezones = [$settings->timezone => $settings->timezone] + $timezones;
}
?>

    <div class="uk-grid-small" uk-grid>
        <div class="uk-width-1-3@s">
            <?= Html::label('Часовой пояс', 'support-timezone', ['class' => 'uk-form-label']) ?>
            <?= Html::dropDownList('SupportSettings[timezone]', $settings->timezone, $timezones, [
                'id' => 'support-timezone',
                'class' => 'uk-select',
            ]) ?>
        </div>
    </div>

    <div class="uk-margin">
        <div class="uk-form-label">Рабочее время операторов</div>
        <div class="uk-grid-small uk-child-width-auto@s" uk-grid>
            <label>
                <?= Html::radio('SupportSchedule[mode]', ($schedule['mode'] ?? 'weekdays') === 'weekdays', ['value' => 'weekdays', 'class' => 'js-support-schedule-mode']) ?>
                Пн-Пт
            </label>
            <label>
                <?= Html::radio('SupportSchedule[mode]', ($schedule['mode'] ?? 'weekdays') === 'everyday', ['value' => 'everyday', 'class' => 'js-support-schedule-mode']) ?>
                Без выходных
            </label>
            <label>
                <?= Html::radio('SupportSchedule[mode]', ($schedule['mode'] ?? 'weekdays') === 'custom', ['value' => 'custom', 'class' => 'js-support-schedule-mode']) ?>
                По дням
            </label>
            <label>
                <?= Html::hiddenInput('SupportSchedule[roundTheClock]', '0') ?>
                <?= Html::checkbox('SupportSchedule[roundTheClock]', (bool)($schedule['round_the_clock'] ?? false), ['value' => '1', 'id' => 'support-round-the-clock']) ?>
                Круглосуточно
            </label>
        </div>

        <div class="uk-overflow-auto"><table class="uk-table uk-table-small uk-table-divider uk-margin-small-top">
            <thead>
            <tr>
                <th>День</th>
                <th>Работает</th>
                <th>С</th>
                <th>До</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($weekDays as $dayKey => $dayLabel): ?>
                <?php $day = $scheduleDays[$dayKey] ?? ['enabled' => false, 'from' => '09:00', 'to' => '18:00']; ?>
                <tr data-support-week-day="<?= Html::encode($dayKey) ?>">
                    <td><?= Html::encode($dayLabel) ?></td>
                    <td>
                        <?= Html::hiddenInput("SupportSchedule[days][$dayKey][enabled]", '0') ?>
                        <?= Html::checkbox("SupportSchedule[days][$dayKey][enabled]", (bool)($day['enabled'] ?? false), [
                            'value' => '1',
                            'class' => 'js-support-day-enabled',
                        ]) ?>
                    </td>
                    <td>
                        <?= Html::input('time', "SupportSchedule[days][$dayKey][from]", (string)($day['from'] ?? '09:00'), [
                            'class' => 'uk-input uk-form-width-small js-support-day-time',
                            'step' => 600,
                        ]) ?>
                    </td>
                    <td>
                        <?= Html::input('time', "SupportSchedule[days][$dayKey][to]", (string)($day['to'] ?? '18:00'), [
                            'class' => 'uk-input uk-form-width-small js-support-day-time',
                            'step' => 600,
                        ]) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <details class="uk-margin">
        <summary>Праздники и исключения</summary>
        <div class="uk-text-meta">Можно указать до 10 дней: праздничный день, внеплановый выходной или отдельные часы работы.</div>
        <?php
        $holidayRows = array_values($holidaySchedule);
        while (count($holidayRows) < 10) {
            $holidayRows[] = ['date' => '', 'closed' => true, 'from' => '09:00', 'to' => '18:00'];
        }
        $holidayRows = array_slice($holidayRows, 0, 10);
        ?>
        <div class="uk-overflow-auto"><table class="uk-table uk-table-small uk-table-divider uk-margin-small-top">
            <thead>
            <tr>
                <th>Дата</th>
                <th>Выходной</th>
                <th>С</th>
                <th>До</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($holidayRows as $index => $holiday): ?>
                <tr data-support-holiday-row>
                    <td>
                        <?= Html::input('date', "SupportSchedule[holidays][$index][date]", (string)($holiday['date'] ?? ''), [
                            'class' => 'uk-input uk-form-width-medium js-support-holiday-date',
                        ]) ?>
                    </td>
                    <td>
                        <?= Html::hiddenInput("SupportSchedule[holidays][$index][closed]", '0') ?>
                        <?= Html::checkbox("SupportSchedule[holidays][$index][closed]", (bool)($holiday['closed'] ?? true), [
                            'value' => '1',
                            'class' => 'js-support-holiday-closed',
                        ]) ?>
                    </td>
                    <td>
                        <?= Html::input('time', "SupportSchedule[holidays][$index][from]", (string)($holiday['from'] ?? '09:00'), [
                            'class' => 'uk-input uk-form-width-small js-support-holiday-time',
                            'step' => 600,
                        ]) ?>
                    </td>
                    <td>
                        <?= Html::input('time', "SupportSchedule[holidays][$index][to]", (string)($holiday['to'] ?? '18:00'), [
                            'class' => 'uk-input uk-form-width-small js-support-holiday-time',
                            'step' => 600,
                        ]) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </details>

    <div class="uk-margin">
        <h3 class="uk-h4">Контакты вне рабочего времени</h3>
        <div class="uk-text-meta uk-margin-small-bottom">
            Выберите, какие контакты запросить перед первым сообщением вне рабочего времени. Уже известные данные повторно не спрашиваем.
        </div>
        <?php foreach ([
            'name' => ['имя', 'askName'],
            'email' => ['email', 'askEmail'],
            'phone' => ['телефон', 'askPhone'],
        ] as $field => [$label, $requiredKey]): ?>
            <fieldset class="uk-margin-small uk-padding-remove uk-border-remove" style="border: 0; min-width: 0">
                <legend class="uk-hidden-visually"><?= Html::encode($label) ?></legend>
                <label class="uk-display-block">
                    <?= Html::checkbox("SupportSettings[requestContact][$field]", $settings->requestsVisitorContact($field), [
                        'value' => '1', 'uncheck' => '0', 'class' => 'uk-checkbox',
                    ]) ?>
                    Запрашивать <?= Html::encode($label) ?>
                </label>
                <div class="uk-margin-small-left">
                    <?php foreach (['0' => 'Необязательно', '1' => 'Обязательно'] as $value => $caption): ?>
                        <label class="uk-margin-small-right">
                            <?= Html::radio("SupportSettings[$requiredKey]", (bool)$value === $settings->$requiredKey, [
                                'value' => (string)$value, 'class' => 'uk-radio',
                            ]) ?>
                            <?= Html::encode($caption) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endforeach; ?>
    </div>

<?php
$this->registerJs(<<<'JS'
(function () {
    var weekdayKeys = ['mon', 'tue', 'wed', 'thu', 'fri'];
    var weekendKeys = ['sat', 'sun'];
    var modeInputs = document.querySelectorAll('.js-support-schedule-mode');
    var roundTheClock = document.getElementById('support-round-the-clock');

    function selectedMode() {
        var checked = document.querySelector('.js-support-schedule-mode:checked');
        return checked ? checked.value : 'weekdays';
    }

    function setMuted(element, muted) {
        if (!element) {
            return;
        }

        element.classList.toggle('uk-text-muted', muted);
        element.style.opacity = muted ? '0.55' : '';
    }

    function setCheckboxState(checkbox, checked, disabled) {
        if (!checkbox) {
            return;
        }

        if (checked !== null) {
            checkbox.checked = checked;
        }

        checkbox.disabled = disabled;
    }

    function updateWeekRows() {
        var mode = selectedMode();
        var isRoundTheClock = roundTheClock && roundTheClock.checked;

        document.querySelectorAll('[data-support-week-day]').forEach(function (row) {
            var dayKey = row.getAttribute('data-support-week-day');
            var enabled = row.querySelector('.js-support-day-enabled');
            var timeInputs = row.querySelectorAll('.js-support-day-time');
            var isWeekend = weekendKeys.indexOf(dayKey) !== -1;
            var forcedEnabled = null;
            var checkboxLocked = false;

            if (mode === 'everyday') {
                forcedEnabled = true;
                checkboxLocked = true;
            }

            if (mode === 'weekdays') {
                forcedEnabled = !isWeekend;
                checkboxLocked = true;
            }

            setCheckboxState(enabled, forcedEnabled, checkboxLocked);

            var dayWorks = enabled && enabled.checked;
            var timeDisabled = isRoundTheClock || !dayWorks;
            timeInputs.forEach(function (input) {
                input.readOnly = timeDisabled;
                input.setAttribute('aria-disabled', timeDisabled ? 'true' : 'false');
                setMuted(input, timeDisabled);
            });
        });
    }

    function updateHolidayRows() {
        var rows = Array.prototype.slice.call(document.querySelectorAll('[data-support-holiday-row]'));
        var lastFilledIndex = -1;

        rows.forEach(function (row, index) {
            var date = row.querySelector('.js-support-holiday-date');
            if (date && date.value) {
                lastFilledIndex = index;
            }
        });

        rows.forEach(function (row, index) {
            row.hidden = index > Math.min(lastFilledIndex + 1, rows.length - 1);

            var closed = row.querySelector('.js-support-holiday-closed');
            var timeInputs = row.querySelectorAll('.js-support-holiday-time');
            var timeDisabled = closed && closed.checked;

            timeInputs.forEach(function (input) {
                input.readOnly = timeDisabled;
                input.setAttribute('aria-disabled', timeDisabled ? 'true' : 'false');
                setMuted(input, timeDisabled);
            });
        });
    }

    function updateAll() {
        updateWeekRows();
        updateHolidayRows();
    }

    modeInputs.forEach(function (input) {
        input.addEventListener('change', updateAll);
    });

    if (roundTheClock) {
        roundTheClock.addEventListener('change', updateAll);
    }

    document.querySelectorAll('.js-support-day-enabled, .js-support-holiday-closed').forEach(function (input) {
        input.addEventListener('change', updateAll);
    });

    document.querySelectorAll('.js-support-holiday-date').forEach(function (input) {
        input.addEventListener('change', updateAll);
        input.addEventListener('input', updateAll);
    });

    updateAll();
})();
JS, \yii\web\View::POS_READY);
?>
