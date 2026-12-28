<dl class="row profile-data">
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
    <form method="POST" action="{{ route($kind.'.reactivate', $account) }}" class="scope-box">
        @csrf
        <h2 class="h5">Reactivate account</h2>
        <p>Set a new password. Review class or teaching assignments separately.</p>
        <div class="form-grid">
            <x-ui.field name="password" label="New password" type="password" autocomplete="new-password" :maxlength="72" minlength="12" />
            <x-ui.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" :maxlength="72" minlength="12" />
        </div>
        <div class="form-check my-3">
            <input class="form-check-input" id="confirm-reactivation" type="checkbox" name="confirm_reactivation" value="1" required>
            <label class="form-check-label" for="confirm-reactivation">Confirm account reactivation</label>
        </div>
        <button class="btn btn-primary" type="submit">Reactivate account</button>
    </form>
@else
    <div class="page-actions">
        <a class="btn btn-primary" href="{{ route($kind.'.edit', $account) }}">Edit profile</a>
        <form method="POST" action="{{ route($kind.'.archive', $account) }}" data-confirm="Archive this account? The account will lose access and academic history will be retained.">
            @csrf
            <button class="btn btn-outline-danger" type="submit">Archive account</button>
        </form>
    </div>
@endif
