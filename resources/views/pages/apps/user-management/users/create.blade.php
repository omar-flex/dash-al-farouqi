@if(isset($user))
    <form action="{{ route('user-management.users.update', $user) }}" id="UserForm" method="POST"
          enctype="multipart/form-data">
        @method('PUT')
        <input type="hidden" name="id" value="{{ $user->id }}">
        @else
            <form action="{{ route('user-management.users.store') }}" method="POST" id="UserForm"
                  enctype="multipart/form-data">
                @endif
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Full Name') }}</label>
                        <input type="text" name="name" class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Full Name') }}" @isset($user) value="{{ $user->name }}" @endisset>
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Email') }}</label>
                        <input type="text" name="email" class="form-control form-control-solid-bg mb-2"
                               placeholder="example@domain.com" autocomplete="off"
                               @isset($user) value="{{ $user->email }}" @endisset>
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2"> @if( !isset($user))
                                {{ __('Password') }}
                            @else
                                {{ __('Change Password') }}
                            @endif</label>
                        <input type="password" name="password" class="form-control form-control-solid-bg mb-2"
                               placeholder="************" autocomplete="off">
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Role') }}</label>
                        <select id="select2_role" class="form-select form-select-solid" name="role_id"
                                data-placeholder="{{ __('Select a Role') }}">
                            <option></option>
                            @foreach($roles as $role)
                                <option value="{{$role->id}}" class="text-capitalize"
                                        @if(isset($user) && $user->hasRole($role->name)) selected @endif> {{$role->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-12 mt-5 form-group">
                    <input type="submit" class="btn btn-light-success btn-sm float-end" value="{{ __('Submit') }}"
                           id="btn-submit">
                </div>

                </div>
            </form>
    </form>

    <script>
        KTImageInput.createInstances();
        $('#select2_role').select2({
            dropdownParent: $('#modal'),
        });
    </script>
