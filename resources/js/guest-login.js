const mobileAccount = window.matchMedia('(max-width: 720px)');
const profileLink = document.querySelector('.profile-trigger[data-menu-url]');
if (profileLink && !profileLink.hasAttribute('data-open-login')) {
    const profileUrl = profileLink.href;
    const updateLink = () => {
        profileLink.href = mobileAccount.matches ? profileLink.dataset.menuUrl : profileUrl;
    };
    updateLink();
    mobileAccount.addEventListener('change', updateLink);
}

const dialog = document.querySelector('[data-login-dialog]');
if (dialog && typeof dialog.showModal === 'function') {
    const email = dialog.querySelector('[data-email-form]');
    const verify = dialog.querySelector('[data-code-form]');
    const error = dialog.querySelector('[data-error]');
    const trigger = document.querySelector('[data-open-login]');
    const focusField = () => (email.hidden ? verify.elements.code : email.elements.email).focus();

    function open(destination) {
        verify.elements.destination.value = destination;
        dialog.showModal();
        focusField();
    }
    trigger?.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        open(mobileAccount.matches ? 'menu' : 'profile');
    });
    if (dialog.hasAttribute('data-auto-open')) {
        dialog.removeAttribute('open');
        open('intended');
    }
    dialog.querySelector('[data-close]').addEventListener('click', event => {
        event.preventDefault();
        dialog.close();
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => { error.textContent = ''; trigger?.focus(); });
    dialog.querySelector('[data-change-email]').addEventListener('click', event => {
        event.preventDefault();
        email.hidden = false;
        verify.hidden = true;
        verify.elements.code.value = '';
        error.textContent = '';
        focusField();
    });
    dialog.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button');
        if (button.disabled) return;
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        error.textContent = '';
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}});
            if (response.status === 419) throw new Error('Сессия истекла. Обновите страницу и запросите новый код.');
            if (response.status === 429) throw new Error('Слишком много попыток. Попробуйте позже.');
            if (response.status >= 500) throw new Error('Сервис временно недоступен. Попробуйте позже.');
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || 'Проверьте данные и попробуйте ещё раз.');
            if (form === verify) { window.location.assign(result.next); return; }
            dialog.querySelector('[data-mail]').textContent = result.email;
            email.hidden = true;
            verify.hidden = false;
            verify.elements.code.value = '';
            if (dialog.open) focusField();
        } catch (failure) {
            error.textContent = failure instanceof TypeError ? 'Не удалось связаться с сервером. Проверьте соединение.' : failure.message;
        } finally {
            button.disabled = false;
            form.removeAttribute('aria-busy');
        }
    });
}
