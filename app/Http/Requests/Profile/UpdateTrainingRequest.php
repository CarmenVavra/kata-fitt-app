<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\ValidatesFitnessProfile;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrainingRequest extends FormRequest
{
    use ValidatesFitnessProfile;

    /**
     * @var string
     */
    protected $errorBag = 'training';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->fitnessRules();
    }
}
