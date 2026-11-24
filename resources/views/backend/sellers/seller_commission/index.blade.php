@extends('backend.layouts.app')

@section('content')

    <div class="row">
        <div class="col-lg-12">
            <div class="alert {{ app(\App\Services\CommissionResolverService::class)->isProductWiseMode() ? 'alert-warning' : 'alert-success' }}">
                {{ translate('Active mode') }}:
                <strong id="active-commission-mode">
                    {{ app(\App\Services\CommissionResolverService::class)->isProductWiseMode() ? translate('Product-Wise') : translate('Category/Seller Additive') }}
                </strong>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0 h6 text-center">{{translate('Global Commission System Activation')}}</h3>
                </div>
                <div class="card-body text-center">
                    <label class="aiz-switch aiz-switch-success mb-0">
                        <input type="checkbox" onchange="updateSettings(this, 'vendor_commission_activation')" <?php if(get_setting('vendor_commission_activation') == 1) echo "checked";?>>
                        <span class="slider round"></span>
                    </label>
                    <p class="text-muted mt-3 fs-12">
                        {{ translate('When Enabled (ON): Category & Seller Additive Commission calculates automatically. Products are unblocked for immediate approval & publishing.') }}
                        <br>
                        {{ translate('When Disabled (OFF): Enforces Manual Product-Wise Commission mode where every product requires manual commission assignment before approval.') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 h6">{{translate('Commission Operating Rules')}}</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group">
                        <li class="list-group-item text-muted">
                            <strong>1. {{ translate('Category & Seller Additive Mode (Active when Global Switch is ON)') }}:</strong>
                            {{ translate('One nearest category rate is added to the source seller profile. Approval stays open. If both rates are zero, a saved product rate is used, then this fallback percentage. If all three are empty the line is flagged unconfigured and the platform fee is zero.') }}
                        </li>
                        <li class="list-group-item text-muted">
                            <strong>2. {{ translate('Product-Wise Mode (Active when Switch is OFF or Product-Wise selected)') }}:</strong>
                            {{ translate('Every product remains blocked with "Commission Required" until configured individually.') }}
                        </li>
                        <li class="list-group-item text-muted">
                            3. {{ translate('Manage Category Tree Commissions:') }} <a href="{{ route('categories.index') }}">{{ translate('Categories') }}</a>
                            &nbsp;|&nbsp;
                            {{ translate('Manage Seller Profile Rates:') }} <a href="{{ route('sellers.index') }}">{{ translate('Sellers') }}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0 h6 text-center">{{translate('Commission Strategy & Type')}}</h3>
                </div>
                <form class="form-horizontal" action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="types[]" value="seller_commission_type">
                    <div class="card-body">
                        @if(in_array(get_setting('seller_commission_type'), ['seller_based', 'fixed_rate']))
                            <div class="alert alert-warning">
                                {{ translate('The saved strategy is retired. Category plus seller is the operating rule until you save one of the two choices below. The fixed percentage remains only a fallback.') }}
                            </div>
                        @endif
                        <div class="radio mar-btm">
                            <input id="category_based_commission" class="magic-radio" type="radio" name="seller_commission_type" value="category_based" @if(get_setting('seller_commission_type') == 'category_based' || get_setting('seller_commission_type') == null || in_array(get_setting('seller_commission_type'), ['seller_based', 'fixed_rate'])) checked @endif>
                            <label for="category_based_commission" class="fs-13"><strong>{{translate('Category & Seller Profile Additive Commission')}}</strong> - {{translate('Nearest category rate, plus the source seller profile. Amounts are added.')}}</label>
                        </div>
                        <div class="radio mar-btm">
                            <input id="product_based_commission" class="magic-radio" type="radio" name="seller_commission_type" value="product_based" @if(get_setting('seller_commission_type') == 'product_based') checked @endif>
                            <label for="product_based_commission" class="fs-13"><strong>{{translate('Product-Wise Manual Commission')}}</strong> - {{translate('Requires per-product percentage or flat commission before publishing')}}</label>
                        </div>
                        <div class="form-group mb-0 text-right">
                            <button type="submit" class="btn btn-sm btn-primary">{{translate('Save Strategy')}}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 h6">{{translate('Fallback Commission Percentage')}}</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted fs-12">{{ translate('Used only when category rate and source-seller rate are both zero, and the product has no saved rate. A zero value leaves the line unconfigured instead of inventing a fee.') }}</p>
                    <form class="form-horizontal" action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group row">
                            <label class="col-md-4 col-from-label">{{translate('Fallback Percentage')}}</label>
                            <div class="col-md-8">
                                <input type="hidden" name="types[]" value="vendor_commission">
                                <div class="input-group">
                                    <input type="number" lang="en" min="0" max="100" step="0.01" value="{{ get_setting('vendor_commission') }}" placeholder="{{translate('Fallback Percentage')}}" name="vendor_commission" class="form-control">
                                    <div class="input-group-append">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-0 text-right">
                            <button type="submit" class="btn btn-sm btn-primary">{{translate('Save')}}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
              <div class="card-header">
                  <h5 class="mb-0 h6">{{translate('Withdraw Seller Amount')}}</h5>
              </div>
              <div class="card-body">
                  <form class="form-horizontal" action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
                  	@csrf
                    <div class="form-group row">
                        <label class="col-md-4 col-from-label">{{translate('Minimum Seller Amount Withdraw')}}</label>
                        <div class="col-md-8">
                            <input type="hidden" name="types[]" value="minimum_seller_amount_withdraw">
                            <div class="input-group">
                                <input type="number" lang="en" min="0" step="0.01" value="{{ get_setting('minimum_seller_amount_withdraw') }}" placeholder="{{translate('Minimum Seller Amount Withdraw')}}" name="minimum_seller_amount_withdraw" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0 text-right">
                        <button type="submit" class="btn btn-sm btn-primary">{{translate('Save')}}</button>
                    </div>
                  </form>
              </div>
            </div>
        </div>

    </div>

@endsection

@section('script')
    <script type="text/javascript">
        function updateSettings(el, type){

            if('{{env('DEMO_MODE')}}' == 'On'){
                AIZ.plugins.notify('info', '{{ translate('Data can not change in demo mode.') }}');
                return;
            }

            if($(el).is(':checked')){
                var value = 1;
            }
            else{
                var value = 0;
            }

            $.post('{{ route('business_settings.update.activation') }}', {_token:'{{ csrf_token() }}', type:type, value:value}, function(data){
                if(data == 1){
                    AIZ.plugins.notify('success', '{{ translate('Settings updated successfully') }}');
                }
                else{
                    AIZ.plugins.notify('danger', 'Something went wrong');
                }
            });
        }
    </script>
@endsection
