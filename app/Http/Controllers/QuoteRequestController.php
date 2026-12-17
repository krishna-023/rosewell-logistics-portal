<?php

namespace App\Http\Controllers;

use App\Models\DispatchLoad;
use App\Models\QuoteRequest;
use App\Support\OutlookLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class QuoteRequestController extends Controller
{
    public function create(): View
    {
        return view('site.quote', ['page' => 'quote']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:50'],
            'service' => ['required', 'in:FTL tri-axle,LTL,Straight truck with tailgate'],
            'pickup_city' => ['required', 'string', 'max:160'],
            'delivery_city' => ['required', 'string', 'max:160'],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'freight_details' => ['nullable', 'string', 'max:5000'],
        ]);

        [$quote, $load] = DB::transaction(function () use ($data): array {
            $quote = QuoteRequest::create($data);
            $load = DispatchLoad::create([
                'work_day' => $data['pickup_date'],
                'sequence' => '',
                'driver' => '',
                'company' => $data['company_name'] ?: $data['contact_name'],
                'load_number' => 'Q-'.str_pad((string) $quote->id, 6, '0', STR_PAD_LEFT),
                'status' => 'QUOTED',
                'pickup' => $data['pickup_city'],
                'delivery' => $data['delivery_city'],
                'amount' => 0,
                'remarks_amount' => 0,
                'applied_for_payment' => false,
                'quote_request_id' => $quote->id,
            ]);
            return [$quote, $load];
        });

        $message = implode("\n", [
            'New Rosewell Logistics quote request: '.$load->load_number,
            'Contact: '.$quote->contact_name,
            'Company: '.$quote->company_name,
            'Email: '.$quote->email,
            'Phone: '.$quote->phone,
            'Service: '.$quote->service,
            'Pickup: '.$quote->pickup_city.' on '.$quote->pickup_date->format('Y-m-d'),
            'Delivery: '.$quote->delivery_city,
            'Freight details: '.$quote->freight_details,
            '',
            'This request has also been added to the dispatch portal with status QUOTED.',
        ]);

        $emailSent = true;
        try {
            Mail::raw($message, function ($mail) use ($quote, $load): void {
                $mail->to(config('rosewell.dispatch_email'))
                    ->replyTo($quote->email, $quote->contact_name)
                    ->subject('Quote request '.$load->load_number.' - '.$quote->pickup_city.' to '.$quote->delivery_city);
            });
            $emailSent = !in_array((string) config('mail.default'), ['log', 'array'], true);
        } catch (Throwable $exception) {
            $emailSent = false;
            Log::warning('Quote request saved, but dispatch notification email failed.', [
                'quote_request_id' => $quote->id,
                'exception' => $exception->getMessage(),
            ]);
        }

        $outlookLinks = OutlookLinks::quoteRequest($quote, $load);
        return redirect()->route('quote.create')->with('quote_reference', $load->load_number)
            ->with('quote_email_sent', $emailSent)
            ->with('quote_outlook_url', $outlookLinks['web'])
            ->with('quote_mailto_url', $outlookLinks['desktop'])
            ->with('status', 'Your quote request was saved successfully.');
    }
}
