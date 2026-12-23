<?php

namespace Database\Factories\ReceivingAccount;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReceivingAccount>
 */
class ReceivingAccountFactory extends Factory
{
    protected $model = ReceivingAccount::class;

    public function definition(): array
    {
        return [
            'payment_method_id' => PaymentMethod::factory(),
            'account_number' => fake()->unique()->numerify('##########'),
            'account_name' => 'LAZNAS Wahdah Inspirasi Zakat',
            'organization_unit_id' => OrganizationUnit::factory(),
            'is_active' => true,
        ];
    }
}
