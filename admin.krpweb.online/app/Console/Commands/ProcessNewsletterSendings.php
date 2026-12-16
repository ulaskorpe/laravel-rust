<?php

namespace App\Console\Commands;

use App\Mail\TemplateEmail;
use App\Models\Newsletter;
use App\Models\NewsletterSending;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * newsletter_sendings tablosunda status=pending olan kayıtları işler;
 * sent_ids (JSON) içindeki her newsletter id için TemplateEmail gönderir, sonra status=sent yapar.
 */
class ProcessNewsletterSendings extends Command
{
    protected $signature = 'newsletter:process-sendings';

    protected $description = 'Bekleyen newsletter gönderimlerini işler (cron)';

    public function handle(): int
    {
        $sendings = NewsletterSending::with('template.website')
            ->where('status', NewsletterSending::STATUS_PENDING)
            ->get();

        if ($sendings->isEmpty()) {
            $this->comment('Bekleyen gönderim yok.');
            return 0;
        }

        foreach ($sendings as $sending) {
            $sentIds = $sending->sent_ids;
            if (! is_array($sentIds) || empty($sentIds)) {
                $sending->update(['status' => NewsletterSending::STATUS_SENT]);
                continue;
            }

            $template = $sending->template;
            if (! $template) {
                $sending->update(['status' => NewsletterSending::STATUS_SENT]);
                continue;
            }

            $newsletters = Newsletter::whereIn('id', $sentIds)->get();
            $sent = 0;
            foreach ($newsletters as $newsletter) {
                try {
                    Mail::to($newsletter->email)->send(new TemplateEmail($template, $newsletter));
                    $sent++;
                } catch (\Throwable $e) {
                    $this->error("Gönderim #{$sending->id} – newsletter #{$newsletter->id} ({$newsletter->email}): " . $e->getMessage());
                }
            }

            $sending->update(['status' => NewsletterSending::STATUS_SENT]);
            $this->info("Gönderim #{$sending->id}: {$sent}/" . count($sentIds) . " e-posta gönderildi.");
        }

        return 0;
    }
}
