<div class="calendar-popover__head">
    <button type="button" x-on:click="previousMonth()" x-bind:disabled="! canGoPrevious()">Назад</button>
    <strong x-text="monthLabel"></strong>
    <button type="button" x-on:click="nextMonth()" x-bind:disabled="! canGoNext()">Вперед</button>
</div>

<div class="calendar-grid calendar-grid--weekdays">
    <span>Пн</span>
    <span>Вт</span>
    <span>Ср</span>
    <span>Чт</span>
    <span>Пт</span>
    <span>Сб</span>
    <span>Вс</span>
</div>

<div class="calendar-grid">
    <template x-for="day in calendarDays" :key="day.key">
        <button
            type="button"
            class="calendar-day"
            x-bind:class="{ 'is-empty': ! day.date, 'is-selected': day.date === date }"
            x-bind:disabled="! day.date || ! day.enabled"
            x-bind:aria-label="day.date ? formatDate(day.date) : null"
            x-bind:aria-pressed="day.date === date"
            x-on:click="selectDate(day.date)"
        >
            <span x-text="day.label"></span>
        </button>
    </template>
</div>
