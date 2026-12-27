@php($account = $account ?? null)
<div class="form-grid">
    @foreach (['fName' => 'First name', 'lName' => 'Last name', 'father' => 'Father', 'mother' => 'Mother'] as $field => $label)
        <x-ui.field :name="$field" :label="$label" :value="$account?->$field" :maxlength="$account ? 15 : 10" />
    @endforeach
    <div class="field-wide"><x-ui.field name="address" label="Address" :value="$account?->address" :maxlength="100" minlength="3" /></div>
    <x-ui.field name="phone" label="Phone" type="tel" :value="$account?->phone" :maxlength="8" inputmode="numeric" pattern="[0-9]{8}" />
    <x-ui.field name="birthdate" label="Birthdate" type="date" :value="$account?->birthdate" />
    <x-ui.field name="email" label="Email" type="email" :value="$account?->email" :maxlength="255" />
    @unless ($account)
        <x-ui.field name="password" label="Password" type="password" autocomplete="new-password" minlength="8" hint="Use at least 8 characters." />
    @endunless
    <x-ui.select name="genderID" label="Gender" :options="$genders->pluck('genderName', 'genderID')" :value="$account?->genderID" />
    <x-ui.select name="nationalityID" label="Nationality" :options="$nationalities->pluck('nationalityName', 'nationalityID')" :value="$account?->nationalityID" />
</div>
