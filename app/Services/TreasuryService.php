<?php

namespace App\Services;

use App\Models\Community;
use App\Models\LedgerAccount;
use App\Models\LedgerJournal;
use App\Models\MemberIdentity;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class TreasuryService
{
    public function __construct(private readonly LedgerService $ledger) {}

    public function owner(User $user): bool
    {
        return $user->is_active && $user->hasVerifiedEmail() && $user->id === (int) config('finance.owner_user_id');
    }

    public function canCollect(User $user, ?Community $community): bool
    {
        if ($community === null) {
            return $this->owner($user);
        }
        $member = $community->membershipOf($user);

        return $user->is_active && $community->user_id === $user->id && $member?->isActive() === true && $member->role->value === 'creator';
    }

    /** @return array{version:int,configured:bool,bank_name:?string,account_number:?string,account_name:?string} */
    public function bank(?int $version = null): array
    {
        $row = $version === 0 ? null : DB::table('central_bank_accounts')->when($version !== null, fn ($q) => $q->where('id', $version))->latest('id')->first();
        abort_if($version !== null && $version > 0 && $row === null, 409, 'Rekening tidak dikenali. Muat ulang petunjuk top up.');
        $details = $row === null ? ['bank_name' => config('finance.platform_bank_name'), 'account_number' => config('finance.platform_account_number'), 'account_name' => config('finance.platform_account_name')] : json_decode(Crypt::decryptString($row->details), true, flags: JSON_THROW_ON_ERROR);

        return [...$details, 'version' => (int) ($row->id ?? 0), 'configured' => filled($details['bank_name']) && filled($details['account_number']) && filled($details['account_name'])];
    }

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function changeBank(User $actor, array $input): array
    {
        abort_unless($this->owner($actor), 403);

        return DB::transaction(function () use ($actor, $input): array {
            $this->ledger->lockOperation('central-bank-account');
            $current = $this->bank();
            $details = array_intersect_key($input, array_flip(['bank_name', 'account_number', 'account_name']));
            abort_if((int) $input['expected_version'] !== $current['version'], 409, 'Rekening pusat berubah. Muat ulang sebelum menyimpan.');
            app(MoneyMovementService::class)->verifyPin($actor, $input['pin']);
            $version = DB::table('central_bank_accounts')->insertGetId(['updated_by' => $actor->id, 'details' => Crypt::encryptString(json_encode($details, JSON_THROW_ON_ERROR)), 'created_at' => now()]);
            activity('finance')->causedBy($actor)->event('central_bank_changed')->withProperties(['previous_version' => $current['version'], 'version' => $version])->log('central_bank_changed');

            return $this->bank($version);
        }, 3);
    }

    public function circulation(?Community $community): int
    {
        $accounts = LedgerAccount::query()->where('kind', 'identity');
        if ($community !== null) {
            $accounts->whereIn('member_identity_id', DB::table('community_members')->select('member_identity_id')->where('community_id', $community->id)->where('status', 'active')->whereNull('merged_into_member_id'));
        }

        return (int) $accounts->sum('balance');
    }

    public function collect(User $actor, ?Community $community, int $amount, string $key, #[\SensitiveParameter] string $pin): LedgerJournal
    {
        return DB::transaction(function () use ($actor, $community, $amount, $key, $pin): LedgerJournal {
            if ($community !== null) {
                $community = Community::query()->lockForUpdate()->findOrFail($community->id);
            }
            abort_unless($this->canCollect($actor, $community), 403);
            app(MoneyMovementService::class)->verifyPin($actor, $pin);
            $source = $community === null ? $this->ledger->platformAccount() : $this->ledger->communityAccount($community);

            return $this->ledger->transfer($actor, 'income:'.$key, 'income_withdrawal', $source, $this->ledger->walletAccount(MemberIdentity::forUser($actor)), $amount, $community, ['reference' => $key]);
        }, 3);
    }
}
