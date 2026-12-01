<?php

namespace App\Services\V1\Vendor;

use App\Enums\RegistrationStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\User;
use App\Models\VendorRegistration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VendorRegistrationService
{
    /**
     * تسجيل طلب انضمام جديد كـ Vendor وتوثيق الحالة الأولية في السجل الزمني
     *
     * @param  array<string, mixed>  $data
     */
    public function submitRegistration(array $data): VendorRegistration
    {
        return DB::transaction(function () use ($data): VendorRegistration {
            $email = $data['email'];
            $phone = $data['phone'];

            $existingActive = VendorRegistration::query()
                ->where(function ($query) use ($email, $phone): void {
                    $query->where('email', $email)
                        ->orWhere('phone', $phone);
                })
                ->whereNotIn('status', [RegistrationStatus::REJECTED->value])
                ->lockForUpdate()
                ->exists();

            if ($existingActive) {
                throw ValidationException::withMessages([
                    'email' => [__('vendor/registration.validation.email_unique')],
                ]);
            }

            $tempNumber = 'TEMP-'.Str::uuid()->toString();

            $registration = VendorRegistration::create([
                'registration_number' => $tempNumber,
                'vendor_name' => $data['vendorName'],
                'business_type_id' => $data['businessTypeId'],
                'contact_name' => $data['contactName'],
                'email' => $email,
                'phone' => $phone,
                'has_whatsapp' => (bool) ($data['hasWhatsapp'] ?? false),
                'status' => RegistrationStatus::NEW,
            ]);

            $year = date('Y');
            $regNumber = "REG-{$year}-".str_pad((string) $registration->id, 4, '0', STR_PAD_LEFT);
            $registration->update(['registration_number' => $regNumber]);

            $registration->histories()->create([
                'status' => RegistrationStatus::NEW,
                'notes' => null,
                'changed_by' => null,
            ]);

            return $registration;
        });
    }

    /**
     * تعيين كلمة المرور وتفعيل الحساب وتسجيل الدخول المباشر
     */
    public function setPasswordAndActivate(string $email, string $token, string $password): User
    {
        return DB::transaction(function () use ($email, $token, $password): User {
            $user = User::query()
                ->where('email', $email)
                ->where('role', UserScope::VENDOR)
                ->lockForUpdate()
                ->first();

            if (! $user || $user->user_active !== UserActive::PENDING_PASSWORD || ! Password::broker()->tokenExists($user, $token)) {
                throw ValidationException::withMessages([
                    'token' => [__('vendor/registration.validation.invalid_token')],
                ]);
            }

            $user->update([
                'password' => $password,
                'user_active' => UserActive::ACTIVE,
            ]);

            Password::broker()->deleteToken($user);

            Auth::guard('web')->login($user);

            setPermissionsTeamId($user->id);

            return $user;
        });
    }
}
