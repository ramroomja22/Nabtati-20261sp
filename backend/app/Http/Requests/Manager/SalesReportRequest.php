<?php

namespace App\Http\Requests\Manager;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class SalesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $to = ['nullable', 'date_format:Y-m-d'];

        if ($this->filled('from')) {
            $to[] = 'after_or_equal:from';
        }

        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => $to,
        ];
    }

    public function periodStart(): CarbonImmutable
    {
        $from = $this->validated('from');

        return $from ? CarbonImmutable::parse($from) : $this->periodEnd()->subDays(29);
    }

    public function periodEnd(): CarbonImmutable
    {
        $to = $this->validated('to');

        return $to ? CarbonImmutable::parse($to) : CarbonImmutable::today();
    }
}
