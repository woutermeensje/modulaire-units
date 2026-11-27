<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\TextQuoteRequest;
use App\Mail\TextQuoteSent;
use App\Models\TextQuote;
use App\Models\User;
use App\Support\RichText;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * "Tekst offerte", for admins only: a quote typed by hand with a title and the rich text editor, without composing a
 * unit. The client gets a mail with the quote as a PDF, with the logo and the company details at the top.
 */
class TextQuoteController extends Controller
{
    /**
     * The form, with the quotes that were sent this way below it.
     */
    public function create(): View
    {
        return $this->form(null);
    }

    /**
     * The same form, filled in with a quote that was sent before, so it can be changed and sent again.
     */
    public function edit(TextQuote $textQuote): View
    {
        return $this->form($textQuote);
    }

    /**
     * Save the changes to a sent quote. With "resend" the client gets the new PDF by mail, under the same number; if
     * that mail fails, the changes are not kept either.
     */
    public function update(TextQuoteRequest $request, TextQuote $textQuote): RedirectResponse
    {
        $resend = $request->boolean('resend');
        $quote = $this->fillQuote($textQuote, $request);

        DB::transaction(function () use ($quote, $resend): void {
            if ($resend) {
                $quote->sent_at = now();
            }
            $quote->save();

            if ($resend) {
                Mail::to($quote->client)->send(new TextQuoteSent($quote, $this->render($quote), resent: true));
            }
        });

        return redirect()->route('text-quotes.create')->with('status', $resend
            ? "\"{$quote->title}\" ({$quote->number()}) is bijgewerkt en opnieuw verstuurd naar {$quote->client->email}."
            : "\"{$quote->title}\" ({$quote->number()}) is bijgewerkt. Er is geen mail verstuurd.");
    }

    private function form(?TextQuote $editing): View
    {
        return view('portal.text-quote', [
            'editing' => $editing,
            'clients' => User::query()->where('is_admin', false)->orderBy('company_name')->orderBy('name')->get(['id', 'name', 'company_name', 'email']),
            'sentQuotes' => TextQuote::query()->with('client')->latest('sent_at')->latest('id')->paginate(20),
        ]);
    }

    /**
     * The PDF as the client would get it, without saving or sending anything.
     */
    public function preview(TextQuoteRequest $request, ?TextQuote $textQuote = null): Response
    {
        $quote = $textQuote ? $this->fillQuote($textQuote, $request) : $this->makeQuote($request);

        return $this->pdfResponse($quote, 'voorbeeld-offerte.pdf');
    }

    /**
     * Save the quote and mail it to the client with the PDF attached. If the mail fails, nothing is kept.
     */
    public function send(TextQuoteRequest $request): RedirectResponse
    {
        $quote = $this->makeQuote($request);

        DB::transaction(function () use ($quote): void {
            $quote->sent_at = now();
            $quote->save();

            Mail::to($quote->client)->send(new TextQuoteSent($quote, $this->render($quote)));
        });

        return redirect()->route('text-quotes.create')
            ->with('status', "\"{$quote->title}\" ({$quote->number()}) is verstuurd naar {$quote->client->email}.");
    }

    /**
     * A sent quote's PDF, as the client got it.
     */
    public function pdf(TextQuote $textQuote): Response
    {
        return $this->pdfResponse($textQuote, $textQuote->number().'.pdf');
    }

    private function makeQuote(TextQuoteRequest $request): TextQuote
    {
        $validated = $request->validated();

        $quote = new TextQuote([
            'created_by' => $request->user()->id,
            'client_id' => $validated['client_id'] ?? null,
            'title' => $validated['title'],
            'body' => RichText::clean($validated['body']),
        ]);
        $quote->setRelation('client', filled($validated['client_id'] ?? null) ? User::query()->findOrFail($validated['client_id']) : null);
        $quote->setRelation('creator', $request->user());

        return $quote;
    }

    /**
     * The changes from the form on an existing quote, without saving them. The number and the creator stay the same.
     */
    private function fillQuote(TextQuote $quote, TextQuoteRequest $request): TextQuote
    {
        $validated = $request->validated();

        $quote->fill([
            'client_id' => $validated['client_id'] ?? $quote->client_id,
            'title' => $validated['title'],
            'body' => RichText::clean($validated['body']),
        ]);
        $quote->setRelation('client', User::query()->find($quote->client_id));
        $quote->loadMissing('creator');

        return $quote;
    }

    private function render(TextQuote $quote): string
    {
        $logo = resource_path('images/quote-logo.png');

        return Pdf::loadView('pdf.text-quote', [
            'quote' => $quote,
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
        ])->setPaper('a4')->output();
    }

    private function pdfResponse(TextQuote $quote, string $filename): Response
    {
        return response($this->render($quote), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
