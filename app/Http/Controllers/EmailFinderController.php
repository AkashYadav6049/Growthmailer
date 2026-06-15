<?php

namespace App\Http\Controllers;

use App\Models\EmailFinderResult;
use App\Models\Lead;
use App\Services\EmailFinderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmailFinderController extends Controller
{
    public function index()
    {
        return view('outreach.email-finder.index', [
            'recentResults' => EmailFinderResult::latest()->limit(10)->get(),
        ]);
    }

    public function search(Request $request, EmailFinderService $finder)
    {
        $data = $request->validate([
            'website_url' => ['required', 'url:http,https', 'max:255'],
            'include_phones' => ['nullable', 'boolean'],
        ]);

        $result = EmailFinderResult::create([
            'user_id' => Auth::id(),
            'website_url' => $data['website_url'],
            'domain' => $finder->extractDomain($data['website_url']),
            'status' => 'processing',
            'started_at' => now(),
        ]);

        try {
            $contacts = $finder->findContacts($data['website_url'], $request->boolean('include_phones'));
            $result->update($contacts + ['completed_at' => now()]);

            return redirect()
                ->route('outreach.email-finder.show', $result)
                ->with('success', 'Public contact search completed.');
        } catch (\Throwable $e) {
            $result->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            return redirect()
                ->route('outreach.email-finder.show', $result)
                ->with('error', 'Email & Phone Finder could not complete this search.');
        }
    }

    public function import(Request $request, EmailFinderService $finder)
    {
        $data = $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'include_phones' => ['nullable', 'boolean'],
        ]);

        $rows = $this->readCsvRows($data['import_file']->getRealPath());

        if (count($rows) > 100) {
            return back()->withErrors(['import_file' => 'Bulk import supports max 100 websites per upload.']);
        }

        if (count($rows) > 20) {
            return back()->withErrors(['import_file' => 'Bulk sync mode supports max 20 websites. Queue mode required for larger imports.']);
        }

        $batchId = (string) Str::uuid();
        $includePhones = $request->boolean('include_phones');
        $seen = [];
        $created = 0;

        foreach ($rows as $row) {
            $websiteUrl = trim((string) ($row['website_url'] ?? ''));
            if ($websiteUrl === '') {
                continue;
            }

            try {
                $websiteUrl = $finder->normalizeUrl($websiteUrl);
                $domain = $finder->extractDomain($websiteUrl);
                $dedupeKey = $domain ?: strtolower($websiteUrl);

                if (isset($seen[$dedupeKey])) {
                    continue;
                }
                $seen[$dedupeKey] = true;

                $result = EmailFinderResult::create([
                    'user_id' => Auth::id(),
                    'batch_id' => $batchId,
                    'company' => $row['company'] ?? null,
                    'website_url' => $websiteUrl,
                    'domain' => $domain,
                    'status' => 'processing',
                    'started_at' => now(),
                ]);
                $created++;

                try {
                    $contacts = $finder->findContacts($websiteUrl, $includePhones);
                    $result->update($contacts + ['completed_at' => now()]);
                } catch (\Throwable $e) {
                    $result->update([
                        'status' => 'failed',
                        'error_message' => $e->getMessage(),
                        'completed_at' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                EmailFinderResult::create([
                    'user_id' => Auth::id(),
                    'batch_id' => $batchId,
                    'company' => $row['company'] ?? null,
                    'website_url' => $websiteUrl ?: 'Invalid row',
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'completed_at' => now(),
                ]);
                $created++;
            }
        }

        if ($created === 0) {
            return back()->withErrors(['import_file' => 'No valid website URLs were found in the CSV file.']);
        }

        return redirect()
            ->route('outreach.email-finder.batch', $batchId)
            ->with('success', "Imported and checked {$created} website(s).");
    }

    public function showBatch(string $batchId)
    {
        $results = EmailFinderResult::where('batch_id', $batchId)->latest()->get();
        abort_if($results->isEmpty(), 404);

        return view('outreach.email-finder.batch', [
            'batchId' => $batchId,
            'results' => $results,
        ]);
    }

    public function downloadSampleCsv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['website_url', 'company']);
            fputcsv($out, ['https://example.com', 'Example Company']);
            fputcsv($out, ['https://www.samplecorp.com', 'Sample Corp']);
            fputcsv($out, ['https://demo.io', 'Demo Company']);
            fclose($out);
        }, 'email-finder-sample.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportBatch(string $batchId): StreamedResponse
    {
        $results = EmailFinderResult::where('batch_id', $batchId)->latest()->get();
        abort_if($results->isEmpty(), 404);

        return response()->streamDownload(function () use ($results) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['company', 'website_url', 'domain', 'status', 'best_email', 'best_email_type', 'confidence', 'all_emails', 'all_phones', 'error_message']);

            foreach ($results as $result) {
                fputcsv($out, [
                    $result->company,
                    $result->website_url,
                    $result->domain,
                    $result->status,
                    $result->best_email,
                    $result->best_email_type,
                    $result->confidence,
                    implode('; ', $result->found_emails ?? []),
                    implode('; ', $result->found_phones ?? []),
                    $result->error_message,
                ]);
            }

            fclose($out);
        }, "email-finder-results-{$batchId}.csv", ['Content-Type' => 'text/csv']);
    }

    public function show(EmailFinderResult $result)
    {
        return view('outreach.email-finder.show', [
            'result' => $result,
        ]);
    }

    public function saveLead(Request $request)
    {
        $data = $request->validate([
            'result_id' => ['required', 'integer'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
        ]);

        $result = EmailFinderResult::findOrFail($data['result_id']);
        $existing = Lead::query()
            ->where('email', $data['email'])
            ->orWhere(function ($query) use ($result) {
                $query->whereNotNull('domain')->where('domain', $result->domain);
            })
            ->first();

        if ($existing) {
            return redirect()
                ->route('outreach.leads.edit', $existing)
                ->with('success', 'A matching lead already exists. You can review it here.');
        }

        $lead = Lead::create([
            'company' => $result->domain ?: $result->website_url,
            'website' => $result->website_url,
            'domain' => $result->domain,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'category' => $data['category'] ?? 'Other',
            'source' => 'Email Finder',
            'status' => 'Email Found',
            'email_verification_status' => 'Public website contact',
            'suggested_emails' => $result->found_emails,
        ]);

        return redirect()
            ->route('outreach.leads.edit', $lead)
            ->with('success', 'Lead saved from Email Finder result.');
    }

    public function autoFind(Request $request, EmailFinderService $finder)
    {
        $data = $request->validate([
            'companyWebsite' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'in:general,job'],
        ]);

        return response()->json($finder->autoFind($data['companyWebsite'], $data['type'] ?? 'general'));
    }

    private function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw ValidationException::withMessages(['import_file' => 'Unable to read uploaded CSV file.']);
        }

        $headers = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);
            throw ValidationException::withMessages(['import_file' => 'CSV file is empty.']);
        }

        $headers = array_map(fn ($header) => Str::of((string) $header)->trim()->lower()->replace(' ', '_')->toString(), $headers);
        if (! in_array('website_url', $headers, true)) {
            fclose($handle);
            throw ValidationException::withMessages(['import_file' => 'CSV must contain a website_url column.']);
        }

        $rows = [];
        while (($values = fgetcsv($handle)) !== false) {
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = isset($values[$index]) ? trim((string) $values[$index]) : null;
            }

            if (collect($row)->filter(fn ($value) => filled($value))->isNotEmpty()) {
                $rows[] = $row;
            }
        }

        fclose($handle);

        return $rows;
    }
}
