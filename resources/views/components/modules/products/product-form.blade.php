@php
    $isEdit = isset($product) && $product !== null;
    $hasTransactions = $hasTransactions ?? false;
    $hasPhoto = $isEdit && $product->photo_url;
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST"
            action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}"
            enctype="multipart/form-data">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="row g-4">
                {{-- Left Column: Product Details --}}
                <div class="col-lg-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="code" class="form-label fw-medium">
                                Product Code
                            </label>
                            <input type="text" id="code" name="code"
                                value="{{ $isEdit ? $product->code : ($generatedCode ?? '') }}"
                                class="form-control text-uppercase bg-light @error('code') is-invalid @enderror"
                                maxlength="20"
                                readonly>
                            <div class="form-text">
                                {{ $isEdit ? 'Product code cannot be changed after creation.' : 'Product code is auto-generated.' }}
                            </div>
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="initial_stock" class="form-label fw-medium">
                                Initial Stock <span class="text-danger">*</span>
                            </label>
                            <input type="number" id="initial_stock" name="initial_stock"
                                value="{{ old('initial_stock', $isEdit ? $product->initial_stock : 0) }}"
                                class="form-control @error('initial_stock') is-invalid @enderror"
                                min="0"
                                {{ $isEdit && $hasTransactions ? 'readonly' : 'required' }}>
                            @if ($isEdit && $hasTransactions)
                                <div class="form-text text-warning">
                                    Initial stock cannot be changed because this product already has transaction history.
                                </div>
                            @endif
                            @error('initial_stock')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="name" class="form-label fw-medium">
                                Product Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="name" name="name"
                                value="{{ old('name', $isEdit ? $product->name : '') }}"
                                class="form-control @error('name') is-invalid @enderror"
                                placeholder="Example: Teak Wood Bookshelf"
                                maxlength="255"
                                required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Right Column: Product Photo --}}
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 d-flex flex-column bg-light-subtle">
                        <label for="photo" class="form-label fw-medium mb-2">
                            Product Photo <span class="text-muted fw-normal">(Optional)</span>
                        </label>

                        {{-- Preview Area --}}
                        <div class="position-relative border rounded-2 bg-white d-flex align-items-center justify-content-center overflow-hidden mb-3"
                            style="height: 220px;">
                            <img src="{{ $hasPhoto ? $product->photo_url : '' }}"
                                alt="{{ $hasPhoto ? $product->name : 'Photo preview' }}"
                                id="photo-preview"
                                class="w-100 h-100 object-fit-cover {{ $hasPhoto ? '' : 'd-none' }}">

                            <div id="photo-placeholder"
                                class="text-center text-muted p-3 {{ $hasPhoto ? 'd-none' : '' }}">
                                <i class="bi bi-image fs-1 d-block mb-1 opacity-50"></i>
                                <small>No photo selected</small>
                            </div>
                        </div>

                        <input type="file" id="photo" name="photo"
                            class="form-control form-control-sm @error('photo') is-invalid @enderror"
                            accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, JPEG, PNG, or WEBP. Max 2 MB.</div>
                        @error('photo')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        @if ($hasPhoto)
                            <div class="form-check mt-2 pt-2 border-top">
                                <input class="form-check-input" type="checkbox" value="1"
                                    id="remove_photo" name="remove_photo">
                                <label class="form-check-label text-danger small" for="remove_photo">
                                    Remove current photo
                                </label>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('products.index') }}" class="btn-custom btn-custom-light">Cancel</a>
                <button type="submit" class="btn-custom btn-custom-primary">
                    <i class="bi bi-save me-1"></i> {{ $isEdit ? 'Save Changes' : 'Save Product' }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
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
                reader.onload = function (e) {
                    photoPreview.src = e.target.result;
                    photoPreview.classList.remove('d-none');
                    photoPlaceholder.classList.add('d-none');

                    if (removePhotoCheckbox) {
                        removePhotoCheckbox.checked = false;
                    }
                };
                reader.readAsDataURL(file);
            });
        }
    });
</script>
@endpush