<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAcademicYearRequest;
use App\Http\Requests\Admin\UpdateAcademicYearRequest;
use App\Models\AcademicYear;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearController extends Controller
{
    public function store(StoreAcademicYearRequest $request): RedirectResponse
    {
        $data = $this->payload($request);
        $data['is_active'] = $this->isActive($request);

        DB::transaction(function () use ($data): void {
            if ($data['is_active']) {
                AcademicYear::query()->update(['is_active' => false]);
            }

            AcademicYear::create($data);
        });

        notify()->success()->title('Berhasil')->message('Tahun ajaran berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $data = $this->payload($request);
        $data['is_active'] = $this->isActive($request);

        DB::transaction(function () use ($data, $academicYear): void {
            if ($data['is_active']) {
                AcademicYear::query()->whereKeyNot($academicYear->id)->update(['is_active' => false]);
            }

            $academicYear->update($data);
        });

        notify()->success()->title('Berhasil')->message('Tahun ajaran berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->delete();

        notify()->success()->title('Berhasil')->message('Tahun ajaran berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FormRequest $request): array
    {
        $data = $request->validated();

        $year = $data['year'] ?? $data['tahun'] ?? null;

        if ($year === null || trim($year) === '') {
            throw ValidationException::withMessages([
                'tahun' => 'Tahun ajaran wajib diisi.',
            ]);
        }

        return [
            'year' => $year,
            'semester' => $data['semester'],
            'start_date' => $this->parseDate($data['start_date'] ?? $data['mulai'] ?? null),
            'end_date' => $this->parseDate($data['end_date'] ?? $data['selesai'] ?? null),
            'effective_days' => $data['effective_days'] ?? $data['totalHariEfektif'] ?? 108,
        ];
    }

    private function isActive(FormRequest $request): bool
    {
        if ($request->has('is_active')) {
            return $request->boolean('is_active');
        }

        return $request->input('status') === 'Aktif';
    }

    private function parseDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $months = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];

        if (preg_match('/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/', $value, $matches)) {
            $month = $months[strtolower($matches[2])] ?? null;

            if ($month !== null) {
                return Carbon::create((int) $matches[3], $month, (int) $matches[1])->toDateString();
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
