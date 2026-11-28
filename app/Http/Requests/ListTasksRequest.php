<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class ListTasksRequest extends BaseFormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
            'page' => ['sometimes', 'required', 'integer', 'between:1,1000000'],
        ];
    }
}
