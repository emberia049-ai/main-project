<form class="form-horizontal" action="{{ route('payment_method.update') }}" method="POST">
    @csrf
    <input type="hidden" name="payment_method" value="razorpay">
    <div class="form-group row">
        <input type="hidden" name="types[]" value="RAZOR_KEY">
        <div class="col-md-4">
            <label class="col-from-label">{{ translate('RAZOR KEY') }}</label>
        </div>
        <div class="col-md-8">
            <input type="text" class="form-control" name="RAZOR_KEY"
                value="{{ env('RAZOR_KEY') }}" placeholder="{{ translate('RAZOR KEY') }}"
                required>
        </div>
    </div>
    <div class="form-group row">
        <input type="hidden" name="types[]" value="RAZOR_SECRET">
        <div class="col-md-4">
            <label class="col-from-label">{{ translate('RAZOR SECRET') }}</label>
        </div>
        <div class="col-md-8">
            <input type="password" class="form-control" name="RAZOR_SECRET" value=""
                placeholder="{{ configured_env_value('RAZOR_SECRET') ? translate('Configured; leave blank to keep current secret') : translate('RAZOR SECRET') }}" autocomplete="new-password">
        </div>
    </div>
    <div class="form-group mb-0 text-right">
        <button type="submit" class="btn btn-sm btn-primary">{{ translate('Save') }}</button>
    </div>
</form>
