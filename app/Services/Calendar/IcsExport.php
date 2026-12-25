<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Models\Task;
use App\Models\User;
use App\Models\Viewing;
use Carbon\Carbon;

class IcsExport
{
    public function generateForUser(User $user): string
    {
        $events = collect();

        // Viewings assigned to this agent
        $viewings = Viewing::query()
            ->with(['property', 'client'])
            ->where('agent_user_id', $user->id)
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now()->subDays(7))
            ->get();

        foreach ($viewings as $v) {
            $hasTime = $v->scheduledHasTime();
            $start = $hasTime ? $v->scheduled_at : $v->scheduled_at->copy()->startOfDay();
            $end = $hasTime
                ? $start->copy()->addMinutes($v->duration_min ?? 60)
                : $start->copy();
            $summary = 'Apskate: '.($v->property?->title ?? '-');
            $description = collect([
                $v->client ? 'Klients: '.$v->client->name : null,
                $v->notes_md ? 'Piezīmes: '.$v->notes_md : null,
            ])->filter()->implode('\n');

            $events->push($this->makeEvent(
                uid: "viewing-{$v->id}@".config('wp-bridge.host', 'localhost'),
                summary: $summary,
                description: $description,
                start: $start,
                end: $end,
                allDay: ! $hasTime,
            ));
        }

        // Tasks assigned to this user
        $tasks = Task::query()
            ->with(['client'])
            ->where('assigned_user_id', $user->id)
            ->whereNull('completed_at')
            ->where('due_at', '>=', now()->subDays(7))
            ->get();

        foreach ($tasks as $t) {
            $hasTime = $t->dueHasTime();
            $start = $hasTime ? $t->effectiveDueAt() : $t->due_at->copy()->startOfDay();
            $end = $hasTime ? $start->copy()->addMinutes(30) : $start->copy();
            $summary = 'Uzdevums: '.$t->title;
            $description = collect([
                $t->client ? 'Klients: '.$t->client->name : null,
                $t->body ? $t->body : null,
            ])->filter()->implode('\n');

            $events->push($this->makeEvent(
                uid: "task-{$t->id}@".config('wp-bridge.host', 'localhost'),
                summary: $summary,
                description: $description,
                start: $start,
                end: $end,
                allDay: ! $hasTime,
            ));
        }

        return $this->wrapCalendar($events->implode("\n"));
    }

    private function makeEvent(string $uid, string $summary, string $description, Carbon $start, Carbon $end, bool $allDay = false): string
    {
        $lines = [
            'BEGIN:VEVENT',
            "UID:{$uid}",
            'DTSTAMP:'.now()->format('Ymd\THis\Z'),
        ];

        if ($allDay) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$start->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$end->addDay()->format('Ymd');
        } else {
            $lines[] = 'DTSTART;TZID=Europe/Riga:'.$start->format('Ymd\THis');
            $lines[] = 'DTEND;TZID=Europe/Riga:'.$end->format('Ymd\THis');
        }

        $lines[] = 'SUMMARY:'.$this->escapeText($summary);
        $lines[] = 'DESCRIPTION:'.$this->escapeText($description);
        $lines[] = 'END:VEVENT';

        return implode("\r\n", $lines);
    }

    private function wrapCalendar(string $events): string
    {
        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.str_replace(' ', '-', (string) config('app.name', 'Real Estate CRM')).'//Calendar//LV',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.(string) config('app.name', 'Real Estate CRM'),
            'X-WR-TIMEZONE:Europe/Riga',
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Riga',
            'BEGIN:DAYLIGHT',
            'TZOFFSETFROM:+0200',
            'TZOFFSETTO:+0300',
            'TZNAME:EEST',
            'DTSTART:19700329T030000',
            'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
            'END:DAYLIGHT',
            'BEGIN:STANDARD',
            'TZOFFSETFROM:+0300',
            'TZOFFSETTO:+0200',
            'TZNAME:EET',
            'DTSTART:19701025T040000',
            'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
            'END:STANDARD',
            'END:VTIMEZONE',
            $events,
            'END:VCALENDAR',
        ])."\r\n";
    }

    private function escapeText(string $text): string
    {
        return str_replace(
            ["\n", "\r", ',', ';'],
            ['\\n', '\\r', '\\,', '\\;'],
            $text,
        );
    }
}
