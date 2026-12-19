<?php

namespace App\Services\Manager;

use App\Models\Nursery;

/**
 * Use Case: Manage Nursery Service Settings
 */
class NurserySettingsService
{
    public function details(Nursery $nursery): Nursery
    {
        return $nursery->loadCount(['products', 'categories']);
    }

    /** البيانات الأساسية: الاسم، العنوان، الموقع، الهاتف */
    public function updateInfo(Nursery $nursery, array $data): Nursery
    {
        $nursery->update($data);

        return $this->details($nursery->fresh());
    }

    /** حالة المتجر، التوصيل ورسومه، خدمة الترتيب ورسومها، المحفظة */
    public function updateSettings(Nursery $nursery, array $data): Nursery
    {
        $nursery->update($data);

        return $this->details($nursery->fresh());
    }
}
