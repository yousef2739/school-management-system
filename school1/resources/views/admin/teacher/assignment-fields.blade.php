<div class="form-grid scope-box" data-assignment-row>
    <div class="field">
        <label for="assignment-class-{{ $index }}" data-label-for="class">Class</label>
        <select class="form-select" id="assignment-class-{{ $index }}" name="classeID[]" data-assignment-field="class" required>
            <option value="">Choose a class</option>
            @foreach ($classes as $classe)<option value="{{ $classe->getKey() }}" @selected($classId == $classe->getKey())>{{ $classe->roomNbr }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="assignment-subject-{{ $index }}" data-label-for="subject">Subject</label>
        <select class="form-select" id="assignment-subject-{{ $index }}" name="subjectID[]" data-assignment-field="subject" required>
            <option value="">Choose a subject</option>
            @foreach ($subjects as $subject)<option value="{{ $subject->getKey() }}" @selected($subjectId == $subject->getKey())>{{ $subject->subjectName }}</option>@endforeach
        </select>
    </div>
    <div class="field-wide"><button type="button" class="btn btn-outline-danger btn-sm" data-remove-assignment @disabled($index === 0)>Remove assignment row</button></div>
</div>
