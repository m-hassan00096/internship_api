<?php

namespace Tests\Feature;

use App\Http\Requests\V1\Admin\StoreAdminStaffRequest;
use App\Http\Requests\V1\Admin\UpdateAdminStaffRequest;
use App\Http\Requests\V1\Auth\ClientRegisterRequest;
use App\Http\Requests\V1\Client\ChangeClientPasswordRequest;
use App\Http\Requests\V1\ResetPassword\ResetPasswordRequest;
use App\Http\Requests\V1\Vendor\SetPasswordRequest;
use App\Http\Requests\V1\Vendor\StoreVendorTeamMemberRequest;
use App\Http\Requests\V1\Vendor\UpdateVendorTeamMemberRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    public static function newPasswordRequests(): array
    {
        return [
            'client registration' => [ClientRegisterRequest::class, 'password'],
            'vendor activation' => [SetPasswordRequest::class, 'password'],
            'password reset' => [ResetPasswordRequest::class, 'password'],
            'client password change' => [ChangeClientPasswordRequest::class, 'newPassword'],
            'admin staff creation' => [StoreAdminStaffRequest::class, 'password'],
            'admin staff update' => [UpdateAdminStaffRequest::class, 'password'],
            'vendor team member creation' => [StoreVendorTeamMemberRequest::class, 'password'],
            'vendor team member update' => [UpdateVendorTeamMemberRequest::class, 'password'],
        ];
    }

    #[DataProvider('newPasswordRequests')]
    public function test_new_password_rules_are_consistent(string $requestClass, string $field): void
    {
        foreach ([
            'Aa1!abc',
            'password1!',
            'PASSWORD1!',
            'Password!',
            'Password1',
            'Pass1!'.str_repeat('a', 59),
        ] as $invalidPassword) {
            $validator = Validator::make(
                [$field => $invalidPassword, 'passwordConfirmation' => $invalidPassword],
                [$field => (new $requestClass)->rules()[$field]],
            );

            $this->assertTrue($validator->fails(), "Unexpected accepted password in {$requestClass}");
        }

        foreach (['Abc1234!', 'Pass1!'.str_repeat('a', 58)] as $validPassword) {
            $validator = Validator::make(
                [$field => $validPassword, 'passwordConfirmation' => $validPassword],
                [$field => (new $requestClass)->rules()[$field]],
            );

            $this->assertTrue($validator->passes(), "Unexpected rejected password in {$requestClass}");
        }
    }
}
