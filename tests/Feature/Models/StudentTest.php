<?php

use App\Models\Campaign;
use App\Models\Student;

it('generates a unique 6-character code without look-alike characters', function () {
    $students = Student::factory()->count(50)->for(Campaign::factory())->create();

    expect($students->pluck('code')->unique())->toHaveCount(50);

    $students->each(fn (Student $student) => expect($student->code)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/'));
});
