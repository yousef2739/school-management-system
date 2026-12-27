<dl class="row">
    @foreach ([
        'Status' => ucfirst($account->role === 'archived' ? 'archived' : 'active'),
        'Father' => $account->father, 'Mother' => $account->mother, 'Address' => $account->address,
        'Phone' => $account->phone, 'Email' => $account->email, 'Birthdate' => $account->birthdate,
        'Gender' => $account->gender?->genderName, 'Nationality' => $account->nationality?->nationalityName,
    ] + ($extra ?? []) as $label => $value)
        <dt class="col-sm-3">{{ $label }}</dt>
        <dd class="col-sm-9">{{ $value ?? '—' }}</dd>
    @endforeach
</dl>

@if ($account->role === 'archived')
    <form method="POST" action="{{ route($kind.'.reactivate', $account) }}" class="border rounded p-3">
        @csrf
        <h2 class="h5">Reactivate account</h2>
        <p>Set a new password. Review class or teaching assignments separately.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="reactivate-password" class="form-label">New password</label>
                <input class="form-control" id="reactivate-password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
            </div>
            <div class="col-md-6">
                <label for="reactivate-confirmation" class="form-label">Confirm new password</label>
                <input class="form-control" id="reactivate-confirmation" type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required>
            </div>
        </div>
        <div class="form-check my-3">
            <input class="form-check-input" id="confirm-reactivation" type="checkbox" name="confirm_reactivation" value="1" required>
            <label class="form-check-label" for="confirm-reactivation">Confirm account reactivation</label>
        </div>
        <button class="btn btn-primary" type="submit">Reactivate account</button>
    </form>
@else
    <a class="btn btn-primary" href="{{ route($kind.'.edit', $account) }}">Edit profile</a>
    <form method="POST" action="{{ route($kind.'.archive', $account) }}" class="d-inline-block">
        @csrf
        <button class="btn btn-outline-danger" type="submit">Archive account</button>
    </form>
@endif
