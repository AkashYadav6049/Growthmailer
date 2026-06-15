<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadCsvController extends Controller
{
    public function import(Request $request)
    {
        $request->validate(['csv_file' => ['required', 'file', 'mimes:csv,txt']]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $headers = array_map('trim', fgetcsv($handle) ?: []);
        $created = 0;
        $updated = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headers, array_pad($row, count($headers), null));
            $data = array_intersect_key($data, array_flip(['name', 'company', 'title', 'website', 'linkedin_url', 'email', 'phone', 'category', 'source', 'status', 'notes']));

            $lead = null;
            if (! empty($data['email']) || ! empty($data['company'])) {
                $lead = Lead::where('email', $data['email'] ?? null)->where('company', $data['company'] ?? null)->first();
            }

            if ($lead) {
                $missingOnly = [];
                foreach ($data as $key => $value) {
                    if (! $lead->{$key} && $value) {
                        $missingOnly[$key] = $value;
                    }
                }
                $lead->update($missingOnly);
                $updated++;
            } else {
                Lead::create($data + ['status' => $data['status'] ?? 'New']);
                $created++;
            }
        }

        fclose($handle);

        return back()->with('success', "CSV imported. Created {$created}, updated {$updated}.");
    }

    public function export(): StreamedResponse
    {
        $headers = ['name', 'company', 'title', 'website', 'domain', 'linkedin_url', 'email', 'phone', 'category', 'source', 'status', 'email_verification_status', 'last_contact_date', 'follow_up_date', 'notes'];

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            Lead::orderBy('id')->chunk(500, function ($leads) use ($out, $headers) {
                foreach ($leads as $lead) {
                    fputcsv($out, array_map(fn ($field) => data_get($lead, $field), $headers));
                }
            });
            fclose($out);
        }, 'leads.csv', ['Content-Type' => 'text/csv']);
    }
}
