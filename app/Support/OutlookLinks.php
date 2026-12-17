<?php

namespace App\Support;

use App\Models\DispatchLoad;
use App\Models\QuoteRequest;

final class OutlookLinks
{
    private static function encode(?string $value): string
    {
        return rawurlencode($value ?? '');
    }

    public static function loadBody(DispatchLoad $load): string
    {
        return implode("\n", [
            'Load '.($load->load_number ?: 'not assigned').' ('.$load->company.')',
            'Work day: '.$load->work_day?->format('Y-m-d'),
            'Driver: '.($load->driver ?: 'Not assigned'),
            'Pickup: '.($load->pickup ?: 'Not entered'),
            'Delivery: '.($load->delivery ?: 'Not entered'),
            'Amount: '.((float) $load->amount > 0 ? '$'.$load->amount.' CAD' : 'To be confirmed'),
            'Status: '.($load->status ?: 'Pending'),
            '',
            'Rosewell Logistics Inc.',
            'CVOR 214-937-338 | Dispatch 905 766 9401',
        ]);
    }

    public static function email(DispatchLoad $load): string
    {
        $subject = 'Rosewell load '.$load->load_number.': '.$load->pickup.' to '.$load->delivery;
        return 'https://outlook.office.com/mail/deeplink/compose?to='
            .self::encode(config('rosewell.dispatch_email'))
            .'&subject='.self::encode($subject)
            .'&body='.self::encode(self::loadBody($load));
    }

    public static function desktopEmail(DispatchLoad $load): string
    {
        $subject = 'Rosewell load '.$load->load_number.': '.$load->pickup.' to '.$load->delivery;
        return 'mailto:'.(config('rosewell.dispatch_email') ?: 'dispatch@rosewelllogistics.com').'?subject='.self::encode($subject)
            .'&body='.self::encode(self::loadBody($load));
    }

    /** Open Outlook Web in a new tab with the exact load number in its search box. */
    public static function search(DispatchLoad $load): string
    {
        $query = trim((string) $load->load_number);
        return 'https://outlook.office.com/mail/search?q='.self::encode($query);
    }

    public static function calendar(DispatchLoad $load): string
    {
        $day = $load->work_day?->format('Y-m-d') ?? now()->toDateString();
        $subject = 'Load '.$load->load_number.' - '.$load->company.' ('.$load->driver.')';
        return 'https://outlook.office.com/calendar/0/deeplink/compose?path=/calendar/action/compose&rru=addevent'
            .'&subject='.self::encode($subject)
            .'&startdt='.$day.'T08:00:00&enddt='.$day.'T09:00:00'
            .'&location='.self::encode($load->pickup)
            .'&body='.self::encode(self::loadBody($load));
    }

    public static function quoteRequest(QuoteRequest $quote, DispatchLoad $load): array
    {
        $subject = 'Quote request '.$load->load_number.': '.$quote->pickup_city.' to '.$quote->delivery_city;
        $body = implode("\n", [
            'Quote request '.$load->load_number,
            'Customer: '.$quote->contact_name,
            'Company: '.$quote->company_name,
            'Email: '.$quote->email,
            'Phone: '.$quote->phone,
            'Service: '.$quote->service,
            'Pickup: '.$quote->pickup_city.' on '.$quote->pickup_date?->format('Y-m-d'),
            'Delivery: '.$quote->delivery_city,
            'Freight details: '.$quote->freight_details,
            '',
            'Rosewell Logistics Inc. | Dispatch 905 766 9401',
        ]);
        $to = self::encode(config('rosewell.dispatch_email'));
        return [
            'web' => 'https://outlook.office.com/mail/deeplink/compose?to='.$to.'&subject='.self::encode($subject).'&body='.self::encode($body),
            'desktop' => 'mailto:'.(config('rosewell.dispatch_email') ?: 'dispatch@rosewelllogistics.com').'?subject='.self::encode($subject).'&body='.self::encode($body),
        ];
    }

    public static function summary(iterable $loads, ?string $day = null, ?string $driver = null): string
    {
        $lines = [];
        foreach ($loads as $load) {
            $lines[] = implode(' | ', [
                $load->company, $load->load_number, $load->pickup.' to '.$load->delivery,
                (float) $load->amount > 0 ? '$'.$load->amount : '-', $load->driver, $load->status ?: 'Pending',
            ]);
        }
        $label = $day ?: 'all days';
        if ($driver) $label .= ' - '.$driver;
        $subject = 'Rosewell dispatch summary '.$label;
        $body = 'Loads: '.count($lines)."\n\n".implode("\n", $lines);
        return 'https://outlook.office.com/mail/deeplink/compose?to='.self::encode(config('rosewell.dispatch_email'))
            .'&subject='.self::encode($subject).'&body='.self::encode($body);
    }
}
