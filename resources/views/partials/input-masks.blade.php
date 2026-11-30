<script>
    document.addEventListener('input', function (event) {
        const upperInput = event.target.closest('[data-uppercase]');

        if (upperInput) {
            // "data-uppercase=student" only forces capitals while the unified
            // add-user form is set to Student; the same name fields are shared
            // with teacher, admin and guard accounts.
            const scope = upperInput.dataset.uppercase;
            const accountForm = upperInput.closest('[data-account-form]');
            const accountType = accountForm ? accountForm.querySelector('[data-account-type]') : null;
            const applies = scope !== 'student' || ! accountType || accountType.value === 'student';

            if (applies) {
                const start = upperInput.selectionStart;
                const end = upperInput.selectionEnd;
                const upperValue = upperInput.value.toUpperCase();

                if (upperInput.value !== upperValue) {
                    upperInput.value = upperValue;

                    if (start !== null && end !== null) {
                        upperInput.setSelectionRange(start, end);
                    }
                }
            }
        }

        const input = event.target.closest('[data-digits-only]');

        if (! input) {
            return;
        }

        let value = input.value.replace(/\D+/g, '');

        if (input.hasAttribute('data-phone-number') && value.startsWith('9')) {
            value = '0' + value;
        }

        const maxDigits = Number(input.dataset.maxDigits || 0);

        input.value = maxDigits > 0 ? value.slice(0, maxDigits) : value;
    });
</script>
