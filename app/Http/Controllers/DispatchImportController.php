<?php

namespace App\Http\Controllers;

use App\Services\DispatchImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class DispatchImportController extends Controller
{
    public function paste(Request $request, DispatchImportService $importer): RedirectResponse
    {
        $data = $request->validate(['paste_rows' => ['required', 'string', 'max:500000']]);
        $rows = array_map(fn ($line) => str_getcsv($line, "\t"), preg_split('/\r\n|\r|\n/', $data['paste_rows']) ?: []);
        $result = $importer->importRows($rows);
        return back()->with('status', "Import finished: {$result['added']} added, {$result['updated']} updated, {$result['skipped']} skipped.");
    }

    public function file(Request $request, DispatchImportService $importer): RedirectResponse
    {
        $request->validate(['sheet_file' => ['required', 'file', 'max:20480', 'mimes:xlsx,xls,csv,ods,txt']]);
        $file = $request->file('sheet_file');
        try {
            $rows = $importer->readUploadedFile($file->getRealPath(), $file->getClientOriginalExtension());
            $result = $importer->importRows($rows);
            return back()->with('status', "Spreadsheet import finished: {$result['added']} added, {$result['updated']} updated, {$result['skipped']} skipped.");
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'The spreadsheet could not be imported: '.$exception->getMessage());
        }
    }
}
