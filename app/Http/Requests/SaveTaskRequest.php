<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class SaveTaskRequest extends BaseFormRequest
{
    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : $this->request->all();
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        return [
            'title' => [$creating ? 'required' : 'required_without:completed', 'string', 'min:1', 'max:160'],
            'completed' => [$creating ? 'sometimes' : 'required_without:title', 'boolean:strict'],
        ];
    }
}
