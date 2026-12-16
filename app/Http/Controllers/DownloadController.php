<?php

namespace App\Http\Controllers;

use App\Mail\DownloadLink;
use App\Mail\NewQuoteRequest;
use App\Models\Download;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Support\Notifier;
use App\Support\Origin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Modèles gratuits : page de présentation, formulaire (nom + WhatsApp + e-mail),
 * puis lien de téléchargement personnel (affiché à l'écran et envoyé par e-mail).
 */
class DownloadController extends Controller
{
    public function index(): View
    {
        return view('pages.downloads.index', ['downloads' => Download::visible()->get()]);
    }

    public function show(Download $download): View
    {
        abort_unless($download->isVisible(), 404);

        // Lien personnel du visiteur qui vient de remplir le formulaire
        $leadId = session('download_lead');
        $lead = $leadId ? QuoteRequest::query()->whereKey($leadId)->where('download_id', $download->id)->first() : null;

        return view('pages.downloads.show', [
            'download' => $download,
            'lead' => $lead,
            'fileUrl' => $lead ? $download->signedUrl($lead) : null,
            'others' => Download::visible()->whereKeyNot($download->getKey())->take(3)->get(),
        ]);
    }

    public function request(Request $request, Download $download): RedirectResponse
    {
        abort_unless($download->isVisible(), 404);
        // Modèle payant : jamais délivré par le formulaire gratuit
        if ($download->isPaid()) {
            return redirect()->to(route('downloads.show', $download).'#telecharger');
        }

        // Anti-spam : champ piège + délai minimum
        if (filled($request->input('website')) || ($request->integer('_ts') > 0 && time() - $request->integer('_ts') < 3)) {
            return redirect()->route('downloads.show', $download);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+\s().-]{7,}$/'],
            'email' => ['required', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:150'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Le numéro de téléphone ne semble pas valide.',
            'consent.accepted' => "Merci d'accepter d'être recontacté pour recevoir le modèle.",
        ], [
            'name' => 'nom', 'phone' => 'téléphone / WhatsApp', 'email' => 'e-mail', 'company' => 'entreprise',
        ]);

        $lead = QuoteRequest::create([
            'pole' => $download->pole ?: 'general',
            'download_id' => $download->id,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'message' => 'Téléchargement du modèle gratuit « '.$download->title.' ».',
            'status' => 'nouveau',
            'source_url' => Str::limit((string) $request->headers->get('referer'), 490, ''),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            ...Origin::attributes($request),
        ]);
        $lead->setRelation('download', $download);

        Notifier::send('quote.new', 'Modèle gratuit demandé par '.$lead->name, $download->title.' · '.$lead->phone, route('admin.quotes.show', $lead));

        try {
            Mail::to($lead->email)->send(new DownloadLink($download, $lead));
            Mail::to(Setting::get('notification_email'))->send(new NewQuoteRequest($lead));
        } catch (Throwable $e) {
            // Le lien reste affiché à l'écran : on ne bloque pas le visiteur si l'e-mail échoue.
            Log::error('E-mail modèle gratuit impossible', ['id' => $lead->id, 'error' => $e->getMessage()]);
        }

        return redirect()->to(route('downloads.show', $download).'#telecharger')->with('download_lead', $lead->id);
    }

    /** Lien signé (valable quelques jours) : envoie le fichier et note le téléchargement. */
    public function file(Download $download, QuoteRequest $lead): StreamedResponse
    {
        abort_unless($lead->download_id === $download->id && $download->hasFile(), 404);

        $download->increment('downloads_count');
        if (! $lead->downloaded_at) {
            $lead->forceFill(['downloaded_at' => now()])->saveQuietly();
            $lead->activities()->create(['type' => 'download', 'body' => 'A téléchargé le modèle « '.$download->title.' ».']);
        }

        return Storage::disk(Download::DISK)->download($download->file_path, $download->file_name ?: basename($download->file_path));
    }
}
