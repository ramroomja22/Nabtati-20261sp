<?php

namespace App\Services\Manager;

use App\Models\Nursery;

class NurserySettingsService
{
    public function details(Nursery $nursery): Nursery
    {
        return $nursery->loadCount(['products', 'categories']);
    }

    public function updateInfo(Nursery $nursery, array $data): Nursery
    {
        $nursery->update($data);

        return $this->details($nursery->fresh());
    }

    public function updateSettings(Nursery $nursery, array $data): Nursery
    {
        $nursery->update($data);

        return $this->details($nursery->fresh());
    }
}
