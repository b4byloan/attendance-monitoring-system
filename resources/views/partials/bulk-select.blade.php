@once
    @push('scripts')
        <script>
            (function () {
                const init = function () {
                    document.querySelectorAll('[data-bulk-form]').forEach(function (form) {
                        const checkboxes = Array.from(form.querySelectorAll('[data-bulk-checkbox]'));

                        if (checkboxes.length === 0) {
                            return;
                        }

                        const masters = Array.from(form.querySelectorAll('[data-bulk-check-all]'));
                        const counter = form.querySelector('[data-bulk-count]');
                        const deleteButton = form.querySelector('[data-bulk-delete]');

                        const sync = function () {
                            const selected = checkboxes.filter(function (checkbox) {
                                return checkbox.checked;
                            }).length;

                            if (counter) {
                                counter.textContent = selected;
                            }

                            if (deleteButton) {
                                deleteButton.disabled = selected === 0;
                            }

                            masters.forEach(function (master) {
                                master.checked = selected === checkboxes.length;
                                master.indeterminate = selected > 0 && selected < checkboxes.length;
                            });
                        };

                        masters.forEach(function (master) {
                            master.addEventListener('change', function () {
                                checkboxes.forEach(function (checkbox) {
                                    checkbox.checked = master.checked;
                                });

                                sync();
                            });
                        });

                        checkboxes.forEach(function (checkbox) {
                            checkbox.addEventListener('change', sync);
                        });

                        if (deleteButton) {
                            deleteButton.addEventListener('click', function () {
                                const dialog = document.getElementById(deleteButton.dataset.bulkModal || '');

                                if (dialog) {
                                    dialog.showModal();
                                }
                            });
                        }

                        sync();
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', init);
                } else {
                    init();
                }
            })();
        </script>
    @endpush
@endonce
