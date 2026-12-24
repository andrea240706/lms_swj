<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Rombel;
use App\Models\Subject;
use App\Models\User;

trait ResolvesLmsEntities
{
    protected function userIdByName(?string $name): ?int
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return User::query()->where('name', $name)->value('id');
    }

    protected function departmentIdByCode(?string $code): ?int
    {
        if ($code === null || trim($code) === '' || $code === 'Umum') {
            return null;
        }

        return Department::query()->where('code', $code)->value('id');
    }

    protected function gradeLevelFrom(?string $value): string
    {
        $text = strtoupper((string) $value);

        if (str_contains($text, 'XII')) {
            return '12';
        }

        if (str_contains($text, 'XI')) {
            return '11';
        }

        if (preg_match('/\bX\b/', $text)) {
            return '10';
        }

        if (preg_match('/\b(10|11|12)\b/', $text, $matches)) {
            return $matches[1];
        }

        return '10';
    }

    protected function targetGradeFrom(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if (stripos($value, 'semua') !== false) {
            return 'all';
        }

        return $this->gradeLevelFrom($value);
    }

    protected function activeAcademicYearId(): ?int
    {
        return AcademicYear::query()->where('is_active', true)->value('id')
            ?? AcademicYear::query()->orderByDesc('year')->value('id');
    }

    protected function subjectByName(?string $name): ?Subject
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return Subject::query()->where('name', $name)->first();
    }

    protected function rombelByName(?string $name, ?int $academicYearId = null): ?Rombel
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return Rombel::query()
            ->where('name', $name)
            ->when($academicYearId !== null, fn ($query) => $query->where('academic_year_id', $academicYearId))
            ->first();
    }
}
