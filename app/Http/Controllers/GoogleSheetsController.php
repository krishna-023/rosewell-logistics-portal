<?php

namespace App\Http\Controllers;

use App\Services\DispatchImportService;
use App\Services\GoogleSheetsService;
use Illuminate\Http\RedirectResponse;
use Throwable;

class GoogleSheetsController extends Controller
{
    public function import(GoogleSheetsService $sheets, DispatchImportService $importer): RedirectResponse
    {
        try {
            $result = $sheets->import($importer);
            return back()->with('status', "Google Sheets import finished: {$result['added']} added, {$result['updated']} updated, {$result['skipped']} skipped.");
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'Google Sheets import failed: '.$exception->getMessage());
        }
    }

    public function export(GoogleSheetsService $sheets): RedirectResponse
    {
        try {
            $count = $sheets->exportAll();
            return back()->with('status', $count.' active load(s) synced to the configured Google Sheet.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'Google Sheets export failed: '.$exception->getMessage());
        }
    }

    public function open(GoogleSheetsService $sheets): RedirectResponse
    {
        $url = $sheets->spreadsheetUrl();
        if (!$url || !str_starts_with($url, 'https://docs.google.com/spreadsheets/')) {
            return back()->with('error', 'No valid Google Sheets URL is configured.');
        }
        return redirect()->away($url);
    }
}
