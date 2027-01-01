<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\EmailLog;
use App\Services\AgentReports\AgentReportingService;
use App\Services\Mail\EmailSender;
use Illuminate\Console\Command;

/**
 * Monday 10:00 email for agents who missed the previous weekly report deadline.
 * The only email about weekly reports; reminders and summaries stay in CRM.
 */
class SendWeeklyReportMissedEmail extends Command
{
    protected $signature = 'pdc:weekly-report-missed-email';

    protected $description = 'Nosūta e-pastu aģentiem, kuri nav iesnieguši iepriekšējās nedēļas pārskatu.';

    public function handle(AgentReportingService $service, EmailSender $mailer): int
    {
        $weekStart = $service->currentWeekStart()->copy()->subWeek();
        $weekEnd = $weekStart->copy()->addDays(6);
        $weekLabel = $weekStart->format('d.m').' - '.$weekEnd->format('d.m.Y');
        $context = 'weekly_report_missed:'.$weekStart->toDateString();
        $sent = 0;

        foreach ($service->activeAgents() as $agent) {
            if (blank($agent->email)) {
                continue;
            }

            $report = $service->reportFor($agent, $weekStart);
            if ($report?->isSubmitted()) {
                continue;
            }

            if (EmailLog::query()->where('context', $context)->where('to_email', $agent->email)->exists()) {
                continue;
            }

            $url = route('filament.admin.pages.mans-parskats');
            $body = '<p>Sveiki, '.e($agent->name).'!</p>'
                .'<p>Nedēļas pārskats par <strong>'.$weekLabel.'</strong> nav iesniegts līdz svētdienas 23:59.</p>'
                .'<p>Lūdzu, sazinies ar administratoru, ja pārskats vēl jāpievieno.</p>'
                .'<p><a href="'.e($url).'">Atvērt manu pārskatu</a></p>';

            try {
                $mailer->send(
                    $agent->email,
                    'Nedēļas pārskats nav iesniegts',
                    $body,
                    [],
                    null,
                    null,
                    false,
                    ['context' => $context],
                );
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $this->warn('Neizdevās nosūtīt e-pastu '.$agent->email.': '.$e->getMessage());
            }
        }

        $this->info('Nosūtīti atgādinājumi par neiesniegto pārskatu: '.$sent);

        return self::SUCCESS;
    }
}
