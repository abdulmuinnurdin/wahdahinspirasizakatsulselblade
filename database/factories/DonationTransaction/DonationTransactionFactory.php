<?php

namespace Database\Factories\DonationTransaction;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationTransaction>
 */
class DonationTransactionFactory extends Factory
{
    protected $model = DonationTransaction::class;

    public function definition(): array
    {
        return [
            'transaction_number' => 'TRX-'.now()->format('Ym').'-'.fake()->unique()->numerify('######'),
            'source' => DonationTransaction::SOURCE_PROGRAM,
            'organization_unit_id' => OrganizationUnit::factory(),
            'donatur_id' => Donatur::factory(),
            'donatur_category_id' => DonaturCategory::factory(),
            'campaign_id' => null,
            // Tunai unik per (group, name): pakai baris yang sama untuk semua transaksi.
            'payment_method_id' => fn () => PaymentMethod::query()->firstOrCreate(
                ['group' => PaymentMethod::GROUP_CASH, 'name' => PaymentMethod::CASH_NAME],
                ['is_active' => true],
            )->id,
            'receiving_account_id' => null,
            'amount' => 100000,
            'received_date' => now()->toDateString(),
            'recorded_by' => User::factory(),
            'is_anonymous' => false,
            'status' => DonationTransaction::STATUS_SUCCESS,
        ];
    }
}
