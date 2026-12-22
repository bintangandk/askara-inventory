@props(['prefillCode', 'prefillType'])

<div class="row">
    <div class="h-full w-full">
        <div class="card border-light shadow-sm p-4">
            <h5 class="card-title mb-4">Transaction Details</h5>

            <form method="POST" action="{{ route('transactions.store') }}"
                data-confirm
                data-confirm-type="transaction"
                data-confirm-title="Save transaction?"
                data-confirm-button="Yes, save"
                data-confirm-variant="primary"
                data-confirm-icon="question">
                @csrf

                <div class="mb-3">
                    <label for="product_code" class="form-label-custom">
                        Product Code <span class="text-danger">*</span>
                    </label>
                    <input type="text" id="product_code" name="product_code"
                        value="{{ old('product_code', $prefillCode) }}"
                        class="form-control-custom text-uppercase @error('product_code') is-invalid-custom @enderror"
                        placeholder="Example: BRG001"
                        maxlength="50"
                        required
                        autofocus>
                    <div class="form-text">Enter product code (lowercase/whitespace will be normalized automatically).</div>
                    @error('product_code')
                        <div class="form-feedback-custom invalid-custom">
                            <i class="bi bi-exclamation-circle-fill"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="type" class="form-label-custom">
                        Transaction Type <span class="text-danger">*</span>
                    </label>
                    @php
                        $selectedType = old('type', $prefillType);
                    @endphp
                    <select id="type" name="type"
                        class="form-select-custom @error('type') is-invalid-custom @enderror"
                        required>
                        <option value="IN" {{ $selectedType === 'IN' ? 'selected' : '' }}>
                            Stock In (IN)
                        </option>
                        <option value="OUT" {{ $selectedType === 'OUT' ? 'selected' : '' }}>
                            Stock Out (OUT)
                        </option>
                    </select>
                    @error('type')
                        <div class="form-feedback-custom invalid-custom">
                            <i class="bi bi-exclamation-circle-fill"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="quantity" class="form-label-custom">
                        Quantity <span class="text-danger">*</span>
                    </label>
                    <input type="number" id="quantity" name="quantity"
                        value="{{ old('quantity', 1) }}"
                        class="form-control-custom @error('quantity') is-invalid-custom @enderror"
                        min="1"
                        step="1"
                        required>
                    @error('quantity')
                        <div class="form-feedback-custom invalid-custom">
                            <i class="bi bi-exclamation-circle-fill"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('inventory.index') }}" class="btn-custom btn-custom-light">Cancel</a>
                    <button type="submit" class="btn-custom btn-custom-primary">
                        <i class="bi bi-check-lg me-1"></i> Process Transaction
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
