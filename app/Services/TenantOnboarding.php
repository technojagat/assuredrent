<?php

namespace App\Services;

use App\Models\User;

class TenantOnboarding
{
    public function status(int $userId): array
    {
        /** @var User $user */
        $user = User::with(['tenantProfile','tenantReferences','tenantDocuments'])->find($userId);
        if (!$user) return ['step1'=>false,'step2'=>false,'step3'=>false,'step4'=>false,'completed'=>false,'stepsDone'=>0,'total'=>4];

        $p = $user->tenantProfile;
        $step1 = false;
        if ($p) {
            $req = [
                'living_house_no','living_street','living_postal_code',
                'living_country_id','living_province_id','living_city_id','living_from',
            ];
            // add/update by tanmay das 15-09-26: landlord details are only required from tenants who rent.
            // A "No" answer needs the Canada-residency duration instead. NULL (profile saved before the
            // question existed) keeps the old rule, so existing complete profiles stay complete.
            if ($p->lives_in_rented_property === false) {
                $req[] = 'canada_residency_duration';
            } else {
                $req = array_merge($req, [
                    'current_landlord_name','current_landlord_house_no','current_landlord_street',
                    'current_landlord_postal_code','current_landlord_country_id','current_landlord_province_id','current_landlord_city_id'
                ]);
            }
            $step1 = collect($req)->every(fn($f)=>!empty($p->{$f}));
        }

        $step2 = $user->tenantReferences->count() >= 1;

        $have = fn($cat,$slot=null)=>$user->tenantDocuments->firstWhere(
            fn($d)=>$d->category===$cat && (($slot===null && $d->slot===null) || $d->slot===$slot)
        );
        $step3 = $have('ID_PROOF',1) && $have('ID_PROOF',2)
              && collect([1,2,3])->every(fn($n)=>$have('PAY_SLIP',$n))
              && collect([1,2,3])->every(fn($n)=>$have('BANK_STATEMENT',$n));

        // add/update by tanmay das 25-09-26: step 4 -- Credit Score (the credit report moved here from step 3)
        $step4 = ($have('CREDIT_REPORT',null) || $have('CREDIT_REPORT',1))
              && $p && $p->credit_score !== null && filled($p->credit_score_provider);

        $stepsDone = collect([$step1,$step2,$step3,$step4])->filter()->count();

        return [
            'step1'=>$step1,'step2'=>$step2,'step3'=>$step3,'step4'=>$step4,
            'completed'=>($stepsDone===4),'stepsDone'=>$stepsDone,'total'=>4,
        ];
    }

    public function percent(int $userId): int
    {
        $s = $this->status($userId);
        return (int) round(($s['stepsDone']/$s['total'])*100);
    }

    public function nextStepRoute(int $userId): string
    {
        $s = $this->status($userId);
        if (!$s['step1']) return route('tenant.app.step1');
        if (!$s['step2']) return route('tenant.app.step2');
        if (!$s['step3']) return route('tenant.app.step3');
        if (!$s['step4']) return route('tenant.app.step4');
        return route('tenant.app.show');
    }
}
