<?php

namespace App\Livewire\Concerns;

use App\Support\PersonalProfile;

trait HasPersonalDetails
{
    public string $telephone = '';

    public string $address_city = '';

    public string $address_district = '';

    public string $address_line = '';

    public string $nationality = '中華民國';

    public string $document_type = 'national_id';

    public string $identity_number = '';

    public string $birth_date = '';

    protected function loadPersonalDetails(): void
    {
        abort_unless(auth()->id() === $this->user->id, 403);
        foreach (['telephone', 'identity_number'] as $field) {
            $this->$field = $this->user->$field ?? '';
        }
        [$this->address_city, $this->address_district, $this->address_line] = PersonalProfile::addressValues($this->user);
        $this->nationality = $this->user->nationality ?? '中華民國';
        $this->document_type = $this->user->document_type ?? 'national_id';
        $this->birth_date = $this->user->birth_date?->format('Y-m-d') ?? '';
    }

    public function updatedAddressCity(): void
    {
        $this->address_district = '';
        $this->resetValidation(['address_city', 'address_district']);
    }

    protected function preparePersonalDetails(): void
    {
        abort_unless(auth()->id() === $this->user->id, 403);
        $this->fill(PersonalProfile::normalize($this->only(PersonalProfile::FIELDS)));
    }

    protected function validationAttributes(): array
    {
        return PersonalProfile::labels();
    }

    protected function messages(): array
    {
        return ['required' => '請填寫:attribute。', 'email' => '請填寫有效的 Email。',
            'unique' => ':attribute已被其他會員使用。', 'in' => '請選擇有效的:attribute。',
            'max' => ':attribute不可超過 :max 個字。', 'regex' => '請確認:attribute格式。',
            'date_format' => '生日請使用 YYYY-MM-DD 格式。', 'before_or_equal' => '生日不可晚於今天。',
            'after_or_equal' => '請確認生日年份。'];
    }
}
