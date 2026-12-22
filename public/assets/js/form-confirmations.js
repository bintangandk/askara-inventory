(function () {
    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }

        event.preventDefault();

        if (form.dataset.confirmPending === 'true' || form.dataset.confirmSubmitting === 'true') {
            return;
        }

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        if (typeof window.Swal === 'undefined') {
            console.error('SweetAlert2 is unavailable; confirmation was not shown.');
            return;
        }

        form.dataset.confirmPending = 'true';

        const isDanger = form.dataset.confirmVariant === 'danger';
        const options = {
            title: form.dataset.confirmTitle || '',
            icon: form.dataset.confirmIcon || 'question',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmButton || 'Confirm',
            cancelButtonText: 'Cancel',
            confirmButtonColor: isDanger ? '#dc3545' : '#0d6efd',
            cancelButtonColor: '#6c757d',
            focusCancel: form.dataset.confirmFocusCancel === 'true',
            allowEscapeKey: true,
            allowOutsideClick: true,
        };

        if (form.dataset.confirmType === 'transaction') {
            options.html = createTransactionSummary(form);
        } else {
            options.text = form.dataset.confirmText || '';
        }

        window.Swal.fire(options)
            .then(function (result) {
                form.dataset.confirmPending = 'false';

                if (!result.isConfirmed) {
                    return;
                }

                form.dataset.confirmSubmitting = 'true';
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
                    button.disabled = true;
                });
                form.submit();
            })
            .catch(function (error) {
                form.dataset.confirmPending = 'false';
                console.error('Unable to show the form confirmation dialog.', error);
            });
    });

    initializeProductPhotoPreview();

    function createTransactionSummary(form) {
        const summary = document.createElement('div');
        const productCode = getFormValue(form, 'product_code').trim().toUpperCase();
        const transactionType = getFormValue(form, 'type');
        const quantity = getFormValue(form, 'quantity').trim();
        const transactionLabels = {
            IN: 'Stock In (IN)',
            OUT: 'Stock Out (OUT)',
        };

        appendSummaryRow(summary, 'Product Code', productCode);
        appendSummaryRow(summary, 'Type', transactionLabels[transactionType] || transactionType);
        appendSummaryRow(summary, 'Quantity', quantity);

        return summary;
    }

    function getFormValue(form, name) {
        const field = form.elements.namedItem(name);

        return field && 'value' in field ? field.value : '';
    }

    function appendSummaryRow(summary, label, value) {
        const row = document.createElement('p');
        row.className = 'mb-1';
        row.textContent = label + ': ' + value;
        summary.appendChild(row);
    }

    function initializeProductPhotoPreview() {
        const photoInput = document.getElementById('photo');
        const photoPreview = document.getElementById('photo-preview');
        const photoPlaceholder = document.getElementById('photo-placeholder');
        const removePhotoCheckbox = document.getElementById('remove_photo');
        const codeInput = document.getElementById('code');

        if (codeInput && !codeInput.readOnly) {
            codeInput.addEventListener('input', function () {
                this.value = this.value.toUpperCase();
            });
        }

        if (photoInput && photoPreview && photoPlaceholder) {
            photoInput.addEventListener('change', function (event) {
                const file = event.target.files && event.target.files[0];

                if (!file) {
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (loadEvent) {
                    photoPreview.src = loadEvent.target.result;
                    photoPreview.classList.remove('d-none');
                    photoPlaceholder.classList.add('d-none');

                    if (removePhotoCheckbox) {
                        removePhotoCheckbox.checked = false;
                    }
                };
                reader.readAsDataURL(file);
            });
        }
    }
})();
