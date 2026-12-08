<?php

use Illuminate\Support\Facades\Schedule;

/*
 | Scheduled tasks (run by `php artisan schedule:run` via cron — see deploy/crontab.txt).
 */

// Nightly: flag past-due unpaid schedules as overdue (per tenant).
Schedule::command('contributions:sweep-overdue')->dailyAt('01:00');

// Daily: send contribution reminders at the configured offsets (per tenant).
Schedule::command('contributions:remind')->dailyAt('08:00');

// Nightly: back up central + all tenant databases, logged to the DR register.
Schedule::command('mxconnect:backup')->dailyAt('02:30');

// Daily: refresh public offer summaries for the comparator.
Schedule::command('mxconnect:sync-offers')->dailyAt('03:15');

// Daily: SaaS billing cycle (issue period invoices, flag overdue).
Schedule::command('mxconnect:billing-run')->dailyAt('04:00');

// Hourly: remind registrants of events starting within 24 hours (phase 5, lot C1).
Schedule::command('social:event-reminders')->hourly();

// Hourly (idempotent): monthly e-mail reports for people who subscribed (phase 5, lot A3).
// Hourly rather than daily: URL-triggered cron on shared hosting may miss an exact minute.
Schedule::command('reports:monthly')->hourly();
// Paiements CamPay en attente : relus auprès de CamPay, effet appliqué une seule fois (VERSION 2026.12.31).
Schedule::command('payments:campay-sync')->everyFiveMinutes()->withoutOverlapping(10);
// Commissions des partenaires sur les factures payées (lot PA3, idempotent).
Schedule::command('partners:commissions')->hourly()->withoutOverlapping(30);
// Notifications « push » restées en attente (lot N1) : la plupart partent dès la fin de la requête.
Schedule::command('social:push')->everyMinute()->withoutOverlapping(5);
// Adresses IP des appareils des membres : effacées après 90 jours d'inactivité (lot N2).
Schedule::command('social:purge-device-ips')->dailyAt('03:40');
// Planning éditorial des pages (lot N3) : publications programmées mises en ligne à leur heure.
Schedule::command('social:scheduled-posts')->everyMinute()->withoutOverlapping(10);
