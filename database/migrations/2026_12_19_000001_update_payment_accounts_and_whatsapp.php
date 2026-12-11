<?php

use App\Models\BankAccount;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The store's real payment accounts and WhatsApp number.
 *
 *   Bank transfer: Faysal Bank, then Meezan Bank (account holder HAFIZ MUHAMMAD AHMAD)
 *   JazzCash and Easypaisa: 0326-1146326
 *   WhatsApp: +923261167111
 *
 * Every earlier payment account is switched OFF, not deleted or edited, so past orders keep showing the account they paid to and any of
 * them can be switched back on in Admin -> Payment accounts. A store that has no payment accounts yet (a fresh install) is left alone:
 * add them in Admin. Wallet account titles are kept as they were (the wallet owner's name was not supplied).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bank_accounts') || BankAccount::count() === 0) {
            return;
        }

        $walletTitle = fn (string $type) => BankAccount::where('type', $type)->orderBy('id')->value('account_name') ?: 'Lax Jewellers';

        $accounts = [
            ['type' => 'bank', 'bank_name' => 'Faysal Bank', 'account_name' => 'HAFIZ MUHAMMAD AHMAD', 'account_number' => '3667786000005161', 'iban' => 'PK21FAYS3667786000005161', 'sort_order' => 0],
            ['type' => 'bank', 'bank_name' => 'Meezan Bank', 'account_name' => 'HAFIZ MUHAMMAD AHMAD', 'account_number' => '04030107697048', 'iban' => 'PK10MEZN0004030107697048', 'sort_order' => 1],
            ['type' => 'jazzcash', 'bank_name' => 'JazzCash', 'account_name' => $walletTitle('jazzcash'), 'account_number' => '0326-1146326', 'iban' => null, 'sort_order' => 2],
            ['type' => 'easypaisa', 'bank_name' => 'Easypaisa', 'account_name' => $walletTitle('easypaisa'), 'account_number' => '0326-1146326', 'iban' => null, 'sort_order' => 3],
        ];

        $keep = [];
        foreach ($accounts as $fields) {
            $account = BankAccount::where('type', $fields['type'])->where('account_number', $fields['account_number'])->first();
            if ($account) {
                $account->forceFill($fields + ['is_active' => true])->save();
            } else {
                $account = BankAccount::create($fields + ['is_active' => true]);
            }
            $keep[] = $account->id;
        }
        BankAccount::whereNotIn('id', $keep)->update(['is_active' => false]);

        if (trim((string) Setting::get('whatsapp_number')) === '') {
            Setting::set('whatsapp_number', '+923261167111');
        }
    }

    public function down(): void
    {
        // Nothing is removed. Switch accounts on or off in Admin -> Payment accounts.
    }
};