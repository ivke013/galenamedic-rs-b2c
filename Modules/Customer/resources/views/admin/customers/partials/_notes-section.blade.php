@php $customer = $customer ?? new \Modules\Customer\App\Models\Customer(); @endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#customerNotesSection" aria-expanded="false" aria-controls="customerNotesSection">
            <span class="accordion-title">{{ __('customer::customer.notes') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="customerNotesSection" class="accordion-collapse collapse" data-bs-parent="#customerAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row">
                    <label for="notes" class="col-3">{{ __('customer::customer.notes') }}</label>
                    <div class="col-9">
                        <textarea name="notes" id="notes" class="form-control" rows="5">{{ old('notes', $customer->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
