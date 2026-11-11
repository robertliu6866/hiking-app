<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PersonalProfile
{
    public const FIELDS = ['name', 'email', 'telephone', 'phone', 'address_city', 'address_district', 'address_line', 'nationality', 'document_type', 'identity_number', 'gender', 'birth_date', 'emergency_contact_name', 'emergency_contact_phone'];

    public static function normalize(array $data): array
    {
        foreach (self::FIELDS as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = mb_strtolower($data['email']);
        }
        if (isset($data['phone']) && is_string($data['phone'])) {
            $data['phone'] = preg_replace('/^\+8860?/', '0', preg_replace('/[\s()-]+/', '', $data['phone']));
        }
        if (isset($data['identity_number']) && is_string($data['identity_number'])) {
            $data['identity_number'] = strtoupper($data['identity_number']);
        }

        return $data;
    }

    public static function rules(User $user, array $data, bool $required = true): array
    {
        $presence = $required ? 'required' : 'nullable';
        $cities = config('taiwan-addresses');
        $city = is_string($data['address_city'] ?? null) ? $data['address_city'] : '';
        $districts = $cities[$city] ?? [];
        $identityPattern = match ($data['document_type'] ?? $user->document_type ?? 'national_id') {
            'national_id' => '/^[A-Z][12][0-9]{8}$/',
            'resident_permit' => '/^[A-Z](?:[A-Z]|[89])[0-9]{8}$/',
            default => '/^[A-Z0-9]{4,32}$/',
        };

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'telephone' => [$presence, 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s()#-]{5,29}$/'],
            'phone' => [$presence, 'string', 'regex:/^09[0-9]{8}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'address_city' => [$presence, 'string', Rule::in(array_keys($cities))],
            'address_district' => [$presence, 'string', Rule::in($districts)],
            'address_line' => [$presence, 'string', 'max:200'],
            'nationality' => [$presence, 'string', Rule::in(['中華民國', '外國籍'])],
            'document_type' => [$presence, Rule::in(['national_id', 'passport', 'resident_permit'])],
            'identity_number' => [$presence, 'string', 'regex:'.$identityPattern],
            'gender' => [$presence, Rule::in(['男', '女', '其他'])],
            'birth_date' => [$presence, 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subYears(120)->toDateString()],
            'emergency_contact_name' => [$presence, 'string', 'max:100'],
            'emergency_contact_phone' => [$presence, 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s()#-]{5,29}$/'],
        ];
    }

    public static function attributes(array $data): array
    {
        $attributes = array_intersect_key($data, array_flip(self::FIELDS));
        if (filled($attributes['address_city'] ?? null) && filled($attributes['address_district'] ?? null) && filled($attributes['address_line'] ?? null)) {
            $attributes['address'] = $attributes['address_city'].$attributes['address_district'].$attributes['address_line'];
        }
        if (filled($attributes['birth_date'] ?? null)) {
            $attributes['age'] = Carbon::parse($attributes['birth_date'])->age;
        }

        return $attributes;
    }

    public static function complete(User $user): bool
    {
        foreach (self::FIELDS as $field) {
            if (blank($user->getAttribute($field))) {
                return false;
            }
        }

        return true;
    }

    public static function addressValues(User $user): array
    {
        if ($user->address_city) {
            return [$user->address_city, $user->address_district ?? '', $user->address_line ?? ''];
        }
        $address = (string) $user->address;
        $normalized = str_replace('台', '臺', $address);
        foreach (config('taiwan-addresses') as $city => $districts) {
            if (str_starts_with($normalized, $city)) {
                $rest = mb_substr($address, mb_strlen($city));
                foreach ($districts as $district) {
                    if (str_starts_with($rest, $district)) {
                        return [$city, $district, mb_substr($rest, mb_strlen($district))];
                    }
                }

                return [$city, '', $rest];
            }
        }

        return ['', '', $address];
    }

    public static function labels(): array
    {
        return ['name' => '姓名', 'email' => 'Email', 'telephone' => '電話', 'phone' => '手機',
            'address_city' => '縣市', 'address_district' => '鄉鎮市區', 'address_line' => '聯絡地址',
            'nationality' => '國籍', 'document_type' => '證件類型', 'identity_number' => '證件號碼',
            'gender' => '性別', 'birth_date' => '生日', 'emergency_contact_name' => '緊急聯絡人', 'emergency_contact_phone' => '緊急聯絡電話'];
    }
}
