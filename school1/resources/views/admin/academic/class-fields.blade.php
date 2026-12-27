@foreach (['languageID' => ['Language', $languages], 'sectionID' => ['Section', $sections], 'certificateDepartmentID' => ['Curriculum', $programs]] as $field => [$label, $options])
    <div class="col-md-4">
        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
        <select class="form-select" name="{{ $field }}" id="{{ $field }}" required>
            <option value="">Select {{ strtolower($label) }}</option>
            @foreach ($options as $id => $name)
                <option value="{{ $id }}" @selected(old($field, $classe?->$field) == $id)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
@endforeach
<div class="col-md-6">
    <label class="form-label" for="roomNbr">Room</label>
    <input class="form-control" id="roomNbr" name="roomNbr" value="{{ old('roomNbr', $classe?->roomNbr) }}" maxlength="15" required>
</div>
<div class="col-md-6">
    <label class="form-label" for="maxNbrStud">Capacity</label>
    <input class="form-control" id="maxNbrStud" name="maxNbrStud" type="number" min="1" max="32767" value="{{ old('maxNbrStud', $classe?->maxNbrStud) }}" required>
</div>
