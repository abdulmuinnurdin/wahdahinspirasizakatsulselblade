<?php

namespace Database\Factories\PaymentMethod;

use App\Models\PaymentMethod\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'group' => PaymentMethod::GROUP_BANK_TRANSFER,
            'name' => fake()->unique()->company(),
            'is_active' => true,
        ];
    }

    public function cash(): static
    {
        return $this->state(['group' => PaymentMethod::GROUP_CASH, 'name' => PaymentMethod::CASH_NAME]);
    }

    public function ewallet(): static
    {
        return $this->state(['group' => PaymentMethod::GROUP_EWALLET_QRIS]);
    }
}
