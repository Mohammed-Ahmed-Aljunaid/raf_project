<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Manage pharmacy insurance network request.
 *
 * This request handles validation and authorization for adding or removing
 * insurance networks that a pharmacy accepts. It ensures that only authenticated
 * pharmacies can modify their accepted insurance networks and validates the
 * input data.
 */
class ManageInsuranceNetworkRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // Only authenticated users with the 'pharmacy' role can manage insurance networks.
        // We check that the user exists and has the pharmacy role.
        // Using Laravel's Spatie roles package via HasRoles trait.
        return $this->user() !== null && $this->user()->hasRole('pharmacy');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /*
             * The insurance_networks field is expected to be a comma-separated string
             * of insurance company names (e.g., "Allianz,Bupa,AXA").
             * We validate it as a string, and optionally we can validate each item
             * against a list of known insurance companies if such a list exists.
             * For flexibility, we accept any string and trim/sanitize in prepareForValidation.
             */
            'insurance_networks' => ['sometimes', 'string', 'max:1000'],
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * This method is called before validation runs. We use it to normalize the input:
     * - Trim whitespace
     * - Convert empty strings to null if desired (but we keep as empty string to mean no networks)
     * - Ensure consistent formatting (e.g., no extra spaces around commas)
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('insurance_networks')) {
            $input = $this->input('insurance_networks');

            // Trim leading/trailing whitespace
            $input = trim($input);

            // Optional: Remove extra spaces around commas for consistency
            // Replace ", " or " ," with "," then ensure single commas.
            $input = preg_replace('/\s*,\s*/', ',', $input);

            // Merge the prepared value back into the request so validation sees it.
            $this->merge(['insurance_networks' => $input]);
        }
    }
}