<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\RepAvailability;
use App\Enums\RuleField;
use App\Enums\RuleOperator;
use App\Enums\RuleStrategy;
use App\Enums\UserRole;
use App\Models\AssignmentRule;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadIntake;
use App\Services\Settings;
use App\Services\SlaMonitor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * @var list<Lead>
     */
    private array $created = [];

    public function run(): void
    {
        app(Settings::class)->put([
            Settings::SLA_MINUTES => 60,
            Settings::DEFAULT_DAILY_CAP => 15,
            Settings::DEFAULT_MONTHLY_CAP => 200,
        ]);

        $admin = $this->user('Abdallah Elhasany', 'abdallahel7asany@gmail.com', UserRole::Admin, null, null);
        $this->user('Mona Saleh', 'mona@example.com', UserRole::Manager, null, null);

        $sara = $this->user('Sara Hassan', 'sara@example.com', UserRole::Rep, 6, 80);
        $omar = $this->user('Omar Khaled', 'omar@example.com', UserRole::Rep, 6, 80);
        $nour = $this->user('Nour Adel', 'nour@example.com', UserRole::Rep, 5, 60);
        $youssef = $this->user('Youssef Tarek', 'youssef@example.com', UserRole::Rep, 4, 50);
        $hala = $this->user('Hala Mostafa', 'hala@example.com', UserRole::Rep, 5, 60);
        $hala->forceFill(['availability' => RepAvailability::OnLeave])->save();

        $this->rules($sara, $omar, $nour, $youssef, $hala);

        $intake = app(LeadIntake::class);
        $base = Carbon::now();

        $names = [
            'Ahmed Fathy', 'Dalia Mansour', 'Karim Sobhy', 'Rana Ibrahim', 'Mostafa Zaki',
            'Salma Nabil', 'Tarek El Sayed', 'Heba Younis', 'Mahmoud Adel', 'Nada Farouk',
            'Sherif Kamal', 'Yasmin Hany', 'Bassem Riad', 'Aya Salah', 'Hossam Gamil',
            'Menna Sherif', 'Amr Lotfy', 'Dina Ragab', 'Khaled Nasser', 'Farida Ali',
            'Wael Samir', 'Rasha Fouad', 'Islam Hegazy', 'Mariam Tamer',
        ];
        $companies = [
            'Nile Textiles', 'Cairo Retail Group', 'Delta Foods', 'Alexandria Shipping Co',
            'Mansoura Medical', 'Pyramids Logistics', 'Sahara Trading', 'Nile Valley Farms',
            'Delta Motors', 'Zamalek Interiors', 'Giza Print House', 'North Coast Resorts',
        ];
        $regions = ['cairo', 'giza', 'alexandria', 'mansoura', 'cairo', 'giza'];
        $sources = ['website', 'referral', 'partner', 'website', 'linkedin'];
        $products = ['erp', 'crm', 'web-platform', 'mobile-app'];

        $nameIndex = 0;

        foreach ([6, 5, 4, 3, 2, 1] as $offset) {
            for ($slot = 0; $slot < 3; $slot++) {
                Carbon::setTestNow($base->copy()->subDays($offset)->setTime(9, 30)->addMinutes(35 * $slot));
                $this->createLead($intake, $admin, $names, $companies, $regions, $sources, $products, $nameIndex++);
            }
        }

        // Today: four leads spread over the morning, the newest one still inside
        // its SLA window so the timer is visibly running on the dashboard.
        foreach ([160, 120, 80, 40] as $minutesAgo) {
            Carbon::setTestNow($base->copy()->subMinutes($minutesAgo));
            $this->createLead($intake, $admin, $names, $companies, $regions, $sources, $products, $nameIndex++);
        }

        Carbon::setTestNow();

        $this->closeOutHistory();

        $this->seedWaitingLeads($intake, $admin);

        $this->seedBreachedLead($intake, $admin);
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $companies
     * @param  list<string>  $regions
     * @param  list<string>  $sources
     * @param  list<string>  $products
     */
    private function createLead(
        LeadIntake $intake,
        User $admin,
        array $names,
        array $companies,
        array $regions,
        array $sources,
        array $products,
        int $index,
    ): void {
        $outcome = $intake->intake([
            'name' => $names[$index % count($names)],
            'email' => 'lead'.($index + 1).'@example.com',
            'phone' => '+2010'.str_pad((string) (1000000 + $index * 7919), 8, '0', STR_PAD_LEFT),
            'company' => $companies[$index % count($companies)],
            'region' => $regions[$index % count($regions)],
            'source' => $sources[$index % count($sources)],
            'product' => $products[$index % count($products)],
            'message' => 'Asked about pricing and a demo for the '.$products[$index % count($products)].' line.',
        ], $admin, 'seed');

        $this->created[] = $outcome->lead;
    }

    private function user(string $name, string $email, UserRole $role, ?int $dailyCap, ?int $monthlyCap): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'phone' => '+2012'.str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT),
            'password' => Hash::make('password'),
            'role' => $role,
            'availability' => RepAvailability::Available,
            'daily_cap' => $dailyCap,
            'monthly_cap' => $monthlyCap,
        ]);
    }

    private function rules(User $sara, User $omar, User $nour, User $youssef, User $hala): void
    {
        $cairo = AssignmentRule::create([
            'name' => 'Cairo desk',
            'priority' => 1,
            'is_active' => true,
            'field' => RuleField::Region,
            'operator' => RuleOperator::In,
            'value' => 'cairo, giza',
            'strategy' => RuleStrategy::RoundRobin,
        ]);
        $cairo->pool()->sync([$sara->getKey(), $omar->getKey()]);

        $alex = AssignmentRule::create([
            'name' => 'Alexandria desk',
            'priority' => 2,
            'is_active' => true,
            'field' => RuleField::Region,
            'operator' => RuleOperator::Equals,
            'value' => 'alexandria',
            'strategy' => RuleStrategy::RoundRobin,
        ]);
        $alex->pool()->sync([$nour->getKey()]);

        $delta = AssignmentRule::create([
            'name' => 'Delta desk',
            'priority' => 3,
            'is_active' => true,
            'field' => RuleField::Region,
            'operator' => RuleOperator::Equals,
            'value' => 'delta',
            'strategy' => RuleStrategy::RoundRobin,
        ]);
        $delta->pool()->sync([$hala->getKey()]);

        $web = AssignmentRule::create([
            'name' => 'Website inbound',
            'priority' => 4,
            'is_active' => true,
            'field' => RuleField::Source,
            'operator' => RuleOperator::Equals,
            'value' => 'website',
            'strategy' => RuleStrategy::LeastLoaded,
        ]);
        $web->pool()->sync([$sara->getKey(), $omar->getKey(), $nour->getKey(), $youssef->getKey()]);

        $partners = AssignmentRule::create([
            'name' => 'Referral and partner',
            'priority' => 5,
            'is_active' => true,
            'field' => RuleField::Source,
            'operator' => RuleOperator::In,
            'value' => 'referral, partner',
            'strategy' => RuleStrategy::LeastLoaded,
        ]);
        $partners->pool()->sync([$sara->getKey(), $omar->getKey(), $nour->getKey(), $youssef->getKey()]);

        AssignmentRule::create([
            'name' => 'Everything else',
            'priority' => 6,
            'is_active' => false,
            'field' => RuleField::Any,
            'operator' => RuleOperator::Equals,
            'value' => null,
            'strategy' => RuleStrategy::LeastLoaded,
        ]);
    }

    /**
     * Every seeded lead but the newest was worked the same morning.
     */
    private function closeOutHistory(): void
    {
        $leads = $this->created;
        $newest = array_pop($leads);

        foreach ($leads as $lead) {
            if ($lead->assigned_at === null) {
                continue;
            }

            $lead->forceFill([
                'status' => LeadStatus::Contacted,
                'first_contacted_at' => $lead->assigned_at->copy()->addMinutes(14),
            ])->save();
        }

        $contacted = Lead::query()->where('status', LeadStatus::Contacted->value)->orderBy('id')->get();

        if ($contacted->count() >= 6) {
            $contacted[1]->forceFill(['status' => LeadStatus::Converted])->save();
            $contacted[3]->forceFill(['status' => LeadStatus::Lost])->save();
            $contacted[5]->forceFill(['status' => LeadStatus::Converted])->save();
        }

        unset($newest);
    }

    private function seedWaitingLeads(LeadIntake $intake, User $admin): void
    {
        foreach ([['Hany Mostafa', 'delta1@example.com'], ['Soha Ezz', 'delta2@example.com']] as $index => $row) {
            $intake->intake([
                'name' => $row[0],
                'email' => $row[1],
                'phone' => '+2010555000'.$index,
                'company' => 'Delta Cement',
                'region' => 'delta',
                'source' => 'cold-call',
                'product' => 'erp',
                'message' => 'Wants a site visit next week.',
            ], $admin, 'seed');
        }
    }

    private function seedBreachedLead(LeadIntake $intake, User $admin): void
    {
        Carbon::setTestNow(Carbon::now()->subHours(3));

        $outcome = $intake->intake([
            'name' => 'Amira Selim',
            'email' => 'amira@example.com',
            'phone' => '+20102223344',
            'company' => 'Selim Furniture',
            'region' => 'cairo',
            'source' => 'website',
            'product' => 'crm',
            'message' => 'Needs a CRM for a 12-person sales team.',
        ], $admin, 'seed');

        $outcome->lead->forceFill(['sla_due_at' => Carbon::now()->addHour()])->save();

        Carbon::setTestNow();

        app(SlaMonitor::class)->sweep();
    }
}
