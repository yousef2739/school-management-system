<div class="mb-3">
    <label for="subject-name" class="form-label">Subject name</label>
    <input id="subject-name" name="subjectName" class="form-control" required maxlength="30" value="{{ old('subjectName', $subject?->subjectName) }}">
</div>
<fieldset class="mb-3">
    <legend class="h6">Curricula</legend>
    <input type="hidden" name="programs_shown" value="1">
    @php($selectedPrograms = old('programs_shown') ? old('programs', []) : ($subject?->certificateDepartments->modelKeys() ?? []))
    @foreach ($programs as $program)
        <div class="form-check">
            <input type="checkbox" class="form-check-input" name="programs[]" id="program-{{ $program->certificateDepartmentID }}"
                value="{{ $program->certificateDepartmentID }}" @checked(in_array($program->certificateDepartmentID, $selectedPrograms))>
            <label for="program-{{ $program->certificateDepartmentID }}" class="form-check-label">{{ $program->certificateName }} · {{ $program->departmentName }}</label>
        </div>
    @endforeach
</fieldset>
