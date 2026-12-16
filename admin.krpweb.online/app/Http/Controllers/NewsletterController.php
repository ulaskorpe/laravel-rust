<?php

namespace App\Http\Controllers;

use App\Models\Newsletter;
use App\Models\NewsletterSending;
use App\Models\NewsletterTemplate;
use App\Models\WebSite;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /**
     * Newsletter (e-posta kayıtları) ve şablonlar - nav session ile filtre; ikisi de yoksa tümü
     */
    public function index()
    {
        $selectedCustomerId = session()->get('customer_id');
        $selectedWebsiteId = session()->get('website_id');

        $newsletters = Newsletter::with(['customer', 'website'])
            ->when($selectedCustomerId, fn ($q) => $q->where('customer_id', $selectedCustomerId))
            ->when($selectedWebsiteId, fn ($q) => $q->where('website_id', $selectedWebsiteId))
            ->orderBy('created_at', 'desc')
            ->get();

        $templates = NewsletterTemplate::with(['customer', 'website'])
            ->when($selectedCustomerId, fn ($q) => $q->where('customer_id', $selectedCustomerId))
            ->when($selectedWebsiteId, fn ($q) => $q->where('website_id', $selectedWebsiteId))
            ->orderBy('created_at', 'desc')
            ->get();

        // E-posta gönderimleri: sadece customer_id ile (tüm müşteri gönderimleri)
        $sendings = collect([]);
        if ($selectedCustomerId) {
            $sendings = NewsletterSending::with(['template', 'website'])
                ->where('customer_id', $selectedCustomerId)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        // Modal formlar için müşteriye ait web siteleri (website_id select)
        $session_websites = collect([]);
        if ($selectedCustomerId) {
            $session_websites = WebSite::where('customer_id', $selectedCustomerId)
                ->orderBy('domain')
                ->get();
        }

        return view('admin_panel.newsletter.index', [
            'newsletters' => $newsletters,
            'templates' => $templates,
            'sendings' => $sendings,
            'session_websites' => $session_websites,
            'selectedLink' => 'newsletter',
        ]);
    }

    /**
     * Yeni şablon kaydet (modal formdan). customer_id = session('customer_id').
     */
    public function store(Request $request)
    {
        $customerId = session('customer_id');
        $validated = $request->validate([
            'website_id' => 'required|exists:web_sites,id',
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
        ], [], [
            'website_id' => __('newsletter.website'),
            'name' => __('newsletter.name'),
            'subject' => __('newsletter.subject'),
            'content' => __('newsletter.content'),
        ]);

        // website_id bu customer'a ait olmalı
        if ($customerId && WebSite::where('id', $validated['website_id'])->where('customer_id', $customerId)->doesntExist()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => __('newsletter.website') . ' geçersiz.'], 422);
            }
            return back()->withErrors(['website_id' => __('newsletter.website') . ' geçersiz.'])->withInput();
        }

        $validated['customer_id'] = $customerId;
        if (!env('DEMO_MODE')) {
            NewsletterTemplate::create($validated);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => __('newsletter.saved'),
                'redirect' => route('newsletter.index'),
            ]);
        }
        return redirect()->route('newsletter.index')->with('success', __('newsletter.saved'));
    }

    /**
     * Şablonu sil (soft delete)
     */
    public function destroy($id)
    {
        $template = NewsletterTemplate::findOrFail($id);
        if (!env('DEMO_MODE')) {
            $template->delete();
        }
        return redirect()->route('newsletter.index')->with('success', __('newsletter.deleted'));
    }

    /**
     * Şablonu güncelle (modal formdan). customer_id = session('customer_id').
     */
    public function update(Request $request, $id)
    {
        $template = NewsletterTemplate::findOrFail($id);
        $customerId = session('customer_id');

        $validated = $request->validate([
            'website_id' => 'required|exists:web_sites,id',
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
        ], [], [
            'website_id' => __('newsletter.website'),
            'name' => __('newsletter.name'),
            'subject' => __('newsletter.subject'),
            'content' => __('newsletter.content'),
        ]);

        if ($customerId && WebSite::where('id', $validated['website_id'])->where('customer_id', $customerId)->doesntExist()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => __('newsletter.website') . ' geçersiz.'], 422);
            }
            return back()->withErrors(['website_id' => __('newsletter.website') . ' geçersiz.'])->withInput();
        }

        $validated['customer_id'] = $customerId;
        if (!env('DEMO_MODE')) {
            $template->update($validated);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => __('newsletter.updated'),
                'redirect' => route('newsletter.index'),
            ]);
        }
        return redirect()->route('newsletter.index')->with('success', __('newsletter.updated'));
    }

    /**
     * Yeni e-posta (abone) kaydı ekle (modal formdan). customer_id = session('customer_id').
     */
    public function storeSubscriber(Request $request)
    {
        $customerId = session('customer_id');
        $validated = $request->validate([
            'website_id' => 'required|exists:web_sites,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email',
        ], [], [
            'website_id' => __('newsletter.website'),
            'name' => __('newsletter.name'),
            'email' => __('newsletter.email'),
        ]);

        if ($customerId && WebSite::where('id', $validated['website_id'])->where('customer_id', $customerId)->doesntExist()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => __('newsletter.website') . ' geçersiz.'], 422);
            }
            return back()->withErrors(['website_id' => __('newsletter.website') . ' geçersiz.'])->withInput();
        }

        $validated['customer_id'] = $customerId;
        $validated['ip'] = $request->ip() ?? '';

        if (!env('DEMO_MODE')) {
            Newsletter::create($validated);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => __('newsletter.subscriber_saved'),
                'redirect' => route('newsletter.index'),
            ]);
        }
        return redirect()->route('newsletter.index')->with('success', __('newsletter.subscriber_saved'));
    }

    /**
     * Newsletter (e-posta abone) kaydını sil
     */
    public function destroySubscriber($id)
    {
        $newsletter = Newsletter::findOrFail($id);
        if (!env('DEMO_MODE')) {
            $newsletter->delete();
        }
        return redirect()->route('newsletter.index')->with('success', __('newsletter.subscriber_deleted'));
    }

    /**
     * Yeni gönderi planla sayfası (şablon seçimi ile - template_id yok)
     */
    public function newSending()
    {
        $selectedCustomerId = session()->get('customer_id');
        $templates = NewsletterTemplate::with(['customer', 'website'])
            ->when($selectedCustomerId, fn ($q) => $q->where('customer_id', $selectedCustomerId))
            ->orderBy('name')
            ->get();

        return view('admin_panel.newsletter.email_sendings', [
            'template' => null,
            'templates' => $templates,
            'sendings' => collect([]),
            'selectedLink' => 'newsletter',
        ]);
    }

    /**
     * Şablona ait e-posta gönderimleri sayfası
     */
    public function templateSendings($template_id)
    {
        $template = NewsletterTemplate::with(['customer', 'website'])->findOrFail($template_id);
        $sendings = NewsletterSending::where('template_id', $template_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin_panel.newsletter.email_sendings', [
            'template' => $template,
            'sendings' => $sendings,
            'selectedLink' => 'newsletter',
        ]);
    }

    /**
     * Şablonun customer_id ve website_id'sine ait e-posta kayıtları (AJAX - yeni gönderim için)
     */
    public function getNewslettersForTemplate($template_id)
    {
        $template = NewsletterTemplate::findOrFail($template_id);
        $newsletters = Newsletter::where('customer_id', $template->customer_id)
            ->where('website_id', $template->website_id)
            ->orderBy('email')
            ->get(['id', 'name', 'email']);

        return response()->json($newsletters);
    }

    /**
     * Alıcı listesi partial (AJAX ile blade HTML döner - DataTable + checkbox)
     */
    public function recipientsPartial($template_id)
    {
        $template = NewsletterTemplate::findOrFail($template_id);
        $newsletters = Newsletter::where('customer_id', $template->customer_id)
            ->where('website_id', $template->website_id)
            ->orderBy('email')
            ->get();

        return view('admin_panel.newsletter.partials.recipients_list', [
            'newsletters' => $newsletters,
        ]);
    }

    /**
     * Planlanmış gönderi detayı (sendings/{template_id}/{sending_id})
     */
    public function showSending($template_id, $sending_id)
    {
        $template = NewsletterTemplate::with(['customer', 'website'])->findOrFail($template_id);
        $sending = NewsletterSending::where('template_id', $template_id)->findOrFail($sending_id);

        $sentIds = is_array($sending->sent_ids) ? $sending->sent_ids : [];
        $processedIds = is_array($sending->processed_ids) ? $sending->processed_ids : [];

        $emailsToSend = Newsletter::whereIn('id', $sentIds)->orderBy('email')->get();
        $processedEmails = Newsletter::whereIn('id', $processedIds)->orderBy('email')->get();

        return view('admin_panel.newsletter.scheduled_sending', [
            'template' => $template,
            'sending' => $sending,
            'emailsToSend' => $emailsToSend,
            'processedEmails' => $processedEmails,
            'selectedLink' => 'newsletter',
        ]);
    }

    /**
     * Gönderim kaydını sil (soft delete)
     */
    public function destroySending($id)
    {
        $sending = NewsletterSending::findOrFail($id);
        if (!env('DEMO_MODE')) {
            $sending->delete();
        }
        return redirect()->to(route('newsletter.index') . '#panel-sendings')->with('success', __('newsletter.sending_deleted'));
    }

    /**
     * Gönderimi beklemeye al (status -> waiting)
     */
    public function waitSending($id)
    {
        $sending = NewsletterSending::findOrFail($id);
        if (!env('DEMO_MODE') && $sending->status === NewsletterSending::STATUS_PENDING) {
            $sending->update(['status' => NewsletterSending::STATUS_WAITING]);
        }
        return redirect()->to(route('newsletter.index') . '#panel-sendings')->with('success', __('newsletter.sending_status_updated'));
    }

    /**
     * Bekleyen gönderimi devam ettir (status -> pending)
     */
    public function continueSending($id)
    {
        $sending = NewsletterSending::findOrFail($id);
        if (!env('DEMO_MODE') && $sending->status === NewsletterSending::STATUS_WAITING) {
            $sending->update(['status' => NewsletterSending::STATUS_PENDING]);
        }
        return redirect()->to(route('newsletter.index') . '#panel-sendings')->with('success', __('newsletter.sending_status_updated'));
    }

    /**
     * Yeni gönderim kaydı oluştur (seçilen abonelere, planlanan zamanda)
     */
    public function storeSending(Request $request){
        $validated = $request->validate([
            'template_id' => 'required|exists:newsletter_templates,id',
            'sent_ids' => 'required|array',
            'sent_ids.*' => 'integer|exists:newsletters,id',
            'sending_time' => ['required', 'date', 'after:now'],
        ], [
            'sending_time.after' => __('newsletter.sending_time_past_error'),
        ], [
            'template_id' => __('newsletter.template'),
            'sent_ids' => __('newsletter.recipients'),
            'sending_time' => __('newsletter.sending_time'),
        ]);

        $template = NewsletterTemplate::findOrFail($validated['template_id']);

        if (!env('DEMO_MODE')) {
            NewsletterSending::create([
                'customer_id' => $template->customer_id,
                'website_id' => $template->website_id,
                'template_id' => $template->id,
                'sent_ids' => $validated['sent_ids'],
                'status' => NewsletterSending::STATUS_PENDING,
                'sending_time' => $validated['sending_time'],
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => __('newsletter.sending_saved'),
                'redirect' => route('newsletter.index') . '#panel-sendings',
            ]);
        }
        return redirect()
            ->to(route('newsletter.index') . '#panel-sendings')
            ->with('success', __('newsletter.sending_saved'));
    }
}
