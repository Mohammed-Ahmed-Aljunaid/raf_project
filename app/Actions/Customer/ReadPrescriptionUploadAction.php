<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use Illuminate\Http\UploadedFile;

/**
 * Upload a prescription for the reader service.
 */
class ReadPrescriptionUploadAction
{
    /**
     * Execute the action.
     *
     * @return string The path to the stored file.
     */
    public function execute(UploadedFile $file): string
    {
        // Store the file in the temporary prescriptions folder on the public disk.
        $path = $file->store('temporary/prescriptions', 'public');

        return $path;
    }
}
