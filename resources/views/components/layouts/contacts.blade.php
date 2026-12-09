<dialog id="contact-panel" class="contact-panel" x-ref="contacts" aria-labelledby="contact-title"
    x-on:click.self="$refs.contacts.close()">
    <div class="contact-panel__body">
        <div class="contact-panel__head">
            <h2 id="contact-title">Контакты</h2>
            <button type="button" class="dialog-close" aria-label="Закрыть контакты" x-on:click="$refs.contacts.close()">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <path d="m6 6 12 12m0-12L6 18"/>
                </svg>
            </button>
        </div>
        <address>
            <a href="tel:+79397941808">
                <span>Основной телефон</span>
                <strong>+7 (939) 794-18-08</strong>
            </a>
            <a href="tel:+73952550464">
                <span>Дополнительный телефон</span>
                <strong>+7 (3952) 550-464</strong>
            </a>
            <a href="mailto:info@baikalvisa.ru">
                <span>Электронная почта</span>
                <strong>info@baikalvisa.ru</strong>
            </a>
        </address>
        <div class="contact-panel__messengers">
            <a href="{{ $maxUrl }}" target="_blank" rel="noopener noreferrer"><x-max-icon />MAX</a>
            <a href="{{ $telegramUrl }}" target="_blank" rel="noopener noreferrer"><x-telegram-icon />Telegram</a>
        </div>
    </div>
</dialog>
